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
    public function isPluginInstalledReturnsTrueForConfiguredQueryParser(): void
    {
        $coreConfiguration = json_encode(['config' => ['queryParser' => [
            'typo3access' => ['class' => AccessFilterPluginInstalledStatus::PLUGIN_CLASS_NAME],
        ]]]);

        self::assertTrue($this->isPluginInstalledFor(new ResponseAdapter($coreConfiguration)));
    }

    #[Test]
    public function isPluginInstalledReturnsFalseForOtherQueryParserClass(): void
    {
        $coreConfiguration = json_encode(['config' => ['queryParser' => [
            'typo3access' => ['class' => 'org.example.OtherQParserPlugin'],
        ]]]);

        self::assertFalse($this->isPluginInstalledFor(new ResponseAdapter($coreConfiguration)));
    }

    #[Test]
    public function isPluginInstalledReturnsFalseWithoutCoreConfiguration(): void
    {
        self::assertFalse($this->isPluginInstalledFor(new ResponseAdapter(null)));
        self::assertFalse($this->isPluginInstalledFor(null));
    }

    protected function isPluginInstalledFor(?ResponseAdapter $coreConfiguration): bool
    {
        $adminService = $this->createMock(SolrAdminService::class);
        $adminService->method('getCoreConfiguration')->willReturn($coreConfiguration);

        return (new AccessFilterPluginInstalledStatus())->isPluginInstalled($adminService);
    }
}
