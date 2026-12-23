<?php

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

namespace ApacheSolrForTypo3\Solr\Tests\Unit\Domain\Search\ResultSet;

use ApacheSolrForTypo3\Solr\Domain\Search\Query\Query;
use ApacheSolrForTypo3\Solr\Domain\Search\Query\QueryBuilder;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Grouping\Group;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Result\Parser\GroupedResultParser;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Result\Parser\ResultParserRegistry;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Result\SearchResultBuilder;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\SearchResultSet;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\SearchResultSetService;
use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Spellchecking\Suggestion;
use ApacheSolrForTypo3\Solr\Domain\Search\SearchRequest;
use ApacheSolrForTypo3\Solr\Search;
use ApacheSolrForTypo3\Solr\System\Configuration\TypoScriptConfiguration;
use ApacheSolrForTypo3\Solr\System\Logging\SolrLogManager;
use ApacheSolrForTypo3\Solr\System\Solr\ResponseAdapter;
use ApacheSolrForTypo3\Solr\Tests\Unit\SetUpUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;
use RuntimeException;
use TYPO3\CMS\Core\EventDispatcher\NoopEventDispatcher;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class SearchResultSetServiceTest extends SetUpUnitTestCase
{
    protected SearchResultSetService $searchResultSetService;
    protected TypoScriptConfiguration|MockObject $configurationMock;
    protected Search|MockObject $searchMock;
    protected SolrLogManager|MockObject $logManagerMock;
    protected SearchResultBuilder|MockObject $searchResultBuilderMock;
    protected QueryBuilder|MockObject $queryBuilderMock;
    protected NoopEventDispatcher $eventDispatcher;

    protected function setUp(): void
    {
        $this->configurationMock = $this->createMock(TypoScriptConfiguration::class);
        $this->logManagerMock = $this->createMock(SolrLogManager::class);
        $this->searchMock = $this->createMock(Search::class);
        $this->searchResultBuilderMock = $this->createMock(SearchResultBuilder::class);
        $this->queryBuilderMock = $this->createMock(QueryBuilder::class);
        $this->eventDispatcher = new NoopEventDispatcher();
        $this->searchResultSetService = new SearchResultSetService($this->configurationMock, $this->searchMock, $this->logManagerMock, $this->searchResultBuilderMock, $this->queryBuilderMock, $this->eventDispatcher);
        parent::setUp();
    }

    #[Test]
    public function searchIsNotTriggeredWhenEmptySearchDisabledAndEmptyQueryWasPassed(): void
    {
        $searchRequest = new SearchRequest();
        $searchRequest->setRawQueryString('');
        $this->assertAllInitialSearchesAreDisabled();
        $resultSet = $this->searchResultSetService->search($searchRequest);
        self::assertFalse($resultSet->getHasSearched(), 'Search should not be executed when empty query string was passed');
    }

    #[Test]
    public function searchIsNotTriggeredWhenEmptyQueryWasPassedAndEmptySearchWasDisabled(): void
    {
        $searchRequest = new SearchRequest();
        $searchRequest->setRawQueryString('');
        $this->configurationMock->expects(self::once())->method('getSearchQueryAllowEmptyQuery')->willReturn(false);
        $resultSet = $this->searchResultSetService->search($searchRequest);
        self::assertFalse($resultSet->getHasSearched(), 'Search should not be executed when empty query string was passed');
    }

    #[Test]
    public function canCreateGroups(): void
    {
        // source: http://solr-ddev-site.ddev.site:8983/solr/core_en/select
        //  ?fl=*%2Cscore
        //  &fq=siteHash%3A%229e9d76a598c63d4ff578fea5c5254c27d9554fc6%22
        //  &fq={!typo3access}-1%2C0
        //  &expand.rows=10
        //  &debugQuery=true
        //  &echoParams=all
        //  &spellcheck=true
        //  &spellcheck.collate=true
        //  &spellcheck.maxCollationTries=1
        //  &enableElevation=false
        //  &qf=content^40.0+title^5.0+keywords^2.0+tagsH1^5.0+tagsH2H3^3.0+tagsH4H5H6^2.0+tagsInline+description^4.0+abstract+subtitle+navtitle+author
        //  &hl=true
        //  &hl.fragsize=200
        //  &hl.fl=content
        //  &hl.useFastVectorHighlighter=true
        //  &hl.tag.pre=%3Cspan+class%3D%22results-highlight%22%3E
        //  &hl.tag.post=%3C%2Fspan%3E
        //  &hl.simple.pre=%3Cspan+class%3D%22results-highlight%22%3E
        //  &hl.simple.post=%3C%2Fspan%3E
        //  &facet=true
        //  &facet.mincount=1
        //  &facet.limit=100
        //  &facet.field=type
        //  &facet.field=keywords_stringM
        //  &facet.field=author_stringM
        //  &f.author_stringM.facet.sort=count
        //  &facet.sort=index
        //  &group=true
        //  &group.format=grouped
        //  &group.ngroups=true
        //  &group.limit=5
        //  &group.field=type
        //  &wt=json
        //  &json.nl=map
        //  &q=*
        //  &start=0
        //  &rows=5
        $searchResultSet = $this->searchWithGroupingOnTypeField(10);

        self::assertSame(
            1,
            $searchResultSet->getSearchResults()->getGroups()->getCount(),
            'There should be 1 Groups of search results',
        );
        self::assertSame(
            2,
            $searchResultSet->getSearchResults()->getGroups()->getByPosition(0)->getGroupItems()->getCount(),
            'The group should contain two group items',
        );

        /** @var Group $firstGroup */
        $firstGroup = $searchResultSet->getSearchResults()->getGroups()->getByPosition(0);
        self::assertSame(
            'typeGroup',
            $firstGroup->getGroupName(),
            'Unexpected groupName for the first group',
        );

        $typeGroup = $searchResultSet->getSearchResults()->getGroups()->getByPosition(0)->getGroupItems();
        self::assertSame(
            'pages',
            $typeGroup->getByPosition(0)->getGroupValue(),
            'There should be 5 documents in the group pages',
        );
        self::assertSame(
            5,
            $typeGroup->getByPosition(0)->getSearchResults()->getCount(),
            'There should be 5 documents in the group pages',
        );

        self::assertSame(
            'tx_news_domain_model_news',
            $typeGroup->getByPosition(1)->getGroupValue(),
            'There should be 2 documents in the group news',
        );
        self::assertSame(
            2,
            $typeGroup->getByPosition(1)->getSearchResults()->getCount(),
            'There should be 2 documents in the group news',
        );

        self::assertSame(
            7,
            $searchResultSet->getSearchResults()->getCount(),
            'There should be a 7 search results when they are fetched without groups',
        );
    }

    /**
     * With grouping, Solr returns the node "grouped" and no node "response".
     * A search with 0 results per page (e.g. initializeWithEmptyQuery) must not fail then.
     *
     * @see https://github.com/TYPO3-Solr/ext-solr/issues/2264
     */
    #[Test]
    public function searchWithGroupingAndZeroResultsPerPageDoesNotFail(): void
    {
        $searchResultSet = $this->searchWithGroupingOnTypeField(0);

        self::assertTrue($searchResultSet->getHasSearched(), 'The search should have been executed');
        self::assertNull(
            $searchResultSet->getResponse()->response,
            'A grouped response has no node "response", so there is nothing to hide',
        );
    }

    #[Test]
    public function searchWithGroupingAndZeroResultsPerPageQueriesNoDocuments(): void
    {
        $usedQuery = $this->searchWithGroupingOnTypeField(0)->getUsedQuery();

        self::assertNull($usedQuery?->getComponent('grouping'), 'Hidden results need no grouping');
        self::assertSame(0, $usedQuery?->getRows(), 'Hidden results need no rows');
    }

    #[Test]
    public function autoCorrectionCandidatesPreferCollationsOverPerSuggestionFullQuery(): void
    {
        $resultSet = new SearchResultSet();
        $resultSet->addSpellCheckingSuggestion(new Suggestion('formular', 'formuller', 1, 6, 15, 'hello formular'));
        $resultSet->addSpellCheckingCollation('hello formular');

        $candidates = $this->invokeCollectAutoCorrectionCandidates($resultSet);

        self::assertSame(
            ['hello formular'],
            $candidates,
            'Collation and per-suggestion fullQuery happen to match here, and duplicates must collapse to one candidate.',
        );
    }

    #[Test]
    public function autoCorrectionCandidatesUseFullQueryFromSuggestionWhenNoCollationIsAvailable(): void
    {
        $resultSet = new SearchResultSet();
        $resultSet->addSpellCheckingSuggestion(new Suggestion('formular', 'formuller', 1, 6, 15, 'hello formular'));

        $candidates = $this->invokeCollectAutoCorrectionCandidates($resultSet);

        // The per-suggestion fullQuery is what preserves the correctly-spelled "hello" from the original query.
        self::assertSame(['hello formular'], $candidates);
    }

    #[Test]
    public function autoCorrectionCandidatesAreDeduplicatedAndFreeOfEmptyEntries(): void
    {
        $resultSet = new SearchResultSet();
        $resultSet->setSpellCheckingCollations(['hello formular', '', 'hello formular']);
        $resultSet->addSpellCheckingSuggestion(new Suggestion('formula', 'formuller', 1, 6, 15, 'hello formula'));

        $candidates = $this->invokeCollectAutoCorrectionCandidates($resultSet);

        self::assertSame(['hello formular', 'hello formula'], $candidates);
    }

    /**
     * @see https://github.com/TYPO3-Solr/ext-solr/issues/2962
     */
    #[Test]
    public function autoCorrectionRetrySearchDoesNotTriggerAnotherAutoCorrection(): void
    {
        // Every response has zero hits (e.g. due to an impossible facet filter) but still offers the collation "typo3".
        // The retry with "typo3" must not start a nested auto-correction, otherwise the search recurses endlessly.
        [$searchCount, $searchResultSet] = $this->searchWithAutoCorrectionAndAlwaysZeroHits('fake_solr_response_with_spellCheck.json', 5);

        self::assertSame(2, $searchCount, 'Expected the initial search plus exactly one retry with the single collation.');
        self::assertFalse($searchResultSet->getIsAutoCorrected(), 'A retry without hits must not be marked as auto-corrected.');
    }

    #[Test]
    public function autoCorrectionTriesNotMoreThanTheConfiguredNumberOfSuggestions(): void
    {
        // The fixture offers two collations, but only one should be tried.
        [$searchCount] = $this->searchWithAutoCorrectionAndAlwaysZeroHits('fake_solr_response_with_spellCheck_multiple_collations.json', 1);

        self::assertSame(2, $searchCount, 'Expected the initial search plus numberOfSuggestionsToTry retries.');
    }

    #[Test]
    public function autoCorrectionRetriesWithTheUnescapedCorrection(): void
    {
        $typoScriptConfiguration = new TypoScriptConfiguration([
            'plugin.' => [
                'tx_solr.' => [
                    'search.' => [
                        'spellchecking' => 1,
                        'spellchecking.' => [
                            'searchUsingSpellCheckerSuggestion' => 1,
                            'numberOfSuggestionsToTry' => 1,
                        ],
                    ],
                ],
            ],
        ]);

        /** @var SearchResultSetService|MockObject $searchResultSetService */
        $searchResultSetService = $this->getMockBuilder(SearchResultSetService::class)
            ->onlyMethods(['doASearch'])
            ->setConstructorArgs([
                $typoScriptConfiguration,
                $this->createMock(Search::class),
                $this->createMock(SolrLogManager::class),
                $this->createMock(SearchResultBuilder::class),
                $this->createMock(QueryBuilder::class),
                $this->eventDispatcher,
            ])->getMock();

        // Like a real Solr, the fixture echoes the escaped query as "q" and builds the collation from it.
        $usedQueries = [];
        $searchResultSetService->method('doASearch')->willReturnCallback(
            function (Query $query, SearchRequest $searchRequest) use (&$usedQueries): ResponseAdapter {
                $usedQueries[] = $searchRequest->getRawUserQuery();
                return $this->getFakeApacheSolrResponse('fake_solr_response_with_spellCheck_escaped_query.json');
            },
        );

        $searchRequest = new SearchRequest([], 0, 0, $typoScriptConfiguration);
        $searchRequest->setRawQueryString('formuller https://example.org/path');

        $searchResultSetService->search($searchRequest);

        self::assertSame(
            ['formuller https://example.org/path', 'formular https://example.org/path'],
            $usedQueries,
            'The correction must be retried in the form the user typed it, not with the escaping of the "q" parameter.',
        );
    }

    /**
     * Runs a search with auto-correction enabled where every Solr response is the given zero-hit fixture
     * and returns how often Solr was queried together with the resulting SearchResultSet.
     *
     * @return array{int, SearchResultSet}
     */
    private function searchWithAutoCorrectionAndAlwaysZeroHits(string $fixtureFile, int $numberOfSuggestionsToTry): array
    {
        $typoScriptConfiguration = new TypoScriptConfiguration([
            'plugin.' => [
                'tx_solr.' => [
                    'search.' => [
                        'spellchecking' => 1,
                        'spellchecking.' => [
                            'searchUsingSpellCheckerSuggestion' => 1,
                            'numberOfSuggestionsToTry' => $numberOfSuggestionsToTry,
                        ],
                    ],
                ],
            ],
        ]);

        /** @var SearchResultSetService|MockObject $searchResultSetService */
        $searchResultSetService = $this->getMockBuilder(SearchResultSetService::class)
            ->onlyMethods(['doASearch'])
            ->setConstructorArgs([
                $typoScriptConfiguration,
                $this->createMock(Search::class),
                $this->createMock(SolrLogManager::class),
                $this->createMock(SearchResultBuilder::class),
                $this->createMock(QueryBuilder::class),
                $this->eventDispatcher,
            ])->getMock();

        $searchCount = 0;
        $searchResultSetService->method('doASearch')->willReturnCallback(
            function () use (&$searchCount, $fixtureFile): ResponseAdapter {
                if (++$searchCount > 10) {
                    // Guard against the endless recursion this test is about, so it fails instead of exhausting the stack.
                    throw new RuntimeException('Solr was queried more than 10 times, auto-correction is recursing.', 1764590401);
                }
                return $this->getFakeApacheSolrResponse($fixtureFile);
            },
        );

        $searchRequest = $this->createMock(SearchRequest::class);
        $searchRequest->method('getResultsPerPage')->willReturn(10);
        $searchRequest->method('getContextTypoScriptConfiguration')->willReturn($typoScriptConfiguration);
        $searchRequest->method('getAdditionalFilters')->willReturn([]);
        $searchRequest->method('getRawUserQuery')->willReturn('tipo3');

        $searchResultSet = $searchResultSetService->search($searchRequest);

        return [$searchCount, $searchResultSet];
    }

    /**
     * @return string[]
     */
    private function invokeCollectAutoCorrectionCandidates(SearchResultSet $resultSet): array
    {
        $method = new ReflectionMethod(SearchResultSetService::class, 'collectAutoCorrectionCandidates');
        return $method->invoke($this->searchResultSetService, $resultSet);
    }

    protected function assertAllInitialSearchesAreDisabled(): void
    {
        $this->configurationMock->expects(self::any())->method('getSearchInitializeWithEmptyQuery')->willReturn(false);
        $this->configurationMock->expects(self::any())->method('getSearchShowResultsOfInitialEmptyQuery')->willReturn(false);
        $this->configurationMock->expects(self::any())->method('getSearchInitializeWithQuery')->willReturn('');
        $this->configurationMock->expects(self::any())->method('getSearchShowResultsOfInitialQuery')->willReturn(false);
    }

    private function searchWithGroupingOnTypeField(int $resultsPerPage): SearchResultSet
    {
        $fakeResponse = $this->getFakeApacheSolrResponse('fake_solr_response_group_on_type_field.json');

        $searchMock = $this->createMock(Search::class);

        $configurationArray = [
            'plugin.' => [
                'tx_solr.' => [
                    'search.' => [
                        'grouping' => 1,
                        'grouping.' => [
                            'numberOfResultsPerGroup' => 5,
                            'numberOfGroups' => 2,
                            'groups.' => [
                                'typeGroup.' => [
                                    'field' => 'type',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $typoScriptConfiguration = new TypoScriptConfiguration($configurationArray);

        /** @var ResultParserRegistry $parserRegistry */
        $parserRegistry = GeneralUtility::makeInstance(ResultParserRegistry::class, $typoScriptConfiguration);
        $parserRegistry->registerParser(GroupedResultParser::class, 300);

        // as built with grouping: the rows come from numberOfGroups
        $query = new Query();
        $query->getGrouping()->addField('type');
        $query->setRows(2);
        $queryBuilderMock = $this->createMock(QueryBuilder::class);
        $queryBuilderMock->expects(self::once())->method('buildSearchQuery')->willReturn($query);

        /** @var SearchResultSetService|MockObject $searchResultSetService */
        $searchResultSetService = $this->getMockBuilder(SearchResultSetService::class)
            ->onlyMethods(['doASearch'])
            ->setConstructorArgs([
                $typoScriptConfiguration,
                $searchMock,
                $this->createMock(SolrLogManager::class),
                $this->createMock(SearchResultBuilder::class),
                $queryBuilderMock,
                $this->eventDispatcher,
            ])->getMock();

        $searchResultSetService->expects(self::once())
            ->method('doASearch')
            ->willReturn($fakeResponse);

        $fakeRequest = $this->createMock(SearchRequest::class);
        $fakeRequest->expects(self::any())
            ->method('getResultsPerPage')
            ->willReturn($resultsPerPage);
        $fakeRequest->expects(self::any())
            ->method('getContextTypoScriptConfiguration')
            ->willReturn($typoScriptConfiguration);
        $fakeRequest->expects(self::any())
            ->method('getAdditionalFilters')
            ->willReturn([]);

        return $searchResultSetService->search($fakeRequest);
    }

    protected function getFakeApacheSolrResponse(string $fixtureFile): ResponseAdapter
    {
        $fakeResponseJson = self::getFixtureContentByName($fixtureFile);
        return new ResponseAdapter($fakeResponseJson);
    }

    public static function pageNumbersBeyondTheSolrLimitDataProvider(): array
    {
        return [
            'page in exponent notation' => [2000000000],
            'largest PHP integer' => [PHP_INT_MAX],
        ];
    }

    #[Test]
    #[DataProvider('pageNumbersBeyondTheSolrLimitDataProvider')]
    public function offsetOfAPageBeyondTheSolrLimitStaysWithinTheSolrLimit(int $page): void
    {
        $searchRequest = $this->createMock(SearchRequest::class);
        $searchRequest->method('getPage')->willReturn($page);
        $searchRequest->method('getResultsPerPage')->willReturn(10);

        $usedOffset = null;
        $this->searchMock->expects(self::once())->method('search')->willReturnCallback(
            function (Query $query, int $offset) use (&$usedOffset): ResponseAdapter {
                $usedOffset = $offset;
                return new ResponseAdapter('{}');
            },
        );

        $doASearch = new ReflectionMethod($this->searchResultSetService, 'doASearch');
        $doASearch->invoke($this->searchResultSetService, $this->createMock(Query::class), $searchRequest);

        // Solr reads "start" as a Java integer; "start" plus "rows" must not exceed it either
        self::assertLessThanOrEqual(2147483647 - 10, $usedOffset);
        self::assertGreaterThan(0, $usedOffset);
    }
}
