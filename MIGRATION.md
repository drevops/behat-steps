# Migrating from 4.x to 5.0

Follow this guide to move a project from the latest 4.x release of Behat Steps to 5.0. If your project is on 3.x, move it to 4.x first with the [3.x to 4.0 guide](https://github.com/drevops/behat-steps/blob/4.x/MIGRATION.md).

## Before you update

4.x stops a run that uses a setting or a tag left over from 3.x, and its error names the replacement. 5.0 has no such check, and it ignores most of these names without an error. Your suite has to pass on the latest 4.x before you update:

1. Update to the latest 4.x release:

   ```bash
   composer require --dev drevops/behat-steps:^4
   ```

2. Search all your feature files for `@driver:` and replace each tag with its `@backend:` form. 4.x checks only the scenarios that run, so a scenario that a tag filter leaves out keeps the old tag.
3. Run your full suite with every Behat profile your project has, because 4.x checks only the settings of the profile that runs.
4. Replace each name that an error reports, then run the suite again until it passes.

The following table lists the names that 4.x reports. A dotted path names a nested key, so `text.login` is `login` under `text`:

| Name | Replacement | In 5.0, the old name |
| --- | --- | --- |
| `@driver:NAME` tag | `@backend:NAME` tag | Has no effect. The scenario runs on the backends in their configured order |
| `drivers` | `backends` | Fails with `Unrecognized option "drivers" under "behat_steps"` |
| `selectors.messages` | `steps.message.selectors` | Has no effect |
| `text.log_in` | `text.login` | Has no effect |
| `text.log_out` | `text.logout` | Has no effect |

## Update Drupal and Drush

5.0 raises the lowest versions of Drupal and Drush. Update both on your site before you update Behat Steps:

| Package | Lowest version in 4.x | Lowest version in 5.0 | On an older version |
| --- | --- | --- | --- |
| Drupal | 11.4 | 11.5 | The `drupal` backend fails with `Unsupported Drupal core version ... Drupal 11.5 or higher is required.` |
| Drush, for the `drush` backend | 13, or 13.7.4 on Drupal 11.5 | 13.7.4 | Drush can't cancel a user on Drupal 11.5, so a scenario that creates users fails |

## Update the optional packages

5.0 raises the lowest version of 2 packages that only some projects install. Update the ones your project uses together with Behat Steps:

- `softcreatr/jsonpath`, for the JSON path steps. 5.0 supports version 2 only, which reads some paths differently, as [Check your JSON paths](#check-your-json-paths) lists.
- `dmore/chrome-mink-driver`, which `dmore/behat-chrome-extension` installs. Composer doesn't install a version older than 2.11.2 beside 5.0.

### Check your JSON paths

Plain paths such as `$.user.roles[0]`, wildcards, slices and filters such as `$.items[?(@.id == 1)]` select the same values on version 2.

The paths in the following table still run, but select something else. Search your feature files for them first. `Then the JSON path "$.items.0" should not exist` passes on version 2 even when the item exists:

| Path | What it selects on version 2 | Replacement |
| --- | --- | --- |
| `$.items.0` | Nothing | `$.items[0]` |
| `$.items.length` | Nothing | The step `Then the JSON path "$.items" should have "3" elements` |
| `$.items[?(@.tags.length == 2)]` | Nothing | `$.items[?(length(@.tags) == 2)]`, on version 2.1 or newer |
| `$.items[?(@.sku != 'A')]` | The items with another `sku` and the items with none | `$.items[?(@.sku && @.sku != 'A')]` |
| `$.items[-9]`, on an array with fewer than 9 items | Nothing. Version 0.10 selects every item | `$.items[*]` |

The paths in the following table fail on version 2 with the error `The JSON path "..." is invalid`:

| Path | Replacement |
| --- | --- |
| `.name` or `$name` | `$.name` |
| `$[name]` or `$.['name']` | `$['name']` |
| `$.user.` | `$.user` |
| `$.items[(@.length-1)]` | `$.items[-1]` |
| `$.items[?(@.id = 1)]` | `$.items[?(@.id == 1)]` |
| `$.items[?(@.id <> 1)]` | `$.items[?(@.id != 1)]` |
| `$.items[?(@.id in [1, 2])]` | `$.items[?(@.id == 1 \|\| @.id == 2)]` |
| `$.items[?(@.sku =~ /A/)]` | `$.items[?(search(@.sku, 'A'))]`, on version 2.1 or newer |
