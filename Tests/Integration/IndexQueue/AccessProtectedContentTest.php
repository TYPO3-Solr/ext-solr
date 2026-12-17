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

namespace ApacheSolrForTypo3\Solr\Tests\Integration\IndexQueue;

use ApacheSolrForTypo3\Solr\Domain\Index\IndexService;
use ApacheSolrForTypo3\Solr\Domain\Site\SiteRepository;
use ApacheSolrForTypo3\Solr\IndexQueue\IndexingService;
use ApacheSolrForTypo3\Solr\IndexQueue\Queue;
use ApacheSolrForTypo3\Solr\Tests\Integration\Fixtures\IndexingServiceForTesting;
use ApacheSolrForTypo3\Solr\Tests\Integration\IntegrationTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Traversable;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Integration tests for indexing access-protected pages and content elements.
 *
 * Verifies that the unified sub-request pipeline (IndexingService + SolrIndexingMiddleware)
 * correctly handles fe_group restrictions via UserGroupDetector and FrontendGroupsModifier.
 */
final class AccessProtectedContentTest extends IntegrationTestBase
{
    protected ?Queue $indexQueue = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->writeDefaultSolrTestSiteConfiguration();
        $this->indexQueue = GeneralUtility::makeInstance(Queue::class);

        $this->addSimpleFrontendRenderingToTypoScriptRendering(
            1,
            /* @lang TYPO3_TypoScript */
            '
            page.10.renderObj.5 = TEXT
            page.10.renderObj.5.field = header
            page.10.stdWrap.dataWrap = <!--TYPO3SEARCH_begin-->|<!--TYPO3SEARCH_end-->
            ',
        );

        /** @var \Symfony\Component\DependencyInjection\Container $container */
        $container = GeneralUtility::getContainer();
        $container->set(
            IndexingService::class,
            IndexingServiceForTesting::fromProductionService($container->get(IndexingService::class)),
        );
    }

    #[DataProvider('canIndexPageWithAccessProtectedContentIntoSolrDataProvider')]
    #[Test]
    public function canIndexPageWithAccessProtectedContentIntoSolr(
        string $fixture,
        int $expectedNumFound,
        array $expectedAccessFieldValues,
        array $expectedContents,
        int $expectedNumFoundAnonymousUser,
        string $userGroupToCheckAccessFilter,
        int $expectedNumFoundLoggedInUser,
        string $core = 'core_en',
    ): void {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/' . $fixture . '.csv');

        // Ensure the errors field is an empty string (CSV imports numeric 0, but the
        // queue repository filters with errors = '' which is a text column)
        $connection = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Database\ConnectionPool::class)
            ->getConnectionForTable('tx_solr_indexqueue_item');
        $connection->executeStatement("UPDATE tx_solr_indexqueue_item SET errors = ''");

        $siteRepository = GeneralUtility::makeInstance(SiteRepository::class);
        $site = $siteRepository->getFirstAvailableSite();
        $indexService = GeneralUtility::makeInstance(IndexService::class, $site);
        $indexService->indexItems(10);

        $this->waitToBeVisibleInSolr($core);

        $solrContent = json_decode(
            file_get_contents($this->getSolrCoreUrl($core) . '/select?q=*:*&sort=access%20asc'),
            true,
        );

        self::assertEquals($expectedNumFound, $solrContent['response']['numFound'] ?? 0, 'Unexpected count of documents in Solr index.');
        foreach ($expectedAccessFieldValues as $index => $expectedAccessFieldValue) {
            self::assertEquals(
                $expectedAccessFieldValue,
                $solrContent['response']['docs'][$index]['access'][0] ?? '',
                'Wrong access settings document ' . ($index + 1),
            );
        }
        foreach ($expectedContents as $index => $expectedContent) {
            self::assertEquals(
                $expectedContent,
                $solrContent['response']['docs'][$index]['content'] ?? '',
                'Wrong content in document ' . ($index + 1),
            );
        }

        $solrContent = json_decode(
            file_get_contents($this->getSolrCoreUrl($core) . '/select?q=*:*&fl=uid&sort=access%20asc&fq={!typo3access}0'),
            true,
        );
        self::assertEquals($expectedNumFoundAnonymousUser, $solrContent['response']['numFound'], 'Protected contents not filtered correctly');

        $solrContent = json_decode(
            file_get_contents($this->getSolrCoreUrl($core) . '/select?q=*:*&fl=uid&sort=access%20asc&fq={!typo3access}' . $userGroupToCheckAccessFilter),
            true,
        );
        self::assertEquals($expectedNumFoundLoggedInUser, $solrContent['response']['numFound'], 'Protected contents not returned correctly');
    }

    public static function canIndexPageWithAccessProtectedContentIntoSolrDataProvider(): Traversable
    {
        yield 'protected page' => [
            'fixture' => 'can_index_access_protected_page',
            'expectedNumFound' => 1,
            'expectedAccessFieldValues' => [
                // public content on a restricted page keeps the c:0 content variant; the page
                // access element ("2:1") alone restricts the document (consistent with the
                // "page protected by extend to subpages" case below, which is c:0, too).
                '2:1/c:0',
            ],
            'expectedContents' => [
                'public content of protected page',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            'userGroupToCheckAccessFilter' => '0,1',
            'expectedNumFoundLoggedInUser' => 1,
        ];

        // A page restricted to several groups ("1,2") whose content is public must be findable
        // by *each* of its groups. Before the fix the page's fe_group was cast with (int), so
        // only "c:1" was written and group-2-only users lost the page. Now c:0 is kept and the
        // page access element ("2:1,2", OR semantics) grants both groups.
        yield 'page restricted to multiple groups, first group finds it' => [
            'fixture' => 'can_index_multi_group_access_protected_page',
            'expectedNumFound' => 1,
            'expectedAccessFieldValues' => [
                '2:1,2/c:0',
            ],
            'expectedContents' => [
                'public content of protected page',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            'userGroupToCheckAccessFilter' => '0,1',
            'expectedNumFoundLoggedInUser' => 1,
        ];

        yield 'page restricted to multiple groups, second group finds it' => [
            'fixture' => 'can_index_multi_group_access_protected_page',
            'expectedNumFound' => 1,
            'expectedAccessFieldValues' => [
                '2:1,2/c:0',
            ],
            'expectedContents' => [
                'public content of protected page',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            // the second (previously dropped) group must find the page, too
            'userGroupToCheckAccessFilter' => '0,2',
            'expectedNumFoundLoggedInUser' => 1,
        ];

        // A page restricted to several groups ("1,2") whose content is public EXCEPT for one
        // element restricted to a subset (group 2) must be findable by every page group through
        // a public (c:0) variant, while the restricted element stays on its own c:2 variant.
        // The c:0 variant must not leak the restricted element. Two documents are produced with
        // distinct ids (the content access group is part of the id), so this does not reintroduce
        // the leak #4641 guarded against.
        yield 'mixed page: page group without own restricted content finds public variant only' => [
            'fixture' => 'can_index_multi_group_access_protected_page_with_protected_content',
            'expectedNumFound' => 2,
            'expectedAccessFieldValues' => [
                '2:1,2/c:0',
                '2:1,2/c:2',
            ],
            'expectedContents' => [
                'public content of protected page',
                'public content of protected pageprotected content of protected page',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            // group 1 has no own restricted content -> matches only the public (c:0) variant,
            // not the group-2 content (c:2)
            'userGroupToCheckAccessFilter' => '0,1',
            'expectedNumFoundLoggedInUser' => 1,
        ];

        yield 'mixed page: restricted group finds public and restricted variant' => [
            'fixture' => 'can_index_multi_group_access_protected_page_with_protected_content',
            'expectedNumFound' => 2,
            'expectedAccessFieldValues' => [
                '2:1,2/c:0',
                '2:1,2/c:2',
            ],
            'expectedContents' => [
                'public content of protected page',
                'public content of protected pageprotected content of protected page',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            // group 2 additionally matches its c:2 variant -> finds both documents
            'userGroupToCheckAccessFilter' => '0,2',
            'expectedNumFoundLoggedInUser' => 2,
        ];

        yield 'page for any login(-2)' => [
            'fixture' => 'can_index_access_protected_page_show_at_any_login',
            'expectedNumFound' => 1,
            'expectedAccessFieldValues' => [
                '2:-2/c:0',
            ],
            'expectedContents' => [
                'access restricted content for any login',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            'userGroupToCheckAccessFilter' => '-2,0,33',
            'expectedNumFoundLoggedInUser' => 1,
        ];

        yield 'protected page with protected content' => [
            'fixture' => 'can_index_access_protected_page_with_protected_contents',
            'expectedNumFound' => 2,
            'expectedAccessFieldValues' => [
                // public content keeps the c:0 variant (consistent with the plain "protected
                // page" and "extend to subpages" cases); the page access element ("2:1") alone
                // gates it. The group-2 element gets its own c:2 variant.
                '2:1/c:0',
                '2:1/c:2',
            ],
            'expectedContents' => [
                'public content of protected page',
                'public content of protected pageprotected content of protected page',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            'userGroupToCheckAccessFilter' => '0,1,2',
            'expectedNumFoundLoggedInUser' => 2,
        ];

        yield 'translation of protected page with protected content' => [
            'fixture' => 'can_index_access_protected_page_with_protected_contents',
            'expectedNumFound' => 2,
            'expectedAccessFieldValues' => [
                '2:1/c:0',
                '2:1/c:2',
            ],
            'expectedContents' => [
                'public content of protected page de',
                'public content of protected page deprotected content of protected page de',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            'userGroupToCheckAccessFilter' => '0,1,2',
            'expectedNumFoundLoggedInUser' => 2,
            'core' => 'core_de',
        ];

        yield 'public page with protected content and global content' => [
            'fixture' => 'can_index_page_with_protected_content',
            'expectedNumFound' => 2,
            'expectedAccessFieldValues' => [
                'c:0',
                'c:1',
            ],
            'expectedContents' => [
                'public ce',
                'protected cepublic ce',
            ],
            'expectedNumFoundAnonymousUser' => 1,
            'userGroupToCheckAccessFilter' => '0,1',
            'expectedNumFoundLoggedInUser' => 2,
        ];

        yield 'public page with protected and hide at login content' => [
            'fixture' => 'can_index_page_with_protected_and_hideatlogin_content',
            'expectedNumFound' => 2,
            'expectedAccessFieldValues' => [
                'c:0',
                'c:1',
            ],
            'expectedContents' => [
                'hide at login content',
                'protected ce',
            ],
            'expectedNumFoundAnonymousUser' => 1,
            'userGroupToCheckAccessFilter' => '0,1',
            'expectedNumFoundLoggedInUser' => 2,
        ];

        yield 'protected page: c:0 must not contain same-group protected content (isolation bug)' => [
            'fixture' => 'can_index_protected_page_with_public_and_same_group_protected_content',
            'expectedNumFound' => 1,
            'expectedAccessFieldValues' => [
                '2:1/c:1',
            ],
            'expectedContents' => [
                // c:1: only the group-1 CE (hide-at-login CE is hidden for logged-in users)
                'protected ce protected bodytext',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            'userGroupToCheckAccessFilter' => '0,1',
            'expectedNumFoundLoggedInUser' => 1,
        ];

        yield 'page protected by extend to subpages' => [
            'fixture' => 'can_index_sub_page_of_protected_page_with_extend_to_subpage',
            'expectedNumFound' => 1,
            'expectedAccessFieldValues' => [
                '2:1/c:0',
            ],
            'expectedContents' => [
                'public content of protected page',
            ],
            'expectedNumFoundAnonymousUser' => 0,
            'userGroupToCheckAccessFilter' => '0,1',
            'expectedNumFoundLoggedInUser' => 1,
        ];
    }

    /**
     * Checks behaviour, not access strings: each user group set must find exactly the markers
     * TYPO3 would show it, and the queue item must not fail on any variant.
     *
     * @param array<int|string, array{visible: list<string>, hidden: list<string>}> $markersByUserGroups keyed by the groups passed to {!typo3access}
     */
    #[DataProvider('everyAccessVariantOfProtectedPageIsIndexedDataProvider')]
    #[Test]
    public function everyAccessVariantOfProtectedPageIsIndexed(string $fixture, array $markersByUserGroups): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/' . $fixture . '.csv');
        $connection = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Database\ConnectionPool::class)
            ->getConnectionForTable('tx_solr_indexqueue_item');
        $connection->executeStatement("UPDATE tx_solr_indexqueue_item SET errors = ''");

        $site = GeneralUtility::makeInstance(SiteRepository::class)->getFirstAvailableSite();
        $indexed = GeneralUtility::makeInstance(IndexService::class, $site)->indexItems(10);
        $this->waitToBeVisibleInSolr();

        $queueErrors = (string)$connection->select(['errors'], 'tx_solr_indexqueue_item', ['uid' => 4711])->fetchOne();
        $allDocuments = json_decode(
            file_get_contents($this->getSolrCoreUrl() . '/select?q=*:*&fl=id,access,content&sort=access%20asc'),
            true,
        )['response']['docs'] ?? [];
        $diagnostics = 'indexItems(): ' . var_export($indexed, true)
            . "\nqueue errors: " . $queueErrors
            . "\ndocuments: " . json_encode($allDocuments, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $problems = [];
        if ($queueErrors !== '') {
            $problems[] = 'queue item failed';
        }
        foreach ($markersByUserGroups as $userGroups => $markers) {
            $found = json_decode(
                file_get_contents($this->getSolrCoreUrl() . '/select?q=*:*&fl=content&fq={!typo3access}' . $userGroups),
                true,
            )['response']['docs'] ?? [];
            $foundContent = implode(' | ', array_map(static fn(array $doc): string => (string)($doc['content'] ?? ''), $found));
            foreach ($markers['visible'] as $marker) {
                if (!str_contains($foundContent, $marker)) {
                    $problems[] = sprintf('groups %s: "%s" not found', $userGroups, $marker);
                }
            }
            foreach ($markers['hidden'] as $marker) {
                if (str_contains($foundContent, $marker)) {
                    $problems[] = sprintf('groups %s: "%s" found, must be hidden', $userGroups, $marker);
                }
            }
        }

        self::assertSame([], $problems, $diagnostics);
    }

    public static function everyAccessVariantOfProtectedPageIsIndexedDataProvider(): Traversable
    {
        // Matrix B6: the content group 1 equals the page group, group 3 is no page group.
        $public = 'public content of protected page';
        $groupOne = 'group one content';
        $groupThree = 'group three content';
        yield 'B6: page "1", content for group 1 and group 3' => [
            'fixture' => 'can_index_protected_page_with_page_group_and_other_group_content',
            'markersByUserGroups' => [
                '0' => ['visible' => [], 'hidden' => [$public, $groupOne, $groupThree]],
                '0,3' => ['visible' => [], 'hidden' => [$public, $groupOne, $groupThree]],
                '0,1' => ['visible' => [$public, $groupOne], 'hidden' => [$groupThree]],
                '0,1,3' => ['visible' => [$public, $groupOne, $groupThree], 'hidden' => []],
            ],
        ];

        // Matrix C4: the parent requires group 1 via extendToSubpages, the sub page itself group 2.
        $publicSub = 'public content of sub page';
        $groupOneSub = 'group one content of sub page';
        yield 'C4: parent "1" + extendToSubpages, sub page "2", content for group 1' => [
            'fixture' => 'can_index_protected_sub_page_of_extend_to_subpage_page_with_parent_group_content',
            'markersByUserGroups' => [
                '0' => ['visible' => [], 'hidden' => [$publicSub, $groupOneSub]],
                '0,1' => ['visible' => [], 'hidden' => [$publicSub, $groupOneSub]],
                '0,2' => ['visible' => [], 'hidden' => [$publicSub, $groupOneSub]],
                '0,1,2' => ['visible' => [$publicSub, $groupOneSub], 'hidden' => []],
            ],
        ];
    }
}
