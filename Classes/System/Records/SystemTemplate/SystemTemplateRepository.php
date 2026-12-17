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

namespace ApacheSolrForTypo3\Solr\System\Records\SystemTemplate;

use ApacheSolrForTypo3\Solr\System\Records\AbstractRepository;
use Doctrine\DBAL\Exception as DBALException;

/**
 * SystemTemplateRepository to encapsulate the database access for records used in solr.
 */
class SystemTemplateRepository extends AbstractRepository
{
    protected string $table = 'sys_template';

    /**
     * Finds a first closest page id with active template.
     * This method expects one startPageId, which must be inside the root line and does not check if it is one in the root line.
     *
     * @throws DBALException
     */
    public function findOneClosestPageIdWithActiveTemplateByRootLine(array $rootLine): ?int
    {
        $rootLinePageIds = [0];
        foreach ($rootLine as $rootLineItem) {
            $rootLinePageIds[] = (int)$rootLineItem['uid'];
        }

        $queryBuilder = $this->getQueryBuilder();

        $pageIdsWithTemplate = $queryBuilder
            ->select('pid')
            ->from($this->table)
            ->where(
                $queryBuilder->expr()->in('pid', $rootLinePageIds),
            )
            ->executeQuery()
            ->fetchFirstColumn();
        $pageIdsWithTemplate = array_map('intval', $pageIdsWithTemplate);

        // The database returns the rows in no particular order; the rootline starts with the
        // current page, so its first page with a template is the closest one (#4012).
        foreach ($rootLinePageIds as $pageId) {
            if ($pageId !== 0 && in_array($pageId, $pageIdsWithTemplate, true)) {
                return $pageId;
            }
        }

        return in_array(0, $pageIdsWithTemplate, true) ? 0 : null;
    }
}
