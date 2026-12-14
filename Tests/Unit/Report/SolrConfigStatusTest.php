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

namespace ApacheSolrForTypo3\Solr\Tests\Unit\Report;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Report\SolrConfigStatus;
use ApacheSolrForTypo3\Solr\System\Solr\Service\SolrAdminService;
use ApacheSolrForTypo3\Solr\System\Solr\SolrConnection;
use ApacheSolrForTypo3\Solr\Tests\Unit\SetUpUnitTestCase;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryInterface;

final class SolrConfigStatusTest extends SetUpUnitTestCase
{
    protected function createStatusForSolrconfigName(?string $solrconfigName): SolrConfigStatus
    {
        $adminServiceMock = $this->createMock(SolrAdminService::class);
        $adminServiceMock->method('ping')->willReturn(true);
        $adminServiceMock->method('getSolrconfigName')->willReturn($solrconfigName);

        $connectionMock = $this->createMock(SolrConnection::class);
        $connectionMock->method('getAdminService')->willReturn($adminServiceMock);

        $connectionManagerMock = $this->createMock(ConnectionManager::class);
        $connectionManagerMock->method('getAllConnections')->willReturn([$connectionMock]);
        GeneralUtility::setSingletonInstance(ConnectionManager::class, $connectionManagerMock);

        return new SolrConfigStatus($this->createMock(ViewFactoryInterface::class));
    }

    #[Test]
    public function unreadableSolrconfigIsReportedAsInfoInsteadOfUnsupportedConfig(): void
    {
        // Hosted Solr restricts /admin/file, so the config name can not be determined
        $results = $this->createStatusForSolrconfigName(null)->getStatus();

        self::assertCount(1, $results);
        self::assertSame(ContextualFeedbackSeverity::INFO, $results[0]->getSeverity());
        self::assertStringContainsString('read solrconfig.xml', $results[0]->getValue());
    }

    #[Test]
    public function recommendedSolrconfigIsReportedAsOk(): void
    {
        $results = $this->createStatusForSolrconfigName(SolrConfigStatus::RECOMMENDED_SOLRCONFIG_VERSION)->getStatus();

        self::assertCount(1, $results);
        self::assertSame(ContextualFeedbackSeverity::OK, $results[0]->getSeverity());
    }
}
