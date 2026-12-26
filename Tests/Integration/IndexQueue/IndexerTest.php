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

namespace ApacheSolrForTypo3\Solr\Tests\Integration\IndexQueue;

use ApacheSolrForTypo3\Solr\Exception\InvalidArgumentException;
use ApacheSolrForTypo3\Solr\IndexQueue\IndexingService;
use ApacheSolrForTypo3\Solr\IndexQueue\Item;
use ApacheSolrForTypo3\Solr\IndexQueue\Queue;
use ApacheSolrForTypo3\Solr\System\Solr\SolrConnection;
use ApacheSolrForTypo3\Solr\Tests\Integration\IntegrationTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Server\RequestHandlerInterface;
use Traversable;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Http\ServerRequestFactory;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Middleware\NormalizedParamsAttribute;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Testcase for the record indexer
 */
final class IndexerTest extends IntegrationTestBase
{
    protected bool $skipImportRootPagesAndTemplatesForConfiguredSites = true;

    protected array $testExtensionsToLoad = [
        'apache-solr-for-typo3/solr',
        '../vendor/apache-solr-for-typo3/solr/Tests/Integration/Fixtures/Extensions/fake_extension2',
    ];

    protected ?Queue $indexQueue = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->writeDefaultSolrTestSiteConfiguration();
        $this->indexQueue = GeneralUtility::makeInstance(Queue::class);

        /** @var BackendUserAuthentication $beUser */
        $beUser = GeneralUtility::makeInstance(BackendUserAuthentication::class);
        $GLOBALS['BE_USER'] = $beUser;
        $GLOBALS['LANG'] = GeneralUtility::makeInstance(LanguageServiceFactory::class)->create('default');

        $_SERVER['HTTP_HOST'] = 'test.local.typo3.org';
        $request = ServerRequestFactory::fromGlobals();
        $handlerMock = $this->createMock(RequestHandlerInterface::class);
        $normalizer = new NormalizedParamsAttribute();
        $normalizer->process($request, $handlerMock);
    }

    /**
     * This testcase should check if we can queue a custom record with MM relations.
     */
    #[Test]
    public function canIndexItemWithMMRelation(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_with_mm_relation.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 88);

        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');

        self::assertStringContainsString('"category_stringM":["the tag"]', $solrContent, 'Did not find MM related tag');
        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"title":"testnews"', $solrContent, 'Could not index document into solr');
    }

    public static function getTranslatedRecordDataProvider(): Traversable
    {
        yield 'with_l_parameter' => [
            'fixture' => 'can_index_custom_translated_record_with_l_param.csv',
            'queueItems' => [
                ['tx_fakeextension_domain_model_bar' => 7],
                ['tx_fakeextension_domain_model_bar' => 8],
            ],
            'assertions' => [
                'core_en' => [
                    '"numFound":2',
                    '"title":"original"',
                    '"title":"original2"',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=7',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=8',
                ],
                'core_de' => [
                    '"numFound":2',
                    '"title":"translation"',
                    '"title":"translation2"',
                    '"url":"http://testone.site/de/?tx_foo%5Buid%5D=7',
                    '"url":"http://testone.site/de/?tx_foo%5Buid%5D=8',
                ],
            ],
        ];
        yield 'without_l_parameter' => [
            'fixture' => 'can_index_custom_translated_record_without_l_param.csv',
            'queueItems' => [
                ['tx_fakeextension_domain_model_bar' => 7],
                ['tx_fakeextension_domain_model_bar' => 8],
            ],
            'assertions' => [
                'core_en' => [
                    '"numFound":2',
                    '"title":"original"',
                    '"title":"original2"',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=7',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=8',
                ],
                'core_de' => [
                    '"numFound":2',
                    '"title":"translation"',
                    '"title":"translation2"',
                    '"url":"http://testone.site/de/?tx_foo%5Buid%5D=7',
                    '"url":"http://testone.site/de/?tx_foo%5Buid%5D=8',
                ],
            ],
        ];
        yield 'without_l_parameter_and_content_fallback' => [
            'fixture' => 'can_index_custom_translated_record_without_l_param_and_content_fallback.csv',
            'queueItems' => [
                ['tx_fakeextension_domain_model_bar' => 7],
                ['tx_fakeextension_domain_model_bar' => 8],
            ],
            'assertions' => [
                'core_en' => [
                    '"numFound":2',
                    '"title":"original"',
                    '"title":"original2"',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=7',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=8',
                ],
                'core_de' => [
                    '"numFound":2',
                    '"title":"original"',
                    '"title":"original2"',
                    '"url":"http://testone.site/de/?tx_foo%5Buid%5D=7',
                    '"url":"http://testone.site/de/?tx_foo%5Buid%5D=8',
                ],
            ],
        ];
        yield 'visible_and_hidden_translation_in_content_fallback' => [
            'fixture' => 'can_index_visible_and_hidden_translated_record_in_content_fallback_mode.csv',
            'queueItems' => [
                ['tx_fakeextension_domain_model_bar' => 7],
                ['tx_fakeextension_domain_model_bar' => 8],
                ['tx_fakeextension_domain_model_bar' => 9],
            ],
            'assertions' => [
                'core_en' => [
                    '"numFound":3',
                    '"title":"original"',
                    '"title":"original2"',
                    '"title":"original3"',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=7',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=8',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=9',
                ],
                'core_de' => [
                    '"numFound":3',
                    '"title":"translated"',
                    '"title":"original2"', // in content-fallback mode, the hidden translation must be visible in FE in original language.
                    '"title":"original3"', // in content-fallback mode, the record without translation must be visible in FE in original language.
                    '"url":"http://testone.site/de/?tx_foo%5Buid%5D=7',
                    '"url":"http://testone.site/de/?tx_foo%5Buid%5D=8',
                    '"url":"http://testone.site/de/?tx_foo%5Buid%5D=9',
                ],
            ],
        ];
        yield 'visible_and_hidden_translation_in_strict' => [
            'fixture' => 'can_index_visible_and_hidden_translated_record_in_strict_mode.csv',
            'queueItems' => [
                ['tx_fakeextension_domain_model_bar' => 7],
                ['tx_fakeextension_domain_model_bar' => 8],
                ['tx_fakeextension_domain_model_bar' => 9],
            ],
            'assertions' => [
                'core_en' => [
                    '"numFound":3',
                    '"title":"original"',
                    '"title":"original2"',
                    '"title":"original3"',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=7',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=8',
                    '"url":"http://testone.site/en/?tx_foo%5Buid%5D=9',
                ],
                'core_da' => [
                    '"numFound":1',
                    '"title":"translated"',
                    '"url":"http://testone.site/da/?tx_foo%5Buid%5D=7',
                ],
            ],
        ];
    }

    /**
     * @throws InvalidArgumentException
     */
    #[DataProvider('getTranslatedRecordDataProvider')]
    #[Test]
    public function testCanIndexTranslatedCustomRecord(
        string $fixture,
        array $queueItems,
        array $assertions,
    ): void {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/' . $fixture);

        foreach ($queueItems as $queueItemDef) {
            $tableName = key($queueItemDef);
            $recordUid = current($queueItemDef);
            $result = $this->addToQueueAndIndexRecord($tableName, $recordUid);
            self::assertTrue($result, "Indexing of $tableName:$recordUid was not indicated to be successful");
        }

        foreach ($assertions as $coreName => $containsAssertions) {
            $this->waitToBeVisibleInSolr($coreName);
            $solrContent = file_get_contents($this->getSolrCoreUrl($coreName) . '/select?q=*:*');
            foreach ($containsAssertions as $assertion) {
                self::assertStringContainsString($assertion, $solrContent);
            }
        }
    }

    /**
     * This testcase should check if we can queue a custom record with ordered MM relations.
     */
    #[Test]
    public function canIndexItemWithMMRelationsInTheExpectedOrder(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_with_multiple_mm_relations.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 88);

        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the values from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContentJson = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');
        $solrContent = json_decode($solrContentJson, true);
        $solrContentResponse = $solrContent['response'];

        self::assertArrayHasKey('docs', $solrContentResponse, 'Did not find docs in solr response');

        $solrDocs = $solrContentResponse['docs'];

        self::assertCount(1, $solrDocs, 'Could not found index document into solr');
        self::assertIsArray($solrDocs[0]);
        self::assertEquals('testnews', (string)$solrDocs[0]['title'], 'Title of Solr document is not as expected.');
        self::assertArrayHasKey('category_stringM', $solrDocs[0], 'Did not find MM related tags.');
        self::assertCount(2, $solrDocs[0]['category_stringM'], 'Did not find all MM related tags.');
        self::assertSame(['the tag', 'another tag'], $solrDocs[0]['category_stringM']);
    }

    /**
     * This testcase should check if we can queue a custom record with MM relations.
     *
     * @todo: this test might not be working as it does not check for L parameters. Should be revised
     */
    #[Test]
    public function canIndexTranslatedItemWithMMRelation(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_translated_record_with_mm_relation.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 88);
        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr('core_de');
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_de') . '/select?q=*:*');

        self::assertStringContainsString('"category_stringM":["translated tag"]', $solrContent, 'Did not find MM related tag');
        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"title":"translation"', $solrContent, 'Could not index document into solr');
    }

    /**
     * This testcase should check if we can queue a custom record with multiple MM relations.
     */
    #[Test]
    public function canIndexMultipleMMRelatedItems(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_with_multiple_mm_relations.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 88);
        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');

        $decodedSolrContent = json_decode($solrContent);
        $tags = $decodedSolrContent->response->docs[0]->tags_stringM;

        self::assertSame(['the tag', 'another tag'], $tags, 'Did not find MM related tags');
        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"title":"testnews"', $solrContent, 'Could not index document into solr');
    }

    /**
     * This testcase should check if we can queue a custom record with MM relations and respect the additionalWhere clause.
     */
    #[Test]
    public function canIndexItemWithMMRelationAndAdditionalWhere(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_with_mm_relationAndAdditionalWhere.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 88);
        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');

        self::assertStringContainsString('"category_stringM":["another tag"]', $solrContent, 'Did not find MM related tag');
        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"title":"testnews"', $solrContent, 'Could not index document into solr');
    }

    /**
     * This testcase should check if we can queue a custom record with MM relations and respect the additionalWhere clause.
     */
    #[Test]
    public function canIndexItemWithMMRelationToATranslatedPage(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_translated_record_with_mm_relation_to_a_page.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 88);
        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $this->waitToBeVisibleInSolr('core_de');

        $solrContentEn = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');
        $solrContentDe = file_get_contents($this->getSolrCoreUrl('core_de') . '/select?q=*:*');

        self::assertStringContainsString('"relatedPageTitles_stringM":["Related page"]', $solrContentEn, 'Can not find related page title');
        self::assertStringContainsString('"relatedPageTitles_stringM":["Translated related page"]', $solrContentDe, 'Can not find translated related page title');
    }

    /**
     * This testcase is used to check if direct relations can be resolved with the RELATION configuration
     */
    #[Test]
    public function canIndexItemWithDirectRelation(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_with_direct_relation.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 111);
        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');

        self::assertStringContainsString('"category_stringM":["the category"]', $solrContent, 'Did not find direct related category');
        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"title":"testnews"', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"sysCategoryId_stringM":["1"]', $solrContent, 'Uid of related sys_category couldn\'t be resolved by using "foreignLabelField"');
        self::assertStringContainsString('"sysCategory_stringM":["sys_category"]', $solrContent, 'Label of related sys_category couldn\'t be resolved by using "foreignLabelField" and "enableRecursiveValueResolution"');
        self::assertStringContainsString('"sysCategoryDescription_stringM":["sys_category description"]', $solrContent, 'Description of related sys_category couldn\'t be resolved by using "foreignLabelField" and "enableRecursiveValueResolution"');
    }

    /**
     * Indexing triggered in the backend runs the record indexing in a frontend sub-request without
     * a backend user. Files used in the TypoScript of a field must not evaluate backend permissions.
     */
    #[Test]
    public function canIndexItemWithFilesWhenTriggeredFromABackendRequest(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_with_files_from_a_backend_request.csv');
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('http://test.local.typo3.org/typo3/module/system/scheduler'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 111);
        self::assertTrue($result, 'Indexing was not indicated to be successful');

        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');

        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"image_stringS":"1"', $solrContent, 'The file of the FILES content object was not indexed');
    }

    /**
     * This testcase is used to check if multiple direct relations can be resolved with the RELATION configuration
     */
    #[Test]
    public function canIndexItemWithMultipleDirectRelation(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_with_multiple_direct_relations.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 111);
        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');
        $decodedSolrContent = json_decode($solrContent);

        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"title":"testnews"', $solrContent, 'Could not index document into solr');

        // @extensionScannerIgnoreLine
        $category_stringM = $decodedSolrContent->response->docs[0]->category_stringM;
        self::assertSame(['the category', 'the second category'], $category_stringM, 'Unexpected category_stringM value');
        // @extensionScannerIgnoreLine
        $sysCategoryId_stringM = $decodedSolrContent->response->docs[0]->sysCategoryId_stringM;
        self::assertSame(['1', '2'], $sysCategoryId_stringM, 'Unexpected sysCategoryId_stringM value');
        // @extensionScannerIgnoreLine
        $sysCategory_stringM = $decodedSolrContent->response->docs[0]->sysCategory_stringM;
        self::assertSame(['sys_category', 'sys_category 2'], $sysCategory_stringM, 'Unexpected sysCategory_stringM value');
        // @extensionScannerIgnoreLine
        $sysCategoryDescription_stringM = $decodedSolrContent->response->docs[0]->sysCategoryDescription_stringM;
        self::assertSame(['sys_category description', 'second sys_category description'], $sysCategoryDescription_stringM, 'Unexpected sysCategoryDescription_stringM value');
    }

    /**
     * This testcase is used to check if direct relations can be resolved with the RELATION configuration
     * and could be limited with an additionalWhere clause at the same time
     */
    #[Test]
    public function canIndexItemWithDirectRelationAndAdditionalWhere(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_with_direct_relationAndAdditionalWhere.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 111);
        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');

        self::assertStringContainsString('"category_stringM":["another category"]', $solrContent, 'Did not find direct related category');
        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"title":"testnews"', $solrContent, 'Could not index document into solr');
    }

    #[Test]
    public function canUseConfigurationFromTemplateInRootLine(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_with_configuration_in_rootline.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 111);
        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');

        self::assertStringContainsString('"fieldFromRootLine_stringS":"TESTNEWS"', $solrContent, 'Did not find field configured in rootline');
        self::assertStringContainsString('"title":"testnews"', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
    }

    #[Test]
    public function canGetAdditionalDocumentsViaPsr14EventListener(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_add_documents_via_psr14_event_listener.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 88);

        self::assertTrue($result, 'Indexing was not indicated to be successful');

        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');

        self::assertStringContainsString(
            '"numFound":2',
            $solrContent,
            'Expected the indexed record and the document the event listener added',
        );
        self::assertStringContainsString(
            '"alternativeRecord_stringS":"additional-test-document"',
            $solrContent,
            'The document added by the PSR-14 listener did not reach Solr',
        );
    }

    #[Test]
    public function testCanIndexCustomRecordOutsideOfSiteRoot(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_outside_site_root.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 111);

        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');

        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"title":"external testnews"', $solrContent, 'Could not index document into solr');
    }

    #[Test]
    public function testCanIndexCustomRecordOutsideOfSiteRootWithTemplate(): void
    {
        self::markTestIncomplete(
            'The record renders in the context of its root page instead of its own, so the'
            . ' template of the page it is stored on does not apply. Waiting for'
            . ' https://github.com/TYPO3-Solr/ext-solr/issues/4607.',
        );

        // @phpstan-ignore deadCode.unreachable
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_custom_record_outside_site_root_with_template.csv');

        $result = $this->addToQueueAndIndexRecord('tx_fakeextension_domain_model_bar', 1);

        self::assertTrue($result, 'Indexing was not indicated to be successful');

        // do we have the record in the index with the value from the mm relation?
        $this->waitToBeVisibleInSolr();
        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');
        self::assertStringContainsString('"numFound":2', $solrContent, 'Could not index document into solr');

        $solrContent = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*&fq=site:integration_tree_one');
        self::assertStringContainsString('"numFound":1', $solrContent, 'Could not index document into solr');
        self::assertStringContainsString('"url":"http://testone.site/en/"', $solrContent, 'Item was indexed with false site UID');
    }

    protected function addToQueueAndIndexRecord(string $table, int $uid): bool
    {
        $result = false;
        // write an index queue item
        $this->indexQueue->updateItem($table, $uid);

        // run the indexer
        $items = $this->indexQueue->getItems($table, $uid);
        foreach ($items as $item) {
            $result = $this->indexQueuedItem($item);
        }

        return $result;
    }

    #[Test]
    public function getSolrConnectionsByItemReturnsNoDefaultConnectionIfRootPageIsHideDefaultLanguage(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_with_rootPage_set_to_hide_default_language.csv');
        $itemMetaData = [
            'uid' => 1,
            'root' => 1,
            'item_type' => 'pages',
            'item_uid' => 1,
            'indexing_configuration' => '',
            'has_indexing_properties' => false,
            'changed' => 1007007007,
        ];
        $item = new Item($itemMetaData);

        $result = $this->callInaccessibleMethod(
            $this->get(IndexingService::class),
            'getPageSolrConnections',
            $item,
        );

        self::assertInstanceOf(SolrConnection::class, $result[1], 'Expect SolrConnection object in connection array item with key 1.');
        self::assertCount(1, $result, 'Expect only one SOLR connection.');
        self::assertArrayNotHasKey(0, $result, 'Expect, that there is no solr connection returned for default language,');
    }

    #[Test]
    public function getSolrConnectionsByItemReturnsNoDefaultConnectionDefaultLanguageIsHiddenInSiteConfig(): void
    {
        $this->writeDefaultSolrTestSiteConfiguration();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_with_rootPage_set_to_hide_default_language.csv');
        $itemMetaData = [
            'uid' => 1,
            'root' => 1,
            'item_type' => 'pages',
            'item_uid' => 1,
            'indexing_configuration' => '',
            'has_indexing_properties' => false,
            'changed' => 1007007007,
        ];
        $item = new Item($itemMetaData);

        $result = $this->callInaccessibleMethod(
            $this->get(IndexingService::class),
            'getPageSolrConnections',
            $item,
        );

        self::assertEmpty($result[0], 'Connection for default language was expected to be empty');
        self::assertInstanceOf(SolrConnection::class, $result[1], 'Expect SolrConnection object in connection array item with key 1.');
        self::assertCount(1, $result, 'Expect only one SOLR connection.');
        self::assertArrayNotHasKey(0, $result, 'Expect, that there is no solr connection returned for default language,');
    }

    #[Test]
    public function getSolrConnectionsByItemReturnsProperItemInNestedSite(): void
    {
        self::markTestIncomplete(
            'Asserts that an outer site indexes a nested site\'s page, which the Index Queue'
            . ' initialization no longer does. The case forces its items with updateItem(), so it'
            . ' takes the record monitor path, where getResponsibleRootPageIds() still hands out'
            . ' several roots for one page. What the assertion should be is part of'
            . ' https://github.com/TYPO3-Solr/ext-solr/issues/4675.',
        );

        // @phpstan-ignore deadCode.unreachable
        $this->writeDefaultSolrTestSiteConfiguration();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_index_with_multiple_sites.csv');
        $result = $this->addToQueueAndIndexRecord('pages', 1);
        self::assertTrue($result, 'Indexing was not indicated to be successful');
        $result = $this->addToQueueAndIndexRecord('pages', 111);
        self::assertTrue($result, 'Indexing was not indicated to be successful');
        $result = $this->addToQueueAndIndexRecord('pages', 120);
        self::assertTrue($result, 'Indexing was not indicated to be successful');
        $this->waitToBeVisibleInSolr();
        $solrContentJson = file_get_contents($this->getSolrCoreUrl('core_en') . '/select?q=*:*');
        $solrContent = json_decode($solrContentJson, true);
        $solrContentResponse = $solrContent['response'];
        self::assertArrayHasKey('docs', $solrContentResponse, 'Did not find docs in solr response');

        $solrDocs = $solrContentResponse['docs'];
        self::assertCount(3, $solrDocs, 'Could not found index document into solr');

        $sites = array_column($solrDocs, 'site');
        self::assertEquals('integration_tree_one', $sites[0]);
        self::assertEquals('integration_tree_two', $sites[1]);
        self::assertEquals('integration_tree_two', $sites[2]);
    }
}
