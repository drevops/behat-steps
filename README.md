<p align="center">
  <a href="https://behat-steps.drevops.com" rel="noopener"><img width=200px height=200px src="logo.png" alt="Behat Steps logo"></a>
</p>

<h1 align="center">Behat Steps</h1>

<h3 align="center">A collection of Behat steps for PHP and Drupal projects</h3>

<div align="center">

[![GitHub Issues](https://img.shields.io/github/issues/drevops/behat-steps.svg)](https://github.com/drevops/behat-steps/issues)
[![GitHub Pull Requests](https://img.shields.io/github/issues-pr/drevops/behat-steps.svg)](https://github.com/drevops/behat-steps/pulls)
[![Test](https://github.com/drevops/behat-steps/actions/workflows/test.yml/badge.svg)](https://github.com/drevops/behat-steps/actions/workflows/test.yml)
[![codecov](https://codecov.io/gh/drevops/behat-steps/graph/badge.svg?token=0UFU5VNNPI)](https://codecov.io/gh/drevops/behat-steps)
![GitHub release (latest by date)](https://img.shields.io/github/v/release/drevops/behat-steps)
![LICENSE](https://img.shields.io/github/license/drevops/behat-steps)
![Renovate](https://img.shields.io/badge/renovate-enabled-green?logo=renovatebot)
[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/drevops/behat-steps/badge)](https://scorecard.dev/viewer/?uri=github.com/drevops/behat-steps)

[![Total Downloads](https://poser.pugx.org/drevops/behat-steps/downloads)](https://packagist.org/packages/drevops/behat-steps)

[![Vortex Ecosystem](https://img.shields.io/badge/%F0%9F%8C%80-Vortex%20Ecosystem-2C5A68?style=for-the-badge&labelColor=65ACBC)](https://github.com/drevops/vortex)

[![Join our community](https://img.shields.io/badge/Join%20our%20community-Slack-4A154B?style=for-the-badge&logo=slack&logoColor=white)](https://drupal.slack.com/archives/C4T2JHG9K)

[Read the documentation](https://behat-steps.drevops.com) for the latest release, or the [development documentation](https://main--behat-steps-docs.netlify.app/) built from `main`.
</div>

---

[Behat](https://behat.org) lets you write tests as plain-English scenarios, then runs them against your site:

```gherkin
Feature: Contact page

  Scenario: Visitor finds the contact page
    When I visit "/contact"
    Then the response status code should be 200
    And I should see the heading "Contact"
```

Behat runs a step only when PHP code stands behind it. Behat Steps is that code, already written and tested. It ships steps that work on any website and steps that only mean something on a Drupal site. Every step is a thin wrapper over named helpers, which your own steps can call too.

## Features

- [Web](https://behat-steps.drevops.com/web-steps) and [Drupal](https://behat-steps.drevops.com/drupal-steps) steps for pages, forms, APIs, email, caches, content and more, with an example for each.
- [Helpers](HELPERS.md) behind every step, for the steps you write in your project's own words.
- [Backends](https://behat-steps.drevops.com/guides/configuration#backend-resolution) picked by capability, so a step runs in-process or through Drush.
- Support for Behat 3.33+ and Behat 4, Drupal 11.5 and 12, and PHP 8.3 to 8.5.
- BrowserKit, Selenium and Chrome DevTools [browser drivers](https://behat-steps.drevops.com/installation#javascript-browser-drivers).
- [Cleanup](https://behat-steps.drevops.com/guides/usage#entities-a-scenario-creates) of the entities a scenario creates.
- Step and helper references in the package for [AI coding agents](https://behat-steps.drevops.com/guides/ai-assistants), and a skill the agent follows to write your own steps on the helpers.

## Installation

In your project's root, run the following command:

```bash
composer require --dev drevops/behat-steps:^4
```

The command also installs Behat, Mink and the rest of what the steps run on. Some suites need an extra package, which Behat Steps lists under `suggest` in its `composer.json`:

<!-- cspell:ignore dmore justinrainbow lullabot phpserver softcreatr -->

- `softcreatr/jsonpath` and `justinrainbow/json-schema` for the JSON path and JSON schema steps.
- `lullabot/mink-selenium2-driver` or `dmore/behat-chrome-extension` for `@javascript` scenarios, which drive a real browser.
- `drevops/behat-phpserver` for scenarios that [mock the external services](https://behat-steps.drevops.com/guides/mocking-services) your site calls.

Follow the [Quick start](https://behat-steps.drevops.com/quick-start) from here to a passing scenario. [Installation](https://behat-steps.drevops.com/installation) covers the optional dependencies and the JavaScript browser drivers. New to Behat? [Key concepts](https://behat-steps.drevops.com/concepts) explains its moving parts in plain words.

## Migrating from 3.x

[The 3.x to 4.0 guide](https://github.com/drevops/behat-steps/blob/4.x/MIGRATION.md) lists the changes from 3.14 to 4.0, and an AI coding agent can apply them for you. [Migrating from 3.x](https://behat-steps.drevops.com/migrating) shows how. To move a 4.x project to 5.0, follow [MIGRATION.md](MIGRATION.md).

## Writing tests with AI assistants

The step and helper references ship with the package as [STEPS.md](STEPS.md) and [HELPERS.md](HELPERS.md), so a coding agent in your project reads them from `vendor/drevops/behat-steps/`. The [create-behat-step](skills/create-behat-step/SKILL.md) skill ships beside them. Describe a step, and your agent writes it on the helpers, in a trait your own context uses. [Writing tests with AI assistants](https://behat-steps.drevops.com/guides/ai-assistants) has a snippet for your `CLAUDE.md` or `AGENTS.md`, and shows how to install the skill.

## Contributing

Contributions are welcome. [CONTRIBUTING.md](CONTRIBUTING.md) holds the rules for code in this repository and the local development setup. The documentation site's [Contributing](https://behat-steps.drevops.com/contributing) section walks through a code change and writing the docs. [RELEASING.md](RELEASING.md) lists the steps to release a version.

## Security

To report a vulnerability privately, follow [SECURITY.md](SECURITY.md). It also lists the versions that get security fixes.

---
_This repository was created using the [Scaffold](https://getscaffold.dev/) project template_
