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

namespace ApacheSolrForTypo3\Solr\Domain\Search\LastSearches;

use ApacheSolrForTypo3\Solr\System\Records\AbstractRepository;
use Doctrine\DBAL\Exception as DBALException;
use TYPO3\CMS\Core\Database\Connection;

class LastSearchesRepository extends AbstractRepository
{
    protected string $table = 'tx_solr_last_searches';

    /**
     * Finds the last searched keywords from the database
     *
     * @return array An array containing the last searches of the current user
     *
     * @throws DBALException
     */
    public function findAllKeywords(int $limit = 10): array
    {
        $lastSearchesResultSet = $this->getLastSearchesResultSet($limit);
        if (empty($lastSearchesResultSet)) {
            return [];
        }

        $lastSearches = [];
        foreach ($lastSearchesResultSet as $row) {
            $lastSearches[] = html_entity_decode($row['keywords'], ENT_QUOTES, 'UTF-8');
        }

        return $lastSearches;
    }

    /**
     * Returns all last searches
     *
     * @throws DBALException
     */
    protected function getLastSearchesResultSet(int $limit): array
    {
        $queryBuilder = $this->getQueryBuilder();
        return $queryBuilder
            ->select('keywords')
            ->addSelectLiteral(
                $queryBuilder->expr()->max('tstamp', 'maxtstamp'),
            )
            ->from($this->table)
            // There is no support for DISTINCT, a ->groupBy() has to be used instead.
            ->groupBy('keywords')
            ->orderBy('maxtstamp', 'DESC')
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * Adds keywords to last searches or updates the oldest row by given limit.
     *
     * @throws DBALException
     */
    public function add(string $lastSearchesKeywords, int $lastSearchesLimit): void
    {
        $nextSequenceId = $this->resolveNextSequenceIdForGivenLimit($lastSearchesLimit);
        $rowsCount = $this->count();
        if ($nextSequenceId < $rowsCount) {
            $this->update([
                'sequence_id' => $nextSequenceId,
                'keywords' => $lastSearchesKeywords,
            ]);
            return;
        }

        $this->insert($nextSequenceId, $lastSearchesKeywords);
    }

    /**
     * Resolves next sequence id by given last searches limit.
     *
     * @throws DBALException
     */
    protected function resolveNextSequenceIdForGivenLimit(int $lastSearchesLimit): int
    {
        $nextSequenceId = 0;

        $queryBuilder = $this->getQueryBuilder();
        $result = $queryBuilder->select('sequence_id')
            ->from($this->table)
            ->orderBy('tstamp', 'DESC')
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();

        if (!empty($result)) {
            $nextSequenceId = ($result['sequence_id'] + 1) % $lastSearchesLimit;
        }

        return $nextSequenceId;
    }

    /**
     * Updates last searches row by using sequence_id from given $lastSearchesRow array
     */
    protected function update(array $lastSearchesRow): void
    {
        $queryBuilder = $this->getQueryBuilder();

        $affectedRows = $queryBuilder
            ->update($this->table)
            ->where(
                $queryBuilder->expr()->eq('sequence_id', $queryBuilder->createNamedParameter($lastSearchesRow['sequence_id'])),
            )
            ->set('tstamp', time())
            ->set('keywords', $lastSearchesRow['keywords'])
            ->executeStatement();

        // 0 affected rows is no error: the database reports 0 when the row already holds the same
        // values, e.g. the same keywords twice within one second (#4499). Only a missing row is added.
        if ($affectedRows < 1 && !$this->existsSequenceId((int)$lastSearchesRow['sequence_id'])) {
            $this->insert((int)$lastSearchesRow['sequence_id'], (string)$lastSearchesRow['keywords']);
        }
    }

    protected function existsSequenceId(int $sequenceId): bool
    {
        $queryBuilder = $this->getQueryBuilder();
        return (int)$queryBuilder
            ->count('sequence_id')
            ->from($this->table)
            ->where($queryBuilder->expr()->eq('sequence_id', $queryBuilder->createNamedParameter($sequenceId, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne() > 0;
    }

    protected function insert(int $sequenceId, string $keywords): void
    {
        $this->getQueryBuilder()
            ->insert($this->table)
            ->values([
                'sequence_id' => $sequenceId,
                'keywords' => $keywords,
                'tstamp' => time(),
            ])
            ->executeStatement();
    }
}
