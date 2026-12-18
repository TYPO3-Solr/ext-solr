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

namespace ApacheSolrForTypo3\Solr\Tests\Unit\Middleware;

use ApacheSolrForTypo3\Solr\IndexQueue\IndexingInstructions;
use ApacheSolrForTypo3\Solr\IndexQueue\Item;
use ApacheSolrForTypo3\Solr\Middleware\SolrRoutingMiddleware;
use ApacheSolrForTypo3\Solr\Routing\RoutingService;
use ApacheSolrForTypo3\Solr\Tests\Unit\SetUpUnitTestCase;
use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\AbstractLogger;
use Psr\Log\NullLogger;
use Stringable;
use TYPO3\CMS\Core\Http\NullResponse;
use TYPO3\CMS\Core\Routing\PageSlugCandidateProvider;
use TYPO3\CMS\Core\Routing\SiteMatcher;
use TYPO3\CMS\Core\Routing\SiteRouteResult;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

/**
 * Test case to validate the behaviour of the middle ware
 */
#[CoversClass(SolrRoutingMiddleware::class)]
final class SolrRoutingMiddlewareTest extends SetUpUnitTestCase
{
    protected RoutingService|MockObject $routingServiceMock;
    protected $responseOutputHandler;

    protected function setUp(): void
    {
        $this->routingServiceMock = $this->getMockBuilder(RoutingService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getSiteMatcher', 'getSlugCandidateProvider', 'fetchEnhancerInSiteConfigurationByPageUid'])
            ->getMock();

        /* @see \TYPO3\CMS\Frontend\Tests\Unit\Middleware\PageResolverTest::setUp */
        $this->responseOutputHandler = new class () implements RequestHandlerInterface {
            protected ServerRequestInterface $request;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->request = $request;
                return new NullResponse();
            }

            /**
             * This method is required since we want to know how the URI changed inside
             */
            public function getRequest(): ServerRequestInterface
            {
                return $this->request;
            }
        };

        parent::setUp();
    }

    #[Test]
    public function requestForAPathWithoutPageIsNotLoggedAsError(): void
    {
        // /sitemap.xml, custom routes or 404s have no page; the middleware hands the request on
        // unchanged, so this must not fill the log with errors (#3241).
        $serverRequest = new ServerRequest('GET', 'https://domain.example/sitemap.xml');
        $siteMatcherMock = $this->getMockBuilder(SiteMatcher::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['matchRequest'])
            ->getMock();
        $siteMatcherMock->method('matchRequest')->willReturn(
            new SiteRouteResult(
                new Uri('https://domain.example/sitemap.xml'),
                new Site('website', 1, []),
                new SiteLanguage(0, 'en_US', new Uri('https://domain.example/'), []),
            ),
        );
        $this->routingServiceMock->method('getSiteMatcher')->willReturn($siteMatcherMock);
        $pageSlugCandidateMock = $this->getMockBuilder(PageSlugCandidateProvider::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getCandidatesForPath'])
            ->getMock();
        $pageSlugCandidateMock->method('getCandidatesForPath')->willReturn([]);
        $this->routingServiceMock->method('getSlugCandidateProvider')->willReturn($pageSlugCandidateMock);

        $logger = new class () extends AbstractLogger {
            public array $levels = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->levels[] = $level;
            }
        };

        $solrRoutingMiddleware = new SolrRoutingMiddleware();
        $solrRoutingMiddleware->setLogger($logger);
        $solrRoutingMiddleware->injectRoutingService($this->routingServiceMock);
        $solrRoutingMiddleware->process($serverRequest, $this->responseOutputHandler);

        self::assertSame('/sitemap.xml', $this->responseOutputHandler->getRequest()->getUri()->getPath());
        self::assertNotEmpty($logger->levels, 'The lookup is still logged, for debugging');
        self::assertNotContains('error', $logger->levels);
    }

    #[Test]
    public function missingEnhancerHasNoEffectTest(): void
    {
        $serverRequest = new ServerRequest(
            'GET',
            'https://domain.example/facet/bar,buz,foo',
        );
        $siteMatcherMock = $this->getMockBuilder(SiteMatcher::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['matchRequest'])
            ->getMock();

        $siteMatcherMock->expects(self::any())
            ->method('matchRequest')
            ->willReturn(
                new SiteRouteResult(
                    new Uri('https://domain.example/facet/bar,buz,foo'),
                    new Site('website', 1, []),
                    new SiteLanguage(0, 'en_US', new Uri('https://domain.example/'), []),
                ),
            );
        $this->routingServiceMock->expects(self::exactly(1))
            ->method('getSiteMatcher')
            ->willReturn($siteMatcherMock);

        $pageSlugCandidateMock = $this->getMockBuilder(PageSlugCandidateProvider::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getCandidatesForPath'])
            ->getMock();
        $pageSlugCandidateMock->expects(self::atLeastOnce())
            ->method('getCandidatesForPath')
            ->willReturn([['slug' => '/facet', 'uid' => '1']]);
        $this->routingServiceMock->expects(self::atLeastOnce())
            ->method('getSlugCandidateProvider')
            ->willReturn($pageSlugCandidateMock);
        $this->routingServiceMock->expects(self::atLeastOnce())
            ->method('fetchEnhancerInSiteConfigurationByPageUid')
            ->willReturn([]);

        $solrRoutingMiddleware = new SolrRoutingMiddleware();
        $solrRoutingMiddleware->setLogger(new NullLogger());
        $solrRoutingMiddleware->injectRoutingService($this->routingServiceMock);
        $solrRoutingMiddleware->process(
            $serverRequest,
            $this->responseOutputHandler,
        );
        $request = $this->responseOutputHandler->getRequest();
        $uri = $request->getUri();

        self::assertEquals(
            '/facet/bar,buz,foo',
            $uri->getPath(),
        );
    }

    #[Test]
    public function enhancerInactiveDuringIndexingTest(): void
    {
        $itemMock = $this->createMock(Item::class);
        $instructions = new IndexingInstructions(
            items: [$itemMock],
            action: IndexingInstructions::ACTION_INDEX_PAGE,
            language: 0,
        );
        $serverRequest = (new ServerRequest(
            'GET',
            'https://domain.example/',
        ))->withAttribute('solr.indexingInstructions', $instructions);

        $this->routingServiceMock->expects(self::never())->method('getSiteMatcher');
        $solrRoutingMiddleware = new SolrRoutingMiddleware();
        $solrRoutingMiddleware->setLogger(new NullLogger());
        $solrRoutingMiddleware->injectRoutingService($this->routingServiceMock);
        $solrRoutingMiddleware->process(
            $serverRequest,
            $this->responseOutputHandler,
        );
    }
}
