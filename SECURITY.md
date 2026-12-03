# Security Policy

**Please do not report security issues in public issues, pull requests, discussions or Slack.**

## Reporting a vulnerability

Use [Report a vulnerability](https://github.com/TYPO3-Solr/ext-solr/security/advisories/new) on GitHub.
The report is visible only to you and the maintainers.

Please include the affected versions of EXT:solr, TYPO3 and Apache Solr, and the steps to reproduce the issue.

We review every report. Vulnerabilities in the extension code that fall under the [Vulnerability Reporting Rules](https://typo3.community/contribute/teams-committees/security/vulnerability-reporting-rules) are handed over to the [TYPO3 Security Team](https://typo3.community/contribute/teams-committees/security/security-in-typo3),
which coordinates the release, the security bulletin and the CVE.
Please keep the issue confidential until then.

All other reports are handled by the maintainers and receive no security bulletin and no CVE.

## Third-party libraries

Vulnerable third-party libraries ([CWE-1395](https://cwe.mitre.org/data/definitions/1395.html)) are fixed by us in a new release.
This applies to libraries bundled in the extension code and to the Composer dependencies, which the TER package for classic mode ships as well.
Please report them with the library, its version and the CVE.
A security bulletin is published only if the report demonstrates an exploit path through the extension.

## Supported versions

Security fixes are provided for the maintained release lines, see the
[version matrix](https://docs.typo3.org/p/apache-solr-for-typo3/solr/main/en-us/Appendix/VersionMatrix.html).
