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

namespace ApacheSolrForTypo3\SolrFakeExtension2\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\RedirectResponse;

/**
 * Answers every request for a path ending in /redirected-by-fixture with a 301, like a
 * sys_redirect record of EXT:redirects does, before the request reaches the Solr middlewares.
 */
final class RedirectFixturePathMiddleware implements MiddlewareInterface
{
    public const REDIRECTED_PATH = '/redirected-by-fixture';
    public const TARGET = 'https://testone.site/moved/';

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (str_ends_with(rtrim($request->getUri()->getPath(), '/'), self::REDIRECTED_PATH)) {
            return new RedirectResponse(self::TARGET, 301);
        }
        return $handler->handle($request);
    }
}
