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

namespace ApacheSolrForTypo3\Solr\Tests\Integration\Report;

use ApacheSolrForTypo3\Solr\Report\TextToVectorModelStoreStatus;
use ApacheSolrForTypo3\Solr\Tests\Integration\IntegrationTestBase;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class TextToVectorModelStoreStatusTest extends IntegrationTestBase
{
    #[Test]
    public function reportsUnsupportedEndpointsForUnreachableSolrServer(): void
    {
        $this->writeDefaultSolrTestSiteConfigurationForHostAndPort(null, 'invalid', 4711);

        $status = GeneralUtility::makeInstance(TextToVectorModelStoreStatus::class);
        $results = $status->getStatus();

        self::assertCount(1, $results, 'Without a reachable Solr server there are no models to report');
        self::assertSame(ContextualFeedbackSeverity::WARNING, $results[0]->getSeverity());
    }
}
