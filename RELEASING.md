# Releasing

Follow this guide to release a new version of Behat Steps. It's for maintainers with write access to the repository. To change the code, follow [CONTRIBUTING.md](CONTRIBUTING.md).

## What a release publishes

A version tag is 3 numbers with an optional suffix, such as `4.3.0` or `4.0.0-rc1`, with no `v`. A release attaches no files. Packagist reads the new version from the tag.

The `Draft release notes` workflow keeps a draft release on the **Releases** page. The draft holds a note for every pull request merged into `main`.

The `Release docs` workflow deploys the documentation site to [behat-steps.drevops.com](https://behat-steps.drevops.com) from every pushed tag. [Publishing](docs/README.md#publishing) lists the GitHub Pages settings it needs.

## Release a version

You release from the repository's **Releases** page. When you publish the draft, GitHub creates the tag on `main`, and the new tag triggers `Release docs`.

To release a version:

1. On the **Releases** page, click **Edit** on the draft release.
2. Check the tag. The draft proposes the next minor version, such as `4.3.0`. Change the tag for a patch or a major release.
3. Optional: Edit the release notes.
4. Click **Publish release**. GitHub creates the tag.
5. On the **Actions** tab, open the `Release docs` run for the tag. Confirm that it passes and that the footer of [behat-steps.drevops.com](https://behat-steps.drevops.com) shows the new version.

To release a pre-release, set a tag with a suffix such as `4.0.0-rc1` and select **Set as a pre-release**.

To release a `3.x` LTS version, click **Draft a new release** and set the target branch to `3.x`. The `Draft release notes` workflow drafts from `main` only, so write the notes by hand.

## Change the release process

The release workflows live in `.github/workflows`. When you change how a release starts or what it publishes, update this guide in the same pull request.
