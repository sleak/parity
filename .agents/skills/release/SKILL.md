---
name: release
description: >-
  Cuts a Parity release: changelog, checks, an annotated v-tag, and the GitHub
  release workflow. Use when releasing, tagging, publishing, or bumping
  Parity, or when the user mentions a version, changelog, Packagist, or
  dist/parity.js.
---

# Release Parity

The package version is the git tag. `composer.json` and `package.json` have no version field. Do not add one. `package.json` stays private and named `@adamalexandersson/parity`.

`src/Schema/Version.php` `CURRENT` is the schema version (`1.0`). Leave it when the package version changes. PHP is `^8.4` and the Illuminate packages are `^13.0`.

## Before the commit

1. Release from `main`. The tree is clean apart from the release edits.
2. In `CHANGELOG.md`, move `## [Unreleased]` into `## [x.y.z] - YYYY-MM-DD`. Leave an empty `## [Unreleased]` section. Keep Added, Changed, Deprecated, and Fixed.
3. When editor source changed, run `npm test` and `npm run build`, and commit `dist/parity.js`.
4. Run `composer test`, `vendor/bin/pint --test`, and `composer analyse`.
5. `composer.lock` is gitignored. Do not commit it.

Use the version the user named. Otherwise pick the next semantic version from the changelog: patch for fixes, minor for compatible additions, major for breaks.

## Tag

Annotated tag, `v` prefix, same number as the changelog heading.

```bash
git tag -a vX.Y.Z -m "Release Parity X.Y.Z."
git push origin HEAD
git push origin vX.Y.Z
```

Push the commit, then the tag. Do not move, delete, or force-push a tag that is already on origin.

## After the tag

`.github/workflows/release.yml` runs on `v*`. It tests, rebuilds `dist/parity.js`, and opens the GitHub release with `parity.zip` and `dist/parity.js`. Do not create that release with `gh release create`. Packagist reads the tag, not the zip.

Watch the Release workflow. Fix a failed run with a new commit and a new tag.
