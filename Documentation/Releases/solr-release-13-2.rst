.. _releases-13-2:

=============
Releases 13.2
=============

Release 13.2.0
==============

This release is not published yet. The changes of the upcoming release are collected here.

Changed behaviour
-----------------

*   Pages with "Include sub entries in Search" disabled (`no_search_sub_entries`) are indexed again; only their
    subpages are excluded, as the documentation always described. Until now the page itself was excluded as well.
    To exclude the page too, also enable "No search" (`no_search`) for it. Re-initialize the Index Queue for pages
    after the update to add such pages.
    (`#3868 <https://github.com/TYPO3-Solr/ext-solr/issues/3868>`__)

All Changes
-----------

