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

namespace ApacheSolrForTypo3\Solr\Tests\Unit\Report;

use ApacheSolrForTypo3\Solr\Report\AccessFilterPluginInstalledStatus;
use ApacheSolrForTypo3\Solr\System\Solr\ResponseAdapter;
use ApacheSolrForTypo3\Solr\System\Solr\Service\SolrAdminService;
use ApacheSolrForTypo3\Solr\Tests\Unit\SetUpUnitTestCase;
use PHPUnit\Framework\Attributes\Test;

class AccessFilterPluginInstalledStatusTest extends SetUpUnitTestCase
{
    #[Test]
    public function getInstalledPluginVersionReturnsVersionFromPluginDescription(): void
    {
        $pluginsInformation = json_encode(['plugins' => ['OTHER' => [
            AccessFilterPluginInstalledStatus::PLUGIN_CLASS_NAME => [
                'description' => 'A filter plugin to support TYPO3 access restrictions (Version: 6.0.0-SNAPSHOT)',
            ],
        ]]]);

        self::assertSame('6.0.0', $this->getInstalledPluginVersionFor($pluginsInformation));
    }

    #[Test]
    public function getInstalledPluginVersionReturnsEmptyStringWithoutPluginsInformation(): void
    {
        self::assertSame('', $this->getInstalledPluginVersionFor(null));
    }

    protected function getInstalledPluginVersionFor(?string $pluginsInformation): string
    {
        $adminService = $this->createMock(SolrAdminService::class);
        $adminService->method('getPluginsInformation')->willReturn(new ResponseAdapter($pluginsInformation));

        return (new AccessFilterPluginInstalledStatus())->getInstalledPluginVersion($adminService);
    }
}
