<?php

use ApacheSolrForTypo3\SolrFakeExtension2\Middleware\RedirectFixturePathMiddleware;

return [
    'frontend' => [
        // Same position as EXT:redirects' redirect handler.
        'apache-solr-for-typo3/fake-extension2/redirect-fixture-path' => [
            'target' => RedirectFixturePathMiddleware::class,
            'after' => ['typo3/cms-frontend/authentication'],
            'before' => ['typo3/cms-frontend/base-redirect-resolver'],
        ],
    ],
];
