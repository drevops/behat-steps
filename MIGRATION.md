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
