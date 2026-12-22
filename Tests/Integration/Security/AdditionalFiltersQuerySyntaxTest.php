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

namespace ApacheSolrForTypo3\Solr\Tests\Integration\Security;

use ApacheSolrForTypo3\Solr\Domain\Index\PageIndexer\PageUriBuilder;
use ApacheSolrForTypo3\Solr\Tests\Integration\IntegrationTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

/**
 * A filter from the request narrows the result as before,
 * but must not tell anything about documents the search does not show.
 */
#[Group('frontend')]
#[Group('security')]
class AdditionalFiltersQuerySyntaxTest extends IntegrationTestBase
{
    protected const TITLES = ['SiteOnePublicDoc', 'SiteOneRestrictedDoc', 'SiteTwoPublicDoc'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->writeDefaultSolrTestSiteConfiguration();
        $this->importCSVDataSet(__DIR__ . '/../Controller/Fixtures/default_search_results_plugin.csv');
        $this->addTypoScriptToTemplateRecord(
            1,
            /* @lang TYPO3_TypoScript */
            '
            config.index_enable = 1
            @import \'EXT:solr/Configuration/TypoScript/Examples/Suggest/setup.typoscript\'
            [page["uid"] == 2022]
            page.10 = RECORDS
            page.10 {
              source = 2022
              dontCheckPid = 1
              tables = tt_content
              wrap >
            }
            [end]
            ',
        );
        // Page 2 is public, page 13 is restricted to a frontend user group, page 112 belongs to the second site.
        $this->importCSVDataSet(__DIR__ . '/Fixtures/CVE-2026-56094_additionalfilters_sitehash.csv');
        // The German translation of page 2 ends up in core_de only.
        $this->importCSVDataSet(__DIR__ . '/Fixtures/additional_filters_translated_page.csv');
        $this->indexPages([2, 13]);
        $this->assertSolrContainsDocumentCount(2);
    }

    protected function tearDown(): void
    {
        $this->cleanUpAllCoresOnSolrServerAndAssertEmpty();
        parent::tearDown();
    }

    #[Test]
    public function searchWithoutAdditionalFilterReturnsOnlyThePublicDocument(): void
    {
        self::assertSame(['SiteOnePublicDoc'], $this->titlesIn($this->search(['tx_solr[q]' => '*'])), 'Sanity check failed.');
    }

    public static function additionalFiltersFromRequestDataProvider(): array
    {
        return [
            'field and value' => ['type:pages', true],
            'field and other value' => ['type:tx_news_domain_model_news', false],
            'wildcard' => ['title:siteonepublic*', true],
            'wildcard without match' => ['title:nomatch*', false],
            'term without field is searched in the content' => ['searchable', true],
            'term without field and without match' => ['nomatchterm', false],
            'term without field is not searched in the title' => ['siteonepublicdoc', false],
            'OR, one side matches' => ['uid:2 OR uid:999', true],
            'no operator, one side matches' => ['uid:2 uid:999', true],
            'AND, one side matches' => ['uid:2 AND uid:999', false],
            'AND, both sides match' => ['type:pages AND uid:2', true],
            'NOT' => ['type:pages NOT uid:2', false],
            'negation of a match' => ['-uid:2', false],
            'negation without match' => ['-uid:999', true],
            'range' => ['uid:[1 TO 5]', true],
            'range without match' => ['uid:[100 TO 200]', false],
            'phrase' => ['content:"site one"', true],
            'phrase in other order' => ['content:"one site"', false],
            'grouping' => ['(uid:2 OR uid:999) AND type:pages', true],
            'all documents' => ['*:*', true],
            'all documents in parentheses' => ['(*:*)', true],
            'all documents in a group, negation without match' => ['(*:* -uid:999)', true],
            'all documents in a group, negation of a match' => ['(*:* -uid:2)', false],
            'all documents in a group with OR' => ['(uid:999 OR *:*)', true],
            'all documents as a required clause' => ['+*:* -uid:999', true],
            'all documents with a boost' => ['*:*^2', true],
            'negation of all documents' => ['-*:*', false],
            'empty value' => ['', true],
            'blank value' => [' ', true],
        ];
    }

    /**
     * Filters from the request are a documented feature, a fix must not change their meaning.
     */
    #[DataProvider('additionalFiltersFromRequestDataProvider')]
    #[Test]
    public function additionalFilterFromRequestStillFiltersTheResult(string $filter, bool $matchesPublicDocument): void
    {
        $titles = $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => $filter]));

        self::assertSame($matchesPublicDocument ? ['SiteOnePublicDoc'] : [], $titles);
    }

    #[Test]
    public function phraseInAdditionalFilterFromRequestStaysExactWhenTheSearchUsesQuerySlop(): void
    {
        $this->addTypoScriptToTemplateRecord(
            1,
            /* @lang TYPO3_TypoScript */
            '
            plugin.tx_solr.search.query.phrase = 1
            plugin.tx_solr.search.query.phrase.querySlop = 5
            ',
        );

        self::assertSame(['SiteOnePublicDoc'], $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => 'content:"site one"'])));
        self::assertSame([], $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => 'content:"one site"'])));
    }

    /**
     * edismax would read an empty value as the initial query of the search (q.alt).
     */
    #[Test]
    public function emptyAdditionalFilterFromRequestIsIgnoredWhenTheSearchHasAnInitialQuery(): void
    {
        $this->addTypoScriptToTemplateRecord(
            1,
            /* @lang TYPO3_TypoScript */
            '
            plugin.tx_solr.search.initializeWithQuery = type:tx_news_domain_model_news
            ',
        );

        self::assertSame(['SiteOnePublicDoc'], $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => ''])));
        self::assertSame(['SiteOnePublicDoc'], $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => ' '])));
    }

    /**
     * The debug mode, set by EXT:solrdebugtools among others, adds debugQuery. Solr fails on an empty edismax filter then.
     */
    #[DataProvider('additionalFiltersFromRequestDataProvider')]
    #[Test]
    public function additionalFilterFromRequestStillFiltersTheResultInDebugMode(string $filter, bool $matchesPublicDocument): void
    {
        $this->addTypoScriptToTemplateRecord(
            1,
            /* @lang TYPO3_TypoScript */
            '
            plugin.tx_solr.enableDebugMode = 1
            ',
        );

        $titles = $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => $filter]));

        self::assertSame($matchesPublicDocument ? ['SiteOnePublicDoc'] : [], $titles);
    }

    #[Test]
    public function additionalFilterFromRequestStillFiltersTheResultWhenTheSearchUsesBoosts(): void
    {
        $this->addTypoScriptToTemplateRecord(
            1,
            /* @lang TYPO3_TypoScript */
            '
            plugin.tx_solr.search.query.boostFunction = recip(ms(NOW,created),3.16e-11,1,1)
            plugin.tx_solr.search.query.boostQuery = created:[NOW-1YEAR TO NOW]^2
            ',
        );

        self::assertSame(['SiteOnePublicDoc'], $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => 'type:pages'])));
        self::assertSame([], $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => 'type:tx_news_domain_model_news'])));
    }

    public static function queryOnAccessRestrictedDocumentsDataProvider(): array
    {
        return [
            'local parameters' => ['{!join from=type to=type}title:%s*'],
            'nested query' => ['_query_:"{!join from=type to=type}title:%s*"'],
            'nested query after a clause' => ['type:pages AND _query_:"{!join from=type to=type}title:%s*"'],
            'nested query with escaped field name' => ['_qu\\ery_:"{!join from=type to=type}title:%s*"'],
        ];
    }

    /**
     * The inner query of a nested query is not restricted by the access and siteHash filters,
     * so its outcome would tell whether a restricted document matches.
     */
    #[DataProvider('queryOnAccessRestrictedDocumentsDataProvider')]
    #[Test]
    public function additionalFilterFromRequestMustNotReactOnAccessRestrictedDocuments(string $filter): void
    {
        $restricted = $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => sprintf($filter, 'siteonerestricted')]));
        $noMatch = $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => sprintf($filter, 'nomatch')]));

        self::assertSame($noMatch, $restricted, 'The result depends on whether an access restricted document matches.');
    }

    /**
     * Both sites share core_en; the siteHash filter must not be bypassed.
     */
    #[Test]
    public function additionalFilterFromRequestMustNotReactOnDocumentsOfOtherSites(): void
    {
        $this->addTypoScriptToTemplateRecord(111, 'config.index_enable = 1');
        $this->indexPages([112]);
        $this->assertSolrContainsDocumentCount(3, 'Precondition failed: page 112 of the second site is not in core_en.');

        $otherSite = $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => '{!join from=type to=type}title:sitetwopublic*']));
        $noMatch = $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => '{!join from=type to=type}title:nomatch*']));

        self::assertSame($noMatch, $otherSite, 'The result depends on whether a document of another site matches.');
    }

    /**
     * Only the German translation of page 2 carries this title, so it exists in core_de alone.
     */
    #[Test]
    public function additionalFilterFromRequestMustNotReactOnDocumentsOfOtherCores(): void
    {
        // indexPages() indexes the default language only, so the German translation is indexed explicitly.
        $item = $this->addPageToIndexQueue(2, GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId(2));
        $this->executePageIndexer(
            GeneralUtility::makeInstance(PageUriBuilder::class)->getPageIndexingUriFromPageItemAndLanguageId($item, 1),
            $item,
        );
        $this->waitToBeVisibleInSolr('core_de');
        self::assertSame(
            1,
            $this->countDocumentsWithTitle('core_de', 'SiteOneTranslatedDoc'),
            'Precondition failed: the German translation of page 2 is not in core_de.',
        );
        self::assertSame(
            0,
            $this->countDocumentsWithTitle('core_en', 'SiteOneTranslatedDoc'),
            'Precondition failed: the title of the German translation is also in core_en.',
        );
        $core = $this->resolveCoreName('core_de');

        $otherCore = $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => '{!join fromIndex=' . $core . ' from=type to=type}title:siteonetranslated*']));
        $noMatch = $this->titlesIn($this->search(['tx_solr[q]' => '*', 'tx_solr[additionalFilters][x]' => '{!join fromIndex=' . $core . ' from=type to=type}title:nomatch*']));

        self::assertSame($noMatch, $otherCore, 'The result depends on whether a document of another core matches.');
    }

    #[Test]
    public function additionalFilterFromRequestStillFiltersTheSuggestions(): void
    {
        $matching = $this->suggest(['tx_solr[queryString]' => 'sharedCrossSiteToken', 'tx_solr[additionalFilters][x]' => 'type:pages']);
        $notMatching = $this->suggest(['tx_solr[queryString]' => 'sharedCrossSiteToken', 'tx_solr[additionalFilters][x]' => 'type:tx_news_domain_model_news']);

        self::assertStringContainsString('SiteOnePublicDoc', $matching, 'Sanity check failed: the public document is not in the suggestions.');
        self::assertStringNotContainsString('SiteOnePublicDoc', $notMatching, 'The filter from the request was not applied to the suggestions.');
    }

    #[Test]
    public function additionalFilterFromRequestMustNotReactOnAccessRestrictedDocumentsInSuggest(): void
    {
        $restricted = $this->suggest(['tx_solr[queryString]' => 'sharedCrossSiteToken', 'tx_solr[additionalFilters][x]' => '{!join from=type to=type}title:siteonerestricted*']);
        $noMatch = $this->suggest(['tx_solr[queryString]' => 'sharedCrossSiteToken', 'tx_solr[additionalFilters][x]' => '{!join from=type to=type}title:nomatch*']);

        self::assertSame($noMatch, $restricted, 'The suggestions depend on whether an access restricted document matches.');
    }

    /**
     * @return list<string>
     */
    protected function titlesIn(string $response): array
    {
        return array_values(array_filter(self::TITLES, static fn(string $title): bool => str_contains($response, $title)));
    }

    protected function countDocumentsWithTitle(string $coreName, string $title): int
    {
        $response = file_get_contents(
            $this->getSolrCoreUrl($coreName) . '/select?rows=0&wt=json&q=' . rawurlencode('title:"' . $title . '"'),
        );
        return (int)(json_decode((string)$response, true)['response']['numFound'] ?? -1);
    }

    /**
     * @param array<string, string> $parameters
     */
    protected function search(array $parameters): string
    {
        $request = (new InternalRequest('http://testone.site/'))->withPageId(2022);
        foreach ($parameters as $name => $value) {
            $request = $request->withQueryParameter($name, $value);
        }
        return (string)$this->executeFrontendSubRequest($request)->getBody();
    }

    /**
     * @param array<string, string> $parameters
     */
    protected function suggest(array $parameters): string
    {
        $request = (new InternalRequest('http://testone.site/en/'))->withPageId(1)->withQueryParameter('type', '7384');
        foreach ($parameters as $name => $value) {
            $request = $request->withQueryParameter($name, $value);
        }
        return (string)$this->executeFrontendSubRequest($request)->getBody();
    }
}
