<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace ApacheSolrForTypo3\Solr\Traits;

use ApacheSolrForTypo3\Solr\System\Logging\SolrLogManager;
use Psr\Log\LogLevel;
use Throwable;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\SysLog\Action\Database as SystemLogDatabaseAction;
use TYPO3\CMS\Core\SysLog\Error as SystemLogErrorClassification;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Isolates DataHandler save-hook failures from the surrounding hook chain.
 *
 * TYPO3 invokes the registered processDatamap/processCmdmap hook objects in
 * a single loop without try/catch. A failure thrown from one of these hooks
 * (e.g. an InvalidConnectionException from the ConnectionManager when a site
 * resolves to an empty or invalid Solr endpoint) aborts
 * DataHandler::process_datamap()/process_cmdmap() and silently kills every
 * hook object registered after EXT:solr, breaking unrelated third-party
 * functionality on every record save.
 *
 * Since indexing on record save is best-effort — the scheduler-driven Index
 * Queue worker still reports failures loudly and the queue self-heals —
 * DataHandler hook failures are logged and swallowed instead of propagating.
 */
trait DataHandlerHookIsolationTrait
{
    /**
     * Logs a swallowed DataHandler hook failure and records it in sys_log.
     *
     * @param string $method The DataHandler hook method that failed
     * @param string $table The table the current operation belongs to
     * @param int|string $uid The record's uid, [integer] or [string] (like 'NEW...')
     * @param DataHandler|null $dataHandler The calling DataHandler instance, null if the hook signature does not provide one
     * @param Throwable $exception The swallowed exception
     */
    protected function logSwallowedHookFailure(
        string $method,
        string $table,
        int|string $uid,
        ?DataHandler $dataHandler,
        Throwable $exception,
    ): void {
        $message = sprintf(
            'DataHandler hook "%s" of %s failed for %s:%s. The exception was swallowed to keep the'
            . ' DataHandler hook chain intact; indexing is best-effort and self-heals via the Index'
            . ' Queue. [%s] %s',
            $method,
            static::class,
            $table,
            (string)$uid,
            get_class($exception),
            $exception->getMessage(),
        );

        GeneralUtility::makeInstance(SolrLogManager::class, __CLASS__)->log(
            LogLevel::ERROR,
            $message,
            ['exception' => $exception],
        );

        if ($dataHandler !== null) {
            $dataHandler->log(
                $table,
                (int)$uid,
                SystemLogDatabaseAction::UPDATE,
                null,
                SystemLogErrorClassification::SYSTEM_ERROR,
                $message,
                null,
                ['exception' => get_class($exception)],
            );
        }
    }
}
