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

namespace ApacheSolrForTypo3\Solr\Tests\Unit\Domain\Search\ResultSet\Facets;

use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Facets\DefaultFacetQueryBuilder;
use ApacheSolrForTypo3\Solr\System\Configuration\TypoScriptConfiguration;
use ApacheSolrForTypo3\Solr\Tests\Unit\SetUpUnitTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class DefaultFacetQueryBuilderTest
 */
final class DefaultFacetQueryBuilderTest extends SetUpUnitTestCase
{
    /**
     * Whe nothing is set, no exclude tags should be set.
     *
     * faceting {
     *    facets {
     *       type {
     *          field = type
     *       }
     *       color {
     *          field = color
     *       }
     *    }
     * }
     */
    #[Test]
    public function testWhenKeepAllOptionsOnSelectionIsNotConfiguredNoExcludeTagIsAdded(): void
    {
        $fakeConfigurationArray = [];
        $fakeConfigurationArray['plugin.']['tx_solr.']['search.']['faceting'] = 1;
        $fakeConfigurationArray['plugin.']['tx_solr.']['search.']['faceting.']['facets.'] = [
            'type.' => [
                'field' => 'type',
            ],
            'color.' => [
                'field' => 'color',
            ],
        ];
        $fakeConfiguration = new TypoScriptConfiguration($fakeConfigurationArray);

        $defaultQueryBuilder = new DefaultFacetQueryBuilder();
        $result = $defaultQueryBuilder->build('color', $fakeConfiguration);

        self::assertStringNotContainsString('{!ex', $result['facet.field'][0]);
    }

    #[Test]
    public function allowedValuesLiftTheFacetLimitOfTheField(): void
    {
        $fakeConfigurationArray = [];
        $fakeConfigurationArray['plugin.']['tx_solr.']['search.']['faceting'] = 1;
        $fakeConfigurationArray['plugin.']['tx_solr.']['search.']['faceting.']['facets.'] = [
            'pageHierarchy.' => [
                'field' => 'rootline',
                'type' => 'hierarchy',
                'allowedValues' => '0-1/, 1-1/2/',
            ],
            'color.' => [
                'field' => 'color',
            ],
        ];
        $fakeConfiguration = new TypoScriptConfiguration($fakeConfigurationArray);

        $defaultQueryBuilder = new DefaultFacetQueryBuilder();

        self::assertSame(-1, $defaultQueryBuilder->build('pageHierarchy', $fakeConfiguration)['f.rootline.facet.limit'] ?? null);
        self::assertArrayNotHasKey('f.color.facet.limit', $defaultQueryBuilder->build('color', $fakeConfiguration));
    }
}
