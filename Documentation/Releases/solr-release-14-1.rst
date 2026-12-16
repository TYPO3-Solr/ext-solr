.. _releases-14-1:

=============
Releases 14.1
=============

Release 14.1.0
==============

This release is not published yet. The changes of the upcoming release are collected here.

Deprecated: Extension setting allowSelfSignedCertificates
---------------------------------------------------------

The extension setting :code:`allowSelfSignedCertificates` has had no effect since EXT:solr 14.0, when the HTTP based
page indexer that used it was removed. The setting is no longer offered in the extension configuration.
:php:`ExtensionConfiguration::getIsSelfSignedCertificatesEnabled()` is deprecated and will be removed in EXT:solr 15.0.

All Changes
-----------

