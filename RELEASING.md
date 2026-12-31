# Releasing

Follow this guide to release a new version of Behat Steps. It's for maintainers with write access to the repository. To change the code, follow [CONTRIBUTING.md](CONTRIBUTING.md).

## What a release publishes

A version tag is 3 numbers with an optional suffix, such as `4.3.0` or `4.0.0-rc1`, with no `v`. A release attaches no files. Packagist reads the new version from the tag.

The `Draft release notes` workflow keeps a draft release on the **Releases** page. The draft holds a note for every pull request merged into `main`.

The `Release docs` workflow deploys the documentation site to [behat-steps.drevops.com](https://behat-steps.drevops.com) from every pushed tag, unless a stable release of a newer major exists. [Publishing](docs/README.md#publishing) lists the GitHub Pages settings it needs.

## Release a version

You release from the repository's **Releases** page. When you publish the draft, GitHub creates the tag on `main`, and the new tag triggers `Release docs`.

To release a version:

1. On the **Releases** page, click **Edit** on the draft release.
2. Check the tag. The draft proposes the next minor version, such as `5.1.0`. Change the tag for a patch or a major release. `main` holds the 5.0 line, so the first stable version you release from it is `5.0.0`.
3. Optional: Edit the release notes.
4. Click **Publish release**. GitHub creates the tag.
5. On the **Actions** tab, open the `Release docs` run for the tag. Confirm that it passes and that the footer of [behat-steps.drevops.com](https://behat-steps.drevops.com) shows the new version.

To release a pre-release, set a tag with a suffix such as `5.0.0-rc1` and select **Set as a pre-release**.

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
7. For a 4.x version, open the `Release docs` run for the tag on the **Actions** tab. Until `5.0.0` is released, the run publishes the documentation. After that, confirm that it skips the `Build docs` and `Deploy docs` jobs and that the footer of [behat-steps.drevops.com](https://behat-steps.drevops.com) still shows the newer version.

The `3.x` branch has no `Release docs` workflow, so a 3.x tag never publishes the documentation.

## Change the release process

The release workflows live in `.github/workflows`. When you change how a release starts or what it publishes, update this guide in the same pull request.
