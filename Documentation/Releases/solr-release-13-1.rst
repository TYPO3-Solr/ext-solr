.. _releases-13-1:

=============
Releases 13.1
=============

..  include:: HintAboutOutdatedChangelog.rst.txt


Release 13.1.7
==============

Security release. Every installation of EXT:solr 13.1 should update.

Security: CVE-2026-150625 — Hierarchy Facet Filter Values
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Fixes `CVE-2026-150625 <https://github.com/TYPO3-Solr/ext-solr/security/advisories/GHSA-3m8v-p25j-x56p>`__.
Same patch is applied for TYPO3 14 LTS as EXT:solr 14.0.4.

Affected are installations with a hierarchy facet (:code:`type = hierarchy`), for example the :code:`pageHierarchy` facet from
:file:`EXT:solr/Configuration/TypoScript/Examples/Facets/Hierarchy/setup.typoscript`.
The value of a selected option of such a facet is now escaped completely before it is sent to Solr, double quotes included,
so an option whose value contains a double quote is matched as it is.
Facets of other types are not affected.

No migration is needed.


Security: CVE-2026-150626 — Filters From the Request
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Fixes `CVE-2026-150626 <https://github.com/TYPO3-Solr/ext-solr/security/advisories/GHSA-jv8g-fvxv-ff4f>`__.
Same patch is applied for TYPO3 14 LTS as EXT:solr 14.0.4.

Filters from the request parameter :code:`tx_solr[additionalFilters]` narrow the result as before:
field values such as :code:`type:pages`, wildcards, phrases, ranges, :code:`AND`, :code:`OR`, :code:`NOT`,
negations with :code:`-`, grouping and :code:`*:*`.
Filters from TypoScript and FlexForm are not affected.
For filters from the request, these things change:

*   Solr local parameters (:code:`{!…}`) and nested or function queries are no longer evaluated, they are read as search text.
*   A filter with invalid query syntax no longer ends in an error response from Solr, it is read as search text.
*   :code:`!` before a field no longer negates it, use :code:`-` or :code:`NOT` instead.
*   Filters set through :php:`SearchRequest::setAdditionalFilters()` count as filters from the request.

*Migration:* Filters that need more than that belong on the server, in TypoScript
:code:`plugin.tx_solr.search.query.filter` or the filter section of the results plugin.


All Changes
~~~~~~~~~~~

*   [SECURITY] Fix CVE-2026-150625 — quote hierarchy facet filter values by @dkd-kaehm in `#4905 <https://github.com/TYPO3-Solr/ext-solr/pull/4905>`_
*   [SECURITY] Fix CVE-2026-150626 — parse filters from the request with edismax by @dkd-kaehm in `#4907 <https://github.com/TYPO3-Solr/ext-solr/pull/4907>`_


Release 13.1.6
==============

Maintenance release with bug fixes for mount points, spellchecking, sorting and the status
reports, and with docker images that are published and rebuilt by GitHub Actions.

All Changes
~~~~~~~~~~~

*   [FEATURE] GitHub Actions docker image publishing on release and manually by @dkd-kaehm in `#4854 <https://github.com/TYPO3-Solr/ext-solr/pull/4854>`_
*   [FEATURE] Smoke test docker image rebuilds of releases by @dkd-kaehm in `#4863 <https://github.com/TYPO3-Solr/ext-solr/pull/4863>`_
*   [BUGFIX] Ignore workspace mount points when updating mounted pages by @ArifKobel in `#4892 <https://github.com/TYPO3-Solr/ext-solr/pull/4892>`_
*   [BUGFIX] Inject logger into FacetingComponent via autoconfigure by @freshworkx in `#4890 <https://github.com/TYPO3-Solr/ext-solr/pull/4890>`_
*   [BUGFIX] Fix exception in MountPagesUpdater when mount point has indexing disabled by @dmitryd in `#4891 <https://github.com/TYPO3-Solr/ext-solr/pull/4891>`_
*   [BUGFIX] Handle missing plugins information in status reports by @dkd-kaehm in `#4888 <https://github.com/TYPO3-Solr/ext-solr/pull/4888>`_
*   [BUGFIX] Ignore numeric filter keys in assoc URL parameter style by @dkd-kaehm in `#4887 <https://github.com/TYPO3-Solr/ext-solr/pull/4887>`_
*   [BUGFIX] Keep multibyte terms intact in spellcheck suggestions by @dkd-kaehm in `#4883 <https://github.com/TYPO3-Solr/ext-solr/pull/4883>`_
*   [BUGFIX] Unescape spellcheck corrections before retrying the search by @dkd-kaehm in `#4880 <https://github.com/TYPO3-Solr/ext-solr/pull/4880>`_
*   [BUGFIX] Prevent endless recursion in spellchecking auto-correction by @dkd-dobberkau in `#4874 <https://github.com/TYPO3-Solr/ext-solr/pull/4874>`_
*   [BUGFIX] Protect lowercase spellings of TYPO3 from word splitting by @dkd-dobberkau in `#4870 <https://github.com/TYPO3-Solr/ext-solr/pull/4870>`_
*   [BUGFIX] Exclude content by class with libxml2 >= 2.14 by @dkd-kaehm in `#4834 <https://github.com/TYPO3-Solr/ext-solr/pull/4834>`_
*   [BUGFIX] Ignore sortings with an unknown option name by @SvenJuergens in `#4822 <https://github.com/TYPO3-Solr/ext-solr/pull/4822>`_
*   [BUGFIX] Malformed sorting direction throws an error by @dkd-kaehm in `#4822 <https://github.com/TYPO3-Solr/ext-solr/pull/4822>`_
*   [BUGFIX] Avoid has()/get() race when reading TypoScript from cache by @calien666 in `#4816 <https://github.com/TYPO3-Solr/ext-solr/pull/4816>`_
*   [BUGFIX] move FluidViewAdapter ns to EXT:fluid instead of EXT:core by @dkd-kaehm in `#4811 <https://github.com/TYPO3-Solr/ext-solr/pull/4811>`_
*   [BUGFIX] Avoid warning for non-translatable records in free content mode by @SirFunset in `#4805 <https://github.com/TYPO3-Solr/ext-solr/pull/4805>`_
*   [BUGFIX] Accept integer values for long fields by @georg-tiefenbrunn in `#4809 <https://github.com/TYPO3-Solr/ext-solr/pull/4809>`_
*   [BUGFIX] plugins namespace is not used on spell-checking suggestion link by @dkd-kaehm in `#4803 <https://github.com/TYPO3-Solr/ext-solr/pull/4803>`_
*   [BUGFIX] follow up of: Reject data sets listing a column twice in fixtures by testing-framework by @dkd-kaehm in `#4799 <https://github.com/TYPO3-Solr/ext-solr/pull/4799>`_
*   [TASK] Don't use the commit message as run title by @dkd-kaehm in `#4861 <https://github.com/TYPO3-Solr/ext-solr/pull/4861>`_
*   [TASK] Run tests on ubuntu-26.04 and PHP 8.2 on ubuntu-24.04 by @dkd-kaehm in `#4834 <https://github.com/TYPO3-Solr/ext-solr/pull/4834>`_
*   [TASK] Split CI build into steps, run static analysis once by @dkd-kaehm in `#4834 <https://github.com/TYPO3-Solr/ext-solr/pull/4834>`_
*   [DOCS] clean up not available ``plugin.tx_solr.search.query.getParameter`` setting by @dkd-kaehm in `#4803 <https://github.com/TYPO3-Solr/ext-solr/pull/4803>`_

Release 13.1.5
==============

Fixes a memory leak that could crash long-running Index Queue Worker runs, restores the
highlighting teaser for non-matching results, and fixes a frontend crash from an emptied filter
section in the plugin FlexForm.

All Changes
~~~~~~~~~~~

*   [BUGFIX] Limit TSFE cache growth during indexing by @SvenJuergens in `#4709 <https://github.com/TYPO3-Solr/ext-solr/pull/4709>`_
*   [BUGFIX] Ignore an emptied filter section in the plugin FlexForm by @dkd-kaehm in `#4787 <https://github.com/TYPO3-Solr/ext-solr/pull/4787>`_
*   [BUGFIX] Restore teaser for results without a match in the highlighted field by @peratoner-louis in `#4749 <https://github.com/TYPO3-Solr/ext-solr/pull/4749>`_
*   [DOCS] Update highlighting reference for the Unified Highlighter by @peratoner-louis in `#4749 <https://github.com/TYPO3-Solr/ext-solr/pull/4749>`_
*   [DOCS] Expand multi-value cObjs section with an example by @thomasrawiel in `#4753 <https://github.com/TYPO3-Solr/ext-solr/pull/4753>`_

Release 13.1.4
==============

This is a security release for TYPO3 13 LTS.


!!! Recommendation: align existing Solr volumes with the new configset
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

The ``ext_solr_13_1_0`` configset now sets the Unified Highlighter as default on both the ``/select`` and ``/browse`` request handlers.
Solr volumes created from older configsets default to the legacy highlighter and remain vulnerable to the ``FieldExistsQuery`` HTTP 500 oracle
when queried directly (bypassing EXT:solr).
Run the bundled migration script against the existing configset to align the defaults;
the script is idempotent and writes a ``solrconfig.xml.Backup-SST-235567`` backup next to the modified file:

*   ``Docker/SolrServer/docker-entrypoint-initdb.d-as-sudo/fix-SST-235567-2026050810000025-highlighter-defaults.sh``

EXT:solr itself enforces the Unified Highlighter unconditionally in PHP, so this configset alignment is a defence-in-depth measure
for clients that query Solr directly.


!!! New: TypoScript settings for query-syntax handling
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Two new TypoScript settings govern how user input on ``tx_solr[q]`` is parsed:

* ``plugin.tx_solr.search.query.userFields`` — whitelist of fields a Solr field-selector (``field:value``) may target.
  By default derived from ``query.queryFields``; selectors against other fields are now treated as literal terms and silently miss.
  Sites that rely on selectors against non-``qf`` fields must extend the whitelist via a scalar override or the ``add`` / ``remove`` sub-keys.
* ``plugin.tx_solr.search.query.allowSolrOperatorSyntax`` — toggle for operator-syntax passthrough.
  Default ``1`` keeps the documented ``+ - && || ! * ?`` UX functional; set to ``0`` for strict mode (additionally escapes ``| & ;``).
  Selector, range and grouping characters (``: [ ] ( ) { } ^ " ~ \ /``) are always escaped regardless.

See :ref:`configuration.reference.solrsearch` for full reference details.


!!! Breaking: multi-value cObjs now use JSON transport
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

The ``SOLR_MULTIVALUE``, ``SOLR_RELATION`` and ``SOLR_CLASSIFICATION`` content objects now return their
multi-value payload as ``json_encode($array)`` instead of ``serialize($array)``, and the indexer decodes
it with ``json_decode()`` instead of ``unserialize()``.
Because ``json_decode()`` never reconstructs PHP objects, the indexer can no longer be turned into a PHP
object-injection sink by an attacker who can influence an indexed record field.

Third-party content objects that returned ``serialize($array)`` for a multi-value Solr field must switch
to ``json_encode($array)``; no other change is required.

For custom indexing implementations that populate a multi-value Solr field directly, the same principle
applies. The value assigned to the field must be JSON-encoded rather than PHP-serialized.

For example, a custom ``BeforeDocumentsAreIndexedEvent`` listener may extract one or more coordinate
sets from the indexed record and assign them to a Solr field:

.. code-block:: php

   public function __invoke(BeforeDocumentsAreIndexedEvent $event): void
   {
       $indexQueueItem = $event->getIndexQueueItem();

       $coordinates = json_encode(
           $this->extractCoordinatesFromRecord(
               $indexQueueItem->getRecord(),
               $indexQueueItem->getType()
           ),
           JSON_UNESCAPED_UNICODE
       );

       $event->getDocument()->setField('###solr-field-name-here###', $coordinates);
   }

The important part of the migration is that the complete multi-value array returned by the custom
extraction logic is passed to ``json_encode()`` before it is assigned to the Solr field.

For example, an extracted value such as:

.. code-block:: php

   [
       [
           'latitude' => 48.135125,
           'longitude' => 11.581981,
       ],
   ]

is transported as JSON:

.. code-block:: json

   [{"latitude":48.135125,"longitude":11.581981}]

Multiple values are represented by additional objects in the same JSON array:

.. code-block:: json

   [
       {"latitude":48.135125,"longitude":11.581981,"city":"Munich"},
       {"latitude":50.110924,"longitude":8.682127,"city":"Frankfurt"},
       {"latitude":53.551086,"longitude":9.993682,"city":"Hamburg"}
   ]

No change to the underlying extraction logic or to the structure of the PHP array is required.
The required change is solely the transport format: replace ``serialize($array)`` with
``json_encode($array)`` when assigning the multi-value payload to the Solr field.


!!! Security: additionalFilters can no longer preempt the siteHash filter
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Request-provided ``tx_solr[additionalFilters]`` could register a named ``siteHash`` filter that ``AbstractQueryBuilder::useFilter()`` refused to overwrite,
so the system ``siteHash`` filter added later by ``AccessComponent`` was dropped.
In a shared-Solr-core multi-site installation this let an anonymous visitor of one site read public documents of another site sharing the same core (CVE-2026-56094).

EXT:solr now strips the reserved filter names ``siteHash`` and ``access`` from request-provided ``additionalFilters`` before they reach the query,
and applies the system ``siteHash`` filter with remove-then-set semantics so request input can no longer preempt it.
Filters that integrators set server-side — TypoScript ``plugin.tx_solr.search.query.filter.``, plugin/FlexForm, or PSR-14 events — are unaffected.

**Impact for integrators:** a frontend request can no longer override ``siteHash`` (or ``access``) through ``tx_solr[additionalFilters]``.
Cross-site search must be configured server-side via ``plugin.tx_solr.search.query.allowedSites`` as documented in :ref:`configuration.reference.solrsearch`.


!!! Security: detail view enforces site and access restrictions (CVE-2026-56093)
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

The ``detail`` action of the ``pi_results`` plugin looked up a document by its ``documentId`` without applying the current site's ``siteHash`` filter
or the frontend user-group access filter.
An anonymous visitor who knew or guessed a valid ``documentId`` could therefore retrieve access-restricted documents through the detail view
— a path that was less restricted than the regular search.

The direct ``documentId`` lookup now applies the same ``siteHash`` and frontend user-group filters as the normal search path.
A ``documentId`` that resolves to no accessible document — unknown, from another site, or restricted for the current visitor
— yields the site's configured 404 page.
The response is uniform, so it cannot be used to probe whether a restricted document exists.

As defence in depth, review whether your templates still expose ``data-document-id`` and mask it where the document id should not be publicly visible.


!!! Security: page indexer no longer poisons the rootline cache (CVE-2026-56092)
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

During a page-indexer sub-request, EXT:solr forced ``fe_group`` and ``extendToSubpages`` to public
values on every ``pages`` record it touched, so the indexer itself would not be blocked by access
restrictions. TYPO3 Core persists that same record into the shared, cross-request ``rootline`` cache.

An anonymous visitor could therefore reach a page whose access restriction was only inherited via
``extendToSubpages`` from an ancestor page, for as long as the poisoned cache entry survived —
the restricted area's own root page (which carries its ``fe_group`` directly) was not affected.

The indexer no longer forges these fields. The access bypass it needed during indexing was already
provided safely, without touching any persisted cache, by EXT:solr's other, unaffected listeners.


All Changes
-----------

*   [SECURITY] Fix CVE-2026-56096 — close FVH FieldExistsQuery HTTP 500 oracle by @dkd-kaehm in `ef90309d0 <https://github.com/TYPO3-Solr/ext-solr/commit/ef90309d0cbed09569c490afba47086289508a1d>`_
*   [SECURITY] Fix CVE-2026-56096 — edismax uf whitelist by @dkd-kaehm in `b4abe5b93 <https://github.com/TYPO3-Solr/ext-solr/commit/b4abe5b93fe7fb0a2a5a30954a11cf5a6c62424f>`_
*   [SECURITY] Fix CVE-2026-56096 — escape user query syntax by @dkd-kaehm in `446e47152 <https://github.com/TYPO3-Solr/ext-solr/commit/446e471521570684cacd501b9826be03c4cb25ab>`_
*   !!![SECURITY] Fix CVE-2026-56095 — JSON transport for multi-value cObjs by @dkd-kaehm in `961f809e5 <https://github.com/TYPO3-Solr/ext-solr/commit/961f809e58b43839a07e4ab206a9676ede6f1a35>`_
*   [SECURITY] Fix CVE-2026-56094 — Prevent request additionalFilters from preempting siteHash filter by @dkd-kaehm in `975066c4c <https://github.com/TYPO3-Solr/ext-solr/commit/975066c4c7729819e1cf758d328edfe2c931bfe7>`_
*   [SECURITY] Fix CVE-2026-56093 — Enforce siteHash and access filters in detailAction lookup by @dkd-kaehm in `7cb8f8de9 <https://github.com/TYPO3-Solr/ext-solr/commit/7cb8f8de95faff62a4feea149e68890afdb9d7ef>`_
*   [SECURITY] Fix CVE-2026-56092 — Stop rootline cache poisoning via forged fe_group/extendToSubpages by @dkd-kaehm in `589b78f70 <https://github.com/TYPO3-Solr/ext-solr/commit/589b78f70d56ec2668dfb50c3673950738c12f03>`_


Release 13.1.3
==============

This is a maintenance release for TYPO3 13 LTS that removes the
temporary `guzzlehttp/psr7 <2.10.0` pin introduced in 13.1.2, now
that the upstream fix is available.

All Changes
-----------

*   [TASK] Remove guzzlehttp/psr7 <2.10.0 pin (upstream fix in guzzlehttp/guzzle 7.10.2) by @dkd-kaehm in `#4660 <https://github.com/TYPO3-Solr/ext-solr/issues/4660>`_


Release 13.1.2
==============

This is a bugfix release for TYPO3 13 LTS, primarily restoring Solr
write functionality after a regression introduced by an upstream PSR-7
library update.

All Changes
-----------

*   [BUGFIX] Pin guzzlehttp/psr7 to <2.10.0 by @dkd-kaehm in `#4662 <https://github.com/TYPO3-Solr/ext-solr/pull/4662>`_
*   [BUGFIX] Prevent c:0 variant and content leakage on fe_group-restricted pages by @dkd-kaehm in `#4641 <https://github.com/TYPO3-Solr/ext-solr/pull/4641>`_
*   [BUGFIX] facet URL encoding mismatch (spaces) when using urlParameterStyle=assoc by @dkd-hauser in `#4626 <https://github.com/TYPO3-Solr/ext-solr/pull/4626>`_
*   [BUGFIX] Correct field name casing for subTitle and navTitle in TypoScript queryFields by @amirarends in `#4624 <https://github.com/TYPO3-Solr/ext-solr/pull/4624>`_
*   [TASK] Add PHP 8.5 to version matrix on TYPO3 13 by @dkd-kaehm in `#4599 <https://github.com/TYPO3-Solr/ext-solr/pull/4599>`_
*   [TASK] Upgrade GitHub Actions to latest versions by @dkd-kaehm in `#4599 <https://github.com/TYPO3-Solr/ext-solr/pull/4599>`_
*   [BUGFIX] GeneralUtility::trimExplode(): Argument #2 ($string) must be of type string, int given by @kitzberger in `#4586 <https://github.com/TYPO3-Solr/ext-solr/pull/4586>`_
*   [BUGFIX] Cast result offset to integer by @SaschaNoLe in `#4585 <https://github.com/TYPO3-Solr/ext-solr/pull/4585>`_
*   [BUGFIX] Respect plugin TS in RelevanceComponent by @helhum in `#4538 <https://github.com/TYPO3-Solr/ext-solr/pull/4538>`_
*   [BUGFIX] Catch InvalidArgumentException for missing site languages in GarbageHandler by @mikelwohlschlegel in `#4537 <https://github.com/TYPO3-Solr/ext-solr/pull/4537>`_
*   [BUGFIX] Add headers palette to solr plugin CType TCA definitions by @dkd-kaehm in `#4535 <https://github.com/TYPO3-Solr/ext-solr/pull/4535>`_
*   [BUGFIX] CS issues 2026.02.05 by @dkd-kaehm in `#4535 <https://github.com/TYPO3-Solr/ext-solr/pull/4535>`_

Release 13.1.1
==============

This is a security release for TYPO3 13 LTS.

!!! Upgrade to Apache Solr 9.10.1
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Apache Solr 9.10.1 fixes several security issues, please upgrade your Apache Solr instance!

*   CVE-2025-54988: Apache Solr extraction module vulnerable to XXE attacks via XFA content in PDFs
*   CVE-2026-22444: Apache Solr: Insufficient file-access checking in standalone core-creation requests
*   CVE-2026-22022: Apache Solr: Unauthorized bypass of certain "predefined permission" rules in the RuleBasedAuthorizationPlugin

All Changes
-----------

*   [DOCS] Update version matrix in main for current versions by @dkd-kaehm in `#4506 <https://github.com/TYPO3-Solr/ext-solr/pull/4506>`_
*   [SECURITY] Update to Apache Solr 9.10.1 by @dkd-friedrich in `#4516 <https://github.com/TYPO3-Solr/ext-solr/pull/4516>`_

Release 13.1.0
==============

We are happy to release EXT:solr 13.1.0.
The focus of this release has been on AI integrations.


New in this release
-------------------

Initial vector search
~~~~~~~~~~~~~~~~~~~~~

In 13.1 a first step towards vector and AI support has been taken, focusing on enhancing search capabilities through vector search technology.
This feature allows more sophisticated and semantically enriched search functionalities by utilizing vector representation of text data.

The current vector integration is very initial and intended as a starting point. We encourage users to test this feature and provide feedback to help improve its further development.

Key Highlights
""""""""""""""

1. **Initial Vector Search Introduction:**

   - The EXT:solr version 13.1 introduces an initial vector search option as a new search variant.
   - Activating this feature automatically generates vectors during indexing and frontend search.
   - A connected large language model (LLM) is required for operation, though it is not directly related to EXT:solr.

2. **Handling and Limitations of Vector Search:**

   - Current implementation includes limitations, especially in error handling when required LLMs are not defined, leading to potential impairments in indexing or search.
   - Indexing without vector calculation results in documents not being found despite successful index status.
   - A missing or unavailable LLM during search attempts can lead to a `SolrInternalServerErrorException`, returning an HTTP status 500.

3. **Configuring a Large Language Model:**

   - To use vector search, a large language model must be connected to encode text into vectors.
   - Configuration details are available in the Apache Solr Reference Guide 9.9.
   - Models can be uploaded using a JSON file and cURL command.

     ..  code-block:: json
         :caption: Example configuration for the JSON file

         {
           "class": "dev.langchain4j.model.openai.OpenAiEmbeddingModel",
           "name": "llm",
           "params": {
             "baseUrl": "https://api.openai.com/v1",
             "apiKey": "apiKey-openAI",
             "modelName": "text-embedding-3-small",
             "timeout": 5,
             "logRequests": true,
             "logResponses": true,
             "maxRetries": 2
           }
         }
   - The number of dimensions for vectors defaults to 768 but can be adjusted via the `SOLR_VECTOR_DIMENSION` environment variable.


Future Developments
"""""""""""""""""""

- **Improved Error Handling:**
  Future versions plan to enhance error handling during vector indexing and search to increase robustness and reliability.

- **Additional Query Types:**
  New query types such as vector sorting and vector re-ranking are planned, allowing for more advanced search result manipulation.

- **Backend Module for LLM Management:**
  A backend module for managing large language models is anticipated, simplifying maintenance and configuration for developers.

This introduction marks a significant advancement for TYPO3's search capabilities by integrating AI technologies, with ongoing improvements and features planned for future releases.

For more detailed technical implementation and setup instructions, users should refer to the version 13.1 release notes and the associated documentation sections.

Technical insights
""""""""""""""""""

As soon as vector search is enabled, EXT:solr will use the connected LLM to generate vectors during indexing and for each search in the frontend. During indexing vectors are generated based on field
`vectorContent` which is by default filled with the contents of the `content` field. TypoScript indexing configurations can be used to customize the contents of the `vectorContent` field, e.g.:

..  code-block:: typoscript
    :caption: How to define the contents of the vector field

    plugin.tx_solr.index.queue.news.fields {
      vectorContent = SOLR_CONTENT
      vectorContent.cObject = COA
      vectorContent.cObject {
        10 = TEXT
        10 {
          field = name
        }

        15 = TEXT
        15 {
          field = bodytext
        }
      }
    }

During indexing vectors will be created and stored in field `vector`.

..  tip::
    `vector` and `vectorContent` are not `stored` and thus not included in the search results, but for debugging purposes, it may be helpful to set to `stored="true"` to verify the stored content.

!!! Upgrade to Apache Solr 9.10.0+
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

This release requires Apache Solr at least v9.10.0.

!!! Allow nested TypoScript on multiValue fields
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

This breaking change allows nested TypoScript index configurations for multi-value/array fields like:

..  code-block:: typoscript
    :caption: How to define the contents of the vector field

    plugin.tx_solr.index.queue.pages.fields.someDoktypeSpecificCategory_stringM = CASE
    plugin.tx_solr.index.queue.pages.fields.someDoktypeSpecificCategory_stringM {
      key.field = doktype
      80 = SOLR_RELATION
      80 {
        localField = some_doktype_specific_sys_category
        multiValue = 1
      }
    }

This feature removes the SerializedValueDetector hook without any replacements, due of `new TypoScript parser in Frontend on TYPO3 12 <https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/12.0/Breaking-97816-NewTypoScriptParserInFrontend.html>`_,
which does not require any manual stdWrap by EXT:solr.
Each custom cObect implementation returning the array/object as PHP serialized string will be used without registration or check.
Note: Empty arrays/objects will not be written to the documents.
Check if your system uses the SerializedValueDetector hook :php:`$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['solr']['detectSerializedValue']`
remove it and check the desired fields are properly indexed.


All Changes
-----------

*   [FEATURE] Add DenseVectorField in schemas by @dkd-kaehm in `#4439 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [TASK] Prepare branch for 13.1.x versions by @dkd-kaehm in `#4443 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [TASK] 13.0.x-dev Update solarium/solarium requirement from 6.3.7 to 6.4.1 by @dependabot[bot] in `#4435 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [BUGFIX] don't use pages uid 0 via l10n_parent by @dkd-kaehm in `#4449 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   Remove OpenSearch profile link by @infabo in `#4418 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [FEATURE] Initial vector search by @dkd-friedrich in `#4446 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [FEATURE] Cascade fe_group changes with extendToSubpages (reindex + cleanup) by @DavRet in `#4400 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [TASK] Switch dependabot to supported branches: 13.1.x and 12.1.x by @dkd-kaehm in `#4454 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [BUGFIX] pass a request with page id to Configuration manager by @WebsiteDeveloper in `#4452 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [BUGFIX] Initialize the localRootLine property before usage by @davidlemaitre in `#4423 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   Adjust resource identifier in PageRenderer asset registration in backend module template by @chrrynobaka in `#4386 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [TASK] 13.1.x-dev Bump solr from 9.9.0 to 9.10.0 in /Docker/SolrServer by @dependabot[bot] in `#4462 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   Fix bug for phrase, bigramPhrase and trigramPhrase searches with slops by @Oktopuce in `#4460 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [BUGFIX] Describe array shape of findTranslationOverlaysByPageId correctly by @smichaelsen in `#4482 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [DOCS] Mention rootline for __pageSections to work by @kitzberger in `#4478 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   Update ConfigureRouting.rst by @simonduerr in `#4477 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [FEATURE] Add dateRange field type in schema by @tillhoerner in `#4461 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [BUGFIX] Replace TSFE call for page type by @sebkln in `#4458 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [FEATURE] Improve BeforeSearchFormIsShownEvent by @simonschaufi in `#4481 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [TASK] Replace md5/sha1 calls with hash method by @thomashohn in `#4437 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [FEATURE] Add HEALTHCHECK to Dockerfile by @dkd-kaehm in `#4484 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [BUGFIX] Respect site configuration when resolving page ID for TSFE initialization by @sfroemkenjw in `#4421 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [TASK] Improve vector search documentation by @dkd-friedrich in `#4491 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [BUGFIX] PHP Warning: Trying to access array offset on value of type null by @kitzberger in `#4330 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [BUGFIX] Check if facet value is set by @spoonerWeb in `#4493 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   [BUGFIX] Check if variable is set and string by @spoonerWeb in `#4495 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_
*   !!![FEATURE] allow nested TypoScript on multiValue fields by @dkd-kaehm in `#4485 <https://github.com/TYPO3-Solr/ext-solr/pull/4439>`_


Contributors
============

Like always this release would not have been possible without the help from our
awesome community. Here are the contributors to this release.

(patches, comments, bug reports, reviews, ... in alphabetical order)

- Achim Fritz
- Albrecht Köhnlein
- Alexander Nitsche
- Andreas Kießling
- André Buchmann
- Bastien Lutz
- Benni Mack
- Benoit Chenu
- Christoph Lehmann
- @chrrynobaka
- Daniel Siepmann
- `@derMatze82 <https://github.com/derMatze82>`_
- Dmitry Dulepov
- Elias Häußler
- Eric Chavaillaz
- Ernesto Baschny
- Fabio Norbutat
- Felix Ranesberger
- ferfrost
- Florian Rival
- Georg Ringer
- Harald Witt
- `Hendrik vom Lehn <https://github.com/hvomlehn-sds>`_
- `@hnadler <https://github.com/hnadler>`_
- Henrik Elsner
- Ingo Fabbri
- Jennifer Geiß
- Julian Hofmann
- Kai Lochbaum
- Lars Tode
- Lukas Niestroj
- Marc Hirdes
- Mario Lubenka
- `Markus Friedrich <https://github.com/dkd-friedrich>`_
- Matthias Vogel
- `@n3amil / Cypelt <https://github.com/n3amil>`_
- Oliver Bartsch
- Patrick Schriner
- Philipp Kitzberger
- Pierrick Caillon
- `Rafael Kähm <https://github.com/dkd-kaehm>`_
- René Maas
- Roman Schilter
- Sascha Nowak
- Sascha Schieferdecker
- Sebastian Schreiber
- Silvia Bigler
- Søren Malling
- Stefan Frömken
- Steve Lenz
- Stämpfli Kommunikation
- Sven Erens
- Sven Teuber
- Thomas Löffler
- Till Hörner
- Tim Dreier
- Tobias Hövelborn
- Tobias Schmidt
- Torben Hansen
- `@twojtylak <https://github.com/twojtylak>`_
- Wolfgang Wagner | wow! solution

Also a big thank you to our partners who have already concluded one of our new development participation packages such
as Apache Solr EB for TYPO3 13 LTS (Feature):

*   +Pluswerk AG
*   .hausformat
*   711media websolutions GmbH
*   Agentur Koch
*   Amt der Oö Landesregierung
*   Autorité des marchés financiers
*   b13 GmbH
*   bgm websolutions GmbH & Co. KG
*   Berlin-Brandenburgische Akademie der Wissenschaften
*   Brain Appeal GmbH
*   BRETTINGHAMS GmbH
*   Bytebetrieb GmbH & Co. KG
*   CARL von CHIARI GmbH
*   chiliSCHARF GmbH
*   clickstorm GmbH
*   coding. powerful. systems. CPS GmbH
*   Columbus Interactive GmbH
*   cosmoblonde GmbH
*   cron IT GmbH
*   CS2 AG
*   cyperfection GmbH
*   DMK E-BUSINESS GmbH
*   DSCHOY GmbH
*   Die Medialen GmbH
*   Eidg. Forschungsanstalt WSL
*   Eulenblick GmbH
*   F7 Media GmbH
*   Fachhochschule Erfurt
*   Getdesigned GmbH
*   graphodata GmbH
*   Groupe Toumoro inc
*   Gyldendal A/S
*   Hirsch & Wölfl GmbH
*   i-kiu motion
*   in2code GmbH
*   INESSS Institut national d'excellence en santé et en services sociaux
*   internezzo ag
*   IW Medien GmbH
*   jweiland.net e.K.
*   Kassenärztliche Vereinigung Rheinland-Pfalz
*   KONVERTO AG
*   Kreis Euskirchen
*   Kwintessens B.V.
*   L.N. Schaffrath DigitalMedien GmbH
*   Land Tirol - DVT - Daten-Verarbeitung-Tirol GmbH
*   Leuchtfeuer Digital Marketing GmbH
*   LfdA - Labor für digitale Angelegenheiten GmbH
*   Lingner Consulting New Media GmbH
*   LOUIS INTERNET GmbH
*   mce.gouv.qc.ca
*   Marketing Factory Digital GmbH
*   mehrwert intermediale kommunikation GmbH
*   mellowmessage GmbH
*   Metropole de Lyon
*   MOSAIQ GmbH
*   network.publishing Möller-Westbunk GmbH
*   pick2webServices Magdalena Rybak
*   pietzpluswild GmbH
*   plan2net GmbH
*   ProPotsdam GmbH
*   punkt.de GmbH
*   queo GmbH
*   Sandstein Neue Medien GmbH
*   SITE'NGO
*   Snowflake Productions GmbH
*   Statistik Austria
*   Stratis
*   Stämpfli AG
*   SOS Software GmbH für Telekom
*   Südwestfalen IT
*   TWT Group GmbH
*   visol digitale Dienstleistungen GmbH
*   werkraum Digitalmanufaktur GmbH
*   WIND Internet BV
*   WTL InnoHub GmbH
*   wow! solution
*   XIMA MEDIA GmbH

How to Get Involved
===================

There are many ways to get involved with Apache Solr for TYPO3:

* Submit bug reports and feature requests on `GitHub <https://github.com/TYPO3-Solr/ext-solr>`__
* Ask or help or answer questions in our `Slack channel <https://typo3.slack.com/messages/ext-solr/>`__
* Provide patches through Pull Request or review and comment on existing `Pull Requests <https://github.com/TYPO3-Solr/ext-solr/pulls>`__
* Go to `www.typo3-solr.com <https://www.typo3-solr.com>`__ or call `dkd <http://www.dkd.de>`__ to sponsor the ongoing development of Apache Solr for TYPO3

Support us by becoming an EB partner:

https://shop.dkd.de/Produkte/Apache-Solr-fuer-TYPO3/

or call:

+49 (0)69 - 2475218 0
