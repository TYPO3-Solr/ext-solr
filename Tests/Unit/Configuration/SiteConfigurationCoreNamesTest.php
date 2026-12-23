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

namespace ApacheSolrForTypo3\Solr\Tests\Unit\Configuration;

use ApacheSolrForTypo3\Solr\Tests\Unit\SetUpUnitTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Checks the core names offered for "solr_core_read" in the site language configuration
 * against the cores shipped in Resources/Private/Solr/cores.
 *
 * @see https://github.com/TYPO3-Solr/ext-solr/issues/3729
 */
final class SiteConfigurationCoreNamesTest extends SetUpUnitTestCase
{
    private const CORES_PATH = __DIR__ . '/../../../Resources/Private/Solr/cores';

    /**
     * Cores that are not bound to one language, so they are not offered in the picker.
     */
    private const CORES_WITHOUT_LANGUAGE = ['core_generic'];

    #[Test]
    public function everyOfferedCoreExistsAndBelongsToTheLanguageOfItsLabel(): void
    {
        $shippedCores = $this->getShippedCores();

        foreach ($this->getOfferedCores() as [$label, $coreName]) {
            self::assertArrayHasKey(
                $coreName,
                $shippedCores,
                'The core "' . $coreName . '" offered for "' . $label . '" is not shipped.',
            );
            self::assertStringStartsWith(
                strtolower(str_replace(' ', '_', $label)),
                $shippedCores[$coreName],
                'The core "' . $coreName . '" offered for "' . $label . '" belongs to the language "' . $shippedCores[$coreName] . '".',
            );
        }
    }

    #[Test]
    public function everyShippedLanguageCoreIsOffered(): void
    {
        $offeredCoreNames = array_column($this->getOfferedCores(), 1);

        foreach (array_keys($this->getShippedCores()) as $coreName) {
            if (in_array($coreName, self::CORES_WITHOUT_LANGUAGE, true)) {
                continue;
            }
            self::assertContains($coreName, $offeredCoreNames, 'The shipped core "' . $coreName . '" is not offered.');
        }
    }

    /**
     * @return array<int, array{0: string, 1: string}> label and core name of every item of the picker
     */
    private function getOfferedCores(): array
    {
        $backup = $GLOBALS['SiteConfiguration'] ?? null;
        $GLOBALS['SiteConfiguration'] = [
            'site' => ['types' => ['0' => ['showitem' => '']]],
            'site_language' => ['types' => ['1' => ['showitem' => 'flag']]],
        ];
        require __DIR__ . '/../../../Configuration/SiteConfiguration/Overrides/sites.php';
        $items = $GLOBALS['SiteConfiguration']['site_language']['columns']['solr_core_read']['config']['valuePicker']['items'];
        $GLOBALS['SiteConfiguration'] = $backup;

        return $items;
    }

    /**
     * @return array<string, string> core name => folder name of the core, e.g. "core_ko" => "korean"
     */
    private function getShippedCores(): array
    {
        $cores = [];
        foreach (glob(self::CORES_PATH . '/*/core.properties') ?: [] as $propertiesFile) {
            $properties = parse_ini_file($propertiesFile, false, INI_SCANNER_RAW);
            $cores[(string)$properties['name']] = basename(dirname($propertiesFile));
        }
        self::assertNotEmpty($cores, 'No cores found in ' . self::CORES_PATH);

        return $cores;
    }
}
