<?php

namespace ApacheSolrForTypo3\Solr\Tests\Integration\FrontendEnvironment;

use ApacheSolrForTypo3\Solr\FrontendSimulation\Exception\Exception;
use ApacheSolrForTypo3\Solr\FrontendSimulation\FrontendAwareEnvironment;
use ApacheSolrForTypo3\Solr\Tests\Integration\IntegrationTestBase;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class TsfeTest extends IntegrationTestBase
{
    #[Test]
    public function canInitializeFrontendEnvironmentForPageWithDifferentFeGroupsSettings(): void
    {
        $this->writeDefaultSolrTestSiteConfiguration();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_initialize_tsfe_for_page_with_different_fe_groups_settings.csv');

        $requestNotRestricted = GeneralUtility::makeInstance(FrontendAwareEnvironment::class)->getServerRequestByPageIdIgnoringLanguage(1);
        self::assertInstanceOf(
            ServerRequest::class,
            $requestNotRestricted,
            'The ServerRequest can not be initialized at all, nor for public page either for access restricted(fe_group) page. ' .
                'Most probably nothing will work.',
        );

        $requestRestrictedForExistingFeGroup = GeneralUtility::makeInstance(FrontendAwareEnvironment::class)->getServerRequestByPageIdIgnoringLanguage(2);
        self::assertInstanceOf(
            ServerRequest::class,
            $requestRestrictedForExistingFeGroup,
            'The ServerRequest can not be initialized for existing fe_group. ' .
                'This will lead to failures on editing the access restricted [sub]pages in BE.',
        );

        $requestForLoggedInUserOnly = GeneralUtility::makeInstance(FrontendAwareEnvironment::class)->getServerRequestByPageIdIgnoringLanguage(3);
        self::assertInstanceOf(
            ServerRequest::class,
            $requestForLoggedInUserOnly,
            'The ServerRequest can not be initialized for page with fe_group="-2". ' .
                'This will lead to failures on editing the [sub]pages in BE for pages with fe_group="-2".',
        );
    }

    #[Test]
    public function initializingFrontendEnvironmentForMissingPageThrowsSiteNotFoundException(): void
    {
        $this->writeDefaultSolrTestSiteConfiguration();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/can_initialize_tsfe_for_page_with_different_fe_groups_settings.csv');

        $this->expectException(SiteNotFoundException::class);
        GeneralUtility::makeInstance(FrontendAwareEnvironment::class)->getServerRequestByPageIdAndLanguageId(4711);
    }

    /**
     * A hidden site root page that carries the sys_template is the closest page with an active template
     * for itself. Without a root page id, this must end in an exception, not in an endless recursion.
     *
     * @see https://github.com/TYPO3-Solr/ext-solr/issues/4837
     */
    #[Test]
    public function initializingFrontendEnvironmentForHiddenRootPageWithoutRootPageIdThrowsException(): void
    {
        $this->writeDefaultSolrTestSiteConfiguration();
        $this->getConnectionPool()->getConnectionForTable('pages')->update('pages', ['hidden' => 1], ['uid' => 1]);

        $this->expectException(Exception::class);
        $this->expectExceptionCode(1637339476);

        GeneralUtility::makeInstance(FrontendAwareEnvironment::class)->getServerRequestByPageIdAndLanguageId(1);
    }
}
