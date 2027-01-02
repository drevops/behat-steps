# Available steps

When no step says what a scenario needs, an AI coding agent can write a step of your own on the helpers with the `create-behat-step` skill, in [skills/create-behat-step/SKILL.md](skills/create-behat-step/SKILL.md).

## Index of Web steps

| Class | Description |
| --- | --- |
| [AccessibilityTrait](#accessibilitytrait) | Assess accessibility of rendered pages. |
| [AccessTrait](#accesstrait) | Check which pages the visitor has access to. |
| [AutocompleteTrait](#autocompletetrait) | Type in autocomplete fields and pick from their suggestions. |
| [BasicAuthTrait](#basicauthtrait) | Keep HTTP basic authentication applied across session resets. |
| [BrowserTimeTrait](#browsertimetrait) | Set the time and the timezone a page's JavaScript reads in the browser. |
| [CommandTrait](#commandtrait) | Run local shell commands and assert on their result. |
| [CookieTrait](#cookietrait) | Set, remove and assert browser cookies. |
| [CsvTrait](#csvtrait) | Assert the columns, rows and values of CSV files. |
| [DateTrait](#datetrait) | Convert relative date expressions into timestamps or formatted dates. |
| [DiagnosticsTrait](#diagnosticstrait) | Append on-failure diagnostics to the failure message of any failed step. |
| [DropzoneTrait](#dropzonetrait) | Simulate a real multi-file drag-and-drop gesture onto a Dropzone target. |
| [ElementTrait](#elementtrait) | Interact with HTML elements using CSS selectors and DOM attributes. |
| [FieldTrait](#fieldtrait) | Manipulate form fields and verify widget functionality. |
| [FileDownloadTrait](#filedownloadtrait) | Test file download functionality with content verification. |
| [IframeTrait](#iframetrait) | Switch between iframes and the root document. |
| [JavascriptTrait](#javascripttrait) | Automatically detect JavaScript errors during test execution. |
| [JsonTrait](#jsontrait) | Assert JSON responses with path, document and schema checks. |
| [KeyboardTrait](#keyboardtrait) | Simulate keyboard interactions in the browser. |
| [LinkTrait](#linktrait) | Verify link elements with attribute and content assertions. |
| [MappingTrait](#mappingtrait) | Replace `{{ Key }}` tokens in step arguments and table cells. |
| [MessageTrait](#messagetrait) | Assert status, error, warning and success messages rendered on the page. |
| [MetatagTrait](#metatagtrait) | Assert `<meta>` tags and head/SEO markup in page markup. |
| [ModalTrait](#modaltrait) | Interact with and assert modals. |
| [PageHealthTrait](#pagehealthtrait) | Check a site for broken pages, redirects, crawler rules and images. |
| [PathTrait](#pathtrait) | Navigate and verify paths with URL validation. |
| [RandomTrait](#randomtrait) | Replace random-value tokens in step arguments and table cells. |
| [RegionTrait](#regiontrait) | Interact with and assert against named page regions. |
| [ResponseTrait](#responsetrait) | Verify HTTP response headers. |
| [ResponsiveTrait](#responsivetrait) | Test responsive layouts with viewport control. |
| [RestTrait](#resttrait) | Test REST APIs with lightweight steps. |
| [StorageTrait](#storagetrait) | Set, remove and assert the browser's local and session storage items. |
| [TableTrait](#tabletrait) | Interact with HTML table elements and assert their content. |
| [WaitTrait](#waittrait) | Wait for time to pass, AJAX to finish or the page to change. |
| [XmlTrait](#xmltrait) | Assert XML responses with element and attribute checks. |

## Index of Drupal steps

| Class | Description |
| --- | --- |
| [Drupal\BatchTrait](#drupalbatchtrait) | Wait for Drupal's Batch API to finish. |
| [Drupal\BigPipeTrait](#drupalbigpipetrait) | Wait for Drupal BigPipe placeholders to be replaced on JavaScript scenarios. |
| [Drupal\BlockTrait](#drupalblocktrait) | Manage Drupal blocks. |
| [Drupal\CacheTrait](#drupalcachetrait) | Invalidate Drupal caches, check page caching and run cron. |
| [Drupal\ConfigOverrideTrait](#drupalconfigoverridetrait) | Disable Drupal config overrides from settings.php during a scenario. |
| [Drupal\ConfigTrait](#drupalconfigtrait) | Assert and set stored Drupal configuration values with automatic revert. |
| [Drupal\ContentBlockTrait](#drupalcontentblocktrait) | Manage Drupal content blocks. |
| [Drupal\ContentTrait](#drupalcontenttrait) | Manage Drupal content with workflow and moderation support. |
| [Drupal\DraggableviewsTrait](#drupaldraggableviewstrait) | Order items in the Drupal Draggable Views. |
| [Drupal\DrushTrait](#drupaldrushtrait) | Run Drush commands and assert their output. |
| [Drupal\EckTrait](#drupalecktrait) | Manage Drupal ECK entities of an existing entity type and bundle. |
| [Drupal\EmailTrait](#drupalemailtrait) | Test Drupal email functionality with content verification. |
| [Drupal\EntityTrait](#drupalentitytrait) | Create entities of a type that has no dedicated trait, and reference them. |
| [Drupal\FileTrait](#drupalfiletrait) | Manage Drupal file entities with upload and storage operations. |
| [Drupal\LanguageTrait](#drupallanguagetrait) | Create the languages a scenario needs. |
| [Drupal\MediaLibraryTrait](#drupalmedialibrarytrait) | Fill in media fields through the media library dialog. |
| [Drupal\MediaTrait](#drupalmediatrait) | Manage Drupal media entities with type-specific field handling. |
| [Drupal\MenuTrait](#drupalmenutrait) | Manage Drupal menus and menu links. |
| [Drupal\ModuleTrait](#drupalmoduletrait) | Enable and disable Drupal modules with automatic state restoration. |
| [Drupal\ParagraphsTrait](#drupalparagraphstrait) | Manage Drupal paragraphs entities with structured field data. |
| [Drupal\QueueTrait](#drupalqueuetrait) | Manage and assert Drupal queue state. |
| [Drupal\RedirectTrait](#drupalredirecttrait) | Manage Drupal redirect entities provided by the contrib `redirect` module. |
| [Drupal\SearchApiTrait](#drupalsearchapitrait) | Run Drupal Search API indexing and cron hooks. |
| [Drupal\StateTrait](#drupalstatetrait) | Manage and assert Drupal State API values with automatic revert. |
| [Drupal\TaxonomyTrait](#drupaltaxonomytrait) | Manage Drupal taxonomy terms with vocabulary organization. |
| [Drupal\TestmodeTrait](#drupaltestmodetrait) | Configure Drupal Testmode module for controlled testing scenarios. |
| [Drupal\TimeTrait](#drupaltimetrait) | Control system time in tests using Drupal state overrides. |
| [Drupal\UserTrait](#drupalusertrait) | Manage Drupal users with role and permission assignments. |
| [Drupal\WatchdogTrait](#drupalwatchdogtrait) | Assert Drupal does not trigger PHP errors during scenarios using Watchdog. |
| [Drupal\WebformTrait](#drupalwebformtrait) | Manage Drupal webforms. |


---

## AccessibilityTrait

[Source](src/Steps/Web/AccessibilityTrait.php), [Example](tests/behat/features/accessibility.feature)

>  Assess accessibility of rendered pages.
>  <br/><br/>
>  Supported tags:
>  - `@accessibility`                          Auto-mode, default threshold.
>  - `@accessibility:critical`                 Auto-mode, fail only on critical impact.
>  - `@accessibility:serious`                  Auto-mode, fail on critical or serious.
>  - `@accessibility:moderate`                 Auto-mode, fail on critical / serious / moderate.
>  - `@accessibility:minor`                    Auto-mode, fail on any impact.
>  - `@accessibility:any`                      Auto-mode, fail on any impact (alias).
>  - `@accessibility:warning`                  Auto-mode, never fail (advisory).
>  - `@accessibility:strict`                   Also fail on "incomplete" findings.
>  - `@behat-steps-skip:AccessibilityTrait`    Opt the scenario or feature out entirely.
>  
>  Tool-agnostic. Any engine that runs inside the existing Mink session can
>  be plugged in by overriding `accessibilityRunEngine()` and
>  `accessibilityNormalizeResults()`. The first performs the assessment and
>  returns raw results; the second remaps raw output into the canonical shape
>  the rest of the trait reads.
>  <br/><br/>
>  Narrowing the checks. `excluded_selectors` leaves parts of every page out,
>  for markup the project doesn't own, such as an embedded widget.
>  `disabled_rules` switches single rules off, for a rule that doesn't apply
>  to the site. Neither appears in the reports.
>  <br/><br/>
>  Baseline. `baseline_file` names a YAML file of known violations, for debt
>  the project is working through:
>  <br/><br/>
>  ```
>  - rule: color-contrast
>    page: /events/*
>    selector: .legacy-calendar
>    reason: Replaced in the calendar rebuild.
>  ```
>  <br/><br/>
>  An entry accepts the violations of its rule on the pages it matches, and a
>  selector narrows it to the elements matching the selector or inside a
>  match. An accepted violation is reported apart from the failures and
>  doesn't fail the scenario. An entry that matched nothing in the run is
>  listed as stale in the console and in the run's summary report.
>  <br/><br/>
>  Reporting. Each scenario writes its own HTML and JUnit report. After the
>  whole suite, a single cross-page `accessibility_report_<timestamp>.html`
>  (timestamp `YYYYMMDD_HHMMSS`) is written to the same directory,
>  de-duplicating every assessed page and rolling violations up by rule.
>  <br/><br/>
>  1 file is written per run, so a run never overwrites a previous one. The
>  aggregate accumulates in process-global state, so under parallel Behat each
>  process writes its own report.
>  <br/><br/>
>  Console output. A 1-line per-page summary can be printed to the console
>  as pages are assessed. Printing is off by default; set the
>  `BEHAT_ACCESSIBILITY_PRINT` environment variable to a non-empty value other
>  than `0`, or override `accessibilityGetPrintCli()`, to enable it.


### AccessibilityTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `accessibility.enabled` | boolean | `TRUE` | `@behat-steps-skip:AccessibilityTrait` | If `TRUE`, assesses every page an `@accessibility` scenario visits and writes its reports. If `FALSE`, no page is assessed automatically and no report is written, while the accessibility steps still assess the page they run on. |
| `accessibility.auto_tag` | string | `'accessibility'` | - | The name, without the `@`, of the tag that switches on automatic assessment for a scenario and carries its threshold, as in `@accessibility:serious`. |
| `accessibility.default_rules` | string | `'wcag2a,wcag2aa'` | - | The comma-separated axe-core tags that select the rules to check, in automatic mode and in the step that names no tags. |
| `accessibility.failure_threshold` | string | `'any'` | - | The impact at which a violation fails the scenario: `critical`, `serious`, `moderate` or `minor` fails on that impact or a worse one, `any` on every violation and `never` on none. Any other value fails on every violation, like `any`. An `@accessibility:VALUE` tag overrides it for 1 scenario. |
| `accessibility.fail_on_incomplete` | boolean | `FALSE` | - | If `TRUE`, a finding axe-core can't decide fails the scenario, whatever the threshold. If `FALSE`, it doesn't. `@accessibility:strict` sets it to `TRUE` for 1 scenario. |
| `accessibility.excluded_selectors` | map | `[]` | - | The CSS selectors of the elements to leave out of every check, each with everything inside it. Use it for markup the project doesn't own, such as an embedded widget. A selector doesn't reach inside a shadow root, so name the shadow host instead. An excluded element appears in no report. |
| `accessibility.disabled_rules` | map | `[]` | - | The axe-core rule IDs to switch off on every page, such as `color-contrast`. Use it for a rule that doesn't apply to the site. An ID axe-core doesn't know fails the assessment. |
| `accessibility.baseline_file` | string | `''` | - | The path of a YAML file listing known violations, which are reported as accepted and don't fail the scenario. Use it for debt the project is working through, so new violations still fail. A relative path resolves against the directory the run was launched from. An empty value accepts nothing. |
| `accessibility.cdn_url` | string | `'https://cdn.jsdelivr.net/npm/axe-core@4.11.4/axe.min.js'` | - | The URL of the axe-core script the trait loads into each page it assesses, or the absolute path of a local copy. The script is read once per run. |
| `accessibility.fetch_timeout` | integer | `10` | - | The time, in seconds, an attempt to fetch the axe-core script over HTTP can go without receiving data before it fails. |
| `accessibility.fetch_attempts` | integer | `3` | - | The number of attempts to fetch the axe-core script before the step fails, with a pause after each failed attempt that grows by half a second. A value below 1 counts as 1. |
| `accessibility.report_dir` | string | `'.logs/test_results/accessibility'` | - | The directory each scenario's HTML and JUnit reports and the run's summary report are written to. A relative path resolves against the directory the run was launched from. |
| `accessibility.sitemap_path` | string | `'/sitemap.xml'` | - | The path or URL of the XML sitemap `I assess the accessibility of the pages in the sitemap` reads. A path resolves against the base URL. |
| `accessibility.sitemap_max_depth` | integer | `-1` | - | The deepest path depth the sitemap steps assess when the step names none, where `/` has a depth of 0 and `/about` a depth of 1. A negative value assesses pages at every depth. |
| `accessibility.sitemap_limit` | integer | `0` | - | The most pages the sitemap steps assess when the step names no limit, counted in sitemap order after the depth filter. A value of 0 or less assesses every page. |

<details>
  <summary><code>@When I assess the accessibility of the following pages:</code></summary>

<br/>
Assess the accessibility of each page in a table
<br/><br/>

```gherkin
When I assess the accessibility of the following pages:
  | path     |
  | /        |
  | /about   |
  | /contact |
```

</details>

<details>
  <summary><code>@When I assess the accessibility of the following pages for the tags :tags:</code></summary>

<br/>
Assess the accessibility of each page in a table for given tags
<br/><br/>

```gherkin
When I assess the accessibility of the following pages for the tags "wcag2a":
  | path   |
  | /      |
  | /about |
```

</details>

<details>
  <summary><code>@When I assess the accessibility of the pages in the sitemap</code></summary>

<br/>
Assess the accessibility of the pages in the configured sitemap
<br/><br/>

```gherkin
When I assess the accessibility of the pages in the sitemap
```

</details>

<details>
  <summary><code>@When I assess the accessibility of the pages in the sitemap :path</code></summary>

<br/>
Assess the accessibility of the pages in a sitemap
<br/><br/>

```gherkin
When I assess the accessibility of the pages in the sitemap "/sitemap.xml"
```

</details>

<details>
  <summary><code>@When I assess the accessibility of the pages in the sitemap :path with a path depth of at most :depth</code></summary>

<br/>
Assess the accessibility of the pages in a sitemap up to a path depth
<br/><br/>

```gherkin
When I assess the accessibility of the pages in the sitemap "/sitemap.xml" with a path depth of at most 1
```

</details>

<details>
  <summary><code>@When I assess the accessibility of the pages in the sitemap :path with a path depth of at most :depth and a limit of :count page(s)</code></summary>

<br/>
Assess the accessibility of a number of pages in a sitemap
<br/><br/>

```gherkin
When I assess the accessibility of the pages in the sitemap "/sitemap.xml" with a path depth of at most 2 and a limit of 50 pages
```

</details>

<details>
  <summary><code>@Then the page should pass accessibility checks</code></summary>

<br/>
Assert that the current page passes accessibility checks
<br/><br/>

```gherkin
Then the page should pass accessibility checks
```

</details>

<details>
  <summary><code>@Then the page should pass accessibility checks for the tags :tags</code></summary>

<br/>
Assert that the current page passes accessibility checks for given tags
<br/><br/>

```gherkin
Then the page should pass accessibility checks for the tags "wcag2a"
```

</details>

## AccessTrait

[Source](src/Steps/Web/AccessTrait.php), [Example](tests/behat/features/access.feature)

>  Check which pages the visitor has access to.
>  - Assert that the visitor has access to every page in a table.
>  - Assert that the visitor has no access to any page in a table.
>  
>  Each page is requested with the visitor's cookies, so a step checks access
>  as the user logged in, or as an anonymous visitor. The page in the browser
>  stays where it was, and the steps work with every browser driver.
>  <br/><br/>
>  A status code from 200 to 299 means access, and only 403 means no access. A
>  redirect is not followed, so a page that redirects fails both steps, such as
>  one that sends an anonymous visitor to a login page.


<details>
  <summary><code>@Then I should have access to the following pages:</code></summary>

<br/>
Assert that the visitor has access to every page in a table
<br/><br/>

```gherkin
Then I should have access to the following pages:
  | /node/add/article |
  | /admin/content    |
```

</details>

<details>
  <summary><code>@Then I should not have access to the following pages:</code></summary>

<br/>
Assert that the visitor has no access to any page in a table
<br/><br/>

```gherkin
Then I should not have access to the following pages:
  | /admin/people |
  | /admin/config |
```

</details>

## AutocompleteTrait

[Source](src/Steps/Web/AutocompleteTrait.php), [Example](tests/behat/features/autocomplete.feature)

>  Type in autocomplete fields and pick from their suggestions.
>  - Type a value and leave the list of suggestions open.
>  - Select a suggestion by its text.
>  - Assert that a field offers a suggestion.
>  
>  The list of a field is the menu of its jQuery UI autocomplete, which Drupal
>  uses, or the element its `aria-controls` or `aria-owns` attribute names. A
>  suggestion of another field on the page never matches.
>  <br/><br/>
>  A step waits for a suggestion to appear, so no other wait is needed between
>  typing and selecting.


### AutocompleteTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `autocomplete.timeout` | integer | `5` | - | The longest time, in seconds, the autocomplete steps wait for a suggestion to appear. |

<details>
  <summary><code>@When I type :value in the autocomplete field :field</code></summary>

<br/>
Type a value in an autocomplete field and leave its suggestions open
<br/><br/>

```gherkin
When I type "Lau" in the autocomplete field "Related article"
```

</details>

<details>
  <summary><code>@When I select the suggestion :suggestion in the autocomplete field :field</code></summary>

<br/>
Select a suggestion of an autocomplete field
<br/><br/>

```gherkin
When I select the suggestion "Launch" in the autocomplete field "Related article"
```

</details>

<details>
  <summary><code>@Then I should see the suggestion :suggestion in the autocomplete field :field</code></summary>

<br/>
Assert that an autocomplete field shows a suggestion
<br/><br/>

```gherkin
Then I should see the suggestion "Launch" in the autocomplete field "Related article"
```

</details>

## BasicAuthTrait

[Source](src/Steps/Web/BasicAuthTrait.php), [Example](tests/behat/features/basic_auth.feature)

>  Keep HTTP basic authentication applied across session resets.
>  - Re-apply the configured credentials before every scenario and step.
>  
>  Mink resets the session before every scenario and on every fast logout,
>  which clears request headers and drops the credentials. Without the
>  re-application, a site behind webserver-level basic auth answers 401
>  mid-scenario.
>  <br/><br/>
>  The hooks are a no-op when no credentials are configured.
>  <br/><br/>
>  BrowserKit and Chrome send the credentials to every host a scenario visits,
>  unless the `credential_hosts` extension option limits them. Selenium2 sends
>  only the credentials in `base_url`, and only to that site.
>  <br/><br/>
>  Skip with tag: `@behat-steps-skip:BasicAuthTrait`.


### BasicAuthTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `basic_auth.enabled` | boolean | `TRUE` | `@behat-steps-skip:BasicAuthTrait` | If `TRUE`, applies the user name and password in Mink's `base_url`, as in `https://user:pass@example.com`, to the browser session before each scenario and each step. If `FALSE`, those hooks don't apply them, though a `browserkit_http` session, a logout and the HTTP clients still send them to the site. |

## BrowserTimeTrait

[Source](src/Steps/Web/BrowserTimeTrait.php), [Example](tests/behat/features/browser_time.feature)

>  Set the time and the timezone a page's JavaScript reads in the browser.
>  - Set the time 'Date' reads in each page loaded after the step.
>  - Set the timezone the browser formats and reports dates in.
>  - Reset both to the real time and the browser's own timezone.
>  
>  The time applies from the next page load, so set it before visiting the
>  page under test. It ticks on from the given value and stays continuous
>  across page loads. The timezone applies at once.
>  <br/><br/>
>  The steps send Chrome DevTools Protocol commands, so they run on a Chromium
>  browser through the Selenium2 or the Chrome browser driver.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:BrowserTimeTrait`.


### BrowserTimeTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `browser_time.enabled` | boolean | `TRUE` | `@behat-steps-skip:BrowserTimeTrait` | If `TRUE`, restores the real browser time and timezone after a scenario that set either. If `FALSE`, the browser keeps them. |

<details>
  <summary><code>@Given the browser time is set to :value</code></summary>

<br/>
Set the browser time for the pages loaded after this step
<br/><br/>

```gherkin
Given the browser time is set to "2026-12-24 23:59:00"
Given the browser time is set to "1798156740"
```

</details>

<details>
  <summary><code>@Given the browser time is set to :value in the timezone :name</code></summary>

<br/>
Set the browser time and timezone for the pages loaded after this step
<br/><br/>

```gherkin
Given the browser time is set to "2026-12-24 23:59:00" in the timezone "Australia/Melbourne"
```

</details>

<details>
  <summary><code>@Given the browser timezone is set to :name</code></summary>

<br/>
Set the browser timezone without changing the browser time
<br/><br/>

```gherkin
Given the browser timezone is set to "America/New_York"
```

</details>

<details>
  <summary><code>@When the browser time is reset</code></summary>

<br/>
Reset the browser timezone now, and the time from the next page load
<br/><br/>

```gherkin
When the browser time is reset
```

</details>

## CommandTrait

[Source](src/Steps/Web/CommandTrait.php), [Example](tests/behat/features/command.feature)

>  Run local shell commands and assert on their result.
>  - Run a shell command and capture its output, error output, and exit code.
>  - Assert that the command succeeded or failed.
>  - Assert the exit code, standard output, and error output.
>  - Assert how long the command took to complete.
>  - Save the standard output for later steps.
>  
>  Commands run through the system shell with the privileges of the process
>  that runs the tests. The command string is passed to the shell verbatim and
>  is subject to shell expansion, so untrusted input must never be
>  interpolated into it. The shell reads the value of a `{{ name }}` token
>  naming a saved value from an environment variable, as 1 word, and doesn't
>  run it as code. A command that evaluates its own arguments, such as
>  `sh -c`, still does. The step fails for a token after a command
>  substitution or shell arithmetic, and for a value that would become an
>  option. In a command that evaluates a variable as arithmetic, a value must
>  be digits.


### CommandTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `command.timeout` | integer | `300` | - | The longest time, in seconds, a command can run before the step stops it and fails. A value of 0 or less stops every command at once. |

<details>
  <summary><code>@When I run the command :command</code></summary>

<br/>
Run a shell command
<br/><br/>

```gherkin
When I run the command "php -v"
When I run the command "./vendor/bin/phpunit --version"
```

</details>

<details>
  <summary><code>@When I save the command output as :name</code></summary>

<br/>
Save the output of the last command for later steps to use as a token
<br/><br/>

```gherkin
When I run the command "git rev-parse HEAD"
And I save the command output as "commit"
Then the element ".version" should contain "{{ commit }}"
```

</details>

<details>
  <summary><code>@Then the command should succeed</code></summary>

<br/>
Assert that the last command succeeded
<br/><br/>

```gherkin
When I run the command "php -v"
Then the command should succeed
```

</details>

<details>
  <summary><code>@Then the command should fail</code></summary>

<br/>
Assert that the last command failed
<br/><br/>

```gherkin
When I run the command "phpcs --standard=NonExisting"
Then the command should fail
```

</details>

<details>
  <summary><code>@Then the command exit code should be :code</code></summary>

<br/>
Assert that the last command exited with a specific code
<br/><br/>

```gherkin
When I run the command "php -r 'exit(3);'"
Then the command exit code should be 3
```

</details>

<details>
  <summary><code>@Then the command output should contain :value</code></summary>

<br/>
Assert that the command output contains a string
<br/><br/>

```gherkin
When I run the command "echo hello"
Then the command output should contain "hello"
```

</details>

<details>
  <summary><code>@Then the command output should not contain :value</code></summary>

<br/>
Assert that the command output does not contain a string
<br/><br/>

```gherkin
When I run the command "echo hello"
Then the command output should not contain "goodbye"
```

</details>

<details>
  <summary><code>@Then the command output should be :value</code></summary>

<br/>
Assert that the command output equals a string
<br/><br/>

```gherkin
When I run the command "echo hello"
Then the command output should be "hello"
```

</details>

<details>
  <summary><code>@Then the command error output should contain :value</code></summary>

<br/>
Assert that the command error output contains a string
<br/><br/>

```gherkin
When I run the command "ls /nonexistent"
Then the command error output should contain "No such file"
```

</details>

<details>
  <summary><code>@Then the command should complete in less than :seconds second(s)</code></summary>

<br/>
Assert that the command completed in less than a number of seconds
<br/><br/>

```gherkin
When I run the command "echo hello"
Then the command should complete in less than 5 seconds
```

</details>

<details>
  <summary><code>@Then the command should complete in more than :seconds second(s)</code></summary>

<br/>
Assert that the command completed in more than a number of seconds
<br/><br/>

```gherkin
When I run the command "sleep 2"
Then the command should complete in more than 1 second
```

</details>

## CookieTrait

[Source](src/Steps/Web/CookieTrait.php), [Example](tests/behat/features/cookie.feature)

>  Set, remove and assert browser cookies.
>  - Set or remove a cookie, such as a dismissed banner or a chosen region.
>  - Assert cookie existence and values with exact or partial matching.
>  - Assert the `Secure`, `HttpOnly` and `SameSite` attributes of a cookie.
>  - Remove every cookie a step set after the scenario.
>  
>  A cookie belongs to a site, so visit a page of the site before a step that
>  sets or removes one. The site receives the cookie from the next page load.
>  <br/><br/>
>  The Chrome browser driver reports all 3 attributes. Over HTTP, BrowserKit
>  reports `Secure` only for a cookie that the last response set. Selenium2
>  reports `SameSite` only when it is `Strict`, because a browser returns its
>  default for a cookie without the attribute. A step that needs an attribute
>  the driver cannot report fails as unsupported.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:CookieTrait`.


### CookieTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `cookie.enabled` | boolean | `TRUE` | `@behat-steps-skip:CookieTrait` | If `TRUE`, removes the cookies a scenario set after it ends. If `FALSE`, only the reset of the browser session between scenarios removes cookies. |

<details>
  <summary><code>@Given the cookie :name has the value :value</code></summary>

<br/>
Set a cookie for the site of the open page
<br/><br/>

```gherkin
Given the cookie "region" has the value "vic"
```

</details>

<details>
  <summary><code>@Given the cookie :name does not exist</code></summary>

<br/>
Remove a cookie from the site of the open page
<br/><br/>

```gherkin
Given the cookie "region" does not exist
```

</details>

<details>
  <summary><code>@Then the cookie :name should exist</code></summary>

<br/>
Assert that a cookie exists
<br/><br/>

```gherkin
Then the cookie "session_id" should exist
```

</details>

<details>
  <summary><code>@Then the cookie :name with the value :value should exist</code></summary>

<br/>
Assert that a cookie exists with a specific value
<br/><br/>

```gherkin
Then the cookie "language" with the value "en" should exist
```

</details>

<details>
  <summary><code>@Then the cookie :name with a value containing :partial_value should exist</code></summary>

<br/>
Assert that a cookie exists with a value containing a partial value
<br/><br/>

```gherkin
Then the cookie "preferences" with a value containing "darkmode" should exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name should exist</code></summary>

<br/>
Assert that a cookie with a partial name exists
<br/><br/>

```gherkin
Then a cookie with a name containing "session" should exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name and the value :value should exist</code></summary>

<br/>
Assert that a cookie with a partial name and value exists
<br/><br/>

```gherkin
Then a cookie with a name containing "user" and the value "admin" should exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name and a value containing :partial_value should exist</code></summary>

<br/>
Assert that a cookie with a partial name and partial value exists
<br/><br/>

```gherkin
Then a cookie with a name containing "user" and a value containing "admin" should exist
```

</details>

<details>
  <summary><code>@Then the cookie :name should not exist</code></summary>

<br/>
Assert that a cookie does not exist
<br/><br/>

```gherkin
Then the cookie "old_session" should not exist
```

</details>

<details>
  <summary><code>@Then the cookie :name with the value :value should not exist</code></summary>

<br/>
Assert that a cookie with a specific value does not exist
<br/><br/>

```gherkin
Then the cookie "language" with the value "fr" should not exist
```

</details>

<details>
  <summary><code>@Then the cookie :name with a value containing :partial_value should not exist</code></summary>

<br/>
Assert that a cookie with a value containing a partial value does not exist
<br/><br/>

```gherkin
Then the cookie "preferences" with a value containing "lightmode" should not exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name should not exist</code></summary>

<br/>
Assert that a cookie with a partial name does not exist
<br/><br/>

```gherkin
Then a cookie with a name containing "old" should not exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name and the value :value should not exist</code></summary>

<br/>
Assert that a cookie with a partial name and value does not exist
<br/><br/>

```gherkin
Then a cookie with a name containing "user" and the value "guest" should not exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name and a value containing :partial_value should not exist</code></summary>

<br/>
Assert that a cookie with a partial name and partial value does not exist
<br/><br/>

```gherkin
Then a cookie with a name containing "user" and a value containing "guest" should not exist
```

</details>

<details>
  <summary><code>@Then the cookie :name should have the flag :flag</code></summary>

<br/>
Assert that a cookie has a security flag
<br/><br/>

```gherkin
Then the cookie "SESSabc" should have the flag "HttpOnly"
```

</details>

<details>
  <summary><code>@Then the cookie :name should not have the flag :flag</code></summary>

<br/>
Assert that a cookie does not have a security flag
<br/><br/>

```gherkin
Then the cookie "XSRF-TOKEN" should not have the flag "HttpOnly"
```

</details>

<details>
  <summary><code>@Then the cookie :name should have the attribute :attribute with the value :value</code></summary>

<br/>
Assert that a cookie has a security attribute with a value
<br/><br/>

```gherkin
Then the cookie "SESSabc" should have the attribute "SameSite" with the value "Lax"
```

</details>

## CsvTrait

[Source](src/Steps/Web/CsvTrait.php), [Example](tests/behat/features/csv.feature)

>  Assert the columns, rows and values of CSV files.
>  - Assert the columns the header row names.
>  - Assert the number of data rows.
>  - Assert that rows holding given values exist or do not exist.
>  - Assert every data row of a file, in order.
>  - Assert that a value appears in a field, or in none.
>  
>  A CSV file is read with a header row naming its columns, `,` as the
>  separator and `"` as the enclosure. A row step compares values exactly,
>  and a column it does not list may hold anything.
>  <br/><br/>
>  A relative path is resolved against the directory the run was launched
>  from. A path with a scheme, such as `temporary://report.csv`, is read
>  through the stream wrapper PHP has registered for that scheme.


<details>
  <summary><code>@Then the CSV file :path should have the following columns:</code></summary>

<br/>
Assert that a CSV file has exactly the given columns, in order
<br/><br/>

```gherkin
Then the CSV file "report.csv" should have the following columns:
  | clip_id | title | result |
```

</details>

<details>
  <summary><code>@Then the CSV file :path should have the column :name</code></summary>

<br/>
Assert that a CSV file has a column
<br/><br/>

```gherkin
Then the CSV file "report.csv" should have the column "result"
```

</details>

<details>
  <summary><code>@Then the CSV file :path should not have the column :name</code></summary>

<br/>
Assert that a CSV file does not have a column
<br/><br/>

```gherkin
Then the CSV file "report.csv" should not have the column "password"
```

</details>

<details>
  <summary><code>@Then the CSV file :path should have :count row(s)</code></summary>

<br/>
Assert that a CSV file has a number of data rows
<br/><br/>

```gherkin
Then the CSV file "report.csv" should have 3 rows
Then the CSV file "empty-report.csv" should have 0 rows
```

</details>

<details>
  <summary><code>@Then the CSV file :path should contain the following row:</code></summary>

<br/>
Assert that a CSV file contains a row holding the given values
<br/><br/>

```gherkin
Then the CSV file "report.csv" should contain the following row:
  | clip_id | clip-1  |
  | result  | updated |
```

</details>

<details>
  <summary><code>@Then the CSV file :path should not contain the following row:</code></summary>

<br/>
Assert that a CSV file does not contain a row holding the given values
<br/><br/>

```gherkin
Then the CSV file "report.csv" should not contain the following row:
  | clip_id | clip-1 |
  | result  | failed |
```

</details>

<details>
  <summary><code>@Then the CSV file :path should contain the following rows:</code></summary>

<br/>
Assert that a CSV file contains a row for each row of the table
<br/><br/>

```gherkin
Then the CSV file "report.csv" should contain the following rows:
  | clip_id | result  |
  | clip-1  | updated |
  | clip-2  | created |
```

</details>

<details>
  <summary><code>@Then the CSV file :path should not contain the following rows:</code></summary>

<br/>
Assert that a CSV file contains no row matching any row of the table
<br/><br/>

```gherkin
Then the CSV file "report.csv" should not contain the following rows:
  | clip_id | result |
  | clip-1  | failed |
  | clip-2  | failed |
```

</details>

<details>
  <summary><code>@Then the CSV file :path should have the following rows:</code></summary>

<br/>
Assert that the data rows of a CSV file are exactly the table's rows
<br/><br/>

```gherkin
Then the CSV file "report.csv" should have the following rows:
  | clip_id | result  |
  | clip-1  | updated |
  | clip-2  | created |
```

</details>

<details>
  <summary><code>@Then the CSV file :path should contain :value</code></summary>

<br/>
Assert that a value appears in a field of a CSV file
<br/><br/>

```gherkin
Then the CSV file "report.csv" should contain "clip-1"
```

</details>

<details>
  <summary><code>@Then the CSV file :path should not contain :value</code></summary>

<br/>
Assert that a value appears in no field of a CSV file
<br/><br/>

```gherkin
Then the CSV file "report.csv" should not contain "error"
```

</details>

## DateTrait

[Source](src/Steps/Web/DateTrait.php), [Example](tests/behat/features/date.feature)

>  Convert relative date expressions into timestamps or formatted dates.
>  <br/><br/>
>  Supports values and tables.
>  <br/><br/>
>  Possible formats:
>  - `[relative:OFFSET]`
>  - `[relative:OFFSET#FORMAT]`
>  
>  with:
>  - `OFFSET`: any format that can be parsed by `strtotime()`.
>  - `FORMAT`: `date()` format for additional processing.
>  
>  Examples:
>  - `[relative:-1 day]` converted to `1893456000`
>  - `[relative:-1 day#Y-m-d]` converted to `2017-11-05`
>  
>  `dateRelativeProcessValue()` is public API. It and its helpers are static,
>  so a token resolves without a context instance.
>  <br/><br/>
>  Late static binding routes the resolution through a `dateGetNow()` override
>  in the composing context. That override is the supported way to hold the
>  current time constant.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:DateTrait`.


### DateTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `date.enabled` | boolean | `TRUE` | `@behat-steps-skip:DateTrait` | If `TRUE`, replaces `[relative:...]` tokens in table cells and in the `:datetime`, `:value`, `:partial_value`, `:expected_value`, `:text`, `:content`, `:title`, `:name` and `:label` arguments of a step. If `FALSE`, tokens stay as written. |

## DiagnosticsTrait

[Source](src/Steps/Web/DiagnosticsTrait.php), [Example](tests/behat/features/diagnostics.feature)

>  Append on-failure diagnostics to the failure message of any failed step.
>  <br/><br/>
>  The exception message of a failed step is often not enough to diagnose a
>  CI failure. This trait hooks every step and, only when the step failed,
>  appends a compact diagnostics block to the failure message:
>  - `URL` - the current page URL.
>  - `HTTP status` - the last response status code.
>  - `Browser driver` - the class of the browser driver behind the session.
>  - `JS console errors` - collected JavaScript errors, when a JavaScript-capable
>  browser driver is active and errors were captured. Reads the buffer kept by
>  `JavascriptTrait` when the context also uses it, and the live browser buffer.
>  - `Re-run` - a ready-to-paste command that re-runs just the failing scenario.
>  
>  The trait is active with no further configuration once a context composes
>  it. The `enabled` option switches it off.
>  <br/><br/>
>  Every field is individually toggleable through its `show_*` option or by
>  overriding its `diagnosticsGetShow*()` method to return FALSE. Each value
>  source degrades to nothing when the browser driver cannot provide it, so a
>  failed step is never turned into a different failure.
>  <br/><br/>
>  Skip processing with tags: `@behat-steps-skip:DiagnosticsTrait`.
>  <br/><br/>
>  ```
>  Scenario: A failing step prints diagnostics
>    Given I am on "/some-page"
>    Then I should see "text that is not there"
>    # On failure the message gains:
>    # --- Failure diagnostics ---
>    # URL: http://example.com/some-page
>    # HTTP status: 200
>    # Browser driver: Behat\Mink\Driver\BrowserKitDriver
>    # Re-run: vendor/bin/behat features/example.feature:3
>  ```


### DiagnosticsTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `diagnostics.enabled` | boolean | `TRUE` | `@behat-steps-skip:DiagnosticsTrait` | If `TRUE`, appends a diagnostics block to the message of a failing step. If `FALSE`, the message stays as the step threw it. |
| `diagnostics.header` | string | `'--- Failure diagnostics ---'` | - | The line the diagnostics block starts with. |
| `diagnostics.rerun_binary` | string | `'vendor/bin/behat'` | - | The command the block's re-run line starts with, before the failing scenario's file and line. It can carry options too, such as `vendor/bin/behat -p ci`. |
| `diagnostics.show_url` | boolean | `TRUE` | - | If `TRUE`, the block includes the current URL. |
| `diagnostics.show_status_code` | boolean | `TRUE` | - | If `TRUE`, the block includes the HTTP status code of the last response, when the browser driver reports one. |
| `diagnostics.show_browser_driver` | boolean | `TRUE` | - | If `TRUE`, the block includes the class of the session's browser driver. |
| `diagnostics.show_js_errors` | boolean | `TRUE` | - | If `TRUE`, the block includes the JavaScript errors `JavascriptTrait` collected, which it does only in a `@javascript` scenario. |
| `diagnostics.show_rerun` | boolean | `TRUE` | - | If `TRUE`, the block includes the command that re-runs the failing scenario. |

## DropzoneTrait

[Source](src/Steps/Web/DropzoneTrait.php), [Example](tests/behat/features/dropzone.feature)

>  Simulate a real multi-file drag-and-drop gesture onto a Dropzone target.
>  - Drop 1 or more files on a CSS-selected target in a single native event.
>  - Fixture paths resolve against the Mink `files_path` parameter.
>  - Works on any element that handles native `drop` events (Dropzone.js,
>  custom drop targets, framework widgets).
>  <br/><br/>
>  Mink's `attachFile` writes each file to a hidden `<input type="file">`
>  sequentially, so file A finishes uploading before file B starts. Real users
>  release multiple files together, so a single `drop` event carries all of
>  them in `dataTransfer.files` and triggers concurrent uploads.
>  <br/><br/>
>  Race conditions in dedup maps, status indicators, error handlers and
>  server-side queues reproduce only under the multi-file path.
>  <br/><br/>
>  `@javascript`-only: requires a headless browser session.


<details>
  <summary><code>@When I drop the file :filename on the dropzone :selector</code></summary>

<br/>
Drop a single file on the target element
<br/><br/>

```gherkin
When I drop the file "document.pdf" on the dropzone ".dropzone"
```

</details>

<details>
  <summary><code>@When I drop the following files on the dropzone :selector:</code></summary>

<br/>
Drop 1 or more files on the target element in a single native event
<br/><br/>

```gherkin
When I drop the following files on the dropzone ".dropzone":
  | document.pdf |
  | image.png    |
  | text.txt     |
```

</details>

## ElementTrait

[Source](src/Steps/Web/ElementTrait.php), [Example](tests/behat/features/element.feature)

>  Interact with HTML elements using CSS selectors and DOM attributes.
>  - Assert element visibility, attribute values, and viewport positioning.
>  - Assert headings, their levels and the order of texts on the page.
>  - Execute JavaScript-based interactions with element state verification.
>  - Answer browser dialogs, assert their messages and scroll the page.
>  - Save the text or an attribute of an element for later steps.
>  - A top offset of N pixels scrolls the top of the element to N pixels
>  below the top of the viewport. A negative offset scrolls it above the
>  viewport.
>  <br/><br/>
>  A scenario with a step about browser dialogs replaces the alerts,
>  confirmations and prompts of every page it opens, from its start to its end.
>  Without a step that sets the answer, a confirmation is declined and a prompt
>  is dismissed. A message stays available after the dialog's action loads
>  another page of the same site. A dialog that opens while a page is still
>  loading isn't replaced or recorded.
>  <br/><br/>
>  Skip this with tag: `@behat-steps-skip:DialogTrait`. A step that sets an
>  answer then applies to the open page only, and a step that checks a message
>  fails.


### ElementTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `element.scroll_into_view_center` | boolean | `TRUE` | - | If `TRUE`, `I scroll to the element :selector` centers the element in the browser window, across and down. If `FALSE`, it aligns the element's top with the top of the window. |

<details>
  <summary><code>@Given I accept all confirmation dialogs</code></summary>

<br/>
Accept every confirmation dialog for the rest of the scenario
<br/><br/>

```gherkin
Given I accept all confirmation dialogs
```

</details>

<details>
  <summary><code>@Given I decline all confirmation dialogs</code></summary>

<br/>
Decline every confirmation dialog for the rest of the scenario
<br/><br/>

```gherkin
Given I decline all confirmation dialogs
```

</details>

<details>
  <summary><code>@Given I answer all prompt dialogs with :value</code></summary>

<br/>
Answer every prompt dialog with a value for the rest of the scenario
<br/><br/>

```gherkin
Given I answer all prompt dialogs with "Quarterly report"
```

</details>

<details>
  <summary><code>@When I click on the element :selector</code></summary>

<br/>
Click on the element defined by the selector
<br/><br/>

```gherkin
When I click on the element ".button"
```

</details>

<details>
  <summary><code>@When I click on the element :selector with the index :index</code></summary>

<br/>
Click on the element at the 1-based index among all selector matches
<br/><br/>

```gherkin
When I click on the element ".card" with the index 2
```

</details>

<details>
  <summary><code>@When I click on the element :selector with the text :text</code></summary>

<br/>
Click on the first element matching the selector with the text
<br/><br/>

```gherkin
When I click on the element "summary" with the text "Expand for existing"
```

</details>

<details>
  <summary><code>@When I click on the element :selector with a text containing :partial_text</code></summary>

<br/>
Click on the first element matching the selector with a text containing a value
<br/><br/>

```gherkin
When I click on the element "summary" with a text containing "existing"
```

</details>

<details>
  <summary><code>@When I follow the link :link with the index :index</code></summary>

<br/>
Follow the link at the 1-based index among all links with the text
<br/><br/>

```gherkin
When I follow the link "Read more" with the index 2
```

</details>

<details>
  <summary><code>@When I press the button :button with the index :index</code></summary>

<br/>
Press the button at the 1-based index among all buttons with the label
<br/><br/>

```gherkin
When I press the button "Delete" with the index 2
```

</details>

<details>
  <summary><code>@When the JS event :event is triggered on the element :selector</code></summary>

<br/>
Trigger a JS event on the element defined by the selector
<br/><br/>

```gherkin
When the JS event "click" is triggered on the element "#submit-button"
```

</details>

<details>
  <summary><code>@When I scroll to the element :selector</code></summary>

<br/>
Scroll to the element matching a CSS selector
<br/><br/>

```gherkin
When I scroll to the element "#footer"
```

</details>

<details>
  <summary><code>@When I hover over the element :selector</code></summary>

<br/>
Hover over an element identified by CSS selector
<br/><br/>

```gherkin
When I hover over the element ".menu-item"
When I hover over the element "#tooltip-trigger"
```

</details>

<details>
  <summary><code>@When I focus on the element :selector</code></summary>

<br/>
Focus on an element by CSS selector
<br/><br/>

```gherkin
When I focus on the element "#edit-name"
When I focus on the element ".form-text"
```

</details>

<details>
  <summary><code>@When I save the text of the element :selector as :name</code></summary>

<br/>
Save the text of an element for later steps to use as a token
<br/><br/>

```gherkin
When I save the text of the element ".order-number" as "order_number"
And I visit "/orders/{{ order_number }}"
```

</details>

<details>
  <summary><code>@When I save the value of the attribute :attribute of the element :selector as :name</code></summary>

<br/>
Save an attribute of an element for later steps to use as a token
<br/><br/>

```gherkin
When I save the value of the attribute "data-id" of the element ".order" as "order_id"
And I visit "/orders/{{ order_id }}"
```

</details>

<details>
  <summary><code>@Then I should see the heading :heading</code></summary>

<br/>
Assert that a heading with the text exists
<br/><br/>

```gherkin
Then I should see the heading "Latest news"
```

</details>

<details>
  <summary><code>@Then I should not see the heading :heading</code></summary>

<br/>
Assert that no heading with the text exists
<br/><br/>

```gherkin
Then I should not see the heading "Admin"
```

</details>

<details>
  <summary><code>@Then I should see the heading :heading with the level :level</code></summary>

<br/>
Assert that a heading with the text and the level exists
<br/><br/>

```gherkin
Then I should see the heading "Contact us" with the level 1
```

</details>

<details>
  <summary><code>@Then I should see the button :button</code></summary>

<br/>
Assert that a button exists
<br/><br/>

```gherkin
Then I should see the button "Save"
```

</details>

<details>
  <summary><code>@Then I should not see the button :button</code></summary>

<br/>
Assert that a button does not exist
<br/><br/>

```gherkin
Then I should not see the button "Delete"
```

</details>

<details>
  <summary><code>@Then I should see the dialog message :message</code></summary>

<br/>
Assert that a browser dialog with the message opened in this scenario
<br/><br/>

```gherkin
Then I should see the dialog message "Are you sure you want to delete this item?"
```

</details>

<details>
  <summary><code>@Then I should not see the dialog message :message</code></summary>

<br/>
Assert that no browser dialog with the message opened in this scenario
<br/><br/>

```gherkin
Then I should not see the dialog message "You have unsaved changes"
```

</details>

<details>
  <summary><code>@Then the element :selector1 should appear after the element :selector2</code></summary>

<br/>
Assert that one element appears after another on the page
<br/><br/>

```gherkin
Then the element "body" should appear after the element "head"
```

</details>

<details>
  <summary><code>@Then I should see the text :text1 after the text :text2</code></summary>

<br/>
Assert that one text string appears after another on the page
<br/><br/>

```gherkin
Then I should see the text "Welcome" after the text "Home"
```

</details>

<details>
  <summary><code>@Then I should see the following texts in order:</code></summary>

<br/>
Assert that several texts appear on the page in the given order
<br/><br/>

```gherkin
Then I should see the following texts in order:
  | Alpha   |
  | Bravo   |
  | Charlie |
```

</details>

<details>
  <summary><code>@Then the element :selector with the attribute :attribute and the value :value should exist</code></summary>

<br/>
Assert an element with selector and attribute with a value exists
<br/><br/>

```gherkin
Then the element "#main-content" with the attribute "class" and the value "content-wrapper" should exist
```

</details>

<details>
  <summary><code>@Then the element :selector with the attribute :attribute and a value containing :partial_value should exist</code></summary>

<br/>
Assert an element with selector and attribute containing a value exists
<br/><br/>

```gherkin
Then the element "#main-content" with the attribute "class" and a value containing "content" should exist
```

</details>

<details>
  <summary><code>@Then the element :selector with the attribute :attribute and the value :value should not exist</code></summary>

<br/>
Assert an element with selector and attribute with a value does not exist
<br/><br/>

```gherkin
Then the element "#main-content" with the attribute "class" and the value "hidden" should not exist
```

</details>

<details>
  <summary><code>@Then the element :selector with the attribute :attribute and a value containing :partial_value should not exist</code></summary>

<br/>
Assert an element with selector and attribute containing a value does not exist
<br/><br/>

```gherkin
Then the element "#main-content" with the attribute "class" and a value containing "hidden" should not exist
```

</details>

<details>
  <summary><code>@Then the element :selector should have the CSS property :property with the value :value</code></summary>

<br/>
Assert an element has a computed CSS property with a value
<br/><br/>

```gherkin
Then the element ".button" should have the CSS property "background-color" with the value "rgb(0, 0, 255)"
```

</details>

<details>
  <summary><code>@Then the element :selector should have the CSS property :property with a value containing :partial_value</code></summary>

<br/>
Assert an element has a computed CSS property containing a value
<br/><br/>

```gherkin
Then the element ".card" should have the CSS property "box-shadow" with a value containing "rgb(0, 0, 0)"
```

</details>

<details>
  <summary><code>@Then the element :selector should not have the CSS property :property with the value :value</code></summary>

<br/>
Assert an element does not have a computed CSS property with a value
<br/><br/>

```gherkin
Then the element ".button" should not have the CSS property "display" with the value "none"
```

</details>

<details>
  <summary><code>@Then the element :selector should not have the CSS property :property with a value containing :partial_value</code></summary>

<br/>
Assert an element does not have a computed CSS property containing a value
<br/><br/>

```gherkin
Then the element ".card" should not have the CSS property "box-shadow" with a value containing "inset"
```

</details>

<details>
  <summary><code>@Then the element :selector1 should stack above the element :selector2</code></summary>

<br/>
Assert that one element stacks above another
<br/><br/>

```gherkin
Then the element "#modal" should stack above the element "#page-header"
```

</details>

<details>
  <summary><code>@Then the element :selector1 should stack below the element :selector2</code></summary>

<br/>
Assert that one element stacks below another
<br/><br/>

```gherkin
Then the element "#page-header" should stack below the element "#modal"
```

</details>

<details>
  <summary><code>@Then the element :selector should be at the top of the viewport</code></summary>

<br/>
Assert that the element is at the top of the viewport
<br/><br/>

```gherkin
Then the element "#header" should be at the top of the viewport
```

</details>

<details>
  <summary><code>@Then the element :selector should be centered in the viewport</code></summary>

<br/>
Assert that the element is centered in the viewport
<br/><br/>

```gherkin
Then the element "#content" should be centered in the viewport
```

</details>

<details>
  <summary><code>@Then the element :selector should be pinned to the top of the viewport</code></summary>

<br/>
Assert that an element is pinned to the top of the viewport
<br/><br/>

```gherkin
When I scroll to the element "#footer"
Then the element "#header" should be pinned to the top of the viewport
```

</details>

<details>
  <summary><code>@Then the element :selector should be pinned to the top of the viewport within :tolerance pixels</code></summary>

<br/>
Assert that an element is pinned to the top of the viewport within a tolerance
<br/><br/>

```gherkin
Then the element "#header" should be pinned to the top of the viewport within 10 pixels
```

</details>

<details>
  <summary><code>@Then the element :selector should not be pinned to the top of the viewport</code></summary>

<br/>
Assert that an element is not pinned to the top of the viewport
<br/><br/>

```gherkin
When I scroll to the element "#footer"
Then the element "#header" should not be pinned to the top of the viewport
```

</details>

<details>
  <summary><code>@Then the element :selector should have keyboard focus</code></summary>

<br/>
Assert that the element has keyboard focus
<br/><br/>

```gherkin
Then the element "#edit-name" should have keyboard focus
```

</details>

<details>
  <summary><code>@Then the element :selector should not have keyboard focus</code></summary>

<br/>
Assert that the element does not have keyboard focus
<br/><br/>

```gherkin
Then the element "#edit-name" should not have keyboard focus
```

</details>

<details>
  <summary><code>@Then the element :selector should have a visible focus outline</code></summary>

<br/>
Assert that the element has a visible focus indicator
<br/><br/>

```gherkin
Then the element "#edit-name" should have a visible focus outline
```

</details>

<details>
  <summary><code>@Then the element :selector should not have a visible focus outline</code></summary>

<br/>
Assert that the element does not have a visible focus indicator
<br/><br/>

```gherkin
Then the element "#decorative-icon" should not have a visible focus outline
```

</details>

<details>
  <summary><code>@Then the element :selector should be displayed</code></summary>

<br/>
Assert that element with specified CSS is visible on page
<br/><br/>

```gherkin
Then the element ".alert-success" should be displayed
```

</details>

<details>
  <summary><code>@Then the element :selector should not be displayed</code></summary>

<br/>
Assert that element with specified CSS is not visible on page
<br/><br/>

```gherkin
Then the element ".error-message" should not be displayed
```

</details>

<details>
  <summary><code>@Then the element :selector should be displayed within the viewport</code></summary>

<br/>
Assert that element with specified CSS is displayed within the viewport
<br/><br/>

```gherkin
Then the element ".hero-banner" should be displayed within the viewport
```

</details>

<details>
  <summary><code>@Then the element :selector should be displayed within the viewport with a top offset of :offset pixels</code></summary>

<br/>
Assert that element with specified CSS is displayed within the viewport with a top offset
<br/><br/>

```gherkin
Then the element "#main-content" should be displayed within the viewport with a top offset of 80 pixels
Then the element ".sticky-header" should be displayed within the viewport with a top offset of -200 pixels
```

</details>

<details>
  <summary><code>@Then the element :selector should not be displayed within the viewport with a top offset of :offset pixels</code></summary>

<br/>
Assert that element with specified CSS is not displayed within the viewport with a top offset
<br/><br/>

```gherkin
Then the element ".announcement-bar" should not be displayed within the viewport with a top offset of -200 pixels
```

</details>

<details>
  <summary><code>@Then the element :selector should not be displayed within the viewport</code></summary>

<br/>
Assert that element with specified CSS is visually hidden on page
<br/><br/>

```gherkin
Then the element ".visually-hidden" should not be displayed within the viewport
```

</details>

<details>
  <summary><code>@Then the element :parent should have :count element(s) matching :selector</code></summary>

<br/>
Assert the number of elements matching a selector within a parent element
<br/><br/>

```gherkin
Then the element "#main-nav" should have 3 elements matching ".menu-item"
```

</details>

## FieldTrait

[Source](src/Steps/Web/FieldTrait.php), [Example](tests/behat/features/field.feature)

>  Manipulate form fields and verify widget functionality.
>  - Set field values for various input types including selects and WYSIWYG.
>  - Assert the content of a WYSIWYG field and append to it.
>  - Assert field existence, state, and selected options.
>  - Support for specialized widgets like color pickers and rich text editors.
>  - Save the value of a field for later steps.
>  - Disable browser validation for forms with deferred execution.
>  - The @disable-form-validation tag disables validation for all forms.
>  
>  Skip processing with tag: `@behat-steps-skip:FieldTrait`


### FieldTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `field.enabled` | boolean | `TRUE` | `@behat-steps-skip:FieldTrait` | If `TRUE`, strips HTML5 validation after each step from every form of a `@disable-form-validation` scenario, and from the forms `the browser validation for the form :selector is disabled` names. If `FALSE`, the tag does nothing, and that step strips validation only from the page it runs on. |
| `field.add_more_button_selectors` | map | `[...]` | - | The CSS selectors of the "Add another item" button of a multi-value field, tried in order within the field's wrapper. When none matches, the step looks for a submit input whose name contains `_add_more` or whose value contains `Add another`, or a button whose name contains `_add_more` or whose text contains `Add another`. |
| `field.required_marker_selectors` | map | `[...]` | - | The CSS selectors that mark a field as required, checked on the field, on its label and inside the label. On the field and the label, only a class such as `.form-required` or an attribute such as `[required]` counts. A `*` in the label's text also marks the field as required. |
| `field.wysiwyg_timeout` | integer | `5` | - | The longest time, in seconds, the WYSIWYG steps wait for the CKEditor 4 or CKEditor 5 editor of the field to load. A browser driver that cannot run JavaScript reads and fills the plain text area instead. |

<details>
  <summary><code>@Given the browser validation for the form :selector is disabled</code></summary>

<br/>
Disable browser validation for the form for validating errors
<br/><br/>

```gherkin
Given the browser validation for the form "#node-article-form" is disabled
When I go to "node/add/article"
And I press "Save"
Then I should see "Title field is required"
```

</details>

<details>
  <summary><code>@When I fill in the multi-value field :field with the following values:</code></summary>

<br/>
Fill in a multi-value field widget with a list of values
<br/><br/>

```gherkin
When I fill in the multi-value field "Tags" with the following values:
  | value   |
  | Drupal  |
  | Behat   |
  | Testing |
```

</details>

<details>
  <summary><code>@When I fill in the color field :field with :value</code></summary>

<br/>
Fill value for color field
<br/><br/>

```gherkin
When I fill in the color field "#edit-text-color" with "#3366FF"
```

</details>

<details>
  <summary><code>@When I fill in the WYSIWYG field :field with :value</code></summary>

<br/>
Set value for WYSIWYG field
<br/><br/>

```gherkin
When I fill in the WYSIWYG field "edit-body-0-value" with "<p>This is a <strong>formatted</strong> paragraph.</p>"
```

</details>

<details>
  <summary><code>@When I append :value to the WYSIWYG field :field</code></summary>

<br/>
Append a value to the content of a WYSIWYG field
<br/><br/>

```gherkin
When I append "<p>One more paragraph.</p>" to the WYSIWYG field "Body"
```

</details>

<details>
  <summary><code>@When I unselect the option :option from the select :selector</code></summary>

<br/>
Unselect an option from a select field
<br/><br/>

```gherkin
When I unselect the option "Administrator" from the select "edit-roles"
When I unselect the option "Option B" from the select "field_multi_select"
```

</details>

<details>
  <summary><code>@When I clear the select :selector</code></summary>

<br/>
Clear all selections from a select field
<br/><br/>

```gherkin
When I clear the select "edit-roles"
When I clear the select "field_multi_select"
```

</details>

<details>
  <summary><code>@When I check the checkbox :selector</code></summary>

<br/>
Check the checkbox
<br/><br/>

```gherkin
When I check the checkbox "Checkbox label"
When I check the checkbox "edit-field-terms-0-value"
```

</details>

<details>
  <summary><code>@When I uncheck the checkbox :selector</code></summary>

<br/>
Uncheck the checkbox
<br/><br/>

```gherkin
When I uncheck the checkbox "Checkbox label"
When I uncheck the checkbox "edit-field-terms-0-value"
```

</details>

<details>
  <summary><code>@When I choose the radio button :selector</code></summary>

<br/>
Select a radio button
<br/><br/>

```gherkin
When I choose the radio button "Option A"
When I choose the radio button "edit-field-choice-option-a"
```

</details>

<details>
  <summary><code>@When I fill in the field :selector with :value</code></summary>

<br/>
Fill in a field identified by CSS selector
<br/><br/>

```gherkin
When I fill in the field ".field--name-body textarea" with "Hello world"
When I fill in the field "#edit-field-custom-0-value" with "Test value"
```

</details>

<details>
  <summary><code>@When I fill in the datetime field :label with the date :date and the time :time</code></summary>

<br/>
Fill in datetime field with date and optionally time
<br/><br/>

```gherkin
When I fill in the datetime field "Event date" with the date "2024-01-15" and the time "14:30:00"
When I fill in the datetime field "Event date" with the date "2024-01-15" and the time ""
```

</details>

<details>
  <summary><code>@When I fill in the date part of the datetime field :label with :date</code></summary>

<br/>
Fill in the date part of a datetime field
<br/><br/>

```gherkin
When I fill in the date part of the datetime field "Event date" with "2024-01-15"
```

</details>

<details>
  <summary><code>@When I fill in the time part of the datetime field :label with :time</code></summary>

<br/>
Fill in the time part of a datetime field
<br/><br/>

```gherkin
When I fill in the time part of the datetime field "Event date" with "14:30:00"
```

</details>

<details>
  <summary><code>@When I fill in the start datetime field :label with the date :date and the time :time</code></summary>

<br/>
Fill in start datetime field with date and optionally time
<br/><br/>

```gherkin
When I fill in the start datetime field "Event period" with the date "2024-01-15" and the time "14:30:00"
When I fill in the start datetime field "Event period" with the date "2024-01-15" and the time ""
```

</details>

<details>
  <summary><code>@When I fill in the end datetime field :label with the date :date and the time :time</code></summary>

<br/>
Fill in end datetime field with date and optionally time
<br/><br/>

```gherkin
When I fill in the end datetime field "Event period" with the date "2024-01-20" and the time "18:00:00"
When I fill in the end datetime field "Event period" with the date "2024-01-20" and the time ""
```

</details>

<details>
  <summary><code>@When I save the value of the field :field as :name</code></summary>

<br/>
Save the value of a field for later steps to use as a token
<br/><br/>

```gherkin
When I save the value of the field "Reference" as "reference"
And I visit "/orders/{{ reference }}"
```

</details>

<details>
  <summary><code>@Then the field :field should be empty</code></summary>

<br/>
Assert that field is empty
<br/><br/>

```gherkin
Then the field "Name" should be empty
```

</details>

<details>
  <summary><code>@Then the field :field should not be empty</code></summary>

<br/>
Assert that a field is not empty
<br/><br/>

```gherkin
Then the field "Name" should not be empty
```

</details>

<details>
  <summary><code>@Then the WYSIWYG field :field should contain :value</code></summary>

<br/>
Assert that the content of a WYSIWYG field contains a value
<br/><br/>

```gherkin
Then the WYSIWYG field "Body" should contain "Welcome"
```

</details>

<details>
  <summary><code>@Then the WYSIWYG field :field should not contain :value</code></summary>

<br/>
Assert that the content of a WYSIWYG field does not contain a value
<br/><br/>

```gherkin
Then the WYSIWYG field "Body" should not contain "Lorem ipsum"
```

</details>

<details>
  <summary><code>@Then the field :field should exist</code></summary>

<br/>
Assert that field exists on the page using id,name,label or value
<br/><br/>

```gherkin
Then the field "Body" should exist
Then the field "field_body" should exist
```

</details>

<details>
  <summary><code>@Then the field :field should not exist</code></summary>

<br/>
Assert that field does not exist on the page using id,name,label or value
<br/><br/>

```gherkin
Then the field "Body" should not exist
Then the field "field_body" should not exist
```

</details>

<details>
  <summary><code>@Then the field :field should be enabled</code></summary>

<br/>
Assert that a field is enabled
<br/><br/>

```gherkin
Then the field "Tags" should be enabled
```

</details>

<details>
  <summary><code>@Then the field :field should be disabled</code></summary>

<br/>
Assert that a field is disabled
<br/><br/>

```gherkin
Then the field "Body" should be disabled
```

</details>

<details>
  <summary><code>@Then the field :field should be required</code></summary>

<br/>
Assert that a field is marked as required
<br/><br/>

```gherkin
Then the field "Email" should be required
```

</details>

<details>
  <summary><code>@Then the field :field should not be required</code></summary>

<br/>
Assert that a field is not marked as required
<br/><br/>

```gherkin
Then the field "Nickname" should not be required
```

</details>

<details>
  <summary><code>@Then the color field :field should have the value :value</code></summary>

<br/>
Assert that a color field has a value
<br/><br/>

```gherkin
Then the color field "#edit-background-color" should have the value "#FF5733"
```

</details>

<details>
  <summary><code>@Then the option :option within the select :selector should exist</code></summary>

<br/>
Assert that a select has an option
<br/><br/>

```gherkin
Then the option "Administrator" within the select "edit-roles" should exist
```

</details>

<details>
  <summary><code>@Then the option :option within the select :selector should not exist</code></summary>

<br/>
Assert that a select does not have an option
<br/><br/>

```gherkin
Then the option "Guest" within the select "edit-roles" should not exist
```

</details>

<details>
  <summary><code>@Then the option :option within the select :selector should be selected</code></summary>

<br/>
Assert that a select option is selected
<br/><br/>

```gherkin
Then the option "Administrator" within the select "edit-roles" should be selected
```

</details>

<details>
  <summary><code>@Then the option :option within the select :selector should not be selected</code></summary>

<br/>
Assert that a select option is not selected
<br/><br/>

```gherkin
Then the option "Editor" within the select "edit-roles" should not be selected
```

</details>

<details>
  <summary><code>@Then the radio button :selector should be selected</code></summary>

<br/>
Assert that a radio button is selected
<br/><br/>

```gherkin
Then the radio button "Option A" should be selected
Then the radio button "edit-field-choice-option-a" should be selected
```

</details>

<details>
  <summary><code>@Then the radio button :selector should not be selected</code></summary>

<br/>
Assert that a radio button is not selected
<br/><br/>

```gherkin
Then the radio button "Option B" should not be selected
Then the radio button "edit-field-choice-option-b" should not be selected
```

</details>

## FileDownloadTrait

[Source](src/Steps/Web/FileDownloadTrait.php), [Example](tests/behat/features/file_download.feature)

>  Test file download functionality with content verification.
>  - Download files through links and URLs with session cookie handling.
>  - Verify file names, content, and zip archive entries.
>  - Set up download directories and handle file cleanup.
>  
>  Skip processing with tag: `@behat-steps-skip:FileDownloadTrait`.
>  <br/><br/>
>  Special tags:
>  - `@download` - enable download handling


### FileDownloadTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `file_download.enabled` | boolean | `TRUE` | `@behat-steps-skip:FileDownloadTrait` | If `TRUE`, empties and creates the `temp_dir` directory before a `@download` scenario and deletes it afterward. If `FALSE`, the download steps need that directory to exist already. |
| `file_download.temp_dir` | string | `'/tmp/behat_downloads'` | - | The directory the download steps write downloaded files into. A `@download` scenario deletes it, with everything in it, before and after the scenario. A relative path resolves against the working directory, which bootstrapping Drupal in-process changes, so an absolute path is safer. Inside a directory open to every account, such as `/tmp`, a download fails when this directory is a link or belongs to another account. |
| `file_download.timeout` | integer | `120` | - | The time, in seconds, a download can go without receiving data before it fails. |
| `file_download.max_duration` | integer | `600` | - | The longest time, in seconds, a download can take in total, redirects included, before it fails. `0` sets no limit, so set it only for a server you trust. |
| `file_download.max_size` | integer | `512` | - | The size, in megabytes, of the largest file a download can fetch before it fails, counted after decompression. `0` sets no limit, so set it only for a server you trust. |

<details>
  <summary><code>@When I download the file from the URL :url</code></summary>

<br/>
Download a file from the specified URL
<br/><br/>

```gherkin
When I download the file from the URL "/files/document.pdf"
When I download the file from the URL "http://example.com/files/report.xlsx"
```

</details>

<details>
  <summary><code>@When I download the file from the link :link</code></summary>

<br/>
Download the file from the specified HTML link
<br/><br/>

```gherkin
When I download the file from the link "Download PDF"
When I download the file from the link "Get Report"
```

</details>

<details>
  <summary><code>@Then the downloaded file should contain:</code></summary>

<br/>
Assert the contents of the download file
<br/><br/>

```gherkin
Then the downloaded file should contain:
"""
Financial Report 2023
"""
```

</details>

<details>
  <summary><code>@Then the downloaded file name should be :name</code></summary>

<br/>
Assert the file name of the downloaded file
<br/><br/>

```gherkin
Then the downloaded file name should be "report.pdf"
```

</details>

<details>
  <summary><code>@Then the downloaded file name should contain :partial_name</code></summary>

<br/>
Assert the downloaded file name contains a specific string
<br/><br/>

```gherkin
Then the downloaded file name should contain "report"
```

</details>

<details>
  <summary><code>@Then the downloaded file should be a zip archive containing files with the following names:</code></summary>

<br/>
Assert the downloaded file should be a zip archive containing specific files
<br/><br/>

```gherkin
Then the downloaded file should be a zip archive containing files with the following names:
  | document.pdf |
  | image.jpg    |
  | data.csv     |
```

</details>

<details>
  <summary><code>@Then the downloaded file should be a zip archive containing files with the following partial names:</code></summary>

<br/>
Assert the downloaded file should be a zip archive containing files with partial names
<br/><br/>

```gherkin
Then the downloaded file should be a zip archive containing files with the following partial names:
  | report |
  | data   |
  | image  |
```

</details>

<details>
  <summary><code>@Then the downloaded file should be a zip archive not containing files with the following partial names:</code></summary>

<br/>
Assert the downloaded file is a zip archive not containing files with partial names
<br/><br/>

```gherkin
Then the downloaded file should be a zip archive not containing files with the following partial names:
  | confidential |
  | private      |
  | draft        |
```

</details>

## IframeTrait

[Source](src/Steps/Web/IframeTrait.php), [Example](tests/behat/features/iframe.feature)

>  Switch between iframes and the root document.
>  - Switch to iframes by CSS selector, including unnamed iframes.
>  - Switch back to the root (top-level) document.


<details>
  <summary><code>@When I switch to the iframe :selector</code></summary>

<br/>
Switch to an iframe identified by CSS selector
<br/><br/>

```gherkin
When I switch to the iframe "iframe.payment-form"
When I switch to the iframe "#recaptcha iframe"
```

</details>

<details>
  <summary><code>@When I switch to the root document</code></summary>

<br/>
Switch back to the root (top-level) document from an iframe
<br/><br/>

```gherkin
When I switch to the root document
```

</details>

## JavascriptTrait

[Source](src/Steps/Web/JavascriptTrait.php), [Example](tests/behat/features/javascript.feature)

>  Automatically detect JavaScript errors during test execution.
>  - Collects JavaScript errors from `window.onerror`, `unhandledrejection`
>  and `console.error`.
>  - Automatically asserts no errors at end of scenarios with `@javascript` tag.
>  - Collects errors after every step and re-injects the collector when the
>  URL changes.
>  - The `@js-errors` tag bypasses error checking when errors are expected.
>  
>  Skip processing with tags: `@behat-steps-skip:JavascriptTrait`
>  <br/><br/>
>  Special tags:
>  - `@js-errors` - bypasses error assertion for a scenario.
>  
>  Automatic error detection:
>  ```
>  @javascript
>  Scenario: Navigation without JS errors (will fail if errors occur)
>    Given I visit "/home"
>    When I click on "About"
>    Then I should see "About Us"
>  ```
>  <br/><br/>
>  Bypassing error detection:
>  ```
>  @javascript @js-errors
>  Scenario: Legacy page with known errors (will not fail)
>    Given I visit "/legacy-page"
>  ```


### JavascriptTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `javascript.enabled` | boolean | `TRUE` | `@behat-steps-skip:JavascriptTrait` | If `TRUE`, collects the uncaught errors, unhandled promise rejections and `console.error()` calls of the pages a `@javascript` scenario visits. The collector is injected into a page after it loads, so errors thrown while the page loads aren't collected. If `FALSE`, nothing is collected and `fail_on_errors` has no effect. |
| `javascript.fail_on_errors` | boolean | `TRUE` | `@js-errors` | If `TRUE`, a collected error fails the scenario. If `FALSE`, errors are still collected and don't fail it. |

## JsonTrait

[Source](src/Steps/Web/JsonTrait.php), [Example](tests/behat/features/json.feature)

>  Assert JSON responses with path, document and schema checks.
>  - Assert response is valid JSON format.
>  - Assert values at JSONPath expressions.
>  - Assert JSONPath existence, type, and element counts.
>  - Compare the response, or the value at a JSONPath, with a JSON document.
>  - Validate the response against a JSON Schema.
>  - Save the value at a JSONPath expression for later steps.
>  
>  The steps read the response of the last REST request, so send one with
>  `When I send a REST :method request to :url` first.
>  <br/><br/>
>  JSONPath expressions use the standard `$.path.to[0].value` syntax.
>  <br/><br/>
>  The steps that compare JSON are strict about types, so `"42"` and `42`
>  differ, while `1` and `1.0` are the same number. A `should be` step compares
>  everything: key order doesn't matter, array order does. A `should contain`
>  step ignores the keys that aren't listed, and an array matches when it holds
>  a separate item for each listed one, in any order.
>  <br/><br/>
>  A string in the expected JSON that is 1 of these placeholders matches a value
>  that changes between runs:
>  - `"@any@"` matches any value, `null` included.
>  - `"@string@"`, `"@integer@"`, `"@number@"`, `"@boolean@"`, `"@array@"` and
>  `"@object@"` match any value of that type.
>  - `"@pattern:/^[a-z]+$/@"` matches a string against a regular expression.
>  JSON needs each backslash doubled, as in `"@pattern:/^\\d+$/@"`.
>  <br/><br/>
>  Any other name between the `@` signs fails the step. To expect a text that
>  reads like a placeholder, match it with a pattern: `"@pattern:/^@any@$/@"`.
>  <br/><br/>
>  PHP rounds an integer beyond 64 bits, so expecting one fails the step. Match
>  it with `"@integer@"`.
>  <br/><br/>
>  The JSON path steps require the optional `softcreatr/jsonpath` package:
>  `composer require --dev softcreatr/jsonpath:^2.0`.
>  <br/><br/>
>  The JSON Schema steps require the optional `justinrainbow/json-schema`
>  package: `composer require --dev justinrainbow/json-schema`.
>  <br/><br/>
>  A document that a schema refers to with `$ref` can load further documents
>  only from `json-schema.org` and from the sites the schema itself names. A
>  site is a scheme, a host and a port, so `http://example.com` and
>  `https://example.com` are 2 sites. A redirect follows the same rule, except
>  from HTTP to HTTPS on the same host. To allow another site, add a reference
>  to 1 of its documents to the schema, for example under `definitions`. A
>  schema whose own ID is a relative path can also load local files.


<details>
  <summary><code>@Given the response JSON is loaded from the file :filename</code></summary>

<br/>
Set the response JSON content from a fixture file
<br/><br/>

```gherkin
Given the response JSON is loaded from the file "json_valid.json"
```

</details>

<details>
  <summary><code>@Given the response JSON is the following:</code></summary>

<br/>
Set the response JSON content directly from a PyString
<br/><br/>

```gherkin
Given the response JSON is the following:
  """
  {"name": "John Doe", "roles": ["admin", "editor"]}
  """
```

</details>

<details>
  <summary><code>@When I print the last JSON response</code></summary>

<br/>
Print the last JSON response
<br/><br/>

```gherkin
When I print the last JSON response
```

</details>

<details>
  <summary><code>@When I save the value of the JSON path :path as :name</code></summary>

<br/>
Save the value at a JSONPath for later steps to use as a token
<br/><br/>

```gherkin
When I save the value of the JSON path "$.id" as "order_id"
And I visit "/orders/{{ order_id }}"
```

</details>

<details>
  <summary><code>@Then the response should be in JSON format</code></summary>

<br/>
Assert that a response is valid JSON
<br/><br/>

```gherkin
Then the response should be in JSON format

# Content set by a fixture step is validated instead of the page content.
Given the response JSON is loaded from the file "json_valid.json"
Then the response should be in JSON format
```

</details>

<details>
  <summary><code>@Then the response should not be in JSON format</code></summary>

<br/>
Assert that a response is not valid JSON
<br/><br/>

```gherkin
Then the response should not be in JSON format
```

</details>

<details>
  <summary><code>@Then the JSON path :path should exist</code></summary>

<br/>
Assert that a JSONPath expression matches at least 1 value
<br/><br/>

```gherkin
Then the JSON path "$.name" should exist
Then the JSON path "$.user.roles[0]" should exist
```

</details>

<details>
  <summary><code>@Then the JSON path :path should not exist</code></summary>

<br/>
Assert that a JSONPath expression matches no values
<br/><br/>

```gherkin
Then the JSON path "$.nonexistent" should not exist
```

</details>

<details>
  <summary><code>@Then the JSON path :path should have the value :value</code></summary>

<br/>
Assert that the value at a JSONPath equals the expected value
<br/><br/>

```gherkin
Then the JSON path "$.name" should have the value "John Doe"
Then the JSON path "$.age" should have the value "42"
```

</details>

<details>
  <summary><code>@Then the JSON path :path should not have the value :value</code></summary>

<br/>
Assert that the value at a JSONPath does not equal the expected value
<br/><br/>

```gherkin
Then the JSON path "$.name" should not have the value "Jane Doe"
```

</details>

<details>
  <summary><code>@Then the JSON path :path should contain :value</code></summary>

<br/>
Assert that the value at a JSONPath contains the expected text
<br/><br/>

```gherkin
Then the JSON path "$.name" should contain "John"
```

</details>

<details>
  <summary><code>@Then the JSON path :path should not contain :value</code></summary>

<br/>
Assert that the value at a JSONPath does not contain the expected text
<br/><br/>

```gherkin
Then the JSON path "$.name" should not contain "Jane"
```

</details>

<details>
  <summary><code>@Then the JSON path :path should match :pattern</code></summary>

<br/>
Assert that the value at a JSONPath matches a regular expression
<br/><br/>

```gherkin
Then the JSON path "$.email" should match "/^[^@]+@example\.com$/"
```

</details>

<details>
  <summary><code>@Then the JSON path :path should not match :pattern</code></summary>

<br/>
Assert that the value at a JSONPath does not match a regular expression
<br/><br/>

```gherkin
Then the JSON path "$.email" should not match "/^admin@/"
```

</details>

<details>
  <summary><code>@Then the JSON path :path should be null</code></summary>

<br/>
Assert that the value at a JSONPath is null
<br/><br/>

```gherkin
Then the JSON path "$.deleted_at" should be null
```

</details>

<details>
  <summary><code>@Then the JSON path :path should be true</code></summary>

<br/>
Assert that the value at a JSONPath is boolean true
<br/><br/>

```gherkin
Then the JSON path "$.active" should be true
```

</details>

<details>
  <summary><code>@Then the JSON path :path should be false</code></summary>

<br/>
Assert that the value at a JSONPath is boolean false
<br/><br/>

```gherkin
Then the JSON path "$.disabled" should be false
```

</details>

<details>
  <summary><code>@Then the JSON path :path should have :count element(s)</code></summary>

<br/>
Assert that the array or object at a JSONPath has a number of elements
<br/><br/>

```gherkin
Then the JSON path "$.items" should have "3" elements
Then the JSON path "$.user" should have "2" elements
```

</details>

<details>
  <summary><code>@Then the response JSON should be:</code></summary>

<br/>
Assert that the response is the expected JSON
<br/><br/>

```gherkin
Then the response JSON should be:
  """
  {"id": "@integer@", "name": "Jane", "roles": ["editor"]}
  """
```

</details>

<details>
  <summary><code>@Then the response JSON should not be:</code></summary>

<br/>
Assert that the response is not the given JSON
<br/><br/>

```gherkin
Then the response JSON should not be:
  """
  {"id": "@integer@", "name": "John", "roles": []}
  """
```

</details>

<details>
  <summary><code>@Then the response JSON should contain:</code></summary>

<br/>
Assert that the response contains the expected JSON
<br/><br/>

```gherkin
Then the response JSON should contain:
  """
  {"name": "Jane", "email": "@pattern:/@example\\.com$/@"}
  """
```

</details>

<details>
  <summary><code>@Then the response JSON should not contain:</code></summary>

<br/>
Assert that the response does not contain the given JSON
<br/><br/>

```gherkin
Then the response JSON should not contain:
  """
  {"roles": ["administrator"]}
  """
```

</details>

<details>
  <summary><code>@Then the JSON path :path should be the following JSON:</code></summary>

<br/>
Assert that the value at a JSONPath is the expected JSON
<br/><br/>

```gherkin
Then the JSON path "$.user" should be the following JSON:
  """
  {"id": "@any@", "roles": ["admin", "editor"]}
  """
```

</details>

<details>
  <summary><code>@Then the JSON path :path should not be the following JSON:</code></summary>

<br/>
Assert that the value at a JSONPath is not the given JSON
<br/><br/>

```gherkin
Then the JSON path "$.user.roles" should not be the following JSON:
  """
  []
  """
```

</details>

<details>
  <summary><code>@Then the JSON path :path should contain the following JSON:</code></summary>

<br/>
Assert that the value at a JSONPath contains the expected JSON
<br/><br/>

```gherkin
Then the JSON path "$.items" should contain the following JSON:
  """
  [{"sku": "A-1"}]
  """
```

</details>

<details>
  <summary><code>@Then the JSON path :path should not contain the following JSON:</code></summary>

<br/>
Assert that the value at a JSONPath does not contain the given JSON
<br/><br/>

```gherkin
Then the JSON path "$.items" should not contain the following JSON:
  """
  [{"sku": "B-2"}]
  """
```

</details>

<details>
  <summary><code>@Then the response should match the following JSON schema:</code></summary>

<br/>
Assert that the response validates against an inline JSON Schema
<br/><br/>

```gherkin
Then the response should match the following JSON schema:
  """
  {"type": "object", "required": ["name"], "properties": {"name": {"type": "string"}}}
  """
```

</details>

<details>
  <summary><code>@Then the response should match the JSON schema in the file :filename</code></summary>

<br/>
Assert that the response validates against a JSON Schema from a file
<br/><br/>

```gherkin
Then the response should match the JSON schema in the file "json_schema.json"
```

</details>

## KeyboardTrait

[Source](src/Steps/Web/KeyboardTrait.php), [Example](tests/behat/features/keyboard.feature)

>  Simulate keyboard interactions in the browser.
>  - Trigger key press events, including named special keys.
>  - Press a string of characters 1 key at a time.
>  - Target a key press at a page element or at the focused element.


<details>
  <summary><code>@When I press the key :key</code></summary>

<br/>
Press a single keyboard key
<br/><br/>

```gherkin
When I press the key "a"
When I press the key "tab"
```

</details>

<details>
  <summary><code>@When I press the key :key on the element :selector</code></summary>

<br/>
Press a single keyboard key on the element
<br/><br/>

```gherkin
When I press the key "a" on the element "#edit-title"
When I press the key "tab" on the element "#edit-title"
```

</details>

<details>
  <summary><code>@When I press the keys :keys</code></summary>

<br/>
Press multiple keyboard keys
<br/><br/>

```gherkin
When I press the keys "abc"
```

</details>

<details>
  <summary><code>@When I press the keys :keys on the element :selector</code></summary>

<br/>
Press multiple keyboard keys on the element
<br/><br/>

```gherkin
When I press the keys "abc" on the element "#edit-title"
```

</details>

## LinkTrait

[Source](src/Steps/Web/LinkTrait.php), [Example](tests/behat/features/link.feature)

>  Verify link elements with attribute and content assertions.
>  - Find links by text, by title, or by text and href, optionally within an
>  element.
>  - Assert link existence and href match.
>  - Assert absolute and relative link paths.


<details>
  <summary><code>@When I follow the link with the title :title</code></summary>

<br/>
Click on the link with a title
<br/><br/>

```gherkin
When I follow the link with the title "Return to site content"
```

</details>

<details>
  <summary><code>@Then I should see the link :link</code></summary>

<br/>
Assert that a link exists
<br/><br/>

```gherkin
Then I should see the link "About us"
```

</details>

<details>
  <summary><code>@Then I should not see the link :link</code></summary>

<br/>
Assert that a link does not exist
<br/><br/>

```gherkin
Then I should not see the link "Admin"
```

</details>

<details>
  <summary><code>@Then the link :link with the href :href should exist</code></summary>

<br/>
Assert a link with a href exists
<br/><br/>

```gherkin
Then the link "About us" with the href "/about-us" should exist
Then the link "About us" with the href "/about*" should exist
```

</details>

<details>
  <summary><code>@Then the link :link with the href :href within the element :selector should exist</code></summary>

<br/>
Assert link with a href exists within an element
<br/><br/>

```gherkin
Then the link "About us" with the href "/about-us" within the element ".main-nav" should exist
Then the link "About us" with the href "/about*" within the element ".main-nav" should exist
```

</details>

<details>
  <summary><code>@Then the link :link with the href :href should not exist</code></summary>

<br/>
Assert link with a href does not exist
<br/><br/>

```gherkin
Then the link "About us" with the href "/about-us" should not exist
Then the link "About us" with the href "/about*" should not exist
```

</details>

<details>
  <summary><code>@Then the link :link with the href :href within the element :selector should not exist</code></summary>

<br/>
Assert link with a href does not exist within an element
<br/><br/>

```gherkin
Then the link "About us" with the href "/about-us" within the element ".main-nav" should not exist
Then the link "About us" with the href "/about*" within the element ".main-nav" should not exist
```

</details>

<details>
  <summary><code>@Then the link with the title :title should exist</code></summary>

<br/>
Assert that a link with a title exists
<br/><br/>

```gherkin
Then the link with the title "Return to site content" should exist
```

</details>

<details>
  <summary><code>@Then the link with the title :title should not exist</code></summary>

<br/>
Assert that a link with a title does not exist
<br/><br/>

```gherkin
Then the link with the title "Some non-existing title" should not exist
```

</details>

<details>
  <summary><code>@Then the link :link should be an absolute link</code></summary>

<br/>
Assert that the link with a text is absolute
<br/><br/>

```gherkin
Then the link "my-link-title" should be an absolute link
```

</details>

<details>
  <summary><code>@Then the link :link should not be an absolute link</code></summary>

<br/>
Assert that the link is not absolute
<br/><br/>

```gherkin
Then the link "Return to site content" should not be an absolute link
```

</details>

## MappingTrait

[Source](src/Steps/Web/MappingTrait.php), [Example](tests/behat/features/mapping.feature)

>  Replace `{{ Key }}` tokens in step arguments and table cells.
>  - Resolve a token against the `mapping.groups` option.
>  - Fail the step when a key is not mapped and no step has saved a value
>  under it.
>  <br/><br/>
>  Whitespace inside the braces is ignored, so `{{ Key }}` and `{{Key}}`
>  resolve identically. Keys are unique across groups, so the group a key was
>  declared in does not take part in the lookup.
>  <br/><br/>
>  The transform matches the token's braces rather than a placeholder name, so
>  1 map covers every string argument without the step opting in.
>  <br/><br/>
>  The steps that save a value, such as `I save the value of the field :field as
>  :name`, define tokens of the same shape for the rest of the scenario. They
>  can't save under a configured key, unless the scenario skips this trait.
>  <br/><br/>
>  Operates on Gherkin text alone: no Mink session and no backend, so the trait
>  works in any suite.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:MappingTrait`.


### MappingTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `mapping.enabled` | boolean | `TRUE` | `@behat-steps-skip:MappingTrait` | If `TRUE`, replaces `{{ Key }}` tokens in step arguments and table cells with values from `groups`, though not in multiline text. If `FALSE`, tokens stay as written. |
| `mapping.groups` | map | `[]` | - | The values `{{ Key }}` tokens resolve to, as a map of group names to maps of keys and their values. Group names only organize the keys, so a key has to be unique across all groups, and it matches as written, case included. A token whose key no group holds fails the step, unless an earlier step of the scenario saved a value under that name. A step can't save a value under a key a group holds. |

## MessageTrait

[Source](src/Steps/Web/MessageTrait.php), [Example](tests/behat/features/message.feature)

>  Assert status, error, warning and success messages rendered on the page.
>  - Match a single message by substring, per message type.
>  - Match a table of messages in 1 step.
>  
>  Each message type resolves to a CSS selector from the `message.selectors`
>  option, keyed `default`, `error`, `success` and `warning`. A message
>  matches when the text of any element found by that selector contains the
>  expected string.


### MessageTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `message.selectors` | map | `[]` | - | The CSS selector of the message region for each severity the message steps check, keyed `default`, `error`, `success` and `warning`. `default` is the selector of the steps that name no severity. None is set by default, so a message step fails until its key is set. |

<details>
  <summary><code>@Then I should see the message :message</code></summary>

<br/>
Assert that a status message is present
<br/><br/>

```gherkin
Then I should see the message "Changes saved"
```

</details>

<details>
  <summary><code>@Then I should not see the message :message</code></summary>

<br/>
Assert that a status message is absent
<br/><br/>

```gherkin
Then I should not see the message "Access denied"
```

</details>

<details>
  <summary><code>@Then I should see the error message :message</code></summary>

<br/>
Assert that an error message is present
<br/><br/>

```gherkin
Then I should see the error message "Username field is required"
```

</details>

<details>
  <summary><code>@Then I should not see the error message :message</code></summary>

<br/>
Assert that an error message is absent
<br/><br/>

```gherkin
Then I should not see the error message "Access denied"
```

</details>

<details>
  <summary><code>@Then I should see the success message :message</code></summary>

<br/>
Assert that a success message is present
<br/><br/>

```gherkin
Then I should see the success message "Article has been created"
```

</details>

<details>
  <summary><code>@Then I should not see the success message :message</code></summary>

<br/>
Assert that a success message is absent
<br/><br/>

```gherkin
Then I should not see the success message "Changes saved"
```

</details>

<details>
  <summary><code>@Then I should see the warning message :message</code></summary>

<br/>
Assert that a warning message is present
<br/><br/>

```gherkin
Then I should see the warning message "This action cannot be undone"
```

</details>

<details>
  <summary><code>@Then I should not see the warning message :message</code></summary>

<br/>
Assert that a warning message is absent
<br/><br/>

```gherkin
Then I should not see the warning message "deprecated"
```

</details>

<details>
  <summary><code>@Then I should see the following error messages:</code></summary>

<br/>
Assert that every error message in the table is present
<br/><br/>

```gherkin
Then I should see the following error messages:
  | Username field is required |
  | Password field is required |
```

</details>

<details>
  <summary><code>@Then I should not see the following error messages:</code></summary>

<br/>
Assert that no error message in the table is present
<br/><br/>

```gherkin
Then I should not see the following error messages:
  | Access denied |
```

</details>

<details>
  <summary><code>@Then I should see the following success messages:</code></summary>

<br/>
Assert that every success message in the table is present
<br/><br/>

```gherkin
Then I should see the following success messages:
  | Article has been created |
```

</details>

<details>
  <summary><code>@Then I should not see the following success messages:</code></summary>

<br/>
Assert that no success message in the table is present
<br/><br/>

```gherkin
Then I should not see the following success messages:
  | Changes saved |
```

</details>

<details>
  <summary><code>@Then I should see the following warning messages:</code></summary>

<br/>
Assert that every warning message in the table is present
<br/><br/>

```gherkin
Then I should see the following warning messages:
  | This action cannot be undone |
```

</details>

<details>
  <summary><code>@Then I should not see the following warning messages:</code></summary>

<br/>
Assert that no warning message in the table is present
<br/><br/>

```gherkin
Then I should not see the following warning messages:
  | deprecated |
```

</details>

## MetatagTrait

[Source](src/Steps/Web/MetatagTrait.php), [Example](tests/behat/features/metatag.feature)

>  Assert `<meta>` tags and head/SEO markup in page markup.
>  - Assert the page title.
>  - Assert presence and content of meta tags.
>  - Verify meta tag content is free of HTML markup.
>  - Assert canonical URL, robots directives and indexability.
>  - Assert hreflang alternates are valid and reciprocal.
>  - Assert Open Graph and Twitter Card completeness.
>  - Assert schema.org JSON-LD items and their properties.


<details>
  <summary><code>@Then the page title should be :title</code></summary>

<br/>
Assert that the page title equals a value
<br/><br/>

```gherkin
Then the page title should be "Contact us | Example"
```

</details>

<details>
  <summary><code>@Then the page title should not be :title</code></summary>

<br/>
Assert that the page title does not equal a value
<br/><br/>

```gherkin
Then the page title should not be "Page not found | Example"
```

</details>

<details>
  <summary><code>@Then the page title should contain :partial_title</code></summary>

<br/>
Assert that the page title contains a value
<br/><br/>

```gherkin
Then the page title should contain "Contact us"
```

</details>

<details>
  <summary><code>@Then the page title should not contain :partial_title</code></summary>

<br/>
Assert that the page title does not contain a value
<br/><br/>

```gherkin
Then the page title should not contain "Error"
```

</details>

<details>
  <summary><code>@Then the meta tag with the following attributes should exist:</code></summary>

<br/>
Assert that a meta tag with specific attributes and values exists
<br/><br/>

```gherkin
Then the meta tag with the following attributes should exist:
  | name    | description          |
  | content | My page description  |
```

</details>

<details>
  <summary><code>@Then the meta tag with the following attributes should not exist:</code></summary>

<br/>
Assert that a meta tag with specific attributes and values does not exist
<br/><br/>

```gherkin
Then the meta tag with the following attributes should not exist:
  | name    | nonexistent          |
  | content | Some content         |
```

</details>

<details>
  <summary><code>@Then the meta tag :name should not contain any HTML tags</code></summary>

<br/>
Assert a meta tag does not contain HTML tags
<br/><br/>

```gherkin
Then the meta tag "og:description" should not contain any HTML tags
Then the meta tag "description" should not contain any HTML tags
```

</details>

<details>
  <summary><code>@Then the canonical URL should be :url</code></summary>

<br/>
Assert the canonical URL equals a value
<br/><br/>

```gherkin
Then the canonical URL should be "https://example.com/about"
Then the canonical URL should be "/about"
```

</details>

<details>
  <summary><code>@Then the canonical URL should exist</code></summary>

<br/>
Assert the canonical URL is present
<br/><br/>

```gherkin
Then the canonical URL should exist
```

</details>

<details>
  <summary><code>@Then the canonical URL should not exist</code></summary>

<br/>
Assert the canonical URL is absent
<br/><br/>

```gherkin
Then the canonical URL should not exist
```

</details>

<details>
  <summary><code>@Then the page should be indexable</code></summary>

<br/>
Assert the page is indexable
<br/><br/>

```gherkin
Then the page should be indexable
```

</details>

<details>
  <summary><code>@Then the page should not be indexable</code></summary>

<br/>
Assert the page is not indexable
<br/><br/>

```gherkin
Then the page should not be indexable
```

</details>

<details>
  <summary><code>@Then the robots meta tag should contain :directive</code></summary>

<br/>
Assert the robots meta tag contains a directive
<br/><br/>

```gherkin
Then the robots meta tag should contain "noindex"
Then the robots meta tag should contain "nofollow"
```

</details>

<details>
  <summary><code>@Then the robots meta tag should not contain :directive</code></summary>

<br/>
Assert the robots meta tag does not contain a directive
<br/><br/>

```gherkin
Then the robots meta tag should not contain "noindex"
Then the robots meta tag should not contain "nofollow"
```

</details>

<details>
  <summary><code>@Then the hreflang alternates should be valid</code></summary>

<br/>
Assert hreflang alternates are valid
<br/><br/>

```gherkin
Then the hreflang alternates should be valid
```

</details>

<details>
  <summary><code>@Then the hreflang alternates should have reciprocal return links</code></summary>

<br/>
Assert hreflang alternates have reciprocal return links
<br/><br/>

```gherkin
Then the hreflang alternates should have reciprocal return links
```

</details>

<details>
  <summary><code>@Then the Open Graph tags should be valid</code></summary>

<br/>
Assert the required Open Graph meta tags are present and non-empty
<br/><br/>

```gherkin
Then the Open Graph tags should be valid
```

</details>

<details>
  <summary><code>@Then the following Open Graph tags should exist:</code></summary>

<br/>
Assert the listed Open Graph meta tags are present and non-empty
<br/><br/>

```gherkin
Then the following Open Graph tags should exist:
  | og:title |
  | og:image |
  | og:url   |
```

</details>

<details>
  <summary><code>@Then the Twitter Card tags should be valid</code></summary>

<br/>
Assert the required Twitter Card meta tags are present and non-empty
<br/><br/>

```gherkin
Then the Twitter Card tags should be valid
```

</details>

<details>
  <summary><code>@Then the following Twitter Card tags should exist:</code></summary>

<br/>
Assert the listed Twitter Card meta tags are present and non-empty
<br/><br/>

```gherkin
Then the following Twitter Card tags should exist:
  | twitter:card  |
  | twitter:title |
```

</details>

<details>
  <summary><code>@Then a :schema_type JSON-LD item should exist</code></summary>

<br/>
Assert that a schema.org JSON-LD item of a type exists on the page
<br/><br/>

```gherkin
Then a "WebSite" JSON-LD item should exist
```

</details>

<details>
  <summary><code>@Then a :schema_type JSON-LD item should not exist</code></summary>

<br/>
Assert that no schema.org JSON-LD item of a type exists on the page
<br/><br/>

```gherkin
Then a "NewsArticle" JSON-LD item should not exist
```

</details>

<details>
  <summary><code>@Then a :schema_type JSON-LD item with the following properties should exist:</code></summary>

<br/>
Assert that a schema.org JSON-LD item of a type has the listed properties
<br/><br/>

```gherkin
Then a "PodcastEpisode" JSON-LD item with the following properties should exist:
  | property          | value         |
  | url               | [current_url] |
  | name              | [not_empty]   |
  | partOfSeries.name | My podcast    |
```

</details>

## ModalTrait

[Source](src/Steps/Web/ModalTrait.php), [Example](tests/behat/features/modal.feature)

>  Interact with and assert modals.
>  - Assert modal visibility.
>  - Assert modal content.
>  - Interact with modal buttons.
>  
>  Supports multiple modal implementations (jQuery UI dialogs, Bootstrap
>  modals, native HTML dialog element, custom modals) through the
>  `modal.selectors`, `modal.content_selectors` and `modal.close_selectors`
>  options. All steps require a JavaScript-enabled browser driver.


### ModalTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `modal.selectors` | map | `[...]` | - | The CSS selectors of the modal container, tried in order. The steps use the first visible match, even when an earlier selector matches a hidden modal, and the first hidden match when none is visible. |
| `modal.content_selectors` | map | `[...]` | - | The CSS selectors of the modal's content element, tried in order within the visible modal. The steps use the first selector that matches. |
| `modal.close_selectors` | map | `[...]` | - | The CSS selectors of the modal's close button, tried in order within the visible modal. The step clicks the first match. |
| `modal.wait_timeout` | integer | `3` | - | The longest time, in seconds, `I wait for the modal to appear` waits for a modal to show. |

<details>
  <summary><code>@When I close the modal</code></summary>

<br/>
Close the modal by clicking the close button
<br/><br/>

```gherkin
When I close the modal
```

</details>

<details>
  <summary><code>@When I click on the element :selector in the modal</code></summary>

<br/>
Click an element in the modal by CSS selector, button label, or link text
<br/><br/>

```gherkin
When I click on the element "Save" in the modal
When I click on the element ".btn-save" in the modal
When I click on the element "Cancel" in the modal
```

</details>

<details>
  <summary><code>@When I wait for the modal to appear</code></summary>

<br/>
Wait for the modal to appear
<br/><br/>

```gherkin
When I wait for the modal to appear
```

</details>

<details>
  <summary><code>@Then I should see the modal</code></summary>

<br/>
Assert that the modal is visible
<br/><br/>

```gherkin
Then I should see the modal
```

</details>

<details>
  <summary><code>@Then I should not see the modal</code></summary>

<br/>
Assert that the modal is not visible
<br/><br/>

```gherkin
Then I should not see the modal
```

</details>

<details>
  <summary><code>@Then I should see the text :text in the modal</code></summary>

<br/>
Assert that the modal contains text
<br/><br/>

```gherkin
Then I should see the text "Welcome message" in the modal
```

</details>

<details>
  <summary><code>@Then I should not see the text :text in the modal</code></summary>

<br/>
Assert that the modal does not contain text
<br/><br/>

```gherkin
Then I should not see the text "Error message" in the modal
```

</details>

## PageHealthTrait

[Source](src/Steps/Web/PageHealthTrait.php), [Example](tests/behat/features/page_health.feature)

>  Check a site for broken pages, redirects, crawler rules and images.
>  - Assert the status code of every page in a sitemap.
>  - Assert where a path redirects and with which status code.
>  - Assert whether `robots.txt` allows or blocks a path for a crawler.
>  - Assert that every image on the page loaded, lazy images included.
>  
>  The sitemap, redirect and `robots.txt` steps send their own requests as the
>  scenario's visitor, so the page in the browser stays where it was. The image
>  step needs a browser driver that runs JavaScript.


### PageHealthTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `page_health.image_timeout` | integer | `10` | - | The longest time, in seconds, `all images on the page should be loaded` waits for the images on the page to load, counted from the first image it scrolls to. |

<details>
  <summary><code>@Then the pages in the sitemap :path should respond with the status code :code</code></summary>

<br/>
Assert that every page in a sitemap responds with a status code
<br/><br/>

```gherkin
Then the pages in the sitemap "/sitemap.xml" should respond with the status code 200
```

</details>

<details>
  <summary><code>@Then the pages in the sitemap :path with a limit of :count page(s) should respond with the status code :code</code></summary>

<br/>
Assert that a number of pages in a sitemap respond with a status code
<br/><br/>

```gherkin
Then the pages in the sitemap "/sitemap.xml" with a limit of 50 pages should respond with the status code 200
```

</details>

<details>
  <summary><code>@Then the path :path should redirect to :destination with the status code :code</code></summary>

<br/>
Assert that a path redirects to a destination with a status code
<br/><br/>

```gherkin
Then the path "/old-page" should redirect to "/new-page" with the status code 301
Then the path "/promo" should redirect to "https://example.com/promo" with the status code 302
```

</details>

<details>
  <summary><code>@Then the path :path should be allowed for the crawler :name</code></summary>

<br/>
Assert that `robots.txt` allows a path for a crawler
<br/><br/>

```gherkin
Then the path "/about" should be allowed for the crawler "Googlebot"
```

</details>

<details>
  <summary><code>@Then the path :path should be blocked for the crawler :name</code></summary>

<br/>
Assert that `robots.txt` blocks a path for a crawler
<br/><br/>

```gherkin
Then the path "/admin/" should be blocked for the crawler "Googlebot"
```

</details>

<details>
  <summary><code>@Then all images on the page should be loaded</code></summary>

<br/>
Assert that every image on the page is loaded
<br/><br/>

```gherkin
Then all images on the page should be loaded
```

</details>

## PathTrait

[Source](src/Steps/Web/PathTrait.php), [Example](tests/behat/features/path.feature)

>  Navigate and verify paths with URL validation.
>  - Assert current page location with front page special handling.
>  - Configure basic authentication for protected path access.
>  - Validate URL query parameters with expected values.


<details>
  <summary><code>@Given I am using basic authentication with the username :username and the password :password</code></summary>

<br/>
Set basic authentication for the current session
<br/><br/>

```gherkin
Given I am using basic authentication with the username "myusername" and the password "mypassword"
```

</details>

<details>
  <summary><code>@When I visit :path</code></summary>

<br/>
Navigate to a path
<br/><br/>

```gherkin
When I visit "/about-us"
When I visit "https://example.com/about-us"
```

</details>

<details>
  <summary><code>@When I go back</code></summary>

<br/>
Navigate back in browser history
<br/><br/>

```gherkin
When I go back
```

</details>

<details>
  <summary><code>@Then the path should be :path</code></summary>

<br/>
Assert that the current page is a specified path
<br/><br/>

```gherkin
Then the path should be "/about-us"
Then the path should be "/"
Then the path should be "<front>"
```

</details>

<details>
  <summary><code>@Then the path should not be :path</code></summary>

<br/>
Assert that the current page is not a specified path
<br/><br/>

```gherkin
Then the path should not be "/about-us"
Then the path should not be "/"
Then the path should not be "<front>"
```

</details>

<details>
  <summary><code>@Then the URL should have the query parameter :name</code></summary>

<br/>
Assert that current URL has a query parameter
<br/><br/>

```gherkin
Then the URL should have the query parameter "filter"
```

</details>

<details>
  <summary><code>@Then the URL should have the query parameter :name with the value :value</code></summary>

<br/>
Assert that current URL has a query parameter with a specific value
<br/><br/>

```gherkin
Then the URL should have the query parameter "filter" with the value "recent"
```

</details>

<details>
  <summary><code>@Then the URL should not have the query parameter :name</code></summary>

<br/>
Assert that current URL has no query parameter
<br/><br/>

```gherkin
Then the URL should not have the query parameter "filter"
```

</details>

<details>
  <summary><code>@Then the URL should not have the query parameter :name with the value :value</code></summary>

<br/>
Assert that current URL does not have a query parameter with a value
<br/><br/>

```gherkin
Then the URL should not have the query parameter "filter" with the value "recent"
```

</details>

## RandomTrait

[Source](src/Steps/Web/RandomTrait.php), [Example](tests/behat/features/random.feature)

>  Replace random-value tokens in step arguments and table cells.
>  - Resolve `[?<name>:<type>[,<args>]]` tokens to generated values.
>  - Return 1 value per token for the whole scenario.
>  
>  Built-in types are `string`, `name`, `machine_name`, `int`, `email` and
>  `uuid`. The default is `string` with length `10`, so `[?title]`,
>  `[?title:string]` and `[?title:string,10]` share 1 value.
>  <br/><br/>
>  Operates on Gherkin text alone: no Mink session and no backend, so the trait
>  works in any suite.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:RandomTrait`.


### RandomTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `random.enabled` | boolean | `TRUE` | `@behat-steps-skip:RandomTrait` | If `TRUE`, replaces `[?name]` and `[?name:type]` tokens in step arguments and table cells with random values, though not in multiline text. Tokens with the same name, type and arguments share 1 value for the whole scenario. If `FALSE`, tokens stay as written. |

## RegionTrait

[Source](src/Steps/Web/RegionTrait.php), [Example](tests/behat/features/region.feature)

>  Interact with and assert against named page regions.
>  - Click links, press buttons, fill fields and toggle checkboxes in a region.
>  - Assert text, headings, links, buttons and elements within a region.
>  
>  A region name resolves through the `region` Mink selector, which reads the
>  `regions:` map in the extension configuration. Every step throws when the
>  name is not mapped or the mapped selector matches nothing on the page.


<details>
  <summary><code>@When I follow the link :link in the region :region</code></summary>

<br/>
Click a link within a region
<br/><br/>

```gherkin
When I follow the link "Read more" in the region "content"
```

</details>

<details>
  <summary><code>@When I press the button :button in the region :region</code></summary>

<br/>
Press a button within a region
<br/><br/>

```gherkin
When I press the button "Save" in the region "sidebar"
```

</details>

<details>
  <summary><code>@When I fill in the field :field with :value in the region :region</code></summary>

<br/>
Fill a field within a region
<br/><br/>

```gherkin
When I fill in the field "Search" with "test" in the region "header"
```

</details>

<details>
  <summary><code>@When I check the checkbox :checkbox in the region :region</code></summary>

<br/>
Check a checkbox within a region
<br/><br/>

```gherkin
When I check the checkbox "Published" in the region "content"
```

</details>

<details>
  <summary><code>@When I uncheck the checkbox :checkbox in the region :region</code></summary>

<br/>
Uncheck a checkbox within a region
<br/><br/>

```gherkin
When I uncheck the checkbox "Promoted" in the region "content"
```

</details>

<details>
  <summary><code>@Then I should see the text :text in the region :region</code></summary>

<br/>
Assert that the text of a region contains a string
<br/><br/>

```gherkin
Then I should see the text "Welcome" in the region "content"
```

</details>

<details>
  <summary><code>@Then I should not see the text :text in the region :region</code></summary>

<br/>
Assert that the text of a region does not contain a string
<br/><br/>

```gherkin
Then I should not see the text "Error" in the region "content"
```

</details>

<details>
  <summary><code>@Then I should see the heading :heading in the region :region</code></summary>

<br/>
Assert that a region contains the heading
<br/><br/>

```gherkin
Then I should see the heading "Latest news" in the region "sidebar"
```

</details>

<details>
  <summary><code>@Then I should not see the heading :heading in the region :region</code></summary>

<br/>
Assert that a region does not contain the heading
<br/><br/>

```gherkin
Then I should not see the heading "Admin" in the region "sidebar"
```

</details>

<details>
  <summary><code>@Then I should see the link :link in the region :region</code></summary>

<br/>
Assert that a region contains the link
<br/><br/>

```gherkin
Then I should see the link "About us" in the region "footer"
```

</details>

<details>
  <summary><code>@Then I should not see the link :link in the region :region</code></summary>

<br/>
Assert that a region does not contain the link
<br/><br/>

```gherkin
Then I should not see the link "Admin" in the region "footer"
```

</details>

<details>
  <summary><code>@Then I should see the button :button in the region :region</code></summary>

<br/>
Assert that a region contains the button
<br/><br/>

```gherkin
Then I should see the button "Save" in the region "content"
```

</details>

<details>
  <summary><code>@Then I should not see the button :button in the region :region</code></summary>

<br/>
Assert that a region does not contain the button
<br/><br/>

```gherkin
Then I should not see the button "Delete" in the region "content"
```

</details>

<details>
  <summary><code>@Then the element :selector in the region :region should exist</code></summary>

<br/>
Assert that a region contains an element matching the selector
<br/><br/>

```gherkin
Then the element "blockquote" in the region "content" should exist
```

</details>

<details>
  <summary><code>@Then the element :selector in the region :region should not exist</code></summary>

<br/>
Assert that a region contains no element matching the selector
<br/><br/>

```gherkin
Then the element "blockquote" in the region "content" should not exist
```

</details>

<details>
  <summary><code>@Then the element :selector in the region :region should have the value :value</code></summary>

<br/>
Assert that an element in a region has text exactly equal to a value
<br/><br/>

```gherkin
Then the element "h2" in the region "content" should have the value "News"
```

</details>

<details>
  <summary><code>@Then the element :selector in the region :region should not have the value :value</code></summary>

<br/>
Assert that no element in a region has text exactly equal to a value
<br/><br/>

```gherkin
Then the element "h2" in the region "content" should not have the value "News"
```

</details>

<details>
  <summary><code>@Then the element :selector in the region :region should have the attribute :attribute with the value :value</code></summary>

<br/>
Assert that an element in a region has the attribute value
<br/><br/>

```gherkin
Then the element "img" in the region "content" should have the attribute "alt" with the value "Logo"
```

</details>

<details>
  <summary><code>@Then the element :selector with the text :text in the region :region should have the attribute :attribute with the value :value</code></summary>

<br/>
Assert that an element in a region with the text has the attribute value
<br/><br/>

```gherkin
Then the element "a" with the text "Home" in the region "header" should have the attribute "href" with the value "/"
```

</details>

<details>
  <summary><code>@Then the element :selector with the text :text in the region :region should have the CSS property :property with the value :value</code></summary>

<br/>
Assert that an element in a region with the text has the CSS value
<br/><br/>

```gherkin
Then the element "span" with the text "New" in the region "content" should have the CSS property "color" with the value "rgb(255, 0, 0)"
```

</details>

## ResponseTrait

[Source](src/Steps/Web/ResponseTrait.php), [Example](tests/behat/features/response.feature)

>  Verify HTTP response headers.
>  - Assert HTTP header presence and values.


<details>
  <summary><code>@Then the response should contain the header :name</code></summary>

<br/>
Assert that a response contains a header with specified name
<br/><br/>

```gherkin
Then the response should contain the header "Connection"
```

</details>

<details>
  <summary><code>@Then the response should not contain the header :name</code></summary>

<br/>
Assert that a response does not contain a header with a specified name
<br/><br/>

```gherkin
Then the response should not contain the header "Connection"
```

</details>

<details>
  <summary><code>@Then the response header :name should contain :value</code></summary>

<br/>
Assert that a response contains a header with a specified name and value
<br/><br/>

```gherkin
Then the response header "Connection" should contain "Keep-Alive"
```

</details>

<details>
  <summary><code>@Then the response header :name should not contain :value</code></summary>

<br/>
Assert a response does not contain a header with a specified name and value
<br/><br/>

```gherkin
Then the response header "Connection" should not contain "Keep-Alive"
```

</details>

## ResponsiveTrait

[Source](src/Steps/Web/ResponsiveTrait.php), [Example](tests/behat/features/responsive.feature)

>  Test responsive layouts with viewport control.
>  - Default breakpoints: mobile_portrait, tablet_landscape, desktop, etc.
>  - Custom breakpoint registration via `responsiveSetBreakpoints()`
>  - Tag-based viewport control using `@breakpoint:NAME` tag
>  - Step-based viewport control during scenario execution
>  - Individual width/height control or combined dimensions.
>  - Every viewport step needs a browser driver that can resize the window,
>  such as the one a `@javascript` scenario runs.
>  <br/><br/>
>  Tag-based viewport control:
>  ```
>  @javascript @breakpoint:mobile_portrait
>  Scenario: Mobile navigation test
>    When I am on the homepage
>    Then I should see the mobile menu
>  ```
>  <br/><br/>
>  Step-based viewport control:
>  ```
>  @javascript
>  Scenario: Responsive layout test
>    When I am on the homepage
>    And I set the viewport to the breakpoint "tablet_landscape"
>    Then I should see the tablet layout
>    When I set the viewport to "1920" by "1080"
>    Then I should see the desktop layout
>  ```
>  <br/><br/>
>  Custom breakpoints:
>  ```
>  class FeatureContext extends WebContext {
>  
>    #[BeforeScenario]
>    public function setupCustomBreakpoints(): void {
>      $this->responsiveSetBreakpoints([
>        'iphone_12' => '390x844',
>        '4k' => '3840x2160',
>      ]);
>    }
>  }
>  ```


<details>
  <summary><code>@Given the following responsive breakpoints exist:</code></summary>

<br/>
Set custom responsive breakpoints from a table
<br/><br/>

```gherkin
Given the following responsive breakpoints exist:
  | name       | dimensions |
  | iphone_12  | 390x844    |
  | 4k_display | 3840x2160  |
```

</details>

<details>
  <summary><code>@When I set the viewport to the breakpoint :breakpoint</code></summary>

<br/>
Set the viewport to a specific breakpoint
<br/><br/>

```gherkin
When I set the viewport to the breakpoint "mobile_portrait"
When I set the viewport to the breakpoint "desktop"
```

</details>

<details>
  <summary><code>@When I set the viewport width to :width</code></summary>

<br/>
Set the viewport width
<br/><br/>

```gherkin
When I set the viewport width to "1920"
When I set the viewport width to "768"
```

</details>

<details>
  <summary><code>@When I set the viewport height to :height</code></summary>

<br/>
Set the viewport height
<br/><br/>

```gherkin
When I set the viewport height to "1080"
When I set the viewport height to "900"
```

</details>

<details>
  <summary><code>@When I set the viewport to :width by :height</code></summary>

<br/>
Set the viewport to specific dimensions
<br/><br/>

```gherkin
When I set the viewport to "1920" by "1080"
When I set the viewport to "375" by "667"
```

</details>

## RestTrait

[Source](src/Steps/Web/RestTrait.php), [Example](tests/behat/features/rest.feature)

>  Test REST APIs with lightweight steps.
>  - Set HTTP headers for subsequent requests, literally or from a JSON path
>  in the last response.
>  - Send requests with any HTTP method (GET, POST, PUT, PATCH, DELETE), with
>  a body written inline or read from a fixture file.
>  - Send form fields, multipart fields with files, and query parameters.
>  - Assert the response status code, headers, body content and time.
>  
>  Requests go through the `rest` Mink session, apart from the browser's: they
>  carry no browser cookies, and the browser keeps its page. The JSON and XML
>  steps read the same session.
>  <br/><br/>
>  To fake an external API that the site itself calls, see
>  [Mocking external services](https://behat-steps.drevops.com/guides/mocking-services).
>  <br/><br/>
>  The JSON path header steps require the optional `softcreatr/jsonpath`
>  package: `composer require --dev softcreatr/jsonpath:^2.0`.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:RestTrait`.


### RestTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `rest.enabled` | boolean | `TRUE` | `@behat-steps-skip:RestTrait` | If `TRUE`, clears the REST headers before each scenario. If `FALSE`, they aren't cleared, which changes nothing, because Behat builds a new context for each scenario and its headers start empty. |
| `rest.trusted_hosts` | map | `[]` | - | The hosts, besides the site itself, that keep the headers, the credentials and the body of a REST request when a saved value or a redirect takes the request there. The site is the scheme, host and port the request starts from, with or without `www.`, so list a subdomain, or the host itself when it uses another port. An entry is a whole host name, without a scheme, a port, a path or a wildcard, and it matches every port. Every listed host receives the API tokens and the data of the suite, so list only hosts you control. A redirect to another scheme, host or port drops the `Authorization` and `Cookie` headers even when the list holds its host. A change from HTTPS to HTTP drops the other credentials and the body too, whatever the list holds. |

<details>
  <summary><code>@Given the REST header :name has the value :value</code></summary>

<br/>
Set a REST header for subsequent requests
<br/><br/>

```gherkin
Given the REST header "Accept" has the value "application/json"
Given the REST header "Authorization" has the value "Bearer abc123"
```

</details>

<details>
  <summary><code>@Given the REST header :name has the value from the JSON path :path</code></summary>

<br/>
Set a REST header to the value at a JSON path in the last REST response
<br/><br/>

```gherkin
Given the REST header "X-Session-Id" has the value from the JSON path "$.session_id"
```

</details>

<details>
  <summary><code>@Given the REST header :name has the value from the JSON path :path with the prefix :prefix</code></summary>

<br/>
Set a REST header to a prefix and the value at a JSON path
<br/><br/>

```gherkin
Given the REST header "Authorization" has the value from the JSON path "$.access_token" with the prefix "Bearer "
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url</code></summary>

<br/>
Send a REST request to a URL
<br/><br/>

```gherkin
When I send a REST "GET" request to "/api/resource"
When I send a REST "DELETE" request to "/api/resource/1"
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the body:</code></summary>

<br/>
Send a REST request to a URL with a body
<br/><br/>

```gherkin
When I send a REST "POST" request to "/api/resource" with the body:
  """
  {"name": "example"}
  """
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the body from the file :filename</code></summary>

<br/>
Send a REST request to a URL with a body read from a fixture file
<br/><br/>

```gherkin
When I send a REST "POST" request to "/api/import" with the body from the file "items.xml"
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the following form fields:</code></summary>

<br/>
Send a REST request to a URL with URL-encoded form fields
<br/><br/>

```gherkin
When I send a REST "POST" request to "/api/profile" with the following form fields:
  | name         | Jane |
  | address[zip] | 3000 |
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the following multipart fields:</code></summary>

<br/>
Send a REST request to a URL with multipart fields, files included
<br/><br/>

```gherkin
When I send a REST "POST" request to "/api/documents" with the following multipart fields:
  | title  | Report      |
  | author | @@jane      |
  | file   | @report.pdf |
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the following query parameters:</code></summary>

<br/>
Send a REST request to a URL with query parameters
<br/><br/>

```gherkin
When I send a REST "GET" request to "/api/items" with the following query parameters:
  | page         | 2    |
  | filter[type] | book |
```

</details>

<details>
  <summary><code>@When I print the last REST response</code></summary>

<br/>
Print the last REST response
<br/><br/>

```gherkin
When I print the last REST response
```

</details>

<details>
  <summary><code>@Then the REST response status code should be :code</code></summary>

<br/>
Assert the REST response status code
<br/><br/>

```gherkin
Then the REST response status code should be 200
Then the REST response status code should be 404
```

</details>

<details>
  <summary><code>@Then the REST response status code should be in the group :group</code></summary>

<br/>
Assert the REST response status code is in a group
<br/><br/>

```gherkin
Then the REST response status code should be in the group "success"
Then the REST response status code should be in the group "client error"
```

</details>

<details>
  <summary><code>@Then the REST response should arrive in less than :seconds second(s)</code></summary>

<br/>
Assert the REST response arrived in less than a number of seconds
<br/><br/>

```gherkin
Then the REST response should arrive in less than 2 seconds
```

</details>

<details>
  <summary><code>@Then the REST response should be empty</code></summary>

<br/>
Assert the REST response has an empty body
<br/><br/>

```gherkin
Then the REST response should be empty
```

</details>

<details>
  <summary><code>@Then the REST response should contain :value</code></summary>

<br/>
Assert the REST response contains text
<br/><br/>

```gherkin
Then the REST response should contain "success"
```

</details>

<details>
  <summary><code>@Then the REST response should contain the header :name</code></summary>

<br/>
Assert the REST response contains a header
<br/><br/>

```gherkin
Then the REST response should contain the header "Content-Type"
```

</details>

<details>
  <summary><code>@Then the REST response should not contain the header :name</code></summary>

<br/>
Assert the REST response does not contain a header
<br/><br/>

```gherkin
Then the REST response should not contain the header "Set-Cookie"
```

</details>

<details>
  <summary><code>@Then the REST response header :name should be :value</code></summary>

<br/>
Assert a header of the REST response has an exact value
<br/><br/>

```gherkin
Then the REST response header "Content-Type" should be "application/json"
```

</details>

<details>
  <summary><code>@Then the REST response header :name should contain :value</code></summary>

<br/>
Assert a header of the REST response contains a value
<br/><br/>

```gherkin
Then the REST response header "Content-Type" should contain "application/json"
```

</details>

<details>
  <summary><code>@Then the REST response header :name should not contain :value</code></summary>

<br/>
Assert a header of the REST response does not contain a value
<br/><br/>

```gherkin
Then the REST response header "Cache-Control" should not contain "public"
```

</details>

## StorageTrait

[Source](src/Steps/Web/StorageTrait.php), [Example](tests/behat/features/storage.feature)

>  Set, remove and assert the browser's local and session storage items.
>  - Set or remove an item, such as a dismissed banner or a chosen theme.
>  - Assert that an item exists or has a value.
>  - Remove every item a step set after the scenario.
>  
>  A browser keeps storage per site, so visit a page of the site before the
>  first storage step, and again after it when the page reads the item as it
>  loads. The steps need a browser driver that runs JavaScript.
>  <br/><br/>
>  Set items from the main window. A session storage item set in a popup stays
>  until the popup closes.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:StorageTrait`.


### StorageTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `storage.enabled` | boolean | `TRUE` | `@behat-steps-skip:StorageTrait` | If `TRUE`, removes the local and session storage items a scenario set after it ends. If `FALSE`, the browser keeps them. |

<details>
  <summary><code>@Given the local storage item :name has the value :value</code></summary>

<br/>
Set a local storage item for the site of the open page
<br/><br/>

```gherkin
Given the local storage item "theme" has the value "dark"
```

</details>

<details>
  <summary><code>@Given the local storage item :name does not exist</code></summary>

<br/>
Remove a local storage item from the site of the open page
<br/><br/>

```gherkin
Given the local storage item "theme" does not exist
```

</details>

<details>
  <summary><code>@Given the session storage item :name has the value :value</code></summary>

<br/>
Set a session storage item for the site of the open page
<br/><br/>

```gherkin
Given the session storage item "draft" has the value "Hello"
```

</details>

<details>
  <summary><code>@Given the session storage item :name does not exist</code></summary>

<br/>
Remove a session storage item from the site of the open page
<br/><br/>

```gherkin
Given the session storage item "draft" does not exist
```

</details>

<details>
  <summary><code>@Then the local storage item :name should exist</code></summary>

<br/>
Assert that a local storage item exists
<br/><br/>

```gherkin
Then the local storage item "theme" should exist
```

</details>

<details>
  <summary><code>@Then the local storage item :name should not exist</code></summary>

<br/>
Assert that a local storage item does not exist
<br/><br/>

```gherkin
Then the local storage item "theme" should not exist
```

</details>

<details>
  <summary><code>@Then the local storage item :name should have the value :value</code></summary>

<br/>
Assert that a local storage item has a value
<br/><br/>

```gherkin
Then the local storage item "theme" should have the value "dark"
```

</details>

<details>
  <summary><code>@Then the session storage item :name should exist</code></summary>

<br/>
Assert that a session storage item exists
<br/><br/>

```gherkin
Then the session storage item "draft" should exist
```

</details>

<details>
  <summary><code>@Then the session storage item :name should not exist</code></summary>

<br/>
Assert that a session storage item does not exist
<br/><br/>

```gherkin
Then the session storage item "draft" should not exist
```

</details>

<details>
  <summary><code>@Then the session storage item :name should have the value :value</code></summary>

<br/>
Assert that a session storage item has a value
<br/><br/>

```gherkin
Then the session storage item "draft" should have the value "Hello"
```

</details>

## TableTrait

[Source](src/Steps/Web/TableTrait.php), [Example](tests/behat/features/table.feature)

>  Interact with HTML table elements and assert their content.
>  - Assert table row and column counts.
>  - Assert table column headers.
>  - Assert table empty and non-empty states.
>  - Assert table sort order by column.
>  - Assert text values present in a specific table row.
>  - Assert bulk row content against expected values.
>  - Click links and press buttons within a row identified by part of its
>  text.


### TableTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `table.header_selector` | string | `'thead tr th'` | - | The CSS selector of a table's header cells, within the table. The table steps find a column by its header cell's text, and take the `td` cell at that header cell's position in each row. |
| `table.body_row_selector` | string | `'tbody tr'` | - | The CSS selector of a table's body rows, within the table. The steps that find a row by its text search every row of the page's tables instead. |

<details>
  <summary><code>@When I follow the link :link in the row containing :partial_text</code></summary>

<br/>
Click a link within a row
<br/><br/>

```gherkin
When I follow the link "Edit" in the row containing "Article title"
```

</details>

<details>
  <summary><code>@When I press the button :button in the row containing :partial_text</code></summary>

<br/>
Press a button within a row
<br/><br/>

```gherkin
When I press the button "Remove" in the row containing "Article title"
```

</details>

<details>
  <summary><code>@Then the table :selector should have :count row(s)</code></summary>

<br/>
Assert that a table has the expected number of body rows
<br/><br/>

```gherkin
Then the table ".mytable" should have 5 rows
```

</details>

<details>
  <summary><code>@Then the table :selector should have :count column(s)</code></summary>

<br/>
Assert that a table has the expected number of columns
<br/><br/>

```gherkin
Then the table ".mytable" should have 5 columns
```

</details>

<details>
  <summary><code>@Then the table :selector should contain the following columns:</code></summary>

<br/>
Assert that a table contains the expected column headers
<br/><br/>

```gherkin
Then the table ".mytable" should contain the following columns:
  | Title  |
  | Author |
  | Status |
```

</details>

<details>
  <summary><code>@Then the table :selector should be empty</code></summary>

<br/>
Assert that a table is empty (has no body rows)
<br/><br/>

```gherkin
Then the table ".mytable" should be empty
```

</details>

<details>
  <summary><code>@Then the table :selector should not be empty</code></summary>

<br/>
Assert that a table is not empty (has body rows)
<br/><br/>

```gherkin
Then the table ".mytable" should not be empty
```

</details>

<details>
  <summary><code>@Then the table :selector should be sorted by :column in :direction order</code></summary>

<br/>
Assert that a table is sorted by a column in a specific direction
<br/><br/>

```gherkin
Then the table ".mytable" should be sorted by "Title" in "ascending" order
Then the table ".mytable" should be sorted by "Date" in "descending" order
```

</details>

<details>
  <summary><code>@Then the table :selector should contain the following rows:</code></summary>

<br/>
Assert that a table contains the expected rows
<br/><br/>

```gherkin
Then the table ".mytable" should contain the following rows:
  | Title     | Status    |
  | Article 1 | Published |
  | Article 2 | Draft     |
```

</details>

<details>
  <summary><code>@Then I should see the following text in the row containing :partial_text:</code></summary>

<br/>
Assert that a table row containing a text has the expected values
<br/><br/>

```gherkin
Then I should see the following text in the row containing "Article title":
  | Published |
  | admin     |
```

</details>

<details>
  <summary><code>@Then I should see the text :text in the row containing :partial_text</code></summary>

<br/>
Assert that a row contains a string
<br/><br/>

```gherkin
Then I should see the text "Published" in the row containing "Article title"
```

</details>

<details>
  <summary><code>@Then I should not see the text :text in the row containing :partial_text</code></summary>

<br/>
Assert that a row does not contain a string
<br/><br/>

```gherkin
Then I should not see the text "Unpublished" in the row containing "Article title"
```

</details>

<details>
  <summary><code>@Then I should see the link :link in the row containing :partial_text</code></summary>

<br/>
Assert that a row contains the link
<br/><br/>

```gherkin
Then I should see the link "Edit" in the row containing "Article title"
```

</details>

<details>
  <summary><code>@Then I should not see the link :link in the row containing :partial_text</code></summary>

<br/>
Assert that a row does not contain the link
<br/><br/>

```gherkin
Then I should not see the link "Delete" in the row containing "Article title"
```

</details>

## WaitTrait

[Source](src/Steps/Web/WaitTrait.php), [Example](tests/behat/features/wait.feature)

>  Wait for time to pass, AJAX to finish or the page to change.
>  - Wait a fixed number of seconds.
>  - Wait for jQuery and Drupal AJAX activity to settle, on demand or around
>  every step that navigates or submits.
>  - Wait for an element to appear or disappear, a text to appear or the path
>  to change.
>  <br/><br/>
>  A wait on `jQuery.active` alone misses `Drupal.ajax` updates, so an
>  assertion following a click can read the page before the update applies.
>  The wait here watches both, and a page without `Drupal` takes the jQuery
>  check alone.
>  <br/><br/>
>  An element or a text appears once it is visible, not when it is only in the
>  markup. A browser driver that cannot run JavaScript never changes the page
>  by itself, so there a step waiting for an element, a text or a path checks
>  the page once and does not wait. Such a browser driver does not know what is
>  visible, so an element counts as visible while it is in the markup.
>  <br/><br/>
>  Skip the automatic waits with tag: `@behat-steps-skip:WaitTrait`.


### WaitTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `wait.enabled` | boolean | `TRUE` | `@behat-steps-skip:WaitTrait` | If `TRUE`, waits for AJAX before and after every step of a `@javascript` scenario whose text, outside its quoted values, holds `follow`, `press`, `click`, `submit` or `attach`. If `FALSE`, only the wait steps wait. |
| `wait.ajax_timeout` | integer | `5` | - | The longest time, in seconds, to wait for jQuery's AJAX calls and animations and Drupal's AJAX requests to finish, in the automatic waits and in `I wait for AJAX to finish`. |
| `wait.timeout` | integer | `5` | - | The longest time, in seconds, the steps that wait for an element, a text or a path wait when they name no number of seconds. On a browser driver that cannot run JavaScript they check the page once instead. |

<details>
  <summary><code>@When I wait for AJAX to finish</code></summary>

<br/>
Wait for the AJAX calls to finish, using the configured timeout
<br/><br/>

```gherkin
When I wait for AJAX to finish
```

</details>

<details>
  <summary><code>@When I wait for :seconds second(s)</code></summary>

<br/>
Wait for a specified number of seconds
<br/><br/>

```gherkin
When I wait for 5 seconds
When I wait for 1 second
```

</details>

<details>
  <summary><code>@When I wait for :seconds second(s) for AJAX to finish</code></summary>

<br/>
Wait for the AJAX calls to finish
<br/><br/>

```gherkin
When I wait for 5 seconds for AJAX to finish
When I wait for 1 second for AJAX to finish
```

</details>

<details>
  <summary><code>@When I wait for the element :selector to appear</code></summary>

<br/>
Wait for an element to appear, using the configured timeout
<br/><br/>

```gherkin
When I wait for the element ".results" to appear
```

</details>

<details>
  <summary><code>@When I wait for :seconds second(s) for the element :selector to appear</code></summary>

<br/>
Wait for an element to appear, for up to a number of seconds
<br/><br/>

```gherkin
When I wait for 10 seconds for the element ".results" to appear
When I wait for 1 second for the element ".results" to appear
```

</details>

<details>
  <summary><code>@When I wait for the element :selector to disappear</code></summary>

<br/>
Wait for an element to disappear, using the configured timeout
<br/><br/>

```gherkin
When I wait for the element ".spinner" to disappear
```

</details>

<details>
  <summary><code>@When I wait for :seconds second(s) for the element :selector to disappear</code></summary>

<br/>
Wait for an element to disappear, for up to a number of seconds
<br/><br/>

```gherkin
When I wait for 10 seconds for the element ".spinner" to disappear
When I wait for 1 second for the element ".spinner" to disappear
```

</details>

<details>
  <summary><code>@When I wait for the text :text to appear</code></summary>

<br/>
Wait for a text to appear on the page, using the configured timeout
<br/><br/>

```gherkin
When I wait for the text "Saved" to appear
```

</details>

<details>
  <summary><code>@When I wait for :seconds second(s) for the text :text to appear</code></summary>

<br/>
Wait for a text to appear on the page, for up to a number of seconds
<br/><br/>

```gherkin
When I wait for 10 seconds for the text "Saved" to appear
When I wait for 1 second for the text "Saved" to appear
```

</details>

<details>
  <summary><code>@When I wait for the path to be :path</code></summary>

<br/>
Wait for the page to be at a path, using the configured timeout
<br/><br/>

```gherkin
When I wait for the path to be "/dashboard"
```

</details>

<details>
  <summary><code>@When I wait for :seconds second(s) for the path to be :path</code></summary>

<br/>
Wait for the page to be at a path, for up to a number of seconds
<br/><br/>

```gherkin
When I wait for 10 seconds for the path to be "/dashboard"
When I wait for 1 second for the path to be "/dashboard"
```

</details>

## XmlTrait

[Source](src/Steps/Web/XmlTrait.php), [Example](tests/behat/features/xml.feature)

>  Assert XML responses with element and attribute checks.
>  - Assert response is valid XML format.
>  - Assert XML element existence and content.
>  - Assert XML attribute values.
>  - Assert XML structure and namespace usage.
>  
>  The steps read the response of the last REST request, so send one with
>  `When I send a REST :method request to :url` first.


<details>
  <summary><code>@Given the response XML is loaded from the file :filename</code></summary>

<br/>
Set the response XML content from a fixture file
<br/><br/>

```gherkin
Given the response XML is loaded from the file "xml_valid.xml"
```

</details>

<details>
  <summary><code>@Given the response XML is the following:</code></summary>

<br/>
Set the response XML content directly from a PyString
<br/><br/>

```gherkin
Given the response XML is the following:
  """
  <?xml version="1.0"?><root><item>value</item></root>
  """
```

</details>

<details>
  <summary><code>@When I print the last XML response</code></summary>

<br/>
Print the last XML response
<br/><br/>

```gherkin
When I print the last XML response
```

</details>

<details>
  <summary><code>@Then the response should be in XML format</code></summary>

<br/>
Assert that a response is valid XML
<br/><br/>

```gherkin
Then the response should be in XML format

# Content set by a fixture step is validated instead of the page content.
Given the response XML is loaded from the file "xml_valid.xml"
Then the response should be in XML format
```

</details>

<details>
  <summary><code>@Then the response should not be in XML format</code></summary>

<br/>
Assert that a response is not valid XML
<br/><br/>

```gherkin
Then the response should not be in XML format

# Content set by a fixture step is validated instead of the page content.
Given the response XML is loaded from the file "xml_invalid.xml"
Then the response should not be in XML format
```

</details>

<details>
  <summary><code>@Then the XML element :element should exist</code></summary>

<br/>
Assert that an XML element exists
<br/><br/>

```gherkin
Then the XML element "//book" should exist
Then the XML element "/library/book[@id='123']" should exist
```

</details>

<details>
  <summary><code>@Then the XML element :element should not exist</code></summary>

<br/>
Assert that an XML element does not exist
<br/><br/>

```gherkin
Then the XML element "//nonexistent" should not exist
Then the XML element "/library/book[@id='999']" should not exist
```

</details>

<details>
  <summary><code>@Then the XML element :element should have the value :value</code></summary>

<br/>
Assert that an XML element content equals specified text
<br/><br/>

```gherkin
Then the XML element "//title" should have the value "The Great Adventure"
Then the XML element "/library/book[1]/author" should have the value "John Doe"
```

</details>

<details>
  <summary><code>@Then the XML element :element should not have the value :value</code></summary>

<br/>
Assert that an XML element content does not equal specified text
<br/><br/>

```gherkin
Then the XML element "//title" should not have the value "Wrong Title"
Then the XML element "/library/book[1]/author" should not have the value "Wrong Author"
```

</details>

<details>
  <summary><code>@Then the XML element :element should contain :value</code></summary>

<br/>
Assert that an XML element contains specified text
<br/><br/>

```gherkin
Then the XML element "//description" should contain "sample book"
Then the XML element "/library/book[1]/description" should contain "detailed"
```

</details>

<details>
  <summary><code>@Then the XML element :element should not contain :value</code></summary>

<br/>
Assert that an XML element does not contain specified text
<br/><br/>

```gherkin
Then the XML element "//description" should not contain "nonexistent"
Then the XML element "/library/book[1]/title" should not contain "wrong"
```

</details>

<details>
  <summary><code>@Then the XML attribute :attribute on the element :element should exist</code></summary>

<br/>
Assert that an XML attribute exists on an element
<br/><br/>

```gherkin
Then the XML attribute "id" on the element "//book" should exist
Then the XML attribute "category" on the element "/library/book[1]" should exist
```

</details>

<details>
  <summary><code>@Then the XML attribute :attribute on the element :element should not exist</code></summary>

<br/>
Assert that an XML attribute does not exist on an element
<br/><br/>

```gherkin
Then the XML attribute "nonexistent" on the element "//book" should not exist
Then the XML attribute "missing" on the element "/library/book[1]" should not exist
```

</details>

<details>
  <summary><code>@Then the XML attribute :attribute on the element :element should have the value :value</code></summary>

<br/>
Assert that an XML attribute value equals specified text
<br/><br/>

```gherkin
Then the XML attribute "id" on the element "//book" should have the value "123"
Then the XML attribute "category" on the element "/library/book[1]" should have the value "fiction"
```

</details>

<details>
  <summary><code>@Then the XML attribute :attribute on the element :element should not have the value :value</code></summary>

<br/>
Assert that an XML attribute value does not equal specified text
<br/><br/>

```gherkin
Then the XML attribute "id" on the element "//book" should not have the value "999"
Then the XML attribute "category" on the element "/library/book[1]" should not have the value "science"
```

</details>

<details>
  <summary><code>@Then the XML attribute :attribute on the element :element should contain :value</code></summary>

<br/>
Assert that an XML attribute value contains specified text
<br/><br/>

```gherkin
Then the XML attribute "category" on the element "//book" should contain "fic"
Then the XML attribute "id" on the element "/library/book[1]" should contain "12"
```

</details>

<details>
  <summary><code>@Then the XML attribute :attribute on the element :element should not contain :value</code></summary>

<br/>
Assert that an XML attribute value does not contain specified text
<br/><br/>

```gherkin
Then the XML attribute "category" on the element "//book" should not contain "science"
Then the XML attribute "id" on the element "/library/book[1]" should not contain "999"
```

</details>

<details>
  <summary><code>@Then the XML element :element should have :count element(s)</code></summary>

<br/>
Assert that an XML element has a specific number of child elements
<br/><br/>

```gherkin
Then the XML element "//library" should have "3" elements
Then the XML element "/library" should have "3" elements
```

</details>

<details>
  <summary><code>@Then the XML should use the namespace :namespace</code></summary>

<br/>
Assert that the XML uses a specific namespace
<br/><br/>

```gherkin
Then the XML should use the namespace "http://example.com/custom"
```

</details>

<details>
  <summary><code>@Then the XML should not use the namespace :namespace</code></summary>

<br/>
Assert that the XML does not use a specific namespace
<br/><br/>

```gherkin
Then the XML should not use the namespace "http://example.com/nonexistent"
```

</details>

<details>
  <summary><code>@Then the response should match the following XSD schema:</code></summary>

<br/>
Assert that the response validates against an inline XSD schema
<br/><br/>

```gherkin
Then the response should match the following XSD schema:
  """
  <?xml version="1.0"?>
  <xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema">
    <xs:element name="note" type="xs:string"/>
  </xs:schema>
  """
```

</details>

<details>
  <summary><code>@Then the response should match the XSD schema in the file :filename</code></summary>

<br/>
Assert that the response validates against an XSD schema from a file
<br/><br/>

```gherkin
Then the response should match the XSD schema in the file "xml_schema.xsd"
```

</details>

<details>
  <summary><code>@Then the response should match the following DTD:</code></summary>

<br/>
Assert that the response validates against an inline DTD
<br/><br/>

```gherkin
Then the response should match the following DTD:
  """
  <!ELEMENT note (#PCDATA)>
  """
```

</details>

<details>
  <summary><code>@Then the response should match the DTD in the file :filename</code></summary>

<br/>
Assert that the response validates against a DTD from a file
<br/><br/>

```gherkin
Then the response should match the DTD in the file "xml_schema.dtd"
```

</details>

<details>
  <summary><code>@Then the response should match the following RelaxNG schema:</code></summary>

<br/>
Assert that the response validates against an inline RelaxNG schema
<br/><br/>

```gherkin
Then the response should match the following RelaxNG schema:
  """
  <element name="note" xmlns="http://relaxng.org/ns/structure/1.0">
    <text/>
  </element>
  """
```

</details>

<details>
  <summary><code>@Then the response should match the RelaxNG schema in the file :filename</code></summary>

<br/>
Assert that the response validates against a RelaxNG schema from a file
<br/><br/>

```gherkin
Then the response should match the RelaxNG schema in the file "xml_schema.rng"
```

</details>

<details>
  <summary><code>@Then the response should be a valid RSS feed</code></summary>

<br/>
Assert that the response is a valid RSS 2.0 feed
<br/><br/>

```gherkin
Then the response should be a valid RSS feed
```

</details>

<details>
  <summary><code>@Then the response should be a valid Atom feed</code></summary>

<br/>
Assert that the response is a valid Atom feed
<br/><br/>

```gherkin
Then the response should be a valid Atom feed
```

</details>



## Drupal\BatchTrait

[Source](src/Steps/Drupal/BatchTrait.php), [Example](tests/behat/features/drupal_batch.feature)

>  Wait for Drupal's Batch API to finish.
>  - Poll the batch progress element until the page no longer contains it.
>  
>  A batch page reloads itself until the operation completes, so a following
>  assertion would otherwise read the progress screen rather than the result.


<details>
  <summary><code>@When I wait for the batch job to finish</code></summary>

<br/>
Wait for the batch job to finish
<br/><br/>

```gherkin
When I wait for the batch job to finish
```

</details>

## Drupal\BigPipeTrait

[Source](src/Steps/Drupal/BigPipeTrait.php), [Example](tests/behat/features/drupal_big_pipe.feature)

>  Wait for Drupal BigPipe placeholders to be replaced on JavaScript scenarios.
>  <br/><br/>
>  Drupal BigPipe streams parts of a page in after the initial response and
>  replaces its `<span data-big-pipe-placeholder-id="...">` markers with the
>  real markup using JavaScript. An assertion that runs before those
>  replacements complete fails intermittently with "element not found".
>  <br/><br/>
>  With this trait included, every `@javascript` scenario waits before each
>  step until no BigPipe placeholder marker remains in the DOM. The wait
>  removes the race without an explicit step.
>  <br/><br/>
>  The wait is best-effort: on timeout the step still runs, so a placeholder
>  that is never replaced fails the following assertion rather than the wait.
>  <br/><br/>
>  A browser driver that runs no JavaScript never replaces those placeholders,
>  and does not follow the `http-equiv=refresh` fallback either. An
>  authenticated-user assertion on such a browser driver silently misses the
>  content BigPipe deferred.
>  <br/><br/>
>  A scenario tagged `@bigpipe` on such a browser driver gets the
>  `big_pipe_nojs` cookie, so Drupal renders the page in full server-side.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:BigPipeTrait`.
>  <br/><br/>
>  Special tags:
>  - `@bigpipe` - render server-side on a browser driver without JavaScript.
>  
>  Set the `big_pipe.wait_timeout` option to change the maximum wait, or assign
>  `$bigPipeWaitTimeout` to override it for 1 scenario.


### Drupal\BigPipeTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `big_pipe.enabled` | boolean | `TRUE` | `@behat-steps-skip:BigPipeTrait` | If `TRUE`, waits for BigPipe placeholders to be replaced before each step of a `@javascript` scenario, and lets `@bigpipe` set its cookie. If `FALSE`, neither happens. |
| `big_pipe.wait_timeout` | integer | `10000` | - | The longest time, in milliseconds, to wait for BigPipe placeholders before each step. A timeout doesn't fail the step. |

## Drupal\BlockTrait

[Source](src/Steps/Drupal/BlockTrait.php), [Example](tests/behat/features/drupal_block.feature)

>  Manage Drupal blocks.
>  - Create and configure blocks with custom visibility conditions.
>  - Place blocks in regions and assert their configured region.
>  - Created blocks are automatically removed at the end of the scenario.


### Drupal\BlockTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "BlockCapabilityInterface" | `BlockCapabilityInterface` |
| The core "block" module is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the instance of the block :admin_label with the following configuration exists:</code></summary>

<br/>
Create a block instance
<br/><br/>

```gherkin
Given the instance of the block "My block" with the following configuration exists:
  | label         | My block |
  | label_display | 1        |
  | region        | content  |
  | status        | 1        |
```

</details>

<details>
  <summary><code>@Given the block :label has the following configuration:</code></summary>

<br/>
Configure an existing block identified by label
<br/><br/>

```gherkin
Given the block "My block" has the following configuration:
  | label_display | 1       |
  | region        | content |
  | status        | 1       |
```

</details>

<details>
  <summary><code>@Given the block :label does not exist</code></summary>

<br/>
Remove every block in the default theme with the label
<br/><br/>

```gherkin
Given the block "My block" does not exist
```

</details>

<details>
  <summary><code>@Given the block :label is enabled</code></summary>

<br/>
Enable a block specified by label
<br/><br/>

```gherkin
Given the block "My block" is enabled
```

</details>

<details>
  <summary><code>@Given the block :label is disabled</code></summary>

<br/>
Disable a block specified by label
<br/><br/>

```gherkin
Given the block "My block" is disabled
```

</details>

<details>
  <summary><code>@Given the block :label has the condition :condition with the following configuration:</code></summary>

<br/>
Set a visibility condition for a block
<br/><br/>

```gherkin
Given the block "My block" has the condition "request_path" with the following configuration:
  | pages  | /node/1\r\n/about |
  | negate | 0                 |
```

</details>

<details>
  <summary><code>@Given the block :label has the condition :condition removed</code></summary>

<br/>
Remove a visibility condition from the specified block
<br/><br/>

```gherkin
Given the block "My block" has the condition "request_path" removed
```

</details>

<details>
  <summary><code>@Then the block :label should exist</code></summary>

<br/>
Assert that a block with the specified label exists
<br/><br/>

```gherkin
Then the block "My block" should exist
```

</details>

<details>
  <summary><code>@Then the block :label should not exist</code></summary>

<br/>
Assert that a block with the specified label does not exist
<br/><br/>

```gherkin
Then the block "My block" should not exist
```

</details>

<details>
  <summary><code>@Then the block :label in the region :region should exist</code></summary>

<br/>
Assert that a block with the specified label exists in a region
<br/><br/>

```gherkin
Then the block "My block" in the region "content" should exist
```

</details>

<details>
  <summary><code>@Then the block :label in the region :region should not exist</code></summary>

<br/>
Assert that a block with the specified label does not exist in a region
<br/><br/>

```gherkin
Then the block "My block" in the region "content" should not exist
```

</details>

## Drupal\CacheTrait

[Source](src/Steps/Drupal/CacheTrait.php), [Example](tests/behat/features/drupal_cache.feature)

>  Invalidate Drupal caches, check page caching and run cron.
>  - Clear every cache bin, or target a single path, a path pattern, or the
>  render cache.
>  - Invalidate cache tags.
>  - Assert that a page is cacheable, and that it came from the cache.
>  - Run cron, which also flushes the caches cron itself invalidates.
>  
>  The page assertions read the `X-Drupal-Cache` header of the internal page
>  cache, which serves anonymous visitors, and the `X-Drupal-Dynamic-Cache`
>  header of the dynamic page cache, which serves logged-in users too. They
>  need a browser driver that can read response headers. The headers of a CDN
>  or a reverse proxy are not read.


### Drupal\CacheTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "CacheCapabilityInterface" | `CacheCapabilityInterface` |

### Drupal\CacheTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `cache.page_cache_bin` | string | `'page'` | - | The cache bin that holds Drupal's internal page cache, which the steps clearing the page cache for a path delete entries from. The Drush backend empties the whole bin. |

<details>
  <summary><code>@Given the cache has been cleared</code></summary>

<br/>
Clear every cache bin
<br/><br/>

```gherkin
Given the cache has been cleared
```

</details>

<details>
  <summary><code>@Given the static caches have been cleared</code></summary>

<br/>
Clear the static caches
<br/><br/>

```gherkin
Given the static caches have been cleared
```

</details>

<details>
  <summary><code>@Given the page cache for the path :path has been cleared</code></summary>

<br/>
Clear the page cache for a single path
<br/><br/>

```gherkin
Given the page cache for the path "/about" has been cleared
```

</details>

<details>
  <summary><code>@Given the page cache for the paths matching :path_pattern has been cleared</code></summary>

<br/>
Clear the page cache for all paths matching a glob-style pattern
<br/><br/>

```gherkin
Given the page cache for the paths matching "/news*" has been cleared
```

</details>

<details>
  <summary><code>@Given the render cache has been cleared</code></summary>

<br/>
Clear the render cache
<br/><br/>

```gherkin
Given the render cache has been cleared
```

</details>

<details>
  <summary><code>@Given the following cache tags have been invalidated:</code></summary>

<br/>
Invalidate cache tags
<br/><br/>

```gherkin
Given the following cache tags have been invalidated:
  | node_list |
  | node:12   |
```

</details>

<details>
  <summary><code>@When cron runs</code></summary>

<br/>
Run cron
<br/><br/>

```gherkin
When cron runs
```

</details>

<details>
  <summary><code>@Then the page should be cacheable</code></summary>

<br/>
Assert that the page is cacheable
<br/><br/>

```gherkin
Then the page should be cacheable
```

</details>

<details>
  <summary><code>@Then the page should not be cacheable</code></summary>

<br/>
Assert that the page is not cacheable
<br/><br/>

```gherkin
Then the page should not be cacheable
```

</details>

<details>
  <summary><code>@Then the page should be served from the cache</code></summary>

<br/>
Assert that the page was served from the cache
<br/><br/>

```gherkin
Then the page should be served from the cache
```

</details>

<details>
  <summary><code>@Then the page should not be served from the cache</code></summary>

<br/>
Assert that the page was not served from the cache
<br/><br/>

```gherkin
Then the page should not be served from the cache
```

</details>

## Drupal\ConfigOverrideTrait

[Source](src/Steps/Drupal/ConfigOverrideTrait.php), [Example](tests/behat/features/drupal_config_override.feature)

>  Disable Drupal config overrides from settings.php during a scenario.
>  <br/><br/>
>  Config overrides set in `settings.php` replace the stored configuration at
>  runtime. They cannot be disabled from the Behat process because tests run
>  in a separate process from the system under test (SUT).
>  <br/><br/>
>  This trait signals the SUT that specific config objects should be read
>  from their original (unoverridden) values. The signal is the
>  `X-Config-No-Override` request header. The browser sends it, and every
>  backend providing `RequestEnvironmentCapabilityInterface` passes it to the
>  SUT code it runs. The in-process backend passes it as the
>  `HTTP_X_CONFIG_NO_OVERRIDE` `$_SERVER` entry, and the Drush backend as the
>  environment variable of the same name for each command.
>  <br/><br/>
>  The SUT is responsible for reading that signal and calling
>  `ImmutableConfig::getOriginal()` instead of `ImmutableConfig::get()` for
>  the listed config names.
>  <br/><br/>
>  Activated by adding `@disable-config-override:CONFIG_NAME` tags to a
>  feature or scenario. Multiple tags are combined into a comma-separated
>  list.
>  <br/><br/>
>  The signal is applied before every step because some steps reset headers
>  set earlier in the scenario.
>  <br/><br/>
>  BrowserKit and Chrome send the header to every host, unless the
>  `credential_hosts` extension option limits it.
>  <br/><br/>
>  Limitations:
>  - The request header reaches the SUT only on a browser driver providing
>  `RequestHeaderCapabilityInterface`. A WebDriver session carries no request
>  headers, so a scenario running on Selenium reaches only the SUT code the
>  backends run.
>  - The SUT must implement support for the `X-Config-No-Override` header,
>  the `HTTP_X_CONFIG_NO_OVERRIDE` `$_SERVER` entry or the matching
>  environment variable. An example implementation:
>  ```
>    public function getConfigValue(string $name, string $key): mixed {
>      $config = $this->configFactory->get($name);
>      if (!Settings::get('config_no_override_allowed', FALSE)) {
>        return $config->get($key);
>      }
>      $header = $_SERVER['HTTP_X_CONFIG_NO_OVERRIDE'] ?? getenv('HTTP_X_CONFIG_NO_OVERRIDE') ?: '';
>      if (in_array($name, array_map('trim', explode(',', $header)), TRUE)) {
>        return $config->getOriginal($key, FALSE);
>      }
>      return $config->get($key);
>    }
>  ```
>  - Any visitor can send the header. Honor the signal only behind a setting
>  such as `config_no_override_allowed`, and set it in `settings.php` for test
>  environments only.
>  <br/><br/>
>  The signal is also written to the request-header bag, so a trait that
>  issues its own HTTP requests - `RestTrait` - carries it too. The bag is a
>  property of the context object, so the signal reaches `RestTrait` when the
>  same context composes both traits.
>  <br/><br/>
>  Example:
>  ```
>  @disable-config-override:system.site @disable-config-override:myconfig.settings
>  Scenario: Render the page with original config values
>    When I visit "/"
>    Then the response should contain "Original site name"
>  ```
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:ConfigOverrideTrait`.


### Drupal\ConfigOverrideTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `config_override.enabled` | boolean | `TRUE` | `@behat-steps-skip:ConfigOverrideTrait` | If `TRUE`, sends the configuration names of a scenario's `@disable-config-override:` tags in the `X-Config-No-Override` header with each request. If `FALSE`, the tags do nothing. |

## Drupal\ConfigTrait

[Source](src/Steps/Drupal/ConfigTrait.php), [Example](tests/behat/features/drupal_config.feature)

>  Assert and set stored Drupal configuration values with automatic revert.
>  <br/><br/>
>  Set a configuration value for test setup and assert that a configuration
>  object's key holds, or contains, an expected value. Nested keys are
>  addressable with dotted notation (for example `page.front`).
>  <br/><br/>
>  2 families of assertions read the value differently:
>  - The default steps read the stored value, with module and `settings.php`
>  overrides left unapplied. This is symmetric with the set steps and is
>  what most setup-and-assert scenarios need.
>  - The `effective` steps read the value with module and `settings.php`
>  overrides applied: the value the running site uses.
>  <br/><br/>
>  Values are compared by their stringified form, so `true`, `42` and JSON
>  arrays written in a step match their typed configuration counterparts. The
>  `contain` steps match a substring for string values and membership for
>  array values, searched recursively.
>  <br/><br/>
>  Configuration objects touched by the set steps are snapshotted on first
>  write and restored after the scenario. An existing object is reset to its
>  original data, and an object that did not exist is deleted.
>  <br/><br/>
>  To point the site at a mock API server for a scenario, see
>  [Mocking external services](https://behat-steps.drevops.com/guides/mocking-services).
>  <br/><br/>
>  Skip the revert with `@behat-steps-skip:ConfigTrait`.
>  <br/><br/>
>  ```
>  Scenario: Assert configured values
>    Given the config "mymodule.settings" with the key "api.endpoint" has the value "https://api.example.com"
>    Then the config "mymodule.settings" with the key "api.endpoint" should have the value "https://api.example.com"
>    And the config "system.site" with the key "name" should have the effective value "My overridden site"
>  ```


### Drupal\ConfigTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `config.enabled` | boolean | `TRUE` | `@behat-steps-skip:ConfigTrait` | If `TRUE`, restores the configuration objects the config steps changed after the scenario finishes, and deletes the ones they created. If `FALSE`, the changes stay. |

<details>
  <summary><code>@Given the config :name with the key :key has the value :value</code></summary>

<br/>
Set a stored Drupal configuration value
<br/><br/>

```gherkin
Given the config "system.site" with the key "page.front" has the value "/node"
```

</details>

<details>
  <summary><code>@Given the following config values exist:</code></summary>

<br/>
Set multiple stored Drupal configuration values from a table
<br/><br/>

```gherkin
Given the following config values exist:
  | name              | key          | value                   |
  | system.site       | name         | My site                 |
  | mymodule.settings | api.endpoint | https://api.example.com |
  | mymodule.settings | roles        | ["editor","reviewer"]   |
```

</details>

<details>
  <summary><code>@Then the config :name with the key :key should have the value :value</code></summary>

<br/>
Assert that a stored configuration value equals an expected value
<br/><br/>

```gherkin
Then the config "system.site" with the key "name" should have the value "My site"
```

</details>

<details>
  <summary><code>@Then the config :name with the key :key should not have the value :value</code></summary>

<br/>
Assert that a stored configuration value does not equal a value
<br/><br/>

```gherkin
Then the config "system.site" with the key "name" should not have the value "Wrong"
```

</details>

<details>
  <summary><code>@Then the config :name with the key :key should contain :value</code></summary>

<br/>
Assert that a stored configuration value contains an expected value
<br/><br/>

```gherkin
Then the config "system.site" with the key "name" should contain "site"
```

</details>

<details>
  <summary><code>@Then the config :name with the key :key should not contain :value</code></summary>

<br/>
Assert that a stored configuration value does not contain a value
<br/><br/>

```gherkin
Then the config "system.site" with the key "name" should not contain "xyz"
```

</details>

<details>
  <summary><code>@Then the config :name with the key :key should have the effective value :value</code></summary>

<br/>
Assert that an effective configuration value equals an expected value
<br/><br/>

```gherkin
Then the config "system.site" with the key "name" should have the effective value "Overridden"
```

</details>

<details>
  <summary><code>@Then the config :name with the key :key should not have the effective value :value</code></summary>

<br/>
Assert that an effective configuration value does not equal a value
<br/><br/>

```gherkin
Then the config "system.site" with the key "name" should not have the effective value "Wrong"
```

</details>

<details>
  <summary><code>@Then the config :name with the key :key should contain the effective value :value</code></summary>

<br/>
Assert that an effective configuration value contains an expected value
<br/><br/>

```gherkin
Then the config "system.site" with the key "name" should contain the effective value "Over"
```

</details>

<details>
  <summary><code>@Then the config :name with the key :key should not contain the effective value :value</code></summary>

<br/>
Assert that an effective configuration value does not contain a value
<br/><br/>

```gherkin
Then the config "system.site" with the key "name" should not contain the effective value "xyz"
```

</details>

## Drupal\ContentBlockTrait

[Source](src/Steps/Drupal/ContentBlockTrait.php), [Example](tests/behat/features/drupal_content_block.feature)

>  Manage Drupal content blocks.
>  - Define reusable custom block content with structured field data.
>  - Create and verify block_content entities by type and description, and
>  visit their edit pages.
>  - Created entities are automatically removed at the end of the scenario.


### Drupal\ContentBlockTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "BlockCapabilityInterface" | `BlockCapabilityInterface` |
| The core "block_content" module is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the following :content_block_type content blocks do not exist:</code></summary>

<br/>
Remove content blocks of a specified type with the given descriptions
<br/><br/>

```gherkin
Given the following "basic" content blocks do not exist:
  | [TEST] Footer Block  |
  | [TEST] Contact Form  |
```

</details>

<details>
  <summary><code>@Given the following :content_block_type content blocks exist:</code></summary>

<br/>
Create content blocks of the specified type with the given field values
<br/><br/>

```gherkin
Given the following "basic" content blocks exist:
  | info                  | status | body                   |
  | [TEST] Footer Contact | 1      | Call us at 555-1234    |
  | [TEST] Copyright      | 1      | © 2023 Example Company |
```

</details>

<details>
  <summary><code>@Given the following :content_block_type content blocks with fields exist:</code></summary>

<br/>
Create content blocks with vertical field format
<br/><br/>

```gherkin
Given the following basic content blocks with fields exist:
  | info   | [TEST] Block 1        | [TEST] Block 2        |
  | body   | First block content   | Second block content  |
  | status | 1                     | 1                     |
```

</details>

<details>
  <summary><code>@When I visit the :content_block_type content block edit page with the description :description</code></summary>

<br/>
Visit the edit page of the content block with the specified description
<br/><br/>

```gherkin
When I visit the "basic" content block edit page with the description "[TEST] Footer Block"
```

</details>

<details>
  <summary><code>@Then the content block type :content_block_type should exist</code></summary>

<br/>
Assert that a content block type exists
<br/><br/>

```gherkin
Then the content block type "Search" should exist
```

</details>

## Drupal\ContentTrait

[Source](src/Steps/Drupal/ContentTrait.php), [Example](tests/behat/features/drupal_content.feature)

>  Manage Drupal content with workflow and moderation support.
>  - Create, find, and manipulate nodes with structured field data.
>  - Navigate to node pages by title and manage editorial workflows.
>  - Support content moderation transitions and scheduled publishing.
>  - Set path aliases.
>  - Assert the stored fields, the moderation state and the published state of
>  content.
>  <br/><br/>
>  Several nodes of the same type can share a title. Steps that visit or modify
>  content by title, or assert its fields or its state, resolve to the most
>  recently created of them. Steps that delete content or assert it does not
>  exist match every such node.
>  <br/><br/>
>  A step that asserts fields takes each value as the create steps do:
>  - A field with several values takes a comma-separated list, in the stored
>  order.
>  - An empty value asserts an empty field.
>  - An entity reference matches by the label or the ID of the entity, and a
>  file by its file name or URI.
>  - A compound value, such as `uri:"https://example.com"` for a link, compares
>  only the columns it names.
>  - A date is written in the timezone of the site, and a failure shows it in
>  UTC, as it is stored.
>  - The default revision is read, so a newer draft of published content is not.
>  
>  When the contrib `pathauto` module is enabled, the path alias step switches
>  automatic alias generation off for the content, so the provided alias is
>  preserved.


### Drupal\ContentTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "PathAliasCapabilityInterface" | `PathAliasCapabilityInterface` |
| The core "path" module is enabled, for the path alias step | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the content type :content_type does not exist</code></summary>

<br/>
Delete content type
<br/><br/>

```gherkin
Given the content type "article" does not exist
```

</details>

<details>
  <summary><code>@Given the following :content_type content does not exist:</code></summary>

<br/>
Remove content defined by provided properties
<br/><br/>

```gherkin
Given the following "article" content does not exist:
  | title                |
  | Test article         |
  | Another test article |
```

</details>

<details>
  <summary><code>@Given the following :content_type content with fields exists:</code></summary>

<br/>
Create content with vertical field format
<br/><br/>

```gherkin
Given the following page content with fields exists:
  | title  | [TEST] Page 1        | [TEST] Page 2        |
  | body   | First page content   | Second page content  |
  | status | 1                    | 1                    |
```

</details>

<details>
  <summary><code>@Given the following :content_type content exists:</code></summary>

<br/>
Create content of a type from a table of field values
<br/><br/>

```gherkin
Given the following page content exists:
  | title         | status |
  | [TEST] Page 1 | 1      |
  | [TEST] Page 2 | 0      |
```

</details>

<details>
  <summary><code>@Given the :content_type content with the title :title has the following fields:</code></summary>

<br/>
Update the fields of a content with the specified title
<br/><br/>

```gherkin
Given the "article" content with the title "Test article" has the following fields:
  | body       | Updated body      |
  | created    | [relative:-1 day] |
  | field_tags |                   |
```

</details>

<details>
  <summary><code>@When I visit the :content_type content page with the title :title</code></summary>

<br/>
Visit a page of a type with a specified title
<br/><br/>

```gherkin
When I visit the "article" content page with the title "Test article"
```

</details>

<details>
  <summary><code>@When I visit the :content_type content edit page with the title :title</code></summary>

<br/>
Visit an edit page of a type with a specified title
<br/><br/>

```gherkin
When I visit the "article" content edit page with the title "Test article"
```

</details>

<details>
  <summary><code>@When I visit the :content_type content delete page with the title :title</code></summary>

<br/>
Visit a delete page of a type with a specified title
<br/><br/>

```gherkin
When I visit the "article" content delete page with the title "Test article"
```

</details>

<details>
  <summary><code>@When I visit the :content_type content scheduled transitions page with the title :title</code></summary>

<br/>
Visit a scheduled transitions page of a type with a specified title
<br/><br/>

```gherkin
When I visit the "article" content scheduled transitions page with the title "Test article"
```

</details>

<details>
  <summary><code>@When I visit the :content_type content revisions page with the title :title</code></summary>

<br/>
Visit a revisions page of a type with a specified title
<br/><br/>

```gherkin
When I visit the "article" content revisions page with the title "Test article"
```

</details>

<details>
  <summary><code>@When the moderation state of the :content_type content with the title :title changes to the state :new_state</code></summary>

<br/>
Change moderation state of a content with the specified title
<br/><br/>

```gherkin
When the moderation state of the "article" content with the title "Test article" changes to the state "published"
```

</details>

<details>
  <summary><code>@When the access grants for the :content_type content with the title :title are rebuilt</code></summary>

<br/>
Rebuild node access grants for a content with the specified title
<br/><br/>

```gherkin
When the access grants for the "article" content with the title "My article" are rebuilt
```

</details>

<details>
  <summary><code>@When the access grants for all content are rebuilt</code></summary>

<br/>
Rebuild node access grants for all content
<br/><br/>

```gherkin
When the access grants for all content are rebuilt
```

</details>

<details>
  <summary><code>@When the path alias of the :content_type content with the title :title is set to :alias</code></summary>

<br/>
Set the path alias of a content with the specified title
<br/><br/>

```gherkin
When the path alias of the "article" content with the title "Test article" is set to "/my-test-article"
```

</details>

<details>
  <summary><code>@Then the :content_type content with the title :title should not exist</code></summary>

<br/>
Assert content with specified type and title does not exist
<br/><br/>

```gherkin
Then the "page" content with the title "Test page" should not exist
Then the "article" content with the title "Test article" should not exist
```

</details>

<details>
  <summary><code>@Then the :content_type content with the title :title should be published</code></summary>

<br/>
Assert content with specified type and title is published
<br/><br/>

```gherkin
Then the "page" content with the title "Test page" should be published
```

</details>

<details>
  <summary><code>@Then the :content_type content with the title :title should not be published</code></summary>

<br/>
Assert content with specified type and title is not published
<br/><br/>

```gherkin
Then the "page" content with the title "Test page" should not be published
```

</details>

<details>
  <summary><code>@Then the :content_type content with the title :title should have the following fields:</code></summary>

<br/>
Assert the stored fields of a content with the specified title
<br/><br/>

```gherkin
Then the "article" content with the title "Launch" should have the following fields:
  | field_summary | Out now                                       |
  | field_topic   | News, Tech                                    |
  | field_link    | uri:"https://example.com", title:"Read more"  |
  | field_period  | value:"2024-07-15", end_value:"2024-07-20"    |
  | field_notes   |                                               |
```

</details>

<details>
  <summary><code>@Then the :content_type content with the title :title should have the moderation state :state</code></summary>

<br/>
Assert the moderation state of a content with the specified title
<br/><br/>

```gherkin
Then the "article" content with the title "Launch" should have the moderation state "published"
```

</details>

## Drupal\DraggableviewsTrait

[Source](src/Steps/Drupal/DraggableviewsTrait.php), [Example](tests/behat/features/drupal_draggableviews.feature)

>  Order items in the Drupal Draggable Views.


### Drupal\DraggableviewsTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "DraggableviewsCapabilityInterface" | `DraggableviewsCapabilityInterface` |
| The "draggableviews" module from the "drupal/draggableviews" package is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@When the draggable views items of the view :view_id and the display :view_display_id for the :content_type content are saved in the following order:</code></summary>

<br/>
Save the order of the Draggable Views items
<br/><br/>

```gherkin
When the draggable views items of the view "draggableviews_demo" and the display "page_1" for the "article" content are saved in the following order:
  | First Article  |
  | Second Article |
  | Third Article  |
```

</details>

## Drupal\DrushTrait

[Source](src/Steps/Drupal/DrushTrait.php), [Example](tests/behat/features/drupal_drush.feature)

>  Run Drush commands and assert their output.
>  - Run a command with or without arguments, through the Drush backend.
>  - Run a command that is expected to fail and keep its output.
>  - Assert the last command's output by substring or regular expression.
>  
>  Steps resolve the backend that can run Drush commands, not the first one in
>  the scenario's order. They work in a scenario driven by any other backend
>  as long as the suite lists a Drush-capable one.
>  <br/><br/>
>  A `{{ name }}` token naming a saved value stays in 1 word of the command. A
>  value starting with `-` fails the step where Drush would read it as an
>  option.


<details>
  <summary><code>@When I run the drush command :command</code></summary>

<br/>
Run a Drush command
<br/><br/>

```gherkin
When I run the drush command "status"
When I run the drush command "config:get system.site name"
```

</details>

<details>
  <summary><code>@When I run the drush command :command with the arguments :arguments</code></summary>

<br/>
Run a Drush command with arguments
<br/><br/>

```gherkin
When I run the drush command "pm:list" with the arguments "--status=enabled"
When I run the drush command "config:get" with the arguments "system.site uuid"
```

</details>

<details>
  <summary><code>@When I run the failing drush command :command</code></summary>

<br/>
Run a Drush command that is expected to fail
<br/><br/>

```gherkin
When I run the failing drush command "pm:uninstall no_such_module"
```

</details>

<details>
  <summary><code>@When I run the failing drush command :command with the arguments :arguments</code></summary>

<br/>
Run a Drush command with arguments that is expected to fail
<br/><br/>

```gherkin
When I run the failing drush command "pm:uninstall" with the arguments "no_such_module"
```

</details>

<details>
  <summary><code>@When I print the last drush output</code></summary>

<br/>
Print the output of the most recent Drush command
<br/><br/>

```gherkin
When I print the last drush output
```

</details>

<details>
  <summary><code>@Then the drush output should contain :value</code></summary>

<br/>
Assert that the last Drush output contains the text
<br/><br/>

```gherkin
Then the drush output should contain "Drupal version"
```

</details>

<details>
  <summary><code>@Then the drush output should not contain :value</code></summary>

<br/>
Assert that the last Drush output does not contain the text
<br/><br/>

```gherkin
Then the drush output should not contain "error"
```

</details>

<details>
  <summary><code>@Then the drush output should match :pattern</code></summary>

<br/>
Assert that the last Drush output matches the pattern
<br/><br/>

```gherkin
Then the drush output should match "/Drupal [0-9]+/"
```

</details>

## Drupal\EckTrait

[Source](src/Steps/Drupal/EckTrait.php), [Example](tests/behat/features/drupal_eck.feature)

>  Manage Drupal ECK entities of an existing entity type and bundle.
>  - Create structured ECK entities with defined field values.
>  - Visit ECK entity pages and their edit pages.
>  - Created entities are automatically removed at the end of the scenario.


### Drupal\EckTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "ContentCapabilityInterface" | `ContentCapabilityInterface` |
| The "eck" module from the "drupal/eck" package is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the following ECK :bundle :entity_type entities exist:</code></summary>

<br/>
Create eck entities
<br/><br/>

```gherkin
Given the following ECK "contact" "contact_type" entities exist:
  | title  | field_marine_animal     | field_fish_type | ... |
  | Snook  | Fish                    | Marine fish     | 10  |
  | ...    | ...                     | ...             | ... |
```

</details>

<details>
  <summary><code>@Given the following ECK :bundle :entity_type entities do not exist:</code></summary>

<br/>
Remove custom entities by field
<br/><br/>

```gherkin
Given the following ECK "contact" "contact_type" entities do not exist:
  | title           |
  | Entity label    |
```

</details>

<details>
  <summary><code>@When I visit the ECK :bundle :entity_type entity page with the title :title</code></summary>

<br/>
Visit the page of the eck entity with the specified type and title
<br/><br/>

```gherkin
When I visit the ECK "contact" "contact_type" entity page with the title "Test contact"
```

</details>

<details>
  <summary><code>@When I visit the ECK :bundle :entity_type entity edit page with the title :title</code></summary>

<br/>
Visit the edit page of the eck entity with the specified type and title
<br/><br/>

```gherkin
When I visit the ECK "contact" "contact_type" entity edit page with the title "Test contact"
```

</details>

## Drupal\EmailTrait

[Source](src/Steps/Drupal/EmailTrait.php), [Example](tests/behat/features/drupal_email.feature)

>  Test Drupal email functionality with content verification.
>  - Capture and examine outgoing emails with header and body validation.
>  - Follow links and test attachments within email content.
>  - Fail a step whose link is on, or redirects to a page on, a host the `allowed_hosts` extension option leaves out.
>  - Configure mail handler systems for proper test isolation.
>  
>  Skip processing with tag: `@behat-steps-skip:EmailTrait`.
>  <br/><br/>
>  Special tags:
>  - `@email` - enable email tracking using a default handler
>  - `@email:{type}` - enable email tracking using a `{type}` handler
>  - `@debug` (enable detailed logs)


### Drupal\EmailTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "MailCapabilityInterface" | `MailCapabilityInterface` |

### Drupal\EmailTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `email.enabled` | boolean | `TRUE` | `@behat-steps-skip:EmailTrait` | If `TRUE`, points the mail system of an `@email` scenario at a test collector, empties the collector and restores the mail system afterward. If `FALSE`, the tag does nothing, and a collector the email steps switch on stays on after the scenario. |

<details>
  <summary><code>@When the test email system queue is cleared</code></summary>

<br/>
Clear test email system queue
<br/><br/>

```gherkin
When the test email system queue is cleared
```

</details>

<details>
  <summary><code>@When I follow the link with the index :index in the email with the subject :subject</code></summary>

<br/>
Follow the link at the 1-based index in an email with the given subject
<br/><br/>

```gherkin
When I follow the link with the index "1" in the email with the subject "Account Verification"
```

</details>

<details>
  <summary><code>@When I follow the link with a URL containing :partial_url in the email</code></summary>

<br/>
Follow the first link whose URL contains a fragment in an email
<br/><br/>

```gherkin
When I follow the link with a URL containing "user/reset" in the email
```

</details>

<details>
  <summary><code>@When I follow the link with the index :index in the email with a subject containing :partial_subject</code></summary>

<br/>
Follow the link at the 1-based index in an email whose subject contains the given substring
<br/><br/>

```gherkin
When I follow the link with the index "1" in the email with a subject containing "Verification"
```

</details>

<details>
  <summary><code>@When the test email system is enabled</code></summary>

<br/>
Enable the test email system
<br/><br/>

```gherkin
When the test email system is enabled
```

</details>

<details>
  <summary><code>@When the test email system is disabled</code></summary>

<br/>
Disable test email system
<br/><br/>

```gherkin
When the test email system is disabled
```

</details>

<details>
  <summary><code>@Then an email should have been sent to the address :address</code></summary>

<br/>
Assert that an email was sent to an address
<br/><br/>

```gherkin
Then an email should have been sent to the address "user@example.com"
```

</details>

<details>
  <summary><code>@Then an email with the subject :subject should have been sent to the address :address</code></summary>

<br/>
Assert that an email with a subject was sent to an address
<br/><br/>

```gherkin
Then an email with the subject "Your order" should have been sent to the address "user@example.com"
```

</details>

<details>
  <summary><code>@Then the number of emails sent should be :count</code></summary>

<br/>
Assert the number of emails sent
<br/><br/>

```gherkin
Then the number of emails sent should be 2
```

</details>

<details>
  <summary><code>@Then the number of emails sent to the address :address should be :count</code></summary>

<br/>
Assert the number of emails sent to an address
<br/><br/>

```gherkin
Then the number of emails sent to the address "user@example.com" should be 2
```

</details>

<details>
  <summary><code>@Then the number of emails sent with the subject :subject should be :count</code></summary>

<br/>
Assert the number of emails sent with a subject
<br/><br/>

```gherkin
Then the number of emails sent with the subject "Welcome" should be 1
```

</details>

<details>
  <summary><code>@Then no emails should have been sent</code></summary>

<br/>
Assert that no email was sent
<br/><br/>

```gherkin
Then no emails should have been sent
```

</details>

<details>
  <summary><code>@Then no emails should have been sent to the address :address</code></summary>

<br/>
Assert that no email was sent to an address
<br/><br/>

```gherkin
Then no emails should have been sent to the address "user@example.com"
```

</details>

<details>
  <summary><code>@Then the email header :header should contain:</code></summary>

<br/>
Assert that the email message header should contain specified content
<br/><br/>

```gherkin
Then the email header "Subject" should contain:
"""
Account details
"""
```

</details>

<details>
  <summary><code>@Then the email header :header should be:</code></summary>

<br/>
Assert that the whole email message header should be the specified content
<br/><br/>

```gherkin
Then the email header "Subject" should be:
"""
Your Account Details
"""
```

</details>

<details>
  <summary><code>@Then an email should have been sent to the address :address with the content:</code></summary>

<br/>
Assert that an email was sent to an address with the exact content in the body
<br/><br/>

```gherkin
Then an email should have been sent to the address "user@example.com" with the content:
"""
Welcome to our site!
Click the link below to verify your account.
"""
```

</details>

<details>
  <summary><code>@Then an email should have been sent to the address :address with the content containing:</code></summary>

<br/>
Assert that an email was sent to an address with the body containing specific content
<br/><br/>

```gherkin
Then an email should have been sent to the address "user@example.com" with the content containing:
"""
verification link
"""
```

</details>

<details>
  <summary><code>@Then an email should have been sent to the address :address with the content not containing:</code></summary>

<br/>
Assert that at least 1 email sent to an address has a body not containing specific content
<br/><br/>

```gherkin
Then an email should have been sent to the address "user@example.com" with the content not containing:
"""
password
"""
```

</details>

<details>
  <summary><code>@Then no emails should have been sent to the address :address with the content:</code></summary>

<br/>
Assert that no email was sent to an address with the exact content in the body
<br/><br/>

```gherkin
Then no emails should have been sent to the address "wrong@example.com" with the content:
"""
Welcome to our site!
"""
```

</details>

<details>
  <summary><code>@Then no emails should have been sent to the address :address with the content containing:</code></summary>

<br/>
Assert that no email was sent to an address with the body containing specific content
<br/><br/>

```gherkin
Then no emails should have been sent to the address "wrong@example.com" with the content containing:
"""
verification link
"""
```

</details>

<details>
  <summary><code>@Then the email field :field should contain:</code></summary>

<br/>
Assert that the email field should contain a value
<br/><br/>

```gherkin
Then the email field "body" should contain:
"""
Please verify your account
"""
```

</details>

<details>
  <summary><code>@Then the email field :field should be:</code></summary>

<br/>
Assert that the whole email field should be a value
<br/><br/>

```gherkin
Then the email field "subject" should be:
"""
Account Verification
"""
```

</details>

<details>
  <summary><code>@Then the email field :field should not contain:</code></summary>

<br/>
Assert that the email field should not contain a value
<br/><br/>

```gherkin
Then the email field "body" should not contain:
"""
password
"""
```

</details>

<details>
  <summary><code>@Then the email field :field should not be:</code></summary>

<br/>
Assert that the whole email field should not be a value
<br/><br/>

```gherkin
Then the email field "subject" should not be:
"""
Password Reset
"""
```

</details>

<details>
  <summary><code>@Then the file :filename should be attached to the email with the subject :subject</code></summary>

<br/>
Assert that a file is attached to an email message with specified subject
<br/><br/>

```gherkin
Then the file "document.pdf" should be attached to the email with the subject "Your document"
```

</details>

<details>
  <summary><code>@Then the file :filename should be attached to the email with a subject containing :partial_subject</code></summary>

<br/>
Assert that a file is attached to an email message with a subject containing the specified substring
<br/><br/>

```gherkin
Then the file "report.xlsx" should be attached to the email with a subject containing "Monthly Report"
```

</details>

<details>
  <summary><code>@Then the file :filename should be attached to the email sent to the address :address with the subject :subject</code></summary>

<br/>
Assert that a file is attached to an email sent to an address with a subject
<br/><br/>

```gherkin
Then the file "invoice.pdf" should be attached to the email sent to the address "user@example.com" with the subject "Your order"
```

</details>

## Drupal\EntityTrait

[Source](src/Steps/Drupal/EntityTrait.php), [Example](tests/behat/features/drupal_entity.feature)

>  Create entities of a type that has no dedicated trait, and reference them.
>  - Create entities of any type from a table of field values.
>  - Fill in an entity reference autocomplete field with an entity's label.
>  - Assert the stored fields of an entity found by its label.
>  - Replace `[id:...]` tokens in step arguments and table cells with the ID
>  of an entity looked up by its label.
>  <br/><br/>
>  Covers types such as `commerce_product` or `group`, where a dedicated trait
>  would add vocabulary without adding behavior. Entities created here are
>  removed after the scenario along with every other entity the scenario
>  created.
>  <br/><br/>
>  A step that asserts fields takes each value as the create steps do:
>  - A field with several values takes a comma-separated list, in the stored
>  order.
>  - An empty value asserts an empty field.
>  - An entity reference matches by the label or the ID of the entity, and a
>  file by its file name or URI.
>  - A compound value, such as `uri:"https://example.com"` for a link, compares
>  only the columns it names.
>  - A date is written in the timezone of the site, and a failure shows it in
>  UTC, as it is stored.
>  - The default revision is read, so a newer draft of published content is not.
>  
>  Possible token formats:
>  - `[id:ENTITY_TYPE:LABEL]`
>  - `[id:ENTITY_TYPE.BUNDLE:LABEL]`
>  
>  with:
>  - `ENTITY_TYPE`: the entity type ID, such as `node`, `user` or
>  `taxonomy_term`.
>  - `BUNDLE`: the bundle to restrict the lookup to, such as `article`.
>  - `LABEL`: the label to match exactly, such as a title or a user name. It
>  may hold balanced brackets, as in `[TEST] Page`, but no other token.
>  <br/><br/>
>  Examples:
>  - `/print/pdf/user/[id:user:jane]` converted to `/print/pdf/user/12`
>  - `[id:taxonomy_term.topics:Jazz]` converted to `7`
>  
>  When several entities share the label, the newest is used. A token whose
>  entity does not exist fails the step.
>  <br/><br/>
>  Skip cleanup for 1 type with tag:
>  `@behat-steps-entity-cleanup-skip:commerce_product`.
>  <br/><br/>
>  Skip token processing with tag: `@behat-steps-skip:EntityTrait`.


### Drupal\EntityTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `entity.enabled` | boolean | `TRUE` | `@behat-steps-skip:EntityTrait` | If `TRUE`, replaces `[id:...]` tokens in step arguments and table cells with the ID of the newest entity with the token's label, though not in multiline text. If `FALSE`, tokens stay as written. |

<details>
  <summary><code>@Given the following :entity_type entities exist:</code></summary>

<br/>
Create entities of a type from a table of field values
<br/><br/>

```gherkin
Given the following "commerce_product" entities exist:
  | title | type    | status |
  | TNT   | product | 1      |
  | Anvil | product | 1      |
```

</details>

<details>
  <summary><code>@When I fill in the entity reference field :field with the :entity_type entity with the label :label</code></summary>

<br/>
Fill in an entity reference autocomplete field with an entity's label
<br/><br/>

```gherkin
When I fill in the entity reference field "Authored by" with the "user" entity with the label "jane"
```

</details>

<details>
  <summary><code>@When I fill in the entity reference field :field with the :bundle :entity_type entity with the label :label</code></summary>

<br/>
Fill in an entity reference autocomplete field with a bundle entity
<br/><br/>

```gherkin
When I fill in the entity reference field "Program" with the "program" "node" entity with the label "Morning show"
When I fill in the entity reference field "Tags" with the "tags" "taxonomy_term" entity with the label "Jazz"
```

</details>

<details>
  <summary><code>@Then the :entity_type entity with the label :label should have the following fields:</code></summary>

<br/>
Assert the stored fields of an entity with the specified label
<br/><br/>

```gherkin
Then the "node" entity with the label "Launch" should have the following fields:
  | field_summary | Out now    |
  | field_topic   | News, Tech |
Then the "user" entity with the label "jane" should have the following fields:
  | mail  | jane@example.com |
  | roles | Editor, Reviewer |
```

</details>

## Drupal\FileTrait

[Source](src/Steps/Drupal/FileTrait.php), [Example](tests/behat/features/drupal_file.feature)

>  Manage Drupal file entities with upload and storage operations.
>  - Create managed and unmanaged files with specific URIs and content.
>  - Verify file existence, content, and proper storage locations.
>  - Set up file system directories and clean up created files.
>  
>  Skip processing with tag: `@behat-steps-skip:FileTrait`.


### Drupal\FileTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "FileCapabilityInterface" | `FileCapabilityInterface` |
| The core "file" module is enabled, for the managed file steps | `ModuleCapabilityInterface` |

### Drupal\FileTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `file.enabled` | boolean | `TRUE` | `@behat-steps-skip:FileTrait` | If `TRUE`, creates the `private://` and `temporary://` directories before each scenario, and deletes the unmanaged files the file steps wrote after it finishes. If `FALSE`, the steps still work and their files stay. |

<details>
  <summary><code>@Given the following managed files exist:</code></summary>

<br/>
Create managed files with properties provided in the table
<br/><br/>

```gherkin
Given the following managed files exist:
  | path         | uri                    | status |
  | document.pdf | public://document.pdf  | 1      |
  | image.jpg    | public://images/pic.jpg| 1      |
```

</details>

<details>
  <summary><code>@Given the following managed files do not exist:</code></summary>

<br/>
Delete managed files defined by provided properties/fields
<br/><br/>

```gherkin
Given the following managed files do not exist:
  | filename      |
  | myfile.jpg    |
  | otherfile.jpg |
Given the following managed files do not exist:
  | uri                    |
  | public://myfile.jpg    |
  | public://otherfile.jpg |
```

</details>

<details>
  <summary><code>@Given the unmanaged file at the URI :uri exists</code></summary>

<br/>
Create an unmanaged file
<br/><br/>

```gherkin
Given the unmanaged file at the URI "public://sample.txt" exists
```

</details>

<details>
  <summary><code>@Given the unmanaged file at the URI :uri exists with the content :content</code></summary>

<br/>
Create an unmanaged file with specified content
<br/><br/>

```gherkin
Given the unmanaged file at the URI "public://data.txt" exists with the content "Sample content"
```

</details>

<details>
  <summary><code>@Then the unmanaged file at the URI :uri should exist</code></summary>

<br/>
Assert that an unmanaged file with specified URI exists
<br/><br/>

```gherkin
Then the unmanaged file at the URI "public://sample.txt" should exist
```

</details>

<details>
  <summary><code>@Then the unmanaged file at the URI :uri should not exist</code></summary>

<br/>
Assert that an unmanaged file with specified URI does not exist
<br/><br/>

```gherkin
Then the unmanaged file at the URI "public://temp.txt" should not exist
```

</details>

<details>
  <summary><code>@Then the unmanaged file at the URI :uri should contain :content</code></summary>

<br/>
Assert that an unmanaged file exists and has specified content
<br/><br/>

```gherkin
Then the unmanaged file at the URI "public://config.txt" should contain "debug=true"
```

</details>

<details>
  <summary><code>@Then the unmanaged file at the URI :uri should not contain :content</code></summary>

<br/>
Assert that an unmanaged file exists and does not have specified content
<br/><br/>

```gherkin
Then the unmanaged file at the URI "public://config.txt" should not contain "debug=false"
```

</details>

## Drupal\LanguageTrait

[Source](src/Steps/Drupal/LanguageTrait.php), [Example](tests/behat/features/drupal_language.feature)

>  Create the languages a scenario needs.
>  - Add languages by their ISO code, skipping ones already installed.
>  
>  Languages created here are removed after the scenario along with every other
>  entity the scenario created.
>  <br/><br/>
>  The 2 teardown hooks run in no guaranteed order. A scenario that also
>  installs the 'language' module therefore leaves that removal to the module
>  uninstall, with '@behat-steps-entity-cleanup-skip:language'.


<details>
  <summary><code>@Given the following languages exist:</code></summary>

<br/>
Create the listed languages
<br/><br/>

```gherkin
Given the following languages exist:
  | langcode |
  | fr       |
  | de       |
```

</details>

## Drupal\MediaLibraryTrait

[Source](src/Steps/Drupal/MediaLibraryTrait.php), [Example](tests/behat/features/drupal_media_library.feature)

>  Fill in media fields through the media library dialog.
>  - Select an existing media item by its name.
>  - Upload a file from the fixtures directory as a new media item.
>  
>  Each step opens the dialog, chooses or adds the item, inserts it and waits
>  for the field to show it. When the field accepts several media types, every
>  type is tried, starting with the one the dialog opens on.
>  <br/><br/>
>  An upload reads the file in the browser with the Chrome browser driver, so a
>  browser on another machine or in another container needs the fixtures
>  directory at the same path. Selenium2 sends the file to the browser.
>  <br/><br/>
>  An uploaded item is created by the site, so the scenario does not delete it.
>  Tag the scenario with `@behat-steps-entity-cleanup:media` and
>  `@behat-steps-entity-cleanup:file` to delete the item and its file.


### Drupal\MediaLibraryTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `media_library.timeout` | integer | `10` | - | The longest time, in seconds, the media library steps wait for each request of the dialog, such as opening it, uploading a file or inserting the selection. |

<details>
  <summary><code>@When I select the media :name in the media library field :field</code></summary>

<br/>
Select an existing media item in a media library field
<br/><br/>

```gherkin
When I select the media "Team photo" in the media library field "Image"
```

</details>

<details>
  <summary><code>@When I upload the file :file in the media library field :field</code></summary>

<br/>
Upload a file as a new media item in a media library field
<br/><br/>

```gherkin
When I upload the file "photo.jpg" in the media library field "Image"
```

</details>

## Drupal\MediaTrait

[Source](src/Steps/Drupal/MediaTrait.php), [Example](tests/behat/features/drupal_media.feature)

>  Manage Drupal media entities with type-specific field handling.
>  - Create structured media items with proper file reference handling.
>  - Assert media type and media item existence.
>  - Visit media view, edit, delete and revision pages.
>  - Support for multiple media types with field value expansion handling.
>  - Created entities are automatically removed at the end of the scenario.


### Drupal\MediaTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "ContentCapabilityInterface" | `ContentCapabilityInterface` |
| The core "media" module is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the media type :media_type does not exist</code></summary>

<br/>
Remove media type
<br/><br/>

```gherkin
Given the media type "video" does not exist
```

</details>

<details>
  <summary><code>@Given the following :media_type media exist:</code></summary>

<br/>
Create media of a given type
<br/><br/>

```gherkin
Given the following "video" media exist:
  | name     | field1   | field2 | field3           |
  | My media | file.jpg | value  | value            |
  | ...      | ...      | ...    | ...              |
```

</details>

<details>
  <summary><code>@Given the following :media_type media with fields exist:</code></summary>

<br/>
Create media entities with vertical field format
<br/><br/>

```gherkin
Given the following image media with fields exist:
  | name              | [TEST] Image 1       | [TEST] Image 2       |
  | field_media_image | image1.jpg           | image2.jpg           |
```

</details>

<details>
  <summary><code>@Given the following :media_type media do not exist:</code></summary>

<br/>
Remove media defined by provided properties
<br/><br/>

```gherkin
Given the following "image" media do not exist:
  | name               |
  | Media item         |
  | Another media item |
```

</details>

<details>
  <summary><code>@When I visit the :media_type media page with the name :name</code></summary>

<br/>
Visit the page of the media with the specified type and name
<br/><br/>

```gherkin
When I visit the "image" media page with the name "Test media image"
```

</details>

<details>
  <summary><code>@When I visit the :media_type media edit page with the name :name</code></summary>

<br/>
Visit the edit page of the media with the specified type and name
<br/><br/>

```gherkin
When I visit the "document" media edit page with the name "Test document"
```

</details>

<details>
  <summary><code>@When I visit the :media_type media delete page with the name :name</code></summary>

<br/>
Visit the delete page of the media with the specified type and name
<br/><br/>

```gherkin
When I visit the "image" media delete page with the name "Test media image"
```

</details>

<details>
  <summary><code>@When I visit the :media_type media revisions page with the name :name</code></summary>

<br/>
Visit the revisions page of the media with the specified type and name
<br/><br/>

```gherkin
When I visit the "image" media revisions page with the name "Test media image"
```

</details>

<details>
  <summary><code>@Then the media type :media_type should exist</code></summary>

<br/>
Assert that a media type exists
<br/><br/>

```gherkin
Then the media type "image" should exist
```

</details>

<details>
  <summary><code>@Then the media type :media_type should not exist</code></summary>

<br/>
Assert that a media type does not exist
<br/><br/>

```gherkin
Then the media type "test_type" should not exist
```

</details>

<details>
  <summary><code>@Then the :media_type media with the name :name should exist</code></summary>

<br/>
Assert that a media entity with a specific type and name exists
<br/><br/>

```gherkin
Then the "image" media with the name "Test media image" should exist
```

</details>

<details>
  <summary><code>@Then the :media_type media with the name :name should not exist</code></summary>

<br/>
Assert that a media entity with a specific type and name does not exist
<br/><br/>

```gherkin
Then the "image" media with the name "Test media image" should not exist
```

</details>

## Drupal\MenuTrait

[Source](src/Steps/Drupal/MenuTrait.php), [Example](tests/behat/features/drupal_menu.feature)

>  Manage Drupal menus and menu links.
>  - Create and remove menus by label.
>  - Create and remove menu links, including parent-child hierarchies.
>  - Created menus and menu links are automatically removed at the end of the scenario.


### Drupal\MenuTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "ContentCapabilityInterface" | `ContentCapabilityInterface` |
| The core "menu_link_content" module is enabled, for the menu link steps | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the menu :menu_name does not exist</code></summary>

<br/>
Remove every menu with a label
<br/><br/>

```gherkin
Given the menu "Test Menu" does not exist
```

</details>

<details>
  <summary><code>@Given the following menus exist:</code></summary>

<br/>
Create menus
<br/><br/>

```gherkin
Given the following menus exist:
  | label            | description                    |
  | Footer Menu     | Links displayed in the footer  |
  | Secondary Menu  | Secondary navigation menu      |
```

</details>

<details>
  <summary><code>@Given the following menu links do not exist in the menu :menu_name:</code></summary>

<br/>
Remove every menu link with each of the titles
<br/><br/>

```gherkin
Given the following menu links do not exist in the menu "Main navigation":
  | About Us     |
  | Contact      |
```

</details>

<details>
  <summary><code>@Given the following menu links exist in the menu :menu_name:</code></summary>

<br/>
Create menu links
<br/><br/>

```gherkin
Given the following menu links exist in the menu "Main navigation":
  | title           | enabled | uri                     | parent       |
  | Products        | 1       | /products               |              |
  | Latest Products | 1       | /products/latest        | Products     |
```

</details>

## Drupal\ModuleTrait

[Source](src/Steps/Drupal/ModuleTrait.php), [Example](tests/behat/features/drupal_module.feature)

>  Enable and disable Drupal modules with automatic state restoration.
>  <br/><br/>
>  Supports automatic module management via scenario and feature tags. A
>  scenario tag overrides a feature tag naming the same module.
>  <br/><br/>
>  Drupal deletes a module's configuration when it uninstalls the module. A
>  module disabled for a scenario gets its `<module>.settings` object back. Its
>  other configuration, its content and the modules that depend on it do not
>  come back, so keep a module that protects the site enabled when it has any.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:ModuleTrait`.
>  <br/><br/>
>  Special tags:
>  - `@module:module_name` - enable module for scenario
>  - `@module:!module_name` - disable module for scenario


### Drupal\ModuleTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `module.enabled` | boolean | `TRUE` | `@behat-steps-skip:ModuleTrait` | If `TRUE`, applies a scenario's `@module:` tags before it starts, and restores every module the tags and the module steps changed after it finishes. If `FALSE`, the tags do nothing and the steps' changes stay. |

<details>
  <summary><code>@Given the module :module is enabled</code></summary>

<br/>
Enable a module
<br/><br/>

```gherkin
Given the module "ctools" is enabled
```

</details>

<details>
  <summary><code>@Given the module :module is disabled</code></summary>

<br/>
Disable a module
<br/><br/>

```gherkin
Given the module "shield" is disabled
```

</details>

<details>
  <summary><code>@Given the following modules are enabled:</code></summary>

<br/>
Enable multiple modules
<br/><br/>

```gherkin
Given the following modules are enabled:
  | ctools |
  | views  |
```

</details>

<details>
  <summary><code>@Given the following modules are disabled:</code></summary>

<br/>
Disable multiple modules
<br/><br/>

```gherkin
Given the following modules are disabled:
  | shield           |
  | stage_file_proxy |
```

</details>

<details>
  <summary><code>@Then the module :module should be enabled</code></summary>

<br/>
Assert that a module is enabled
<br/><br/>

```gherkin
Then the module "ctools" should be enabled
```

</details>

<details>
  <summary><code>@Then the module :module should be disabled</code></summary>

<br/>
Assert that a module is disabled
<br/><br/>

```gherkin
Then the module "shield" should be disabled
```

</details>

<details>
  <summary><code>@Then the following modules should be enabled:</code></summary>

<br/>
Assert that multiple modules are enabled
<br/><br/>

```gherkin
Then the following modules should be enabled:
  | ctools |
  | views  |
```

</details>

<details>
  <summary><code>@Then the following modules should be disabled:</code></summary>

<br/>
Assert that multiple modules are disabled
<br/><br/>

```gherkin
Then the following modules should be disabled:
  | shield           |
  | stage_file_proxy |
```

</details>

## Drupal\ParagraphsTrait

[Source](src/Steps/Drupal/ParagraphsTrait.php), [Example](tests/behat/features/drupal_paragraphs.feature)

>  Manage Drupal paragraphs entities with structured field data.
>  - Create paragraph items with type-specific field values.
>  - Test nested paragraph structures and reference field handling.
>  - Attach paragraphs to various entity types with parent-child relationships.
>  - Created paragraph items are automatically removed at the end of the scenario.


### Drupal\ParagraphsTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "ContentCapabilityInterface" | `ContentCapabilityInterface` |
| The "paragraphs" module from the "drupal/paragraphs" package is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the following fields for the :paragraph_type paragraph exist in the field :parent_field within the :parent_bundle :parent_entity_type entity with the value :parent_lookup_value in the field :parent_lookup_field:</code></summary>

<br/>
Create a paragraph of the given type with fields within an existing entity
<br/><br/>

```gherkin
Given the following fields for the "text" paragraph exist in the field "field_component" within the "landing_page" "node" entity with the value "My landing page" in the field "title":
  | field_paragraph_title           | My paragraph title   |
  | field_paragraph_longtext:value  | My paragraph message |
  | field_paragraph_longtext:format | full_html            |
  | ...                             | ...                  |
```

</details>

<details>
  <summary><code>@Given the following fields for the :paragraph_type paragraph exist in the field :wrapper_field of a new :wrapper_type paragraph in the field :parent_field within the :parent_bundle :parent_entity_type entity with the value :parent_lookup_value in the field :parent_lookup_field:</code></summary>

<br/>
Create a paragraph of the given type with fields in a new wrapper paragraph
<br/><br/>

```gherkin
Given the following fields for the "column" paragraph exist in the field "field_columns" of a new "row" paragraph in the field "field_rows" within the "landing_page" "node" entity with the value "My landing page" in the field "title":
  | field_paragraph_title           | My paragraph title   |
  | field_paragraph_longtext:value  | My paragraph message |
  | field_paragraph_longtext:format | full_html            |
  | ...                             | ...                  |
```

</details>

## Drupal\QueueTrait

[Source](src/Steps/Drupal/QueueTrait.php), [Example](tests/behat/features/drupal_queue.feature)

>  Manage and assert Drupal queue state.
>  - Add items to a queue and empty queues.
>  - Process queue items during tests.
>  - Assert queue item counts.
>  
>  Every queue a step names is deleted once the scenario finishes. Skip the
>  deletion with `@behat-steps-skip:QueueTrait`.


### Drupal\QueueTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "QueueCapabilityInterface" | `QueueCapabilityInterface` |

### Drupal\QueueTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `queue.enabled` | boolean | `TRUE` | `@behat-steps-skip:QueueTrait` | If `TRUE`, deletes every queue the queue steps used after the scenario finishes, items from before the scenario included. If `FALSE`, the queues stay. |
| `queue.process_limit` | integer | `1000` | - | The number of items at which `the queue :queue is processed` stops and fails, as a guard against a queue that keeps refilling, so a queue holding exactly this many items fails the step too. |
| `queue.lease_time` | integer | `30` | - | The time, in seconds, a queue item stays claimed while a processing step works on it. |

<details>
  <summary><code>@Given the following item is in the queue :queue:</code></summary>

<br/>
Add an item to a queue
<br/><br/>

```gherkin
Given the following item is in the queue "myqueue":
  | data | {"nid":1} |
```

</details>

<details>
  <summary><code>@Given the queue :queue is empty</code></summary>

<br/>
Empty a queue
<br/><br/>

```gherkin
Given the queue "myqueue" is empty
```

</details>

<details>
  <summary><code>@When the queue :queue processes :count item(s)</code></summary>

<br/>
Process a specific number of items from a queue
<br/><br/>

```gherkin
When the queue "myqueue" processes 5 items
When the queue "myqueue" processes 1 item
```

</details>

<details>
  <summary><code>@When the queue :queue is processed</code></summary>

<br/>
Process all items from a queue
<br/><br/>

```gherkin
When the queue "myqueue" is processed
```

</details>

<details>
  <summary><code>@Then the queue :queue should have :count item(s)</code></summary>

<br/>
Assert that a queue has a specific number of items
<br/><br/>

```gherkin
Then the queue "myqueue" should have 5 items
Then the queue "myqueue" should have 1 item
```

</details>

<details>
  <summary><code>@Then the queue :queue should be empty</code></summary>

<br/>
Assert that a queue is empty
<br/><br/>

```gherkin
Then the queue "myqueue" should be empty
```

</details>

## Drupal\RedirectTrait

[Source](src/Steps/Drupal/RedirectTrait.php), [Example](tests/behat/features/drupal_redirect.feature)

>  Manage Drupal redirect entities provided by the contrib `redirect` module.
>  - Create 1 or more redirects from a table of source/destination/status.
>  - Delete redirects by source path.
>  - Assert that redirects do or do not exist for given source paths.
>  - Created redirects are automatically removed at the end of the scenario.


### Drupal\RedirectTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "RedirectCapabilityInterface" | `RedirectCapabilityInterface` |
| The "redirect" module from the "drupal/redirect" package is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the following redirects exist:</code></summary>

<br/>
Create 1 or more redirects
<br/><br/>

```gherkin
Given the following redirects exist:
  | from              | to                        | status_code |
  | /old/about        | /about                    | 301         |
  | /promo            | https://example.com/promo | 302         |
  | /legacy/contact   | /contact                  |             |
```

</details>

<details>
  <summary><code>@Given the following redirects do not exist:</code></summary>

<br/>
Delete redirects by source path
<br/><br/>

```gherkin
Given the following redirects do not exist:
  | /old/about      |
  | /legacy/contact |
```

</details>

<details>
  <summary><code>@Then the following redirects should exist:</code></summary>

<br/>
Assert that 1 or more redirects exist
<br/><br/>

```gherkin
Then the following redirects should exist:
  | from              | to                        | status_code |
  | /old/about        | /about                    | 301         |
  | /promo            | https://example.com/promo |             |
  | /legacy/contact   |                           |             |
```

</details>

<details>
  <summary><code>@Then the following redirects should not exist:</code></summary>

<br/>
Assert that no redirect exists for 1 or more source paths
<br/><br/>

```gherkin
Then the following redirects should not exist:
  | /old/about      |
  | /legacy/contact |
```

</details>

## Drupal\SearchApiTrait

[Source](src/Steps/Drupal/SearchApiTrait.php), [Example](tests/behat/features/drupal_search_api.feature)

>  Run Drupal Search API indexing and cron hooks.
>  - Add content to an index.
>  - Run indexing for a specific number of items.
>  - Run the Search API and Search API Solr cron hooks.


### Drupal\SearchApiTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "SearchIndexCapabilityInterface" | `SearchIndexCapabilityInterface` |
| The "search_api" module from the "drupal/search_api" package is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@When the :content_type content with the title :title is indexed</code></summary>

<br/>
Index a node of a specific content type with a specific title
<br/><br/>

```gherkin
When the "article" content with the title "Test Article" is indexed
```

</details>

<details>
  <summary><code>@When search indexing runs for :count item(s)</code></summary>

<br/>
Run indexing for a specific number of items
<br/><br/>

```gherkin
When search indexing runs for 5 items
When search indexing runs for 1 item
```

</details>

<details>
  <summary><code>@When the Search API cron runs</code></summary>

<br/>
Run the Search API module cron hook
<br/><br/>

```gherkin
When the Search API cron runs
```

</details>

<details>
  <summary><code>@When the Search API Solr cron runs</code></summary>

<br/>
Run the Search API Solr module cron hook
<br/><br/>

```gherkin
When the Search API Solr cron runs
```

</details>

## Drupal\StateTrait

[Source](src/Steps/Drupal/StateTrait.php), [Example](tests/behat/features/drupal_state.feature)

>  Manage and assert Drupal State API values with automatic revert.
>  <br/><br/>
>  Provides set, delete, and assertion steps for keys in the site's state
>  key-value store. Touched keys are snapshotted on first access and reverted
>  after the scenario finishes.
>  <br/><br/>
>  Skip the revert with `@behat-steps-skip:StateTrait`. The snapshot registry
>  is cleared unconditionally before and after the scenario, so no snapshot
>  persists across scenarios.


### Drupal\StateTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `state.enabled` | boolean | `TRUE` | `@behat-steps-skip:StateTrait` | If `TRUE`, restores the state values the state steps changed after the scenario finishes, and deletes the ones they added. If `FALSE`, the changes stay. |

<details>
  <summary><code>@Given the state :name has the value :value</code></summary>

<br/>
Set a Drupal state value
<br/><br/>

```gherkin
Given the state "my_module.launched" has the value "1"
```

</details>

<details>
  <summary><code>@Given the state :name does not exist</code></summary>

<br/>
Delete a Drupal state value
<br/><br/>

```gherkin
Given the state "my_module.launched" does not exist
```

</details>

<details>
  <summary><code>@Given the following state values exist:</code></summary>

<br/>
Set multiple Drupal state values from a table
<br/><br/>

```gherkin
Given the following state values exist:
  | name                   | value |
  | my_module.launched     | 1     |
  | my_module.feature_flag | 0     |
```

</details>

<details>
  <summary><code>@Then the state :name should have the value :value</code></summary>

<br/>
Assert that a Drupal state value equals an expected value
<br/><br/>

```gherkin
Then the state "my_module.launched" should have the value "1"
```

</details>

<details>
  <summary><code>@Then the state :name should not exist</code></summary>

<br/>
Assert that a Drupal state key does not exist
<br/><br/>

```gherkin
Then the state "my_module.launched" should not exist
```

</details>

## Drupal\TaxonomyTrait

[Source](src/Steps/Drupal/TaxonomyTrait.php), [Example](tests/behat/features/drupal_taxonomy.feature)

>  Manage Drupal taxonomy terms with vocabulary organization.
>  - Create terms in an existing vocabulary, with field values.
>  - Navigate to term pages.
>  - Verify vocabulary configurations.


### Drupal\TaxonomyTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "TermCapabilityInterface" | `TermCapabilityInterface` |
| The core "taxonomy" module is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the following :vocabulary terms with fields exist:</code></summary>

<br/>
Create taxonomy terms with vertical field format
<br/><br/>

```gherkin
Given the following tags terms with fields exist:
  | name        | [TEST] Behat    | [TEST] Testing  |
  | description | Testing tag     | QA tag          |
```

</details>

<details>
  <summary><code>@Given the following :vocabulary terms exist:</code></summary>

<br/>
Create taxonomy terms in a vocabulary from a table of field values
<br/><br/>

```gherkin
Given the following tags terms exist:
  | name         | description |
  | [TEST] Behat | Testing tag |
```

</details>

<details>
  <summary><code>@Given the following :vocabulary terms do not exist:</code></summary>

<br/>
Remove terms from a specified vocabulary
<br/><br/>

```gherkin
Given the following "fruits" terms do not exist:
  | Apple |
  | Pear  |
```

</details>

<details>
  <summary><code>@When I visit the :vocabulary term page with the name :name</code></summary>

<br/>
Visit specified vocabulary term page
<br/><br/>

```gherkin
When I visit the "fruits" term page with the name "Apple"
```

</details>

<details>
  <summary><code>@When I visit the :vocabulary term edit page with the name :name</code></summary>

<br/>
Visit specified vocabulary term edit page
<br/><br/>

```gherkin
When I visit the "fruits" term edit page with the name "Apple"
```

</details>

<details>
  <summary><code>@When I visit the :vocabulary term delete page with the name :name</code></summary>

<br/>
Visit specified vocabulary term delete page
<br/><br/>

```gherkin
When I visit the "tags" term delete page with the name "[TEST] Remove"
```

</details>

<details>
  <summary><code>@Then the vocabulary :vocabulary with the name :name should exist</code></summary>

<br/>
Assert that a vocabulary with a specific name exists
<br/><br/>

```gherkin
Then the vocabulary "topics" with the name "Topics" should exist
```

</details>

<details>
  <summary><code>@Then the vocabulary :vocabulary should not exist</code></summary>

<br/>
Assert that a vocabulary does not exist by machine name
<br/><br/>

```gherkin
Then the vocabulary "topics" should not exist
```

</details>

<details>
  <summary><code>@Then the :vocabulary term with the name :name should exist</code></summary>

<br/>
Assert that a taxonomy term exists by name
<br/><br/>

```gherkin
Then the "Fruits" term with the name "Apple" should exist
```

</details>

<details>
  <summary><code>@Then the :vocabulary term with the name :name should not exist</code></summary>

<br/>
Assert that a taxonomy term does not exist by name
<br/><br/>

```gherkin
Then the "Fruits" term with the name "Apple" should not exist
```

</details>

## Drupal\TestmodeTrait

[Source](src/Steps/Drupal/TestmodeTrait.php), [Example](tests/behat/features/drupal_testmode.feature)

>  Configure Drupal Testmode module for controlled testing scenarios.
>  <br/><br/>
>  Supports Testmode 2 and 3. The mode is written to the site's state, so
>  Testmode 3 does not invoke `hook_testmode_mode_change()`.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:TestmodeTrait`.
>  <br/><br/>
>  Special tags:
>  - `@testmode` - enable for scenario


### Drupal\TestmodeTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "StateCapabilityInterface" | `StateCapabilityInterface` |
| A backend in the scenario's list provides "CacheCapabilityInterface" | `CacheCapabilityInterface` |
| The "testmode" module from the "drupal/testmode" package is enabled | `ModuleCapabilityInterface` |

### Drupal\TestmodeTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `testmode.enabled` | boolean | `TRUE` | `@behat-steps-skip:TestmodeTrait` | If `TRUE`, switches the Testmode module's test mode on for a `@testmode` scenario and off after it finishes. If `FALSE`, the tag does nothing. |

## Drupal\TimeTrait

[Source](src/Steps/Drupal/TimeTrait.php), [Example](tests/behat/features/drupal_time.feature)

>  Control system time in tests using Drupal state overrides.
>  <br/><br/>
>  This trait requires the consuming application to use a mockable time
>  service that checks Drupal state for time overrides.
>  <br/><br/>
>  Example implementation:
>  - Time service: https://github.com/drevops/behat-steps/blob/main/tests/behat/fixtures_drupal/d11/web/modules/custom/mysite_core/src/Time/Time.php
>  - Time interface: https://github.com/drevops/behat-steps/blob/main/tests/behat/fixtures_drupal/d11/web/modules/custom/mysite_core/src/Time/TimeInterface.php
>  - Service registration: https://github.com/drevops/behat-steps/blob/main/tests/behat/fixtures_drupal/d11/web/modules/custom/mysite_core/mysite_core.services.yml
>  
>  Skip processing with tag: `@behat-steps-skip:TimeTrait`.


### Drupal\TimeTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "StateCapabilityInterface" | `StateCapabilityInterface` |

### Drupal\TimeTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `time.enabled` | boolean | `TRUE` | `@behat-steps-skip:TimeTrait` | If `TRUE`, removes the time set by `the system time is set to :value` after the scenario finishes. If `FALSE`, the site keeps that time. |

<details>
  <summary><code>@When the system time is set to :value</code></summary>

<br/>
Sets the system time for testing
<br/><br/>

```gherkin
When the system time is set to "1737849900"
```

</details>

<details>
  <summary><code>@When the system time is reset</code></summary>

<br/>
Resets the system time to real time
<br/><br/>

```gherkin
When the system time is reset
```

</details>

## Drupal\UserTrait

[Source](src/Steps/Drupal/UserTrait.php), [Example](tests/behat/features/drupal_user.feature)

>  Manage Drupal users with role and permission assignments.
>  - Create user accounts
>  - Create user roles
>  - Visit user profile pages for editing and deletion.
>  - Log in through a one-time login link.
>  - Assert user roles.
>  - Assert whether a user can view, update or delete an entity.
>  - Assert whether a role has a permission.
>  - Assert user account status (active/inactive).


### Drupal\UserTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "UserCapabilityInterface" | `UserCapabilityInterface` |

<details>
  <summary><code>@Given the following users do not exist:</code></summary>

<br/>
Remove users specified in a table
<br/><br/>

```gherkin
Given the following users do not exist:
  | name |
  | John |
  | Jane |
 Given the following users do not exist:
   | mail             |
   | john@example.com |
   | jane@example.com |
```

</details>

<details>
  <summary><code>@Given the following users with fields exist:</code></summary>

<br/>
Create users with vertical field format
<br/><br/>

```gherkin
Given the following users with fields exist:
  | name  | [TEST] user1         | [TEST] user2         |
  | mail  | user1@example.com    | user2@example.com    |
  | roles | editor               | author               |
```

</details>

<details>
  <summary><code>@Given the following users exist:</code></summary>

<br/>
Create users from a table of field values
<br/><br/>

```gherkin
Given the following users exist:
  | name         | mail              | roles  |
  | [TEST] user1 | user1@example.com | editor |
```

</details>

<details>
  <summary><code>@Given I am an anonymous user</code></summary>

<br/>
Log the current user out so the session is anonymous
<br/><br/>

```gherkin
Given I am an anonymous user
```

</details>

<details>
  <summary><code>@Given the password for the user :name is :password</code></summary>

<br/>
Set a password for a user
<br/><br/>

```gherkin
Given the password for the user "John" is "password"
```

</details>

<details>
  <summary><code>@Given the last access time for the user :name is :datetime</code></summary>

<br/>
Set last access time for a user
<br/><br/>

```gherkin
Given the last access time for the user "John" is "Friday, 22 November 2024 13:46:14"
Given the last access time for the user "John" is "1732319174"
```

</details>

<details>
  <summary><code>@Given the last login time for the user :name is :datetime</code></summary>

<br/>
Set last login time for a user
<br/><br/>

```gherkin
Given the last login time for the user "John" is "Friday, 22 November 2024 13:46:14"
Given the last login time for the user "John" is "1732319174"
```

</details>

<details>
  <summary><code>@Given the role :role has the permission(s) :permissions</code></summary>

<br/>
Create a single role with specified permissions
<br/><br/>

```gherkin
Given the role "Content Manager" has the permissions "access content, create article content, edit any article content"
```

</details>

<details>
  <summary><code>@Given the following roles exist:</code></summary>

<br/>
Create multiple roles from the specified table
<br/><br/>

```gherkin
Given the following roles exist:
  | name              | permissions                              |
  | Content Editor    | access content, create article content   |
  | Content Approver  | access content, edit any article content |
```

</details>

<details>
  <summary><code>@Given I am logged in as a user with the role(s) :roles</code></summary>

<br/>
Create a user with the roles and log in as them
<br/><br/>

```gherkin
Given I am logged in as a user with the role "editor"
Given I am logged in as a user with the roles "editor, admin"
Given I am logged in as a user with the role "anonymous"
```

</details>

<details>
  <summary><code>@Given I am logged in as a user with the role(s) :roles and I have the following fields:</code></summary>

<br/>
Create a user with the roles and fields, and log in as them
<br/><br/>

```gherkin
Given I am logged in as a user with the role "editor" and I have the following fields:
  | field_user_name    | John  |
  | field_user_surname | Smith |
```

</details>

<details>
  <summary><code>@Given I am logged in as a user with the permission(s) :permissions</code></summary>

<br/>
Create a role carrying the permissions, then log in as a user with it
<br/><br/>

```gherkin
Given I am logged in as a user with the permission "administer nodes"
Given I am logged in as a user with the permissions "administer nodes, access content"
```

</details>

<details>
  <summary><code>@Given I am logged in as the user :name</code></summary>

<br/>
Log in as an existing user created earlier in the scenario
<br/><br/>

```gherkin
Given I am logged in as the user "[TEST] user1"
```

</details>

<details>
  <summary><code>@When I log out</code></summary>

<br/>
Log the current user out
<br/><br/>

```gherkin
When I log out
```

</details>

<details>
  <summary><code>@When I visit the profile page of the user :name</code></summary>

<br/>
Visit the profile page of the specified user
<br/><br/>

```gherkin
When I visit the profile page of the user "John"
```

</details>

<details>
  <summary><code>@When I visit my own profile page</code></summary>

<br/>
Visit the profile page of the current user
<br/><br/>

```gherkin
When I visit my own profile page
```

</details>

<details>
  <summary><code>@When I visit the profile edit page of the user :name</code></summary>

<br/>
Visit the profile edit page of the specified user
<br/><br/>

```gherkin
When I visit the profile edit page of the user "John"
```

</details>

<details>
  <summary><code>@When I visit my own profile edit page</code></summary>

<br/>
Visit the profile edit page of the current user
<br/><br/>

```gherkin
When I visit my own profile edit page
```

</details>

<details>
  <summary><code>@When I visit the profile delete page of the user :name</code></summary>

<br/>
Visit the profile delete page of the specified user
<br/><br/>

```gherkin
When I visit the profile delete page of the user "John"
```

</details>

<details>
  <summary><code>@When I visit my own profile delete page</code></summary>

<br/>
Visit the profile delete page of the current user
<br/><br/>

```gherkin
When I visit my own profile delete page
```

</details>

<details>
  <summary><code>@When I visit the password reset link for the user :name</code></summary>

<br/>
Visit the password reset link for a user
<br/><br/>

```gherkin
When I visit the password reset link for the user "admin"
When I visit the password reset link for the user "test_user"
```

</details>

<details>
  <summary><code>@When I visit my own password reset link</code></summary>

<br/>
Visit the password reset link for the currently logged-in user
<br/><br/>

```gherkin
When I visit my own password reset link
```

</details>

<details>
  <summary><code>@When I log in through the one-time login link for the user :name</code></summary>

<br/>
Log in as a user through their one-time login link
<br/><br/>

```gherkin
When I log in through the one-time login link for the user "test_user"
```

</details>

<details>
  <summary><code>@Then the user :name should have the role(s) :roles assigned</code></summary>

<br/>
Assert that a user has roles assigned
<br/><br/>

```gherkin
Then the user "John" should have the roles "administrator, editor" assigned
```

</details>

<details>
  <summary><code>@Then the user :name should not have the role(s) :roles assigned</code></summary>

<br/>
Assert that a user does not have roles assigned
<br/><br/>

```gherkin
Then the user "John" should not have the roles "administrator, editor" assigned
```

</details>

<details>
  <summary><code>@Then the user with the email :address should exist</code></summary>

<br/>
Assert that a user with an email address exists
<br/><br/>

```gherkin
Then the user with the email "alice@example.com" should exist
```

</details>

<details>
  <summary><code>@Then the user with the email :address should not exist</code></summary>

<br/>
Assert that a user with an email address does not exist
<br/><br/>

```gherkin
Then the user with the email "alice@example.com" should not exist
```

</details>

<details>
  <summary><code>@Then the user :name should be blocked</code></summary>

<br/>
Assert that a user is blocked
<br/><br/>

```gherkin
Then the user "John" should be blocked
```

</details>

<details>
  <summary><code>@Then the user :name should not be blocked</code></summary>

<br/>
Assert that a user is not blocked
<br/><br/>

```gherkin
Then the user "John" should not be blocked
```

</details>

<details>
  <summary><code>@Then the user :name should have the :operation access to the :content_type content with the title :title</code></summary>

<br/>
Assert that a user has access to content with the specified title
<br/><br/>

```gherkin
Then the user "jane" should have the "update" access to the "article" content with the title "Launch"
```

</details>

<details>
  <summary><code>@Then the user :name should not have the :operation access to the :content_type content with the title :title</code></summary>

<br/>
Assert that a user has no access to content with the specified title
<br/><br/>

```gherkin
Then the user "jane" should not have the "delete" access to the "article" content with the title "Launch"
```

</details>

<details>
  <summary><code>@Then the user :name should have the :operation access to the :entity_type entity with the label :label</code></summary>

<br/>
Assert that a user has access to an entity with the specified label
<br/><br/>

```gherkin
Then the user "jane" should have the "update" access to the "media" entity with the label "Logo"
```

</details>

<details>
  <summary><code>@Then the user :name should not have the :operation access to the :entity_type entity with the label :label</code></summary>

<br/>
Assert that a user has no access to an entity with the specified label
<br/><br/>

```gherkin
Then the user "jane" should not have the "delete" access to the "taxonomy_term" entity with the label "Jazz"
```

</details>

<details>
  <summary><code>@Then the role :role should have the permission :permission</code></summary>

<br/>
Assert that a role has a permission
<br/><br/>

```gherkin
Then the role "editor" should have the permission "create article content"
```

</details>

<details>
  <summary><code>@Then the role :role should not have the permission :permission</code></summary>

<br/>
Assert that a role does not have a permission
<br/><br/>

```gherkin
Then the role "editor" should not have the permission "administer users"
```

</details>

## Drupal\WatchdogTrait

[Source](src/Steps/Drupal/WatchdogTrait.php), [Example](tests/behat/features/drupal_watchdog.feature)

>  Assert Drupal does not trigger PHP errors during scenarios using Watchdog.
>  - Check for Watchdog messages after scenario completion.
>  - Optionally check for more message types than `php`.
>  - Optionally skip error checking for specific scenarios.
>  
>  The check is on by default. An opted-in scenario whose prerequisites do not
>  hold fails at its start.
>  <br/><br/>
>  `watchdog.fail_on_errors` and `@error` determine what happens to errors
>  that were read, so they do not cover an unmet prerequisite.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:WatchdogTrait`.
>  <br/><br/>
>  Special tags:
>  - `@watchdog:{type}` - track the named message type in addition to `php`,
>  which is always tracked.
>  - `@error` - add to scenarios that are expected to trigger an error. The
>  errors are still read and cleared; the scenario is not failed.


### Drupal\WatchdogTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "LogCapabilityInterface" | `LogCapabilityInterface` |
| The core "dblog" module is enabled | `ModuleCapabilityInterface` |

### Drupal\WatchdogTrait options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `watchdog.enabled` | boolean | `TRUE` | `@behat-steps-skip:WatchdogTrait` | If `TRUE`, checks that the `dblog` module is enabled, then reads the PHP warnings and errors, and the entries of the `@watchdog:` types, that every scenario logs. If `FALSE`, nothing is checked or read. |
| `watchdog.fail_on_errors` | boolean | `TRUE` | `@error` | If `TRUE`, a logged warning or error fails the scenario. If `FALSE`, they are still read and cleared without failing it. |

## Drupal\WebformTrait

[Source](src/Steps/Drupal/WebformTrait.php), [Example](tests/behat/features/drupal_webform.feature)

>  Manage Drupal webforms.
>  - Delete webforms matching a given title for test isolation.
>  - Clone webform templates into new webforms for scenario setup.
>  - Cloned webforms are automatically removed at the end of the scenario.


### Drupal\WebformTrait prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "ConfigEntityCapabilityInterface" | `ConfigEntityCapabilityInterface` |
| The "webform" module from the "drupal/webform" package is enabled | `ModuleCapabilityInterface` |

<details>
  <summary><code>@Given the webform :title does not exist</code></summary>

<br/>
Remove all webforms with a title containing the given string
<br/><br/>

```gherkin
Given the webform "Test form" does not exist
```

</details>

<details>
  <summary><code>@Given the webform :title has been created from the template :template</code></summary>

<br/>
Clone a webform template into a new webform with the given title
<br/><br/>

```gherkin
Given the webform "My contact form" has been created from the template "Contact"
```

</details>




[//]: # (END)
