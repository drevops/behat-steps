# Releasing

Follow this guide to release a new version of Behat Steps. It's for maintainers with write access to the repository. To change the code, follow [CONTRIBUTING.md](CONTRIBUTING.md).

## What a release publishes

A version tag is 3 numbers with an optional suffix, such as `4.3.0` or `4.0.0-rc1`, with no `v`. A release attaches no files. Packagist reads the new version from the tag.

The `Draft release notes` workflow keeps a draft release on the **Releases** page. The draft holds a note for every pull request merged into `main`.

The `Release docs` workflow deploys the documentation site to [behat-steps.drevops.com](https://behat-steps.drevops.com) from every version tag. The site serves the newest stable release and, under `/v4` or `/v5`, the newest release of the other major version. [Publishing](docs/README.md#publishing) lists the GitHub Pages settings it needs.

## Release a version

You release from the repository's **Releases** page. When you publish the draft, GitHub creates the tag on `main`, and the new tag triggers `Release docs`.

To release a version:

1. On the **Releases** page, click **Edit** on the draft release.
2. Check the tag. The draft proposes the next minor version, such as `5.1.0`. Change the tag for a patch or a major release. `main` holds the 5.0 line, so the first stable version you release from it is `5.0.0`.
3. Optional: Edit the release notes.
4. Click **Publish release**. GitHub creates the tag.
5. On the **Actions** tab, open the `Release docs` run for the tag. Confirm that it passes and that the footer of [behat-steps.drevops.com](https://behat-steps.drevops.com) shows the new version.

To release a pre-release, set a tag with a suffix such as `5.0.0-rc1` and select **Set as a pre-release**. The site publishes the docs of a pre-release only until its major version has a stable release. So the docs of `5.0.0-rc1` are at `/v5`, and a `5.1.0-rc1` tag leaves the 5.0 docs in place.

Before the first 5.0 pre-release, release a 4.x version newer than `4.4.0`. The newest stable release builds the site, and `4.4.0` can't add the docs of another major version.

## Release a maintenance version

The `4.x` and `3.x` branches hold the maintenance lines. Release a 4.x version from `4.x` and never from `main`, because `main` takes the breaking changes of 5.0. [Supported versions](docs/content/README.md#supported-versions) says how long each line receives updates.

The `Draft release notes` workflow drafts from `main` only, so you write the notes of a maintenance version by hand.

To release a maintenance version:

1. On the **Actions** tab, confirm that the latest runs on the maintenance branch pass.
2. On the **Releases** page, click **Draft a new release**.
3. Enter the new tag, such as `4.4.1`, and set the target branch to the maintenance branch, such as `4.x`.
4. Write the release notes. Compare with the previous release of the same line, such as `4.4.0`.
5. If a stable release of a newer major exists, clear **Set as the latest release**.
6. Click **Publish release**. GitHub creates the tag.
7. For a 4.x version, open the `Release docs` run for the tag on the **Actions** tab. Confirm that it passes and that the 4.x pages on [behat-steps.drevops.com](https://behat-steps.drevops.com) show the change. They're at the root of the site until `5.0.0` is released, and under `/v4` after that.

The `3.x` branch has no `Release docs` workflow, so a 3.x tag publishes no documentation.

## Change the release process

The release workflows live in `.github/workflows`. When you change how a release starts or what it publishes, update this guide in the same pull request.
