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
use ApacheSolrForTypo3\Solr\Domain\Site\SiteRepository;
use ApacheSolrForTypo3\Solr\Report\AccessFilterPluginInstalledStatus;
use ApacheSolrForTypo3\Solr\Report\SolrStatus;
use ApacheSolrForTypo3\Solr\System\Solr\Service\SolrAdminService;
use ApacheSolrForTypo3\Solr\Tests\Unit\SetUpUnitTestCase;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use ReflectionProperty;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\View\ViewFactoryInterface;

final class SolrStatusTest extends SetUpUnitTestCase
{
    protected function createStatus(): SolrStatus
    {
        return new SolrStatus(
            $this->createMock(ViewFactoryInterface::class),
            $this->createMock(SiteRepository::class),
            $this->createMock(ConnectionManager::class),
            $this->createMock(AccessFilterPluginInstalledStatus::class),
        );
    }

    protected function checkSolrConfigName(SolrStatus $status, SolrAdminService $solrAdminService): string
    {
        return (new ReflectionMethod($status, 'checkSolrConfigName'))->invoke($status, $solrAdminService);
    }

    #[Test]
    public function unreadableSolrconfigIsNoErrorForTheConnectionStatus(): void
    {
        $adminServiceMock = $this->createMock(SolrAdminService::class);
        $adminServiceMock->method('getSolrconfigName')->willReturn(null);
        $status = $this->createStatus();

        $message = $this->checkSolrConfigName($status, $adminServiceMock);

        self::assertStringContainsString('not readable', $message);
        self::assertSame(ContextualFeedbackSeverity::OK, (new ReflectionProperty($status, 'responseStatus'))->getValue($status));
    }

    #[Test]
    public function solrconfigNameIsReportedAsIs(): void
    {
        $adminServiceMock = $this->createMock(SolrAdminService::class);
        $adminServiceMock->method('getSolrconfigName')->willReturn('tx_solr-14-0-0--20260717');

        self::assertSame('tx_solr-14-0-0--20260717', $this->checkSolrConfigName($this->createStatus(), $adminServiceMock));
    }
}
