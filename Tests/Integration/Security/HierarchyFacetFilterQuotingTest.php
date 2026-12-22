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
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

/**
 * Regression guard: the value of a hierarchy facet filter must stay inside its quoted phrase
 * and must not add further clauses to the Solr filter query.
 */
#[Group('frontend')]
#[Group('security')]
class HierarchyFacetFilterQuotingTest extends IntegrationTestBase
{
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
            plugin.tx_solr.search {
              faceting = 1
              faceting.facets.pageHierarchy {
                field = rootline
                label = Rootline
                type = hierarchy
              }
            }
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
        $this->importCSVDataSet(__DIR__ . '/Fixtures/hierarchy_facet_filter.csv');
        $this->indexPages([21, 22, 23, 24]);
        $this->assertSolrContainsDocumentCount(4);
    }

    protected function tearDown(): void
    {
        $this->cleanUpAllCoresOnSolrServerAndAssertEmpty();
        parent::tearDown();
    }

    #[Test]
    public function hierarchyFilterOnExistingPathReturnsOnlyDocumentsOfThatPath(): void
    {
        $response = $this->executeSearchWithHierarchyFilter('/1/21/');

        self::assertStringContainsString('markeralpha271455', $response, 'Sanity check failed: filter on /1/21/ did not return the alpha document.');
        self::assertStringNotContainsString('markerbeta271455', $response, 'Sanity check failed: filter on /1/21/ returned the beta document.');
    }

    #[Test]
    public function hierarchyFilterOnUnknownPathReturnsNoDocuments(): void
    {
        $response = $this->executeSearchWithHierarchyFilter('/x/');

        $this->assertResponseContainsNoDocuments($response, 'Sanity check failed: filter on unknown path returned ');
    }

    #[Test]
    public function doubleQuoteInHierarchyFilterValueMustNotAddClausesToFilterQuery(): void
    {
        $response = $this->executeSearchWithHierarchyFilter('/x" OR title:markerb* OR rootline:"/');

        $this->assertResponseContainsNoDocuments(
            $response,
            'Hierarchy filter value left its quoted phrase, the additional clause matched ',
        );
    }

    /**
     * The inner query of a nested query is not restricted by the access and siteHash filters,
     * so its outcome would tell whether a restricted document matches.
     */
    #[Test]
    public function nestedQueryInHierarchyFilterValueMustNotReactOnAccessRestrictedDocuments(): void
    {
        $response = $this->executeSearchWithHierarchyFilter(
            '/x" OR _query_:"{!join from=type to=type}title:markerres*" OR rootline:"/',
        );

        $this->assertResponseContainsNoDocuments(
            $response,
            'Nested query in hierarchy filter value reacted on an access restricted document and returned ',
        );
    }

    #[Test]
    public function backslashBeforeDoubleQuoteInHierarchyFilterValueMustNotOpenNestedQuery(): void
    {
        $response = $this->executeSearchWithHierarchyFilter(
            '/x\" OR _query_:"{!join from=type to=type}title:markerres*" OR rootline:\"/',
        );

        $this->assertResponseContainsNoDocuments(
            $response,
            'Backslash before a double quote ended the quoted phrase, the nested query reacted on an access restricted document and returned ',
        );
    }

    /**
     * Both sites share core_en; the siteHash filter must not be bypassed through a nested query.
     */
    #[Test]
    public function nestedQueryInHierarchyFilterValueMustNotReactOnDocumentsOfOtherSites(): void
    {
        $this->addTypoScriptToTemplateRecord(111, 'config.index_enable = 1');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/CVE-2026-56094_additionalfilters_sitehash.csv');
        $this->indexPages([112]);
        self::assertSame(
            1,
            $this->countDocumentsWithTitle('core_en', 'SiteTwoPublicDoc'),
            'Precondition failed: page 112 of the second site is not in core_en.',
        );

        $response = $this->executeSearchWithHierarchyFilter(
            '/x" OR _query_:"{!join from=type to=type}title:sitetwopublic*" OR rootline:"/',
        );

        $this->assertResponseContainsNoDocuments(
            $response,
            'Nested query in hierarchy filter value reacted on a document of another site and returned ',
        );
    }

    /**
     * Only the German translation of page 23 carries this title, so it exists in core_de alone.
     */
    #[Test]
    public function nestedQueryInHierarchyFilterValueMustNotReactOnDocumentsOfOtherCores(): void
    {
        // indexPages() indexes the default language only, so the German translation is indexed explicitly.
        $item = $this->addPageToIndexQueue(23, GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId(23));
        $this->executePageIndexer(
            GeneralUtility::makeInstance(PageUriBuilder::class)->getPageIndexingUriFromPageItemAndLanguageId($item, 1),
            $item,
        );
        $this->waitToBeVisibleInSolr('core_de');
        self::assertSame(
            1,
            $this->countDocumentsWithTitle('core_de', 'markerforeigncore271455'),
            'Precondition failed: the German translation of page 23 is not in core_de.',
        );
        self::assertSame(
            0,
            $this->countDocumentsWithTitle('core_en', 'markerforeigncore271455'),
            'Precondition failed: the title of the German translation is also in core_en.',
        );

        $response = $this->executeSearchWithHierarchyFilter(
            '/x" OR _query_:"{!join fromIndex=' . $this->resolveCoreName('core_de') . ' from=type to=type}title:markerforeign*" OR rootline:"/',
        );

        $this->assertResponseContainsNoDocuments(
            $response,
            'Nested query in hierarchy filter value reacted on a document of another core and returned ',
        );
    }

    #[Test]
    public function unknownFieldInHierarchyFilterValueMustNotBeDistinguishableFromExistingField(): void
    {
        $existingField = $this->executeFrontendSubRequestWithHierarchyFilter('/x" OR title:nomatch271455 OR rootline:"/');
        $unknownField = $this->executeFrontendSubRequestWithHierarchyFilter('/x" OR nofield271455:nomatch OR rootline:"/');

        self::assertSame($existingField->getStatusCode(), $unknownField->getStatusCode());
        // The response repeats the filter value in the facet links and in the list of used facets.
        self::assertSame(
            str_replace(['title%3Anomatch271455', 'title:nomatch271455'], '', (string)$existingField->getBody()),
            str_replace(['nofield271455%3Anomatch', 'nofield271455:nomatch'], '', (string)$unknownField->getBody()),
            'The response reveals whether a field exists in the Solr schema.',
        );
    }

    protected function assertResponseContainsNoDocuments(string $response, string $message): void
    {
        foreach (['markeralpha271455', 'markerbeta271455', 'markergamma271455', 'markerrestricted271455'] as $marker) {
            self::assertStringNotContainsString($marker, $response, $message . $marker);
        }
    }

    protected function countDocumentsWithTitle(string $coreName, string $title): int
    {
        $response = file_get_contents(
            $this->getSolrCoreUrl($coreName) . '/select?rows=0&wt=json&q=' . rawurlencode('title:"' . $title . '"'),
        );
        return (int)(json_decode((string)$response, true)['response']['numFound'] ?? -1);
    }

    protected function executeSearchWithHierarchyFilter(string $hierarchyFilterValue): string
    {
        return (string)$this->executeFrontendSubRequestWithHierarchyFilter($hierarchyFilterValue)->getBody();
    }

    protected function executeFrontendSubRequestWithHierarchyFilter(string $hierarchyFilterValue): ResponseInterface
    {
        return $this->executeFrontendSubRequest(
            (new InternalRequest('http://testone.site/'))
                ->withPageId(2022)
                ->withQueryParameter('tx_solr[q]', '*')
                ->withQueryParameter('tx_solr[filter][0]', 'pageHierarchy:' . $hierarchyFilterValue),
        );
    }
}
