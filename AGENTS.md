# AGENTS.md

Notes for coding agents and new contributors. The full guide is in [CONTRIBUTING.md](CONTRIBUTING.md).

## Supported versions

Only two release lines are maintained:

1. `main`: the latest TYPO3 LTS. Its version is the branch alias of `dev-main` in
   [composer.json](composer.json), e.g. `14.1.x-dev`. The second digit matters: it names the minor
   version that is released from `main`.
2. `release-<previous TYPO3 LTS>.<highest minor>.x`, e.g. `release-13.2.x`.

Older release branches get no more releases, e.g. `release-14.0.x`, `release-13.1.x` and `release-13.0.x`.
The only exceptions are zero-day vulnerabilities and fatal errors in main components.

Look up the current branch alias before you name a version or pick a target branch.
Do not open pull requests against branches that are no longer maintained.

## Target branches

- Bugfixes and features go to `main`. When they apply to the previous LTS as well,
  port them to the maintained `release-*` branch in a pull request of their own.
- A port that cannot be cherry-picked is adapted to the code of the target branch.
  Say so in the pull request.

## Security

- Never put a vulnerability into a public issue, pull request, commit message or discussion.
  See [SECURITY.md](SECURITY.md).
- Security fixes are prepared in the private repository and agreed with the maintainers before anything is pushed.

## Commits and pull requests

- Prefix the subject with the type: `[BUGFIX]`, `[TASK]`, `[FEATURE]`, `[DOCS]`, `[SECURITY]`.
  Add `[!!!]` before it for breaking changes, e.g. `[!!!][TASK]`.
- Keep each commit small and focused on one change.
- Reference the issue with `Fixes #<number>` or `Relates: #<number>`.

## Checks

Run the same checks as the CI before you open a pull request:

```bash
composer tests:lint-php
composer t3:standards:fix -- --diff --dry-run
composer tests:phpstan
composer tests:known-tests
composer tests:unit
composer tests:integration
```

- The Composer `bin-dir` is `.Build/bin`, not `vendor/bin`.
- The integration tests need a database and the Solr Docker image of this repository
  (`docker build -f Docker/SolrServer/Dockerfile .`), see [CONTRIBUTING.md](CONTRIBUTING.md).
- Add new tests to `Build/Test/known-tests.txt` with `composer tests:known-tests:update`.
  Keep only the lines of your own tests in the diff.
