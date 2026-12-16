<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace ApacheSolrForTypo3\Solr\Domain\Search\ResultSet;

use ApacheSolrForTypo3\Solr\Domain\Search\Query\ParameterBuilder\QueryFields;
use ApacheSolrForTypo3\Solr\Domain\Search\Query\Query;
use ApacheSolrForTypo3\Solr\Domain\Search\Query\QueryBuilder;
use ApacheSolrForTypo3\Solr\Domain\Search\Query\SearchQuery;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Result\Parser\ResultParserRegistry;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Result\SearchResult;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Result\SearchResultBuilder;
use ApacheSolrForTypo3\Solr\Domain\Search\SearchRequest;
use ApacheSolrForTypo3\Solr\Domain\Variants\VariantsProcessor;
use ApacheSolrForTypo3\Solr\Event\Search\AfterInitialSearchResultSetHasBeenCreatedEvent;
use ApacheSolrForTypo3\Solr\Event\Search\AfterSearchHasBeenExecutedEvent;
use ApacheSolrForTypo3\Solr\Event\Search\AfterSearchQueryHasBeenPreparedEvent;
use ApacheSolrForTypo3\Solr\Exception\InvalidArgumentException;
use ApacheSolrForTypo3\Solr\Search;
use ApacheSolrForTypo3\Solr\Search\AccessComponent;
use ApacheSolrForTypo3\Solr\System\Configuration\TypoScriptConfiguration;
use ApacheSolrForTypo3\Solr\System\Logging\SolrLogManager;
use ApacheSolrForTypo3\Solr\System\Solr\Document\Document;
use ApacheSolrForTypo3\Solr\System\Solr\ResponseAdapter;
use ApacheSolrForTypo3\Solr\System\Solr\SolrIncompleteResponseException;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use UnexpectedValueException;

/**
 * The SearchResultSetService is responsible to build a SearchResultSet from a SearchRequest.
 * It encapsulates the logic to trigger a search in order to be able to reuse it in multiple places.
 */
class SearchResultSetService
{
    /**
     * Largest value Apache Solr accepts for "start" (a Java integer)
     */
    protected const SOLR_MAXIMUM_INTEGER = 2147483647;

    protected Search $search;

    protected ?SearchResultSet $lastResultSet = null;

    protected ?bool $isSolrAvailable = null;

    protected bool $isAutoCorrectionInProgress = false;

    protected TypoScriptConfiguration $typoScriptConfiguration;

    protected SolrLogManager $logger;

    protected SearchResultBuilder $searchResultBuilder;

    protected QueryBuilder $queryBuilder;

    protected EventDispatcherInterface $eventDispatcher;

    protected AccessComponent $accessComponent;

    public function __construct(
        TypoScriptConfiguration $configuration,
        Search $search,
        ?SolrLogManager $solrLogManager = null,
        ?SearchResultBuilder $resultBuilder = null,
        ?QueryBuilder $queryBuilder = null,
        ?EventDispatcherInterface $eventDispatcher = null,
        ?AccessComponent $accessComponent = null,
    ) {
        $this->search = $search;
        $this->typoScriptConfiguration = $configuration;
        $this->logger = $solrLogManager ?? GeneralUtility::makeInstance(SolrLogManager::class, __CLASS__);
        $this->searchResultBuilder = $resultBuilder ?? GeneralUtility::makeInstance(SearchResultBuilder::class);
        $this->queryBuilder = $queryBuilder ?? GeneralUtility::makeInstance(QueryBuilder::class, $configuration, $solrLogManager);
        $this->eventDispatcher = $eventDispatcher ?? GeneralUtility::makeInstance(EventDispatcherInterface::class);
        $this->accessComponent = $accessComponent ?? GeneralUtility::makeInstance(AccessComponent::class, $this->queryBuilder);
    }

    public function getIsSolrAvailable(bool $useCache = true): bool
    {
        if ($this->isSolrAvailable === null) {
            $this->isSolrAvailable = $this->search->ping($useCache);
        }
        return $this->isSolrAvailable;
    }

    /**
     * Retrieves the used search instance.
     */
    public function getSearch(): Search
    {
        return $this->search;
    }

    protected function getResultSetClassName(): string
    {
        return $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['solr']['searchResultSetClassName'] ?? SearchResultSet::class;
    }

    /**
     * Performs a search and returns a SearchResultSet.
     *
     * @throws Facets\InvalidFacetPackageException
     */
    public function search(SearchRequest $searchRequest): SearchResultSet
    {
        $resultSet = $this->getInitializedSearchResultSet($searchRequest);
        $this->lastResultSet = $resultSet;

        $event = new AfterInitialSearchResultSetHasBeenCreatedEvent($resultSet, $searchRequest, $this->search, $this->typoScriptConfiguration);
        $event = $this->eventDispatcher->dispatch($event);
        $resultSet = $event->getSearchResultSet();
        if ($this->shouldReturnEmptyResultSetWithoutExecutedSearch($searchRequest)) {
            $resultSet->setHasSearched(false);
            return $resultSet;
        }

        $query = $this->queryBuilder->buildSearchQuery(
            $searchRequest->getRawUserQuery(),
            $searchRequest->getResultsPerPage(),
            $searchRequest->getAdditionalFilters(),
        );

        $event = new AfterSearchQueryHasBeenPreparedEvent($query, $searchRequest, $this->search, $this->typoScriptConfiguration);
        $event = $this->eventDispatcher->dispatch($event);
        /* @var AfterSearchQueryHasBeenPreparedEvent $event */
        $query = $event->getQuery();

        if ($searchRequest->getResultsPerPage() === 0) {
            // grouping sets the rows to numberOfGroups and would bring the hidden results back
            $query->removeComponent($query->getGrouping());
            $query->setRows(0);
        }

        $resultSet->setUsedQuery($query);
        // performing the actual search, sending the query to the Solr server
        $response = $this->doASearch($query, $searchRequest);

        // when resultPerPage was forced to 0 we also set the numFound to 0 to hide results, e.g.
        // when results for the initial search should not be shown.
        // @extensionScannerIgnoreLine
        if ($searchRequest->getResultsPerPage() === 0 && isset($response->response)) {
            // @extensionScannerIgnoreLine
            $response->response->numFound = 0;
        }

        $resultSet->setHasSearched(true);
        $resultSet->setResponse($response);

        $this->getParsedSearchResults($resultSet);

        $resultSet->setUsedAdditionalFilters($this->queryBuilder->getAdditionalFilters());

        $variantsProcessor = GeneralUtility::makeInstance(
            VariantsProcessor::class,
            $this->typoScriptConfiguration,
            $this->searchResultBuilder,
        );
        $variantsProcessor->process($resultSet);

        $searchResultReconstitutionProcessor = GeneralUtility::makeInstance(ResultSetReconstitutionProcessor::class);
        $searchResultReconstitutionProcessor->process($resultSet);

        $resultSet = $this->getAutoCorrection($resultSet);

        $event = new AfterSearchHasBeenExecutedEvent($resultSet, $query, $searchRequest, $this->search, $this->typoScriptConfiguration);
        $event = $this->eventDispatcher->dispatch($event);
        return $event->getSearchResultSet();
    }

    /**
     * Uses the configured parser and retrieves the parsed search results.
     */
    protected function getParsedSearchResults(SearchResultSet $resultSet): void
    {
        /** @var ResultParserRegistry $parserRegistry */
        $parserRegistry = GeneralUtility::makeInstance(ResultParserRegistry::class, $this->typoScriptConfiguration);
        $useRawDocuments = (bool)$this->typoScriptConfiguration->getValueByPathOrDefaultValue('plugin.tx_solr.features.useRawDocuments', false);
        $parserRegistry->getParser($resultSet)->parse($resultSet, $useRawDocuments);
    }

    /**
     * Evaluates conditions on the request and configuration and returns true if no search should be triggered and an empty
     * SearchResultSet should be returned.
     */
    protected function shouldReturnEmptyResultSetWithoutExecutedSearch(SearchRequest $searchRequest): bool
    {
        if ($searchRequest->getRawUserQueryIsNull() && !$this->getInitialSearchIsConfigured()) {
            // when no rawQuery was passed or no initialSearch is configured, we pass an empty result set
            return true;
        }

        if ($searchRequest->getRawUserQueryIsEmptyString() && !$this->typoScriptConfiguration->getSearchQueryAllowEmptyQuery()) {
            // the user entered an empty query string "" or "  " and empty querystring is not allowed
            return true;
        }

        return false;
    }

    /**
     * Initializes the SearchResultSet from the SearchRequest
     */
    protected function getInitializedSearchResultSet(SearchRequest $searchRequest): SearchResultSet
    {
        $resultSetClass = $this->getResultSetClassName();
        /** @var SearchResultSet $resultSet */
        $resultSet = GeneralUtility::makeInstance($resultSetClass);

        $resultSet->setUsedSearchRequest($searchRequest);
        $resultSet->setUsedPage((int)$searchRequest->getPage());
        $resultSet->setUsedResultsPerPage($searchRequest->getResultsPerPage());
        $resultSet->setUsedSearch($this->search);
        return $resultSet;
    }

    /**
     * Executes the search and builds a fake response for a current bug in Apache Solr 6.3
     *
     * @throws SolrIncompleteResponseException
     */
    protected function doASearch(Query $query, SearchRequest $searchRequest): ResponseAdapter
    {
        $offSet = $this->getOffsetOfPage((int)$searchRequest->getPage(), $searchRequest->getResultsPerPage());

        $response = $this->search->search($query, $offSet);
        if ($response === null) {
            throw new SolrIncompleteResponseException('The response retrieved from solr was incomplete', 1505989678);
        }

        return $response;
    }

    /**
     * Returns the offset of the first result on the given page.
     *
     * The page comes from the URL and can be any number. Solr reads "start" as a Java integer and fails with
     * HTTP 400 beyond it, and in PHP the multiplication would turn into a float. A page beyond the last possible
     * offset therefore gets the last possible offset, which shows an empty result page.
     */
    protected function getOffsetOfPage(int $page, int $resultsPerPage): int
    {
        $resultsPerPage = max(1, $resultsPerPage);
        // "start" plus "rows" must stay within the Java integer range as well
        $maximumOffsetMultiplier = intdiv(self::SOLR_MAXIMUM_INTEGER - $resultsPerPage, $resultsPerPage);
        // the offset multiplier is page - 1 but not less than zero
        $offsetMultiplier = min(max(0, $page - 1), $maximumOffsetMultiplier);

        return $offsetMultiplier * $resultsPerPage;
    }

    /**
     * Performs autocorrection if wanted
     *
     * @throws Facets\InvalidFacetPackageException
     */
    protected function getAutoCorrection(SearchResultSet $searchResultSet): SearchResultSet
    {
        // we are already inside a retry search of an auto-correction
        if ($this->isAutoCorrectionInProgress) {
            return $searchResultSet;
        }

        // no secondary search configured
        if (!$this->typoScriptConfiguration->getSearchSpellcheckingSearchUsingSpellCheckerSuggestion()) {
            return $searchResultSet;
        }

        // if more as zero results
        if ($searchResultSet->getAllResultCount() > 0) {
            return $searchResultSet;
        }

        // no corrections present
        if (!$searchResultSet->getHasSpellCheckingCollations() && !$searchResultSet->getHasSpellCheckingSuggestions()) {
            return $searchResultSet;
        }

        return $this->performAutoCorrection($searchResultSet);
    }

    /**
     * Performs autocorrection
     *
     * @throws Facets\InvalidFacetPackageException
     */
    protected function performAutoCorrection(SearchResultSet $searchResultSet): SearchResultSet
    {
        $searchRequest = $searchResultSet->getUsedSearchRequest();
        $corrections = $this->collectAutoCorrectionCandidates($searchResultSet);
        $initialQuery = $searchRequest->getRawUserQuery();

        $maximumRuns = $this->typoScriptConfiguration->getSearchSpellcheckingNumberOfSuggestionsToTry();
        $corrections = array_slice($corrections, 0, max(0, $maximumRuns));

        // The retry searches must not auto-correct themselves: when every retry still has zero hits
        // (e.g. due to a facet filter) and Solr keeps offering suggestions, that would recurse endlessly.
        // @see https://github.com/TYPO3-Solr/ext-solr/issues/2962
        $this->isAutoCorrectionInProgress = true;
        try {
            foreach ($corrections as $correction) {
                $searchRequest->setRawQueryString($correction);
                $searchResultSet = $this->search($searchRequest);
                if ($searchResultSet->getAllResultCount() > 0) {
                    $searchResultSet->setIsAutoCorrected(true);
                    $searchResultSet->setCorrectedQueryString($correction);
                    $searchResultSet->setInitialQueryString($initialQuery);
                    break;
                }
            }
        } finally {
            $this->isAutoCorrectionInProgress = false;
        }
        return $searchResultSet;
    }

    /**
     * Returns the candidate queries to retry after a zero-hit search,
     * preferring Solr's collations (the full query with all misspelled terms replaced)
     * over per-suggestion full queries (original query with a single misspelled term replaced),
     * so the correct terms from the original query are not dropped.
     *
     * @return string[]
     */
    protected function collectAutoCorrectionCandidates(SearchResultSet $searchResultSet): array
    {
        $candidates = $searchResultSet->getSpellCheckingCollations();
        foreach ($searchResultSet->getSpellCheckingSuggestions() as $suggestion) {
            $candidates[] = $suggestion->getFullQuery();
        }

        return array_values(array_unique(array_filter($candidates, static fn(string $candidate): bool => $candidate !== '')));
    }

    /**
     * Retrieves a single document from solr by document id.
     *
     * @throws AspectNotFoundException
     * @throws InvalidArgumentException
     */
    public function getDocumentById(string $documentId): SearchResult
    {
        /** @var SearchQuery $query */
        $query = $this->queryBuilder->newSearchQuery($documentId)->useQueryFields(QueryFields::fromString('id'))->getQuery();

        // Enforce the same siteHash and frontend user access filters as the regular search path:
        //   the by-id lookup must not be less restricted than resultsAction.
        // AccessComponent skips a request without a context page, which keeps this a no-op outside
        // a frontend request, where there is no user to scope the lookup to anyway.
        $contextPageUid = (int)(($GLOBALS['TYPO3_REQUEST'] ?? null)
            ?->getAttribute('routing')
            ?->getPageId() ?? 0);
        $event = new AfterSearchQueryHasBeenPreparedEvent(
            $query,
            GeneralUtility::makeInstance(SearchRequest::class, [], $contextPageUid, 0, $this->typoScriptConfiguration),
            $this->search,
            $this->typoScriptConfiguration,
        );
        ($this->accessComponent)($event);
        $query = $event->getQuery();

        $response = $this->search->search($query, 0, 1);
        $parsedData = $response->getParsedData();
        // @extensionScannerIgnoreLine
        $resultDocument = $parsedData->response->docs[0] ?? null;

        if (!$resultDocument instanceof Document) {
            throw new UnexpectedValueException(
                'Response did not contain a valid Document object',
                1113053393,
            );
        }

        return $this->searchResultBuilder->fromApacheSolrDocument($resultDocument);
    }

    public function getLastResultSet(): ?SearchResultSet
    {
        return $this->lastResultSet;
    }

    /**
     * This method returns true when the last search was executed with an empty query
     * string or whitespaces only. When no search was triggered it will return false.
     */
    public function getLastSearchWasExecutedWithEmptyQueryString(): bool
    {
        $wasEmptyQueryString = false;
        if ($this->lastResultSet != null) {
            $wasEmptyQueryString = $this->lastResultSet->getUsedSearchRequest()->getRawUserQueryIsEmptyString();
        }

        return $wasEmptyQueryString;
    }

    protected function getInitialSearchIsConfigured(): bool
    {
        return $this->typoScriptConfiguration->getSearchInitializeWithEmptyQuery() || $this->typoScriptConfiguration->getSearchShowResultsOfInitialEmptyQuery() || $this->typoScriptConfiguration->getSearchInitializeWithQuery() || $this->typoScriptConfiguration->getSearchShowResultsOfInitialQuery();
    }
}
