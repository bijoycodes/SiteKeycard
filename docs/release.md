# Make a release zip

In a terminal, in the plugin folder:

```bash
composer export
```

This makes `release/sitekeycard-<version>.zip`, for example `release/sitekeycard-1.0.0.zip`. Inside is one folder, `sitekeycard/`, so WordPress installs it under the right name.

The command builds the screens, prepares the autoloader and makes the zip. It needs Composer, npm and one time `npm install`.

## A new version

1. Change the version in all three places: `Version` and the constant in `sitekeycard.php`, and `Stable tag` in `readme.txt`.
2. Write what changed in [changelog.md](changelog.md) and in the changelog of `readme.txt`.
3. Run `composer export`.
4. Test the zip on another site: **Plugins → Add New Plugin → Upload Plugin**.
5. Commit and push, then put the zip on GitHub as a release, with the version as the tag:

```bash
gh release create v1.0.0 release/sitekeycard-1.0.0.zip --title "SiteKeycard 1.0.0" --notes "What changed"
```

The zips are on the [releases page](https://github.com/bijoycodes/SiteKeycard/releases). Tell people to download `sitekeycard-<version>.zip`, not "Source code": that one has another folder name and files that a site does not need.

Zips of older versions stay in `release/`. The same version again replaces its zip.

## Rules

- The name is always `<plugin>-<version>.zip`. The script reads both from the main file, so nobody types them.
- What is in `.distignore` stays out, and so do hidden files. `docs/`, `src/` and `node_modules/` are not in the zip.
- `release/` is not in Git.

## When it stops

| Message | Do this |
| ------- | ------- |
| the plugin has version …, but the … is … | Give all three places the same version |
| … is missing | Run `npm install` and `composer install`, then try again |
