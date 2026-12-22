# PHP Core RC4 and dependency refresh

Status: implemented locally; repository CI has not yet run on GitHub.

## Runtime alignment

The runtime smoke and related Core integration scripts now default to Winglet.PHP Base v0.4.0-RC4, pinned to OCI index digest `sha256:43ed4b43f06ebdbf7cf83a827fd16c064e3a9d55fd98a6f53e131f78c30f98b2`. The index resolves to linux/amd64 manifest `sha256:c907227cc88e3f38177d26cc4e07d11a955ef6091b1e45c46f3d16eca823d16d`. The published image was pulled and inspected locally; its image ID equals the index digest and it runs PHP 8.5.14.

CI and the release workflow now select PHP 8.5.14. Core's supported library range remains `>=8.5 <8.6`, and Composer's resolution platform remains PHP 8.5.0. These settings keep the advertised 8.5 compatibility floor separate from the pinned runtime patch.

## Dependency changes

| Package | Previous | Selected | Manifest constraint |
| --- | ---: | ---: | --- |
| doctrine/orm | 3.7.6 | 3.8.0 | `^3.8` |
| monolog/monolog | 3.12.1 | 3.14.0 | `^3.14` |
| symfony/cache | 7.4.23 | 8.2.2 | `^8.2` |
| phpstan/phpstan | 2.3.5 | 2.4.1 | `^2.4` |
| phpunit/phpunit | 12.5.43 | 13.5.5 | `^13.5` |
| rector/rector | 2.8.4 | 2.9.7 | `^2.9` |
| squizlabs/php_codesniffer | 4.0.4 | 4.0.4 | `^4.0` |

The lockfile also updates Doctrine DBAL 4.5.0 to 4.6.0, Doctrine Collections 3.1.0 to 3.1.1, Symfony Console/string/var-exporter 8.1 to 8.2, Symfony polyfills 1.43 to 1.44, nikic/php-parser 5.9.0 to 5.10.0, and the PHPUnit 13 dependency family. Composer reports no outdated direct or transitive packages after resolution. Packages added to or removed from the lockfile are resolver changes for PHPUnit 13; no production DB or application API policy was changed.

Moving Symfony Cache from 7.4 to 8.2 closes Composer advisories CVE-2026-149637 and CVE-2026-149635, both reported against the previous 7.4.23 lock. The initial `composer audit` found these two high severity advisories; the final audit found none. The Symfony 8 `ArrayAdapter` constructor removed `$storeSerialized`. The `none` cache branch now uses `deepClone: false`, preserving the previous in-memory reference behavior, with a regression test.

## Verification

- Baseline on `origin/main` commit `0ea7644`: `composer check-platform-reqs` passed; `composer test` passed (201 tests, 795 assertions); Composer audit found the two Symfony Cache advisories above.
- Final host checks on PHP 8.5.9: `composer validate --no-interaction --strict`, `composer install --no-interaction --prefer-dist --no-progress --no-scripts`, `composer check-platform-reqs`, `composer audit --no-interaction`, `composer outdated --direct --no-interaction`, and `composer outdated --no-interaction` passed. No dependencies were outdated; audit reported no advisories.
- `composer phpstan` passed with no errors; `composer phpunit` passed (202 tests, 797 assertions).
- PHP lint passed for `src`, `tests`, `resources/config`, and `bin`. `git diff --check` and shell syntax checks for the three integration scripts passed.
- The exact RC4 image passed clean Composer dev and no-dev installs and platform checks on PHP 8.5.14. PHPStan and PHPUnit passed inside RC4 (202 tests, 797 assertions).
- `scripts/http-integration-smoke.sh` passed against the pinned RC4 digest. It verified PHP 8.5.14 in CLI and Apache, route dispatch, controlled 500 handling, response headers, and allowed/denied CORS cases. `--simplexml-strict` also passed its isolated GH-24488 probe.
- `scripts/wing-identity-core-http-integration.sh` passed when invoked through Bash using its pinned Identity source commit. It verified legacy token issuance and expected HTTP outcomes for valid, invalid, expired, low-level, and closed-state tokens. It does not start database-backed login or session close services.

No database service or DB-backed integration harness is configured in this repository. `scripts/dual-jwt-producer-http-integration.sh` could not run because its required `../../winglet.net/winglet.identity` source checkout is absent. The PHPStan container attempt against a read-only source mount first failed because the configured cache directory is under `var/`; rerunning with the isolated worktree writable passed. GitHub-hosted CI has not been run from this local branch.

## Scope and delivery

Work was based on `origin/main` commit `0ea7644` in branch `codex/rc-dependency-refresh-20261222`. The original checkout's pre-existing JWT and script changes were left untouched. No PHP minimum, public API, database support, authentication contract, or production service was changed. No release tag or deployment was created.
