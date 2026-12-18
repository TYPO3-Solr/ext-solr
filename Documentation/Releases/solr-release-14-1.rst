.. _releases-14-1:

=============
Releases 14.1
=============

Release 14.1.0
==============

This release is not published yet. The changes of the upcoming release are collected here.

Database
--------

*   The table ``tx_solr_statistics`` gets the index ``frequent_searches`` on ``root_pid``, ``language``,
    ``num_found`` and ``keywords``. It speeds up the frequent searches query on large statistics tables.
    Run the database analyzer (or ``vendor/bin/typo3 extension:setup``) after the update to create it.
    (`#4149 <https://github.com/TYPO3-Solr/ext-solr/issues/4149>`__)

All Changes
-----------

