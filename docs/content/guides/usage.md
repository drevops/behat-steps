---
title: Usage
sidebar_position: 2
description: Configure the traits your context holds or switch their checks off, and learn what happens to the content a scenario creates.
---

# Usage

This guide covers the traits inside your context day to day: how to configure them, how to switch a trait's checks off and what happens to the content your scenarios create. [Contexts](contexts.md) covers which context to extend and where your own steps go. If traits or backends are new to you, read [Key concepts](../concepts.md) first.

Your context is built out of traits, and the extension connects it to your site. The extension and the context answer different questions, and each trait reads from both:

| Layer | Answers | Scope |
| --- | --- | --- |
| The extension | How the package reaches the site, and what every trait defaults to | Per profile |
| The context | Which steps a suite gets, and which of those defaults it overrides | Per context |
| The trait | What a step does, and which options change it | Per trait |

[Configuration reference](configuration-reference.md) lists every option and tag. This page explains how they fit together.

## Configure a trait

Each configurable trait declares its own options, grouped under the trait's name in snake case. Their profile-wide defaults live under `steps`:

```php
->withExtension(new Extension(BehatStepsExtension::class, [
  'drupal' => ['drupal_root' => 'web'],

  'steps' => [
    'wait' => ['ajax_timeout' => 10],
    'watchdog' => ['fail_on_errors' => TRUE],
  ],
]));
```

Almost every project sets the `message` group. Its steps, such as `I should see the success message :message`, need the CSS selector your site prints that message in, and its `selectors` option has no default:

```php
'steps' => [
  'message' => ['selectors' => [
    'success' => '.messages.messages--status',
  ]],
],
```

`selectors` takes 1 selector per severity: `default`, `error`, `success` and `warning`. The steps that name no severity use `default`.

When a value has to differ between 2 suites of the same profile, put it in the context's `config` argument instead. A context accepts the groups of the traits it holds. `FeatureContext` inherits `JavascriptTrait` through `DrupalContext`, so it accepts the `javascript` group:

```php
$ui = (new Suite('ui'))
  ->withPaths('%paths.base%/tests/behat/features/ui')
  ->addContext(FeatureContext::class, [
    'config' => ['javascript' => ['fail_on_errors' => FALSE]],
  ]);
```

A single scenario opts out with the tag the option declares:

```gherkin
@javascript @js-errors
Scenario: The legacy report still renders
  Given I visit "/reports/legacy"
```

When `steps`, a context's `config` and a tag set the same option, the most specific wins. From least to most specific, they're `steps`, the context's `config`, a feature tag and a scenario tag. [Trait options](configuration.md#trait-options) states the full order. A trait's page under [Web steps](../web-steps/README.md) or [Drupal steps](../drupal-steps/README.md) lists its options beside its steps.

## Switch a trait off

2 options recur across the traits that carry hooks, and they mean different things:

- `enabled` turns the trait's hooks off entirely: nothing is collected, and no backend is bootstrapped on its account.
- `fail_on_errors` leaves the collection running and stops what it collects from failing the scenario.

If you never want a trait's check, turn it off once:

```php
'steps' => ['watchdog' => ['enabled' => FALSE]],
```

That beats tagging every feature file with `@behat-steps-skip:WatchdogTrait`.

A trait's hooks run around every scenario or step. To switch off every hook of a trait for 1 scenario or feature, add this tag:

```gherkin
@behat-steps-skip:TRAIT
```

`TRAIT` is the name of the trait, as in `@behat-steps-skip:EmailTrait`, and the tag works on the `Feature:` line as well as the `Scenario:` line. A skip tag whose value isn't shaped like a trait name, such as a hook method, stops the whole run before the scenario starts. So does a skip tag naming a trait that none of your suite's contexts compose, such as a misspelled one.

`WatchdogTrait` is the check you're most likely to meet first, because `DrupalContext` composes it. It reads the errors each scenario logged from the `watchdog` table, which only the core `dblog` module creates. It reads that table through `LogCapabilityInterface`, so it also needs a backend that provides that capability. Both `drupal` and `drush` do: the in-process backend queries the table, and the Drush backend runs `watchdog:show`.

Those are the trait's prerequisites, and it checks them when a scenario starts. Here's what happens with and without `dblog`:

| Watchdog check | `dblog` enabled | `dblog` not enabled |
| --- | --- | --- |
| On, the default | Reads the errors after the last step, and fails a scenario that logged one | Fails the scenario at its start, before any step runs |
| Off, through `watchdog.enabled` or `@behat-steps-skip:WatchdogTrait` | Reads nothing and bootstraps no backend | Reads nothing and bootstraps no backend |

Under a profile that lists no backend providing `LogCapabilityInterface`, such as `'backends' => ['blackbox']`, the scenario fails at its start the same way. The error names the prerequisite that doesn't hold and both fixes: meet it, or switch the trait off with `watchdog.enabled` or the skip tag. A scenario that uninstalls `dblog` itself starts with the table in place, so it fails at its last step instead.

Setting `fail_on_errors` to `FALSE` or tagging the scenario `@error` won't help with an unmet prerequisite. Both decide what happens to errors that were read, and without the table or a backend to read it through, there's nothing to read.

## Narrow the accessibility checks

`AccessibilityTrait` checks the whole page against every rule its tags select. When a page has violations you can't fix today, narrow the check and keep the threshold as it is, so a new violation still fails. Pick the option that matches the reason:

| Option | Use it when | In the reports |
| --- | --- | --- |
| `excluded_selectors` | Part of the page isn't yours to fix, such as an embedded chat widget | Nothing from that part appears |
| `disabled_rules` | A rule doesn't apply to your site at all | The rule doesn't appear |
| `baseline_file` | The violation is yours, and you plan to fix it | The violation appears as accepted, with your reason |

This profile sets all 3:

```php
'steps' => [
  'accessibility' => [
    'excluded_selectors' => ['.chat-widget'],
    'disabled_rules' => ['region'],
    'baseline_file' => 'tests/behat/accessibility-baseline.yml',
  ],
],
```

To narrow the checks for 1 context only, set the same options in its `config` argument. A list there replaces the profile's list.

The baseline file is a YAML list with an entry per known violation:

```yaml
- rule: color-contrast
  page: /events/*
  selector: .legacy-calendar
  reason: Replaced in the calendar rebuild.
```

| Key | Required | Holds |
| --- | --- | --- |
| `rule` | Yes | The axe-core rule ID, as the failure message and the reports show it |
| `page` | Yes | The page as the reports show it: the path with its query string, or the full URL for a page outside `base_url`. `*` stands for any characters, slashes included. Quote a value that starts with `*` |
| `selector` | No | A CSS selector. The entry accepts only elements that match it or sit inside a match. Without it, the entry accepts every violation of the rule on the page |
| `reason` | Yes | Why the violation is accepted |

An entry with a missing or unknown key fails the assessment. The baseline covers violations only, so a finding axe-core can't decide still fails a scenario tagged `@accessibility:strict`.

After the run, the console and the summary report list each stale entry, which is an entry that matched no violation. Stale entries don't fail the run. Each one has a status:

- `no violation matched`: a matching page was assessed and the entry accepted nothing on it. Before you delete the entry, check that its `selector` is valid and that the run checked its rule on the page in the same state, such as logged in.
- `no matching page was assessed`: the run never reached the page. Expect this status when you run only part of the suite.

## Reuse a value in later steps

Some values exist only after a scenario starts, such as the ID of an order the site created. Save the value under a name, then write that name as a `{{ name }}` token in any later step of the scenario:

```gherkin
When I send a REST GET request to "/api/orders/latest"
And I save the value of the JSON path "$.id" as "order_id"
And I visit "/orders/{{ order_id }}"
```

The following table lists the step for each source:

| Source | Step |
| --- | --- |
| A JSON response | `I save the value of the JSON path :path as :name` |
| The text of an element | `I save the text of the element :selector as :name` |
| An attribute of an element | `I save the value of the attribute :attribute of the element :selector as :name` |
| A form field | `I save the value of the field :field as :name` |
| The last command | `I save the command output as :name` |

These rules apply to every saved value:

- The token resolves in step arguments, table cells and multi-line text.
- The value lasts until the scenario ends. Saving under the same name again replaces it.
- The value is inserted as plain text after every other token has resolved. A saved `[relative:-1 day]` stays as those characters, and a token inside another token, such as `[relative:{{ offset }}]`, doesn't resolve.
- A saved value stays 1 word in `I run the command` and in the Drush steps, and the shell doesn't run it as code. When a command puts the value in a variable first, write that variable in double quotes, as in `"$n"`. Both fail when the value could become an option: when it starts with `-`, as a negative number does, or continues an option name, as in `--{{ name }}` or `-s{{ name }}`. A value after `=`, as in `--limit={{ name }}`, is safe.
- In `I run the command`, put each token before any command substitution such as `$(...)`, shell arithmetic or here-document. The step fails for a token after one.
- In `I run the command`, a saved value must be made of digits when the command evaluates a variable as arithmetic, as `$((...))`, `let` and `[[ $n -eq 1 ]]` do, or as a variable name, as `${!n}` does. The step fails for any other value.
- Keep values you don't control out of commands that evaluate their arguments, such as `sh -c` and `drush php:eval`.
- `I run the command` also fails for a token in a `[[ ]]` comparison with a numeric operator such as `-eq`, or in an array subscript. Compare numbers with `[ ]`.
- In a field cell of an entity table, a saved value is text. Its commas, quotes and semicolons don't separate values. In a field of the type `name`, the step fails for a saved value that holds a comma. Write each part of the name in the step, as in `family:"{{ family }}", given:"{{ given }}"`.
- In a file field, a file path or a file URI, a saved value can add names and directories below the path you write. The step fails when the value adds a URL scheme, an absolute path or a `..` segment.
- When a saved value starts a file path, the path must name a fixture. In a file field of an entity, it can also name a managed file. A file URI needs its scheme written in the step, as in `public://{{ name }}`.
- A step that creates a file at a URI holding a saved value fails when the site already has a file there.
- A saved value can't fill a file input. Without a real browser, it also can't fill a field when the browser driver finds a file input under the name of that field. In the path of a CSV file, it follows the same rule as in a file path.
- The rules for file paths and file inputs include Mink's own steps: `I attach the file "..." to "..."`, every form of `I fill in "..." with "..."` and `I fill in the following:`.
- On Selenium, BrowserKit and Chrome, a text field takes any saved value as text. On any other browser driver, a step that fills a form field with a saved value fails, unless the driver implements `TextInputDriverInterface`. So does a login as a user whose name or password holds one. The `I press the keys` steps send 1 character at a time, so they take a saved value on every driver that can press keys.
- In a list of roles or permissions, a saved value names 1 item. The step fails when the value holds a comma.
- In the `data` of a queue item, a saved value inside a JSON string is text. Outside a string, it can be a number, `true`, `false` or `null`.
- In a multipart field, write the `@` that sends a file in the step. An `@` at the start of a saved value is sent as text.
- In a JSON schema, write each `$ref` to another document in the step. The step fails when a saved value is part of one.
- An XSD or RelaxNG schema that holds a saved value can't include or import another document.
- A saved URL can point to any host. Before you visit it, check its host, because the browser can send the scenario's headers and credentials there. A REST request to a saved URL on another site [leaves them out](http-clients.md#what-the-rest-session-carries), and fails when it has a body or a table of query parameters.
- A name that `mapping.groups` configures is taken, so saving under it fails the step. Pick another name.
- A `{{ name }}` token that matches no saved value and no mapping fails the step in an argument or a table cell. It stays as written in multi-line text, in a scenario that skips `MappingTrait` and in a context without that trait.

To save a value from a step of your own, see [Save a value for later steps](../extending/steps.md#save-a-value-for-later-steps).

## Entities a scenario creates

### Automatic cleanup

The context registers every entity a scenario creates through a creation step or an `entityLifecycleCreate*()` helper. At the end of the scenario, it deletes them in reverse creation order, so a node goes before the term it references.

[Register what it creates](../extending/steps.md#register-what-it-creates) covers a step of your own that creates an entity itself.

To keep all entities after a scenario, add `@behat-steps-skip:EntityLifecycleTrait` to the scenario or feature. `@behat-steps-skip:AuthTrait` does the same for users and roles.

To keep only the entities of 1 type, add `@behat-steps-entity-cleanup-skip:ENTITY_TYPE_ID`, such as `@behat-steps-entity-cleanup-skip:media`. Repeat the tag to keep several types.

To keep what a whole run creates, set `BEHAT_STEPS_DISABLE_CLEANUP`, as [Environment variables](configuration-reference.md#environment-variables) describes.

### Entities created through the UI

Automatic cleanup knows only the entities your steps register. A node that a scenario creates by submitting a form isn't registered, so it stays on the site, where it shows up in listings and a later run can find it by title. To delete those too, name the entity type in a `@behat-steps-entity-cleanup:ENTITY_TYPE_ID` tag:

```gherkin
@behat-steps-entity-cleanup:node
Scenario: Editor creates an article
  Given I am logged in as a user with the role "editor"
  When I visit "/node/add/article"
  And I fill in "Title" with "Launch"
  And I press the button "Save"
  Then I should see the success message "Article Launch has been created."
```

The tag works on a scenario or a feature. Repeat it to clean up several types. Before the first step, it records the type's highest ID. After the scenario, whether it passed or failed, it deletes every entity of the type with a higher ID. An entity that existed before the scenario has a lower ID, so the tag doesn't select it.

Before you add the tag, check these:

- **Nothing else creates entities on the site while the scenario runs.** The tag can't tell who created an entity, so on a shared site it also deletes what a colleague created in the meantime. When several Behat processes run against 1 database, 1 process deletes the entities another is still using. Give each process its own database, or leave the tag off.
- **The entity type has integer IDs.** Content entities such as `node`, `taxonomy_term`, `media`, `user` and `webform_submission` do. A config entity such as `node_type` or `menu` has a machine name, so the tag fails the scenario at its start, as it does for a type that doesn't exist.
- **The module that provides the type is enabled before the scenario starts.** A module that a `@module:` tag installs for the scenario might come too late for the tag to find its entity types.
- **Deleting the entity is safe for what depends on it.** Drupal deletes some dependents along with an entity, whatever their age. Deleting a user deletes the content they own, and deleting a term deletes the child terms that have no other parent.

The switches that keep registered entities apply here as well: `BEHAT_STEPS_DISABLE_CLEANUP`, `@behat-steps-skip:EntityLifecycleTrait`, and `@behat-steps-entity-cleanup-skip:ENTITY_TYPE_ID` for the same type.

### Several entities with the same title

When several entities share the title, label, name or description a step names, the step acts on the newest one. If your scenario created 1 of them, that's the one it acts on, even on a site that already holds a page called "About us". If it created none, the step acts on the newest of the entities already there.

- Nodes, terms, media, content blocks, menu links and ECK entities are compared by ID, which only grows when an entity is created, so the highest ID wins. Saving an older entity again doesn't make it newer.
- Blocks and menus have machine names rather than numeric IDs, so the one the scenario created last wins. When the scenario created none of them, the machine name that comes last in natural order wins, so `block_10` beats `block_2`.
- A `... does not exist` step removes every match, and a step that only checks whether an entity exists, such as `the :content_type content with the title :title should not exist`, looks at every match.

## Where to next

For a value no option reaches, [Go further than the options](../extending/steps.md#go-further-than-the-options) shows how to override the trait's own seam in your context, and the rest of [Extending the step vocabulary](../extending/steps.md) covers steps of your own.
