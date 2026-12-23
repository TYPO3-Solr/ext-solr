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

namespace ApacheSolrForTypo3\Solr\Tests\Unit\System\Solr;

use ApacheSolrForTypo3\Solr\System\Solr\ParsingUtil;
use ApacheSolrForTypo3\Solr\Tests\Unit\SetUpUnitTestCase;
use PHPUnit\Framework\Attributes\Test;
use UnexpectedValueException;

final class ParsingUtilTest extends SetUpUnitTestCase
{
    #[Test]
    public function canConvertFlatArrayToMap(): void
    {
        self::assertSame(
            ['foo' => 3, 'bar' => 5],
            ParsingUtil::getMapArrayFromFlatArray(['foo', 3, 'bar', 5]),
        );
    }

    #[Test]
    public function canConvertFlatArrayWithNegativeOneAsOptionValue(): void
    {
        self::assertSame(
            ['-1' => 2, '0' => 4],
            ParsingUtil::getMapArrayFromFlatArray(['-1', 2, '0', 4]),
        );
    }

    #[Test]
    public function canConvertFlatArrayWithIntegerNegativeOneAsOptionValue(): void
    {
        self::assertSame(
            [-1 => 2],
            ParsingUtil::getMapArrayFromFlatArray([-1, 2]),
        );
    }

    #[Test]
    public function throwsExceptionWhenCountComesBeforeOptionValue(): void
    {
        $this->expectException(UnexpectedValueException::class);
        ParsingUtil::getMapArrayFromFlatArray([1 => 3]);
    }
}
