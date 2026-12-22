# Core v0.13.0-rc.5 release preflight

Status: prepared for review on 2026-12-22. No tag, release, workflow dispatch, Packagist update, or deployment was performed.

## Verified state

- `origin/main` is `2f070d9a877e77b961dd43b4226b4a85f80f23a1`, the merge commit for PR #2. The original Core checkout contains unrelated local JWT and integration changes; this note and README edit were made in a clean worktree from that exact main commit.
- Main CI run `51141948433` completed successfully on that commit. Both `Composer, PHPStan, PHPUnit` and `Base and Core HTTP-CORS smoke` succeeded.
- The latest remote tag and GitHub Release is `v0.13.0-RC4`, pointing to `44563afe20609b593987b1057e67c431c276b2fb`, published 2026-11-20. The GitHub Release is marked non-prerelease and has an empty description, despite the RC suffix in its name.
- Two commits follow RC4 on `main`: the Node 24 GitHub Actions runtime update and PR #2's Base RC4 / Composer dependency modernization. PR #2 updates to Symfony Cache 8.2.2, Doctrine ORM 3.8.0, Monolog 3.14.0, PHPUnit 13.5.5, PHPStan 2.4.1, and Rector 2.9.7. The package's PHP requirement remains `>=8.5 <8.6`; the active Base acceptance image is RC4 on PHP 8.5.14.
- No remote `v0.13.0-rc.5` tag or GitHub Release exists. The only `v0.13.0*` remote tag found is RC4, so the proposed RC5 sequence does not collide with an existing release.
- Packagist currently publishes `winglet/core` as `v0.13.0-RC4` (Composer normalized version `0.13.0.0-RC4`) with MIT metadata and source `https://github.com/WingletPlatform/php-core.git` at the RC4 commit. Packagist also lists `dev-main`, but its source reference is `0ea764476d5a0a8edb9445df3258b5ae8c46c9a9`, behind GitHub `main` at `2f070d9a877e77b961dd43b4226b4a85f80f23a1`.
- GitHub hook metadata reports an active `web` hook with `push` and `repository_advisory` events; its host is `packagist.org`. The URL query/configuration was not displayed. A Packagist push integration is configured, but the current `dev-main` metadata is stale relative to GitHub `main`. Verify the Packagist listing after a future tag; use its authorized normal update action if the webhook has not refreshed it.
- Issue [#3](https://github.com/WingletPlatform/php-core/issues/3) remains open. The dual-JWT consumer integration is deferred for this RC and is required before 1.0; this release preflight does not mark that gate passed.

## Version and workflow

Recommend `v0.13.0-rc.5`. The existing **Prepare Core release tag** workflow accepts exactly lowercase `-rc.N` with a dot and is dispatched from `main`. Composer Semver 3.6.2 normalizes the prior tag to `0.13.0.0-RC4` and the proposal to `0.13.0.0-RC5`; both remote tags and Packagist metadata contain only the RC4 release. The prior GitHub Release uses `v0.13.0-RC4` without the dot and GitHub does not mark it as a prerelease. The proposed lower-case dotted RC5 spelling follows the current workflow and is a distinct RC sequence number. No tag should be created until this documentation PR is reviewed and merged and the release owner is ready to run the preflight.

Planned command after merge and final tag/main verification:

```sh
gh workflow run release.yml --ref main -f version=v0.13.0-rc.5
```

This command was not run. The workflow validates that `main` remains at the commit gated by that run and refuses an existing version tag. It runs the PHP/Composer gates and Base RC4 HTTP-CORS smoke before creating the tag. It does not create a GitHub Release or itself prove that Packagist has refreshed.

## Draft release notes

> Winglet.PHP Core v0.13.0-rc.5 updates the framework's stable dependency set, including Symfony Cache 8.2, Doctrine ORM 3.8, and the PHPUnit 13 development toolchain. It aligns container acceptance with Winglet.PHP Base v0.4.0-RC4 and PHP 8.5.14, and updates GitHub Actions runtime compatibility. Applications that constrain `symfony/cache` to 7.x must allow the 8.2 line before adopting this release candidate. The Core PHP requirement remains `>=8.5 <8.6`.

## Licensing and compatibility

The root `LICENSE` file contains the MIT license and retains its existing `Copyright 2026 Eventteri Oy` notice. `composer.json` declares SPDX identifier `MIT`, and the current Packagist listing reports MIT. The release workflow checks that the package license is non-empty and not `proprietary`; this precondition is met. No licensing text, copyright, Composer metadata, or release guard was changed.

The RC5 candidate's direct dependency on Symfony Cache is `^8.2`. Consumer applications that pin Symfony Cache 7.x may need to update their own dependency constraints as part of adopting this Core line. No PHP minimum, public API, database policy, or authentication behavior change is proposed by this documentation-only preflight.

## Readiness

**Documentation PR: GO for review.** Composer manifest validation passed, main CI passed on the exact current main commit, the changed README local links were checked, and `git diff --check` passed.

**Release dispatch: NO-GO until the documentation PR is reviewed and merged.** Afterward, confirm `main` has not advanced unexpectedly, run the exact workflow command above, inspect its exact-run results and tag, and confirm the Packagist listing has refreshed to the new tag. Issue #3 remains a required pre-1.0 acceptance item and is deferred for this RC.
