.. _releases-13-2:

=============
Releases 13.2
=============

Release 13.2.0
==============

This release is not published yet. The changes of the upcoming release are collected here.

!!! Upgrade to Apache Solr 10.0.0
---------------------------------

EXT:solr 13.2 requires Apache Solr 10.0.0 and no longer supports older Apache Solr versions.
Along with the switch to Apache Solr 10, Apache Lucene 10 is used.
A full reindexing is recommended. Please refer to the Apache Solr documentation to find out what major changes Apache Solr 10 brings.

The configset is renamed from :file:`ext_solr_13_1_0` to :file:`ext_solr_13_2_0`, and the schema and
:file:`solrconfig.xml` carry the version ``tx_solr-13-2-0--20261214``. The configset and the Solr access filter plugin
(solr-typo3-plugin 7.0.0) are adapted to Apache Solr 10 and do not work with Apache Solr 9 anymore.

**Own Apache Solr server:** upgrade to Apache Solr 10.0.0, deploy the configset :file:`ext_solr_13_2_0` and the
plugin, and point the cores to the new configset. The status reports "Schema Version" and "Solrconfig Version"
warn as long as a core still uses an older configset.

**Docker image:** A volume that was created with the Docker image of EXT:solr 13.1 (Apache Solr 9) does not start
with the image of EXT:solr 13.2. It still contains the :file:`solr.xml` and the configset :file:`ext_solr_13_1_0` for Apache Solr 9, and
Apache Solr 10 aborts on start. Start the new image with an empty volume and reindex all sites afterwards.
A full reindexing is recommended for the switch to Apache Solr 10 anyway.

**Text to vector:** The name of the model in the text-to-vector model store changed from ``llm`` to ``language-models``.
If you configured a model with the name ``llm``, upload it again with the name ``language-models``.

!!! Deprecated dynamic Solr fields dropped
------------------------------------------

Since EXT:solr 9 and Apache Solr 7 dynamic fields based on trie fields are marked as deprecated, these fields are now removed:

*   ``*_tIntS`` (-> ``*_intS``)
*   ``*_tIntM`` (-> ``*_intM``)
*   ``*_tLongS`` (-> ``*_longS``)
*   ``*_tLongM`` (-> ``*_longM``)
*   ``*_tFloatS`` (-> ``*_floatS``)
*   ``*_tFloatM`` (-> ``*_floatM``)
*   ``*_tDoubleS`` (-> ``*_doubleS``)
*   ``*_tDoubleM`` (-> ``*_doubleM``)
*   ``*_tDouble4S`` (-> ``*_doubleS``)
*   ``*_tDouble4M`` (-> ``*_doubleM``)
*   ``*_tDateS`` (-> ``*_dateS``)
*   ``*_tDateM`` (-> ``*_dateM``)

!!! ExtractingRequestHandler removed
------------------------------------

In Apache Solr 10 the LocalTikaExtractionBackend (deprecated since Apache Solr 9.10, SOLR-17961) was removed.
The tikaserver backend is now the only supported extraction backend.
The ``/update/extract`` request handler has been removed from :file:`solrconfig.xml` accordingly.

..  warning::
    Users relying on Solr Cell must use EXT:tika with a Tika Server or Tika app,
    and every usage of ``SolrWriteService->extractByQuery()`` must be refactored to use EXT:tika.

Managed synonyms and stop words
-------------------------------

Apache Solr 10 bundles Jetty 12, which strictly rejects ambiguous URI path encoding (HTTP 400).
A previous workaround using double ``rawurlencode()`` for the managed synonyms and stop words API has been removed,
as it is incompatible with Jetty 12. Synonym base words and stop words containing non-ASCII characters (e.g. umlauts) are now handled correctly.

..  warning::
    Synonym base words containing "%" or "/" remain unsupported. "%" is rejected by
    Jetty 12 as potentially ambiguous, and "/" is interpreted as a URI path separator by Apache Solr.
    See: https://issues.apache.org/jira/browse/SOLR-6853

Access filter plugin status report
----------------------------------

The status report no longer checks the version of the Solr access filter plugin. It only checks that the plugin
is configured in the core, please always use the version supplied with EXT:solr.

All Changes
-----------

*   [TASK] Apache Solr 10 configset compatibility (port of `#4562 <https://github.com/TYPO3-Solr/ext-solr/pull/4562>`_) by @dkd-dobberkau
*   [BUGFIX] Properly change outdated configuration name "llm" to "language-models" by @koehnlein (port of `#4836 <https://github.com/TYPO3-Solr/ext-solr/pull/4836>`_)
