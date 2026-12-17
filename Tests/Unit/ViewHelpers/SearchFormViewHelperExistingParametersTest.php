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

namespace ApacheSolrForTypo3\Solr\Tests\Unit\ViewHelpers;

use ApacheSolrForTypo3\Solr\Controller\SearchController;
use ApacheSolrForTypo3\Solr\System\Configuration\TypoScriptConfiguration;
use ApacheSolrForTypo3\Solr\Tests\Unit\SetUpUnitTestCase;
use ApacheSolrForTypo3\Solr\ViewHelpers\SearchFormViewHelper;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionMethod;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Extbase\Mvc\ExtbaseRequestParameters;
use TYPO3\CMS\Extbase\Mvc\Request;
use TYPO3\CMS\Extbase\Mvc\Web\Routing\UriBuilder;
use TYPO3\CMS\Fluid\Core\Rendering\RenderingContext;
use TYPO3\CMS\Fluid\Core\ViewHelper\ViewHelperResolver;
use TYPO3\CMS\Fluid\View\TemplatePaths;
use TYPO3Fluid\Fluid\Core\Cache\FluidCacheInterface;

final class SearchFormViewHelperExistingParametersTest extends SetUpUnitTestCase
{
    #[Test]
    public function pageArgumentIsNotKeptForNewSearches(): void
    {
        $typoScriptConfigurationMock = $this->createMock(TypoScriptConfiguration::class);
        $typoScriptConfigurationMock->method('getSearchKeepExistingParametersForNewSearches')->willReturn(true);
        $typoScriptConfigurationMock->method('getSearchPluginNamespace')->willReturn('tx_solr');

        $viewHelper = $this->getMockBuilder(SearchFormViewHelper::class)
            ->setConstructorArgs(['uriBuilder' => $this->createMock(UriBuilder::class)])
            ->onlyMethods(['getTypoScriptConfiguration'])
            ->getMock();
        $viewHelper->method('getTypoScriptConfiguration')->willReturn($typoScriptConfigurationMock);

        $renderingContext = new RenderingContext(
            $this->createMock(ViewHelperResolver::class),
            $this->createMock(FluidCacheInterface::class),
            [],
            [],
            new TemplatePaths(),
        );
        $serverRequest = (new ServerRequest())
            ->withAttribute('extbase', new ExtbaseRequestParameters(SearchController::class))
            ->withQueryParams([
                'tx_solr' => [
                    'q' => 'old query',
                    'page' => '3',
                    'filter' => ['type:pages'],
                ],
            ]);
        $renderingContext->setAttribute(ServerRequestInterface::class, new Request($serverRequest));
        $viewHelper->setRenderingContext($renderingContext);

        $existingParameters = (new ReflectionMethod($viewHelper, 'getExistingSearchParameters'))->invoke($viewHelper);

        self::assertSame(['[filter][0]' => 'type:pages'], $existingParameters);
    }
}
