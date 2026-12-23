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

namespace ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\Facets;

use ApacheSolrForTypo3\Solr\System\Configuration\TypoScriptConfiguration;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class DefaultFacetQueryBuilder implements FacetQueryBuilderInterface
{
    /**
     * Builds the facet query parts for facet by TypoScript configuration
     */
    public function build(string $facetName, TypoScriptConfiguration $configuration): array
    {
        $facetParameters = [];
        $facetConfiguration = $configuration->getSearchFacetingFacetByName($facetName);

        $tags = $this->buildExcludeTags($facetConfiguration, $configuration);
        $facetParameters['facet.field'][] = $tags . $facetConfiguration['field'];

        $sortingExpression = new SortingExpression();
        $facetSortExpression = $sortingExpression->getForFacet($facetConfiguration['sortBy'] ?? '');
        if (!empty($facetSortExpression)) {
            $facetParameters['f.' . $facetConfiguration['field'] . '.facet.sort'] = $facetSortExpression;
        }

        if ($this->getAllowedValues($facetConfiguration) !== []) {
            // The parser drops values that are not allowed. With facet.limit, Solr would return only the
            // most frequent values, and an allowed value with few documents would be cut off before.
            $facetParameters['f.' . $facetConfiguration['field'] . '.facet.limit'] = -1;
        }

        return $facetParameters;
    }

    /**
     * Returns the values configured in allowedValues, or an empty array when the option is not set.
     *
     * @return string[]
     */
    protected function getAllowedValues(array $facetConfiguration): array
    {
        if (!isset($facetConfiguration['allowedValues'])) {
            return [];
        }

        return GeneralUtility::trimExplode(',', (string)$facetConfiguration['allowedValues'], true);
    }

    /**
     * Builds exclude tags
     */
    protected function buildExcludeTags(array $facetConfiguration, TypoScriptConfiguration $configuration): string
    {
        // simple for now, may add overrides f.<field_name>.facet.* later
        if ($configuration->getSearchFacetingKeepAllFacetsOnSelection()) {
            $facets = [];
            foreach ($configuration->getSearchFacetingFacets() as $facet) {
                $facets[] = $facet['field'];
            }

            return '{!ex=' . implode(',', $facets) . '}';
        }
        if (($facetConfiguration['keepAllOptionsOnSelection'] ?? null) == 1) {
            return '{!ex=' . $facetConfiguration['field'] . '}';
        }

        return '';
    }
}
