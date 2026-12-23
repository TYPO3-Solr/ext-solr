.. _releases-14-1:

=============
Releases 14.1
=============

Release 14.1.0
==============

This release is not published yet. The changes of the upcoming release are collected here.

!!! Upgrade to Apache Solr 10.1.0
---------------------------------

Apache Solr 10.1.0 moved the language-models classes to other packages, without mentioning it in its upgrade notes.
The configset uses the new class names, so it requires Apache Solr 10.1.0 and is renamed to :file:`ext_solr_14_1_0`.
A core with the old class names does not load on Apache Solr 10.1.0, and a core with the new ones does not load on Apache Solr 10.0.

**Docker image:** the configset is copied into the Solr data volume on first container start, so pulling a new EXT:solr version does not refresh an existing volume.
Remove the Solr data volume and restart the container so the configset :file:`ext_solr_14_1_0` is seeded, then index again, because dropping the volume also drops the index.

**Own Apache Solr server:** upgrade it to Apache Solr 10.1.0, add the configset :file:`ext_solr_14_1_0` and switch the EXT:solr cores to it with :code:`configSet=ext_solr_14_1_0` in their :file:`core.properties`.
A configset of your own that is based on :file:`ext_solr_14_0_0` needs the two new class names in its :file:`solrconfig.xml`:

=====================================================================================================  ===================================================================================================
Apache Solr 10.0                                                                                       Apache Solr 10.1
=====================================================================================================  ===================================================================================================
:code:`org.apache.solr.languagemodels.textvectorisation.search.TextToVectorQParserPlugin`               :code:`org.apache.solr.languagemodels.search.TextToVectorQParserPlugin`
:code:`solr.languagemodels.textvectorisation.update.processor.TextToVectorUpdateProcessorFactory`       :code:`solr.languagemodels.update.processor.factory.TextToVectorUpdateProcessorFactory`
=====================================================================================================  ===================================================================================================

With GNU sed, for example:

.. code-block:: bash

   sed -i -E \
     -e 's/languagemodels\.textvectorisation\.update\.processor\.TextToVectorUpdateProcessorFactory/languagemodels.update.processor.factory.TextToVectorUpdateProcessorFactory/g' \
     -e 's/languagemodels\.textvectorisation\.search\.TextToVectorQParserPlugin/languagemodels.search.TextToVectorQParserPlugin/g' \
     <solr-home>/configsets/<configset>/conf/solrconfig.xml

Then restart Apache Solr. Customized :file:`solrconfig.xml` files keep their other changes.

All Changes
-----------

*   !!![TASK] Update to Apache Solr 10.1.0 by @dkd-kaehm in `#4835 <https://github.com/TYPO3-Solr/ext-solr/pull/4835>`_
    Requires changes on own Apache Solr servers and persisted Docker volumes, see `!!! Upgrade to Apache Solr 10.1.0`_ above.

