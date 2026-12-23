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

namespace ApacheSolrForTypo3\Solr\Tests\Integration\System\Records\SystemTemplate;

use ApacheSolrForTypo3\Solr\System\Records\SystemTemplate\SystemTemplateRepository;
use ApacheSolrForTypo3\Solr\Tests\Integration\IntegrationTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Traversable;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Integration test for the SystemTemplateRepository
 */
final class SystemTemplateRepositoryTest extends IntegrationTestBase
{
    #[Test]
    public function canFindOneClosestPageIdWithActiveTemplateByRootLine(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/sys_template.csv');

        $fakeRootLine = [
            ['uid' => 100],
            ['uid' => 33],
            ['uid' => 8657],
        ];

        /** @var SystemTemplateRepository $repository */
        $repository = GeneralUtility::makeInstance(SystemTemplateRepository::class);
        $closestPageIdWithActiveTemplate = $repository->findOneClosestPageIdWithActiveTemplateByRootLine($fakeRootLine);
        self::assertEquals(33, $closestPageIdWithActiveTemplate, 'Can not find closest page id with active template.');
    }

    public static function rootLinesWithTwoTemplatesDataProvider(): Traversable
    {
        // Templates on pages 33 and 9000. The database returns them in an order that does not depend
        // on the rootline, so for any fixed order one of both cases picks the wrong template (#4012).
        // The rootline starts with the current page, as RootlineUtility returns it.
        yield 'subpage 9000 below root 33' => [[['uid' => 100], ['uid' => 9000], ['uid' => 33]], 9000];
        yield 'subpage 33 below root 9000' => [[['uid' => 100], ['uid' => 33], ['uid' => 9000]], 33];
    }

    #[DataProvider('rootLinesWithTwoTemplatesDataProvider')]
    #[Test]
    public function findsTheTemplateClosestToThePage(array $rootLine, int $expectedPageId): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/sys_template_in_two_rootline_pages.csv');

        $repository = GeneralUtility::makeInstance(SystemTemplateRepository::class);
        self::assertSame($expectedPageId, $repository->findOneClosestPageIdWithActiveTemplateByRootLine($rootLine));
    }
}
