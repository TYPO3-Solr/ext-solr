.. _releases-14-1:

=============
Releases 14.1
=============

Release 14.1.0
==============

This release is not published yet. The changes of the upcoming release are collected here.

Deprecations
------------

*   :php:`TypoScriptConfiguration::getSearchFacetingShowAllLinkWrap()` is deprecated and will be removed in 15.0.
    EXT:solr no longer uses the setting :typoscript:`plugin.tx_solr.search.faceting.showAllLink.wrap`, so it was
    removed from the default TypoScript and from the documentation.
    (`#2141 <https://github.com/TYPO3-Solr/ext-solr/issues/2141>`__)

Removed
-------

*   The report :php:`ApacheSolrForTypo3\Solr\Report\AllowUrlFOpenStatus` was removed. EXT:solr talks to Solr
    through its HTTP client and does not need the PHP setting ``allow_url_fopen``, so the report raised an
    error for a setting that has no effect.
    (`#4020 <https://github.com/TYPO3-Solr/ext-solr/issues/4020>`__)

All Changes
-----------

