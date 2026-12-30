# Available helpers

When no step says what a scenario needs, an AI coding agent can write a step of your own on the helpers with the `create-behat-step` skill, in [skills/create-behat-step/SKILL.md](skills/create-behat-step/SKILL.md).

## Index of Web helpers

| Class | Helpers | Description |
| --- | --- | --- |
| [AccessibilityTrait](#accessibilitytrait) | 29 | Assess accessibility of rendered pages. |
| [AutocompleteTrait](#autocompletetrait) | 3 | Type in autocomplete fields and pick from their suggestions. |
| [BasicAuthTrait](#basicauthtrait) | 1 | Keep HTTP basic authentication applied across session resets. |
| [BrowserTimeTrait](#browsertimetrait) | 2 | Set the time and the timezone a page's JavaScript reads in the browser. |
| [CommandTrait](#commandtrait) | 2 | Run local shell commands and assert on their result. |
| [CookieTrait](#cookietrait) | 8 | Set, remove and assert browser cookies. |
| [CsvTrait](#csvtrait) | 9 | Assert the columns, rows and values of CSV files. |
| [DateTrait](#datetrait) | 3 | Convert relative date expressions into timestamps or formatted dates. |
| [DiagnosticsTrait](#diagnosticstrait) | 12 | Append on-failure diagnostics to the failure message of any failed step. |
| [DropzoneTrait](#dropzonetrait) | 1 | Simulate a real multi-file drag-and-drop gesture onto a Dropzone target. |
| [ElementTrait](#elementtrait) | 11 | Interact with HTML elements using CSS selectors and DOM attributes. |
| [FieldTrait](#fieldtrait) | 17 | Manipulate form fields and verify widget functionality. |
| [FileDownloadTrait](#filedownloadtrait) | 10 | Test file download functionality with content verification. |
| [IframeTrait](#iframetrait) | 1 | Switch between iframes and the root document. |
| [JavascriptTrait](#javascripttrait) | 2 | Automatically detect JavaScript errors during test execution. |
| [JsonTrait](#jsontrait) | 10 | Assert JSON responses with path, document and schema checks. |
| [MappingTrait](#mappingtrait) | 3 | Replace `{{ Key }}` tokens in step arguments and table cells. |
| [MessageTrait](#messagetrait) | 3 | Assert status, error, warning and success messages rendered on the page. |
| [MetatagTrait](#metatagtrait) | 17 | Assert `<meta>` tags and head/SEO markup in page markup. |
| [ModalTrait](#modaltrait) | 9 | Interact with and assert modals. |
| [PageHealthTrait](#pagehealthtrait) | 4 | Check a site for broken pages, redirects, crawler rules and images. |
| [PathTrait](#pathtrait) | 4 | Navigate and verify paths with URL validation. |
| [RandomTrait](#randomtrait) | 10 | Replace random-value tokens in step arguments and table cells. |
| [RegionTrait](#regiontrait) | 4 | Interact with and assert against named page regions. |
| [ResponsiveTrait](#responsivetrait) | 7 | Test responsive layouts with viewport control. |
| [RestTrait](#resttrait) | 10 | Test REST APIs with lightweight steps. |
| [StorageTrait](#storagetrait) | 6 | Set, remove and assert the browser's local and session storage items. |
| [TableTrait](#tabletrait) | 10 | Interact with HTML table elements and assert their content. |
| [WaitTrait](#waittrait) | 8 | Wait for time to pass, AJAX to finish or the page to change. |
| [XmlTrait](#xmltrait) | 9 | Assert XML responses with element and attribute checks. |
| [DialogTrait](#dialogtrait) | 6 | Answers the browser dialogs of a page and records their messages. |
| [FixtureDirectoryTrait](#fixturedirectorytrait) | 5 | Resolves fixture files in the directory Mink's `files_path` parameter names. |
| [HeadingTrait](#headingtrait) | 2 | Finds a heading by its text within the page or an element of it. |
| [JsonPathTrait](#jsonpathtrait) | 4 | Looks up values in decoded JSON with JSONPath expressions. |
| [OriginTrait](#origintrait) | 2 | Reads the origin of the open page and returns to an origin at teardown. |
| [PageChangeTrait](#pagechangetrait) | 2 | Waits for the page in the browser to change. |
| [PageFetchTrait](#pagefetchtrait) | 1 | Requests pages as the scenario's visitor and reads how they respond. |
| [PageTrait](#pagetrait) | 3 | Reads the path and the visible elements of the page in the browser. |
| [RequestHeadersTrait](#requestheaderstrait) | 1 | Holds the request headers shared by the traits that issue HTTP requests. |
| [RestResponseTrait](#restresponsetrait) | 3 | Reads the last response of the REST session. |
| [RobotsTrait](#robotstrait) | 1 | Finds the "robots.txt" rule that applies to a path, as RFC 9309 defines it. |
| [SavedValueTrait](#savedvaluetrait) | 4 | Saves values that later steps use as `{{ name }}` tokens. |
| [SitemapTrait](#sitemaptrait) | 1 | Reads the pages an XML sitemap or a sitemap index lists. |
| [TableTransposeTrait](#tabletransposetrait) | 3 | Reads a vertical Gherkin table as 1 set of values per entity. |

## Index of Drupal helpers

| Class | Helpers | Description |
| --- | --- | --- |
| [Drupal\BigPipeTrait](#drupalbigpipetrait) | 2 | Wait for Drupal BigPipe placeholders to be replaced on JavaScript scenarios. |
| [Drupal\BlockTrait](#drupalblocktrait) | 6 | Manage Drupal blocks. |
| [Drupal\CacheTrait](#drupalcachetrait) | 5 | Invalidate Drupal caches, check page caching and run cron. |
| [Drupal\ConfigTrait](#drupalconfigtrait) | 3 | Assert and set stored Drupal configuration values with automatic revert. |
| [Drupal\ContentBlockTrait](#drupalcontentblocktrait) | 4 | Manage Drupal content blocks. |
| [Drupal\ContentTrait](#drupalcontenttrait) | 9 | Manage Drupal content with workflow and moderation support. |
| [Drupal\DraggableviewsTrait](#drupaldraggableviewstrait) | 3 | Order items in the Drupal Draggable Views. |
| [Drupal\DrushTrait](#drupaldrushtrait) | 4 | Run Drush commands and assert their output. |
| [Drupal\EckTrait](#drupalecktrait) | 5 | Manage Drupal ECK entities of an existing entity type and bundle. |
| [Drupal\EmailTrait](#drupalemailtrait) | 12 | Test Drupal email functionality with content verification. |
| [Drupal\EntityTrait](#drupalentitytrait) | 3 | Create entities of a type that has no dedicated trait, and reference them. |
| [Drupal\FileTrait](#drupalfiletrait) | 6 | Manage Drupal file entities with upload and storage operations. |
| [Drupal\MediaLibraryTrait](#drupalmedialibrarytrait) | 7 | Fill in media fields through the media library dialog. |
| [Drupal\MediaTrait](#drupalmediatrait) | 5 | Manage Drupal media entities with type-specific field handling. |
| [Drupal\MenuTrait](#drupalmenutrait) | 6 | Manage Drupal menus and menu links. |
| [Drupal\ModuleTrait](#drupalmoduletrait) | 5 | Enable and disable Drupal modules with automatic state restoration. |
| [Drupal\ParagraphsTrait](#drupalparagraphstrait) | 5 | Manage Drupal paragraphs entities with structured field data. |
| [Drupal\QueueTrait](#drupalqueuetrait) | 5 | Manage and assert Drupal queue state. |
| [Drupal\RedirectTrait](#drupalredirecttrait) | 3 | Manage Drupal redirect entities provided by the contrib `redirect` module. |
| [Drupal\SearchApiTrait](#drupalsearchapitrait) | 3 | Run Drupal Search API indexing and cron hooks. |
| [Drupal\StateTrait](#drupalstatetrait) | 3 | Manage and assert Drupal State API values with automatic revert. |
| [Drupal\TaxonomyTrait](#drupaltaxonomytrait) | 6 | Manage Drupal taxonomy terms with vocabulary organization. |
| [Drupal\TestmodeTrait](#drupaltestmodetrait) | 2 | Configure Drupal Testmode module for controlled testing scenarios. |
| [Drupal\UserTrait](#drupalusertrait) | 16 | Manage Drupal users with role and permission assignments. |
| [Drupal\WatchdogTrait](#drupalwatchdogtrait) | 3 | Assert Drupal does not trigger PHP errors during scenarios using Watchdog. |
| [Drupal\WebformTrait](#drupalwebformtrait) | 4 | Manage Drupal webforms. |
| [Drupal\AuthTrait](#drupalauthtrait) | 7 | Creates users and roles, logs them in, and removes them afterward. |
| [Drupal\EntityLifecycleTrait](#drupalentitylifecycletrait) | 9 | Creates Drupal entities and removes them when the scenario ends. |
| [Drupal\FixtureFileTrait](#drupalfixturefiletrait) | 1 | Resolves a fixture file path for a field that stores a file. |
| [Drupal\QueryTrait](#drupalquerytrait) | 6 | Finds the entities a step reads, asserts on or deletes. |
| [Drupal\StaticCacheTrait](#drupalstaticcachetrait) | 1 | Clears the static caches a scenario left behind. |

## Index of Root context helpers

| Class | Helpers | Description |
| --- | --- | --- |
| [WebRawContext](#webrawcontext) | 22 | Root context carrying the plumbing every suite needs. |

---

## AccessibilityTrait

[Source](src/Steps/Web/AccessibilityTrait.php), [Steps](STEPS.md#accessibilitytrait)

> Assess accessibility of rendered pages.

<details>
  <summary><code>public function accessibilityAssertResultPasses(array $result, string $rules): void</code></summary>

<br/>
Assert that an assessment result passes the effective failure threshold
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityAssess(string $rules): array</code></summary>

<br/>
Run the engine, normalize the result, record it for the scenario
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityAssessPages(array $paths, string $rules): void</code></summary>

<br/>
Visit and assess each page, then check what was found
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityFetchJs(string $url, int $timeout): string|false</code></summary>

<br/>
Read the engine source once from the given location
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityFormatUrl(string $url): string</code></summary>

<br/>
Format a page URL for display in reports and gate messages
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetAutoTag(): string</code></summary>

<br/>
Return the base tag name that enables automatic mode (no `@` prefix)
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetBaselineFile(): ?string</code></summary>

<br/>
Return the path of the YAML file of accepted violations
<br/><br/>

</details>

<details>
  <summary><code>public static function accessibilityGetBlankUrls(): array</code></summary>

<br/>
Return URL values that represent a blank tab rather than a real page
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetCdnUrl(): string</code></summary>

<br/>
Return the URL used by the default accessibilityGetJs() implementation
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetDefaultRules(): string</code></summary>

<br/>
Return the default rule identifier passed to the engine
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetDisabledRules(): array</code></summary>

<br/>
Return the IDs of the engine rules switched off in every assessment
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetExcludedSelectors(): array</code></summary>

<br/>
Return the CSS selectors of the elements left out of every assessment
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetFailOnIncomplete(): bool</code></summary>

<br/>
Return TRUE if "incomplete" findings should fail the gate by default
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetFailureThreshold(): string</code></summary>

<br/>
Return the default failure threshold
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetFetchAttempts(): int</code></summary>

<br/>
Return how many times the engine fetch is attempted before failing
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetFetchTimeout(): int</code></summary>

<br/>
Return the per-attempt timeout, in seconds, for the engine fetch
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetImpacts(): array</code></summary>

<br/>
Return the canonical impact levels in descending severity order
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetJs(): string</code></summary>

<br/>
Return the JavaScript source to inject into the page
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetPrintCli(): bool</code></summary>

<br/>
Return TRUE to print a 1-line per-page summary to the console
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetReportDir(): string</code></summary>

<br/>
Return the absolute directory used to write per-scenario reports
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetSitemapLimit(): ?int</code></summary>

<br/>
Return the most pages the sitemap steps assess by default
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetSitemapMaxDepth(): ?int</code></summary>

<br/>
Return the deepest path depth the sitemap steps assess by default
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetSitemapPath(): string</code></summary>

<br/>
Return the sitemap the sitemap step without a path reads
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityGetSitemapPaths(string $path, ?int $max_depth = NULL, ?int $limit = NULL): array</code></summary>

<br/>
Return the paths of the pages a sitemap lists
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityNormalizeResults(array $raw): array</code></summary>

<br/>
Normalize raw engine output into the canonical shape used by the trait
<br/><br/>

</details>

<details>
  <summary><code>public static function accessibilityRenderAggregate(array $data): string</code></summary>

<br/>
Render the entire aggregate report from prepared data
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityRenderHtmlPage(string $sections): string</code></summary>

<br/>
Wrap the per-URL sections in a standalone HTML page
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityRenderHtmlSections(): string</code></summary>

<br/>
Render the per-URL section markup (1 `<section>` per visited URL)
<br/><br/>

</details>

<details>
  <summary><code>public function accessibilityRunEngine(string $rules): array</code></summary>

<br/>
Execute the engine against the current page and return raw results
<br/><br/>

</details>

## AutocompleteTrait

[Source](src/Steps/Web/AutocompleteTrait.php), [Steps](STEPS.md#autocompletetrait)

> Type in autocomplete fields and pick from their suggestions.

<details>
  <summary><code>public function autocompleteGetField(string $field): NodeElement</code></summary>

<br/>
Get an autocomplete field by its id, name, label or placeholder
<br/><br/>

</details>

<details>
  <summary><code>public function autocompleteGetSuggestion(string $suggestion, string $field): NodeElement</code></summary>

<br/>
Get a suggestion of an autocomplete field, waiting for it to appear
<br/><br/>

</details>

<details>
  <summary><code>public function autocompleteGetTimeout(): int</code></summary>

<br/>
Return the longest time to wait for a suggestion, in seconds
<br/><br/>

</details>

## BasicAuthTrait

[Source](src/Steps/Web/BasicAuthTrait.php), [Steps](STEPS.md#basicauthtrait)

> Keep HTTP basic authentication applied across session resets.

<details>
  <summary><code>public function basicAuthApply(): void</code></summary>

<br/>
Apply the resolved credentials to the session
<br/><br/>

</details>

## BrowserTimeTrait

[Source](src/Steps/Web/BrowserTimeTrait.php), [Steps](STEPS.md#browsertimetrait)

> Set the time and the timezone a page's JavaScript reads in the browser.

<details>
  <summary><code>public function browserTimeApplyTime(int $timestamp): void</code></summary>

<br/>
Applies a time to the browser clock of the pages loaded from now on
<br/><br/>

</details>

<details>
  <summary><code>public function browserTimeApplyTimezone(string $name): void</code></summary>

<br/>
Applies a timezone to the browser
<br/><br/>

</details>

## CommandTrait

[Source](src/Steps/Web/CommandTrait.php), [Steps](STEPS.md#commandtrait)

> Run local shell commands and assert on their result.

<details>
  <summary><code>public function commandExecute(string $command, array $environment = []): array</code></summary>

<br/>
Run a shell command and capture its result
<br/><br/>

</details>

<details>
  <summary><code>public function commandGetTimeout(): int</code></summary>

<br/>
The maximum time, in seconds, a command may run before it is terminated
<br/><br/>

</details>

## CookieTrait

[Source](src/Steps/Web/CookieTrait.php), [Steps](STEPS.md#cookietrait)

> Set, remove and assert browser cookies.

<details>
  <summary><code>public function cookieAssertAttributeEquals(string $name, string $attribute, string $value): void</code></summary>

<br/>
Assert that a cookie has a security attribute with a value
<br/><br/>

</details>

<details>
  <summary><code>public function cookieAssertExists(string $name, ?string $value = NULL, bool $is_partial_name = FALSE, bool $is_partial_value = FALSE): void</code></summary>

<br/>
Assert that a cookie exists
<br/><br/>

</details>

<details>
  <summary><code>public function cookieAssertNotExists(string $name, ?string $value = NULL, bool $is_partial_name = FALSE, bool $is_partial_value = FALSE): void</code></summary>

<br/>
Assert that a cookie does not exist
<br/><br/>

</details>

<details>
  <summary><code>public function cookieDelete(string $name): void</code></summary>

<br/>
Delete every cookie with a name that the open page can see
<br/><br/>

</details>

<details>
  <summary><code>public function cookieFindByName(string $name, bool $is_partial = FALSE): ?array</code></summary>

<br/>
Find a cookie by exact or partial name
<br/><br/>

</details>

<details>
  <summary><code>public function cookieGetAll(): array</code></summary>

<br/>
Get all cookies
<br/><br/>

</details>

<details>
  <summary><code>public function cookieHasFlag(string $name, string $flag): bool</code></summary>

<br/>
Check whether a cookie has a security flag
<br/><br/>

</details>

<details>
  <summary><code>public function cookieSet(string $name, string $value): void</code></summary>

<br/>
Set a cookie for the site of the open page, on every path
<br/><br/>

</details>

## CsvTrait

[Source](src/Steps/Web/CsvTrait.php), [Steps](STEPS.md#csvtrait)

> Assert the columns, rows and values of CSV files.

<details>
  <summary><code>public function csvAssertRowExistsWithValues(string $path, array $values): void</code></summary>

<br/>
Assert that a CSV file contains a row holding the given values
<br/><br/>

</details>

<details>
  <summary><code>public function csvAssertRowNotExistsWithValues(string $path, array $values): void</code></summary>

<br/>
Assert that a CSV file contains no row holding the given values
<br/><br/>

</details>

<details>
  <summary><code>public function csvAssertRowsEqual(string $path, array $expected): void</code></summary>

<br/>
Assert that the data rows of a CSV file equal the expected rows, in order
<br/><br/>

</details>

<details>
  <summary><code>public function csvFindRow(string $path, array $values): ?array</code></summary>

<br/>
Find the first data row of a CSV file holding the given values
<br/><br/>

</details>

<details>
  <summary><code>public function csvGetHeader(string $path): array</code></summary>

<br/>
Get the columns a CSV file names in its header row
<br/><br/>

</details>

<details>
  <summary><code>public function csvGetRows(string $path): array</code></summary>

<br/>
Get the data rows of a CSV file, keyed by column name
<br/><br/>

</details>

<details>
  <summary><code>public function csvHasValue(string $path, string $value): bool</code></summary>

<br/>
Whether a value appears in any field of a CSV file
<br/><br/>

</details>

<details>
  <summary><code>public function csvParse(string $content, string $separator = ',', string $enclosure = '"'): array</code></summary>

<br/>
Parse CSV content into records
<br/><br/>

</details>

<details>
  <summary><code>public function csvReadFile(string $path): string</code></summary>

<br/>
Read the content of a CSV file
<br/><br/>

</details>

## DateTrait

[Source](src/Steps/Web/DateTrait.php), [Steps](STEPS.md#datetrait)

> Convert relative date expressions into timestamps or formatted dates.

<details>
  <summary><code>public static function dateGetNow(): int</code></summary>

<br/>
Get the current timestamp
<br/><br/>

</details>

<details>
  <summary><code>public static function dateRelativeProcessValue(string $value, ?int $now = NULL): string</code></summary>

<br/>
Process date values to convert relative timestamps to actual values
<br/><br/>

```
Given the following "article" content:
  | title        | created           |
  | test article | [relative:-1 day] |
```

</details>

<details>
  <summary><code>public static function dateRelativeStringHasToken(string $string): bool</code></summary>

<br/>
Check whether a string holds a relative date token
<br/><br/>

</details>

## DiagnosticsTrait

[Source](src/Steps/Web/DiagnosticsTrait.php), [Steps](STEPS.md#diagnosticstrait)

> Append on-failure diagnostics to the failure message of any failed step.

<details>
  <summary><code>public function diagnosticsFindBrowserDriverName(): ?string</code></summary>

<br/>
Return the browser driver's class, or NULL when it is unavailable
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsFindRerunCommand(): ?string</code></summary>

<br/>
Return the command that re-runs just the failing scenario
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsFindStatusCode(): ?int</code></summary>

<br/>
Return the last response status code, or NULL when it is unavailable
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsFindUrl(): ?string</code></summary>

<br/>
Return the current page URL, or NULL when it cannot be determined
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsGetHeader(): string</code></summary>

<br/>
Return the header line that precedes the diagnostics block
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsGetJsErrors(): array</code></summary>

<br/>
Return collected JavaScript console error messages
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsGetRerunBinary(): string</code></summary>

<br/>
Return the binary used in the re-run command. Override to customize
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsGetShowBrowserDriver(): bool</code></summary>

<br/>
Return TRUE to include the browser driver class. Override to suppress
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsGetShowJsErrors(): bool</code></summary>

<br/>
Return TRUE to include JavaScript console errors. Override to suppress
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsGetShowRerun(): bool</code></summary>

<br/>
Return TRUE to include the re-run command. Override to suppress
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsGetShowStatusCode(): bool</code></summary>

<br/>
Return TRUE to include the HTTP status code. Override to suppress
<br/><br/>

</details>

<details>
  <summary><code>public function diagnosticsGetShowUrl(): bool</code></summary>

<br/>
Return TRUE to include the current URL. Override to suppress
<br/><br/>

</details>

## DropzoneTrait

[Source](src/Steps/Web/DropzoneTrait.php), [Steps](STEPS.md#dropzonetrait)

> Simulate a real multi-file drag-and-drop gesture onto a Dropzone target.

<details>
  <summary><code>public function dropzoneDrop(string $selector, array $paths): void</code></summary>

<br/>
Drop files on a target element in a single native drop event
<br/><br/>

</details>

## ElementTrait

[Source](src/Steps/Web/ElementTrait.php), [Steps](STEPS.md#elementtrait)

> Interact with HTML elements using CSS selectors and DOM attributes.

<details>
  <summary><code>public function elementAssertTextsMatchOrder(array $texts): void</code></summary>

<br/>
Assert that texts appear on the page in the order of the list
<br/><br/>

</details>

<details>
  <summary><code>public function elementExecuteJs(string $selector, string $script)</code></summary>

<br/>
Execute JS on an element provided by the selector
<br/><br/>

</details>

<details>
  <summary><code>public function elementFindByText(string $selector, string $text, bool $is_exact): ?NodeElement</code></summary>

<br/>
Find the first element matching a CSS selector by its text
<br/><br/>

</details>

<details>
  <summary><code>public function elementFindVisible(string $selector): ?NodeElement</code></summary>

<br/>
Find the first visible element matching a CSS selector
<br/><br/>

</details>

<details>
  <summary><code>public function elementGet(string $selector): NodeElement</code></summary>

<br/>
Get the first element matching a CSS selector
<br/><br/>

</details>

<details>
  <summary><code>public function elementGetByText(string $selector, string $text, bool $is_exact): NodeElement</code></summary>

<br/>
Get the first element matching a CSS selector by its text
<br/><br/>

</details>

<details>
  <summary><code>public function elementGetNth(array $elements, int $index, string $subject): NodeElement</code></summary>

<br/>
Return the element at a 1-based index or throw a clear error
<br/><br/>

</details>

<details>
  <summary><code>public function elementGetPosition(string $selector): int</code></summary>

<br/>
Get where an element's markup starts within the markup of the page
<br/><br/>

</details>

<details>
  <summary><code>public function elementGetScrollIntoViewCenter(): bool</code></summary>

<br/>
Whether to scroll elements to the center of the viewport
<br/><br/>

```
class FeatureContext extends WebContext {
  public function elementGetScrollIntoViewCenter(): bool {
    return FALSE;
  }
}
```

</details>

<details>
  <summary><code>public function elementGetVisible(string $selector): NodeElement</code></summary>

<br/>
Get the first visible element matching a CSS selector
<br/><br/>

</details>

<details>
  <summary><code>public function elementIsVisuallyVisible(string $selector, int $offset)</code></summary>

<br/>
Check whether an element is displayed within the viewport
<br/><br/>

</details>

## FieldTrait

[Source](src/Steps/Web/FieldTrait.php), [Steps](STEPS.md#fieldtrait)

> Manipulate form fields and verify widget functionality.

<details>
  <summary><code>public function fieldDisableFormValidation(?string $selector = NULL): void</code></summary>

<br/>
Disable browser validation for forms
<br/><br/>

</details>

<details>
  <summary><code>public function fieldFillMultiValueItems(string $field, array $values): void</code></summary>

<br/>
Fill in the items of a multi-value field widget with a list of values
<br/><br/>

</details>

<details>
  <summary><code>public function fieldFind(string $field): ?NodeElement</code></summary>

<br/>
Find a field by its id, name, label or value
<br/><br/>

</details>

<details>
  <summary><code>public function fieldFindSelectOption(string $selector, string $option): ?NodeElement</code></summary>

<br/>
Find an option of a select by its value or text
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGet(string $field): NodeElement</code></summary>

<br/>
Get a field by its id, name, label or value
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGetAddMoreButtonSelectors(): array</code></summary>

<br/>
CSS selectors for the "Add another item" button
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGetRadioButton(string $selector): NodeElement</code></summary>

<br/>
Get a radio button by its id, name, label or value
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGetRequiredMarkerSelectors(): array</code></summary>

<br/>
CSS selectors that indicate a required-field marker
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGetSelect(string $selector): NodeElement</code></summary>

<br/>
Get a select by its id, name or label
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGetSelectOption(string $selector, string $option): NodeElement</code></summary>

<br/>
Get an option of a select by its value or text
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGetValue(string $field): string</code></summary>

<br/>
Get the value of a field that holds a single value
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGetWysiwyg(string $field): NodeElement</code></summary>

<br/>
Get a WYSIWYG field by its id, name, label, value or placeholder
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGetWysiwygTimeout(): int</code></summary>

<br/>
Return the longest time to wait for a WYSIWYG editor to load, in seconds
<br/><br/>

</details>

<details>
  <summary><code>public function fieldGetWysiwygValue(NodeElement $element): string</code></summary>

<br/>
Get the value of a field that carries a WYSIWYG editor
<br/><br/>

</details>

<details>
  <summary><code>public function fieldIsMarkedRequired(NodeElement $field_element): bool</code></summary>

<br/>
Check if a given field element is marked as required
<br/><br/>

</details>

<details>
  <summary><code>public function fieldSetWysiwygValue(NodeElement $element, string $value): void</code></summary>

<br/>
Set the value of a field that carries a WYSIWYG editor
<br/><br/>

</details>

<details>
  <summary><code>public function fieldUnselectValue(NodeElement $select_field, string $value): void</code></summary>

<br/>
Remove a value from the selection of a select
<br/><br/>

</details>

## FileDownloadTrait

[Source](src/Steps/Web/FileDownloadTrait.php), [Steps](STEPS.md#filedownloadtrait)

> Test file download functionality with content verification.

<details>
  <summary><code>public function fileDownloadAssertZipContainsFiles(array $names, bool $is_partial): void</code></summary>

<br/>
Assert that the downloaded ZIP archive holds every named file
<br/><br/>

</details>

<details>
  <summary><code>public function fileDownloadAssertZipNotContainsFiles(array $names, bool $is_partial): void</code></summary>

<br/>
Assert that the downloaded ZIP archive holds none of the named files
<br/><br/>

</details>

<details>
  <summary><code>public function fileDownloadFindLine(string $search): ?string</code></summary>

<br/>
Find the first line of the downloaded file that contains a string
<br/><br/>

</details>

<details>
  <summary><code>public function fileDownloadGetMaxDuration(): int</code></summary>

<br/>
Get the longest time, in seconds, a file download may take in total
<br/><br/>

</details>

<details>
  <summary><code>public function fileDownloadGetMaxSize(): int</code></summary>

<br/>
Get the size, in megabytes, of the largest file a download may fetch
<br/><br/>

</details>

<details>
  <summary><code>public function fileDownloadGetTempDir(): string</code></summary>

<br/>
Get temp download dir
<br/><br/>

</details>

<details>
  <summary><code>public function fileDownloadGetTimeout(): int</code></summary>

<br/>
Get the time, in seconds, a file download may wait for data
<br/><br/>

</details>

<details>
  <summary><code>public function fileDownloadLoad(string $url): void</code></summary>

<br/>
Download a file and keep it as the scenario's download
<br/><br/>

</details>

<details>
  <summary><code>public function fileDownloadOpenZip(): ZipArchive</code></summary>

<br/>
Open downloaded ZIP archive and validate contents
<br/><br/>

</details>

<details>
  <summary><code>public function fileDownloadProcess(string $url, array $options = []): array</code></summary>

<br/>
Download file
<br/><br/>

</details>

## IframeTrait

[Source](src/Steps/Web/IframeTrait.php), [Steps](STEPS.md#iframetrait)

> Switch between iframes and the root document.

<details>
  <summary><code>public function iframeGetName(string $selector): string</code></summary>

<br/>
Get the name of an iframe, assigning one when it has none
<br/><br/>

</details>

## JavascriptTrait

[Source](src/Steps/Web/JavascriptTrait.php), [Steps](STEPS.md#javascripttrait)

> Automatically detect JavaScript errors during test execution.

<details>
  <summary><code>public function javascriptAssertErrorsNotExist(): void</code></summary>

<br/>
Assert that no JavaScript errors were collected
<br/><br/>

</details>

<details>
  <summary><code>public function javascriptGetFailOnErrors(): bool</code></summary>

<br/>
Return TRUE if a scenario that collected a console error should fail
<br/><br/>

</details>

## JsonTrait

[Source](src/Steps/Web/JsonTrait.php), [Steps](STEPS.md#jsontrait)

> Assert JSON responses with path, document and schema checks.

<details>
  <summary><code>public function jsonAssertResponseMatchesSchema(string $schema_json): void</code></summary>

<br/>
Assert that the response validates against a JSON schema
<br/><br/>

</details>

<details>
  <summary><code>public function jsonDecode(string $content): array</code></summary>

<br/>
Decode a JSON string into an array
<br/><br/>

</details>

<details>
  <summary><code>public function jsonDecodeExpected(string $content): mixed</code></summary>

<br/>
Decode the JSON a response is compared with
<br/><br/>

</details>

<details>
  <summary><code>public function jsonDecodeLoose(string $content): mixed</code></summary>

<br/>
Decode JSON content as loosely-typed data
<br/><br/>

</details>

<details>
  <summary><code>public function jsonGetContent(): string</code></summary>

<br/>
Get the response content, or the content a fixture step set in its place
<br/><br/>

</details>

<details>
  <summary><code>public function jsonGetDifferences(mixed $expected, mixed $actual, bool $is_subset = FALSE, string $path = '$'): array</code></summary>

<br/>
Get the differences between an expected and an actual JSON value
<br/><br/>

</details>

<details>
  <summary><code>public function jsonGetScalar(string $path): mixed</code></summary>

<br/>
Get the scalar value a JSONPath expression matches
<br/><br/>

</details>

<details>
  <summary><code>public function jsonGetTypedValue(string $path): mixed</code></summary>

<br/>
Get the value a JSONPath expression matches, with JSON objects as objects
<br/><br/>

</details>

<details>
  <summary><code>public function jsonGetValue(string $path): mixed</code></summary>

<br/>
Get the value a JSONPath expression matches
<br/><br/>

</details>

<details>
  <summary><code>public function jsonQuery(string $path): array</code></summary>

<br/>
Run a JSONPath expression against the decoded response
<br/><br/>

</details>

## MappingTrait

[Source](src/Steps/Web/MappingTrait.php), [Steps](STEPS.md#mappingtrait)

> Replace `{{ Key }}` tokens in step arguments and table cells.

<details>
  <summary><code>public function mappingGetGroups(): array</code></summary>

<br/>
Return the configured mapping groups
<br/><br/>

</details>

<details>
  <summary><code>public function mappingGetValue(string $name): string</code></summary>

<br/>
Returns a mapped value by its key
<br/><br/>

</details>

<details>
  <summary><code>public function mappingSubstitute(string $value): string</code></summary>

<br/>
Substitutes every mapping token found in a single string
<br/><br/>

</details>

## MessageTrait

[Source](src/Steps/Web/MessageTrait.php), [Steps](STEPS.md#messagetrait)

> Assert status, error, warning and success messages rendered on the page.

<details>
  <summary><code>public function messageAssertExistsOfType(string $message, string $type): void</code></summary>

<br/>
Assert that a message of the given type contains the expected text
<br/><br/>

</details>

<details>
  <summary><code>public function messageAssertNotExistsOfType(string $message, string $type): void</code></summary>

<br/>
Assert that no message of the given type contains the expected text
<br/><br/>

</details>

<details>
  <summary><code>public function messageGetSelector(string $type): string</code></summary>

<br/>
Return the configured CSS selector for a message type
<br/><br/>

</details>

## MetatagTrait

[Source](src/Steps/Web/MetatagTrait.php), [Steps](STEPS.md#metatagtrait)

> Assert `<meta>` tags and head/SEO markup in page markup.

<details>
  <summary><code>public function metatagAssertHreflangAlternatesReciprocal(array $alternates): void</code></summary>

<br/>
Assert that every hreflang alternate page links back to the current URL
<br/><br/>

</details>

<details>
  <summary><code>public function metatagAssertHreflangAlternatesValid(array $alternates): void</code></summary>

<br/>
Assert that hreflang alternates are valid
<br/><br/>

</details>

<details>
  <summary><code>public function metatagAssertJsonLdItemHasProperties(string $schema_type, array $properties): void</code></summary>

<br/>
Assert that a schema.org JSON-LD item of a type has the given properties
<br/><br/>

</details>

<details>
  <summary><code>public function metatagAssertMetaSetExists(array $names, string $label): void</code></summary>

<br/>
Assert that a set of meta tags is present and non-empty
<br/><br/>

</details>

<details>
  <summary><code>public function metatagFindCanonicalHref(): ?string</code></summary>

<br/>
Find the canonical URL href
<br/><br/>

</details>

<details>
  <summary><code>public function metatagFindMeta(string $meta_name): ?NodeElement</code></summary>

<br/>
Find a meta tag by its "name" or "property" attribute
<br/><br/>

</details>

<details>
  <summary><code>public function metatagFindMetaContent(string $meta_name): ?string</code></summary>

<br/>
Find the content of a meta tag by its "name" or "property" attribute
<br/><br/>

</details>

<details>
  <summary><code>public function metatagFindMetaWithAttributes(array $attributes): ?NodeElement</code></summary>

<br/>
Find the first meta tag carrying every given attribute value
<br/><br/>

</details>

<details>
  <summary><code>public function metatagGetHreflangAlternates(): array</code></summary>

<br/>
Get the hreflang alternates present on the current page
<br/><br/>

</details>

<details>
  <summary><code>public function metatagGetJsonLdItems(?string $schema_type = NULL): array</code></summary>

<br/>
Get the schema.org JSON-LD items on the page
<br/><br/>

</details>

<details>
  <summary><code>public function metatagGetRequiredOpenGraphTags(): array</code></summary>

<br/>
The Open Graph meta tags required by "the Open Graph tags should be valid"
<br/><br/>

</details>

<details>
  <summary><code>public function metatagGetRequiredTwitterCardTags(): array</code></summary>

<br/>
The Twitter Card tags required by "the Twitter Card tags should be valid"
<br/><br/>

</details>

<details>
  <summary><code>public function metatagGetRobotsDirectives(): array</code></summary>

<br/>
Get the robots meta tag directives as lower-cased tokens
<br/><br/>

</details>

<details>
  <summary><code>public function metatagGetTitle(): string</code></summary>

<br/>
Get the title of the page
<br/><br/>

</details>

<details>
  <summary><code>public function metatagIsIndexable(): bool</code></summary>

<br/>
Determine whether the current page is indexable
<br/><br/>

</details>

<details>
  <summary><code>public function metatagIsValidHreflang(string $value): bool</code></summary>

<br/>
Determine whether a hreflang value is a well-formed language code
<br/><br/>

</details>

<details>
  <summary><code>public function metatagResponseHasNoindexHeader(): bool</code></summary>

<br/>
Determine whether the X-Robots-Tag response header carries "noindex"
<br/><br/>

</details>

## ModalTrait

[Source](src/Steps/Web/ModalTrait.php), [Steps](STEPS.md#modaltrait)

> Interact with and assert modals.

<details>
  <summary><code>public function modalFind(): ?NodeElement</code></summary>

<br/>
Find the first visible modal, or fall back to the first DOM match
<br/><br/>

</details>

<details>
  <summary><code>public function modalGetCloseSelectors(): array</code></summary>

<br/>
Get the CSS selectors for the modal close button
<br/><br/>

</details>

<details>
  <summary><code>public function modalGetContent(): NodeElement</code></summary>

<br/>
Get the content element of the visible modal
<br/><br/>

</details>

<details>
  <summary><code>public function modalGetContentSelectors(): array</code></summary>

<br/>
Get the CSS selectors for the modal content
<br/><br/>

</details>

<details>
  <summary><code>public function modalGetElement(string $selector): NodeElement</code></summary>

<br/>
Get a visible element in the visible modal
<br/><br/>

</details>

<details>
  <summary><code>public function modalGetSelectors(): array</code></summary>

<br/>
Get the CSS selectors for the modal container
<br/><br/>

</details>

<details>
  <summary><code>public function modalGetVisible(): NodeElement</code></summary>

<br/>
Return the first visible modal
<br/><br/>

</details>

<details>
  <summary><code>public function modalGetWaitTimeout(): int</code></summary>

<br/>
Get the timeout in seconds for waiting for the modal to appear
<br/><br/>

</details>

<details>
  <summary><code>public function modalWaitForAppearWithin(int $seconds): void</code></summary>

<br/>
Wait for the modal to appear within a number of seconds
<br/><br/>

</details>

## PageHealthTrait

[Source](src/Steps/Web/PageHealthTrait.php), [Steps](STEPS.md#pagehealthtrait)

> Check a site for broken pages, redirects, crawler rules and images.

<details>
  <summary><code>public function pageHealthAssertStatusCodeEquals(array $paths, int $code): void</code></summary>

<br/>
Assert that every path responds with a status code
<br/><br/>

</details>

<details>
  <summary><code>public function pageHealthGetCrawlerAccess(string $path, string $name): array</code></summary>

<br/>
Get whether `robots.txt` allows a path for a crawler, and why
<br/><br/>

</details>

<details>
  <summary><code>public function pageHealthGetImageTimeout(): int</code></summary>

<br/>
Return the longest time to wait for the images on the page, in seconds
<br/><br/>

</details>

<details>
  <summary><code>public function pageHealthGetUnloadedImages(int $seconds): array</code></summary>

<br/>
Get a line for each image on the page that is not loaded
<br/><br/>

</details>

## PathTrait

[Source](src/Steps/Web/PathTrait.php), [Steps](STEPS.md#pathtrait)

> Navigate and verify paths with URL validation.

<details>
  <summary><code>public function pathGetCurrent(): string</code></summary>

<br/>
Get the path of the current URL
<br/><br/>

</details>

<details>
  <summary><code>public function pathGetCurrentUrlQuery(): array</code></summary>

<br/>
Get the query parameters of the current URL
<br/><br/>

</details>

<details>
  <summary><code>public function pathGetUrlParameter(string $name): array|string</code></summary>

<br/>
Get a query parameter of the current URL
<br/><br/>

</details>

<details>
  <summary><code>public function pathIsCurrent(string $path): bool</code></summary>

<br/>
Check whether the current URL is at a path
<br/><br/>

</details>

## RandomTrait

[Source](src/Steps/Web/RandomTrait.php), [Steps](STEPS.md#randomtrait)

> Replace random-value tokens in step arguments and table cells.

<details>
  <summary><code>public function randomGenerate(string $type, array $args): string|int</code></summary>

<br/>
Dispatches to the type-specific generator
<br/><br/>

</details>

<details>
  <summary><code>public function randomGenerateEmail(): string</code></summary>

<br/>
Generates a syntactically valid email at the reserved '.test' TLD
<br/><br/>

</details>

<details>
  <summary><code>public function randomGenerateInt(int $min, int $max): int</code></summary>

<br/>
Generates an integer in '[min, max]' inclusive
<br/><br/>

</details>

<details>
  <summary><code>public function randomGenerateMachineName(int $length): string</code></summary>

<br/>
Generates a lowercase alphanumeric machine name starting with a letter
<br/><br/>

</details>

<details>
  <summary><code>public function randomGenerateName(int $length): string</code></summary>

<br/>
Generates a letters-and-digits name with original case preserved
<br/><br/>

</details>

<details>
  <summary><code>public function randomGenerateString(int $length): string</code></summary>

<br/>
Generates a lowercase string, the default token type
<br/><br/>

</details>

<details>
  <summary><code>public function randomGenerateUuid(): string</code></summary>

<br/>
Generates a UUID v4 string
<br/><br/>

</details>

<details>
  <summary><code>public function randomResolveLiteral(string $literal): string|int</code></summary>

<br/>
Resolves a token literal to its generated value
<br/><br/>

</details>

<details>
  <summary><code>public function randomSubstitute(string $message): string</code></summary>

<br/>
Substitutes every token match in '$message' via 'randomResolveLiteral()'
<br/><br/>

</details>

<details>
  <summary><code>public function randomSubstituteTable(TableNode $table): TableNode</code></summary>

<br/>
Applies 'randomSubstitute()' across every cell in '$table'
<br/><br/>

</details>

## RegionTrait

[Source](src/Steps/Web/RegionTrait.php), [Steps](STEPS.md#regiontrait)

> Interact with and assert against named page regions.

<details>
  <summary><code>public function regionFindElementByText(string $region, string $selector, string $text): ?NodeElement</code></summary>

<br/>
Find an element in a region whose text matches exactly
<br/><br/>

</details>

<details>
  <summary><code>public function regionFindElementWithAttribute(string $region, string $selector, string $attribute, string $value): ?NodeElement</code></summary>

<br/>
Find an element in a region whose attribute holds a value
<br/><br/>

</details>

<details>
  <summary><code>public function regionGet(string $region): NodeElement</code></summary>

<br/>
Return a named region on the current page
<br/><br/>

</details>

<details>
  <summary><code>public function regionGetElementByText(string $region, string $selector, string $text): NodeElement</code></summary>

<br/>
Return an element in a region whose text matches exactly
<br/><br/>

</details>

## ResponsiveTrait

[Source](src/Steps/Web/ResponsiveTrait.php), [Steps](STEPS.md#responsivetrait)

> Test responsive layouts with viewport control.

<details>
  <summary><code>public function responsiveGetAllBreakpoints(): array</code></summary>

<br/>
Get all available breakpoints
<br/><br/>

</details>

<details>
  <summary><code>public function responsiveGetBreakpoint(string $breakpoint): string</code></summary>

<br/>
Get breakpoint dimensions by name
<br/><br/>

</details>

<details>
  <summary><code>public function responsiveGetCurrentDimensions(): array</code></summary>

<br/>
Get current viewport dimensions
<br/><br/>

</details>

<details>
  <summary><code>public function responsiveResize(int $width, int $height): void</code></summary>

<br/>
Resize the browser window
<br/><br/>

</details>

<details>
  <summary><code>public function responsiveResizeToBreakpoint(string $breakpoint): void</code></summary>

<br/>
Resize viewport to a named breakpoint
<br/><br/>

</details>

<details>
  <summary><code>public function responsiveSetBreakpoint(string $name, string $dimensions): void</code></summary>

<br/>
Set a custom breakpoint
<br/><br/>

</details>

<details>
  <summary><code>public function responsiveSetBreakpoints(array $breakpoints): void</code></summary>

<br/>
Set custom breakpoints
<br/><br/>

</details>

## RestTrait

[Source](src/Steps/Web/RestTrait.php), [Steps](STEPS.md#resttrait)

> Test REST APIs with lightweight steps.

<details>
  <summary><code>public function restBuildUrl(string $url, array $parameters): string</code></summary>

<br/>
Build a URL with query parameters added to it
<br/><br/>

</details>

<details>
  <summary><code>public function restGetBrowser(): AbstractBrowser</code></summary>

<br/>
Get the BrowserKit browser the REST session drives
<br/><br/>

</details>

<details>
  <summary><code>public function restGetResponseJsonValue(string $path): mixed</code></summary>

<br/>
Get the scalar at a JSON path in the last REST response
<br/><br/>

</details>

<details>
  <summary><code>public function restGetResponseTime(): float</code></summary>

<br/>
Get the time the last REST response took to arrive
<br/><br/>

</details>

<details>
  <summary><code>public function restGetTrustedHosts(): array</code></summary>

<br/>
Get the hosts that a REST request can take its headers and body to
<br/><br/>

</details>

<details>
  <summary><code>public function restParseFields(TableNode $table): array</code></summary>

<br/>
Parse a table of names and values into fields
<br/><br/>

</details>

<details>
  <summary><code>public function restResolveUrl(string $url): string</code></summary>

<br/>
Resolve a relative URL against the Mink base URL
<br/><br/>

</details>

<details>
  <summary><code>public function restSend(string $method, string $url, ?string $body = NULL): void</code></summary>

<br/>
Send a REST request through the REST session
<br/><br/>

</details>

<details>
  <summary><code>public function restSendFormFields(string $method, string $url, array $fields): void</code></summary>

<br/>
Send a REST request with URL-encoded form fields
<br/><br/>

</details>

<details>
  <summary><code>public function restSendMultipartFields(string $method, string $url, array $fields): void</code></summary>

<br/>
Send a REST request with multipart fields
<br/><br/>

</details>

## StorageTrait

[Source](src/Steps/Web/StorageTrait.php), [Steps](STEPS.md#storagetrait)

> Set, remove and assert the browser's local and session storage items.

<details>
  <summary><code>public function storageAssertExists(string $area, string $name): void</code></summary>

<br/>
Assert that a storage item exists
<br/><br/>

</details>

<details>
  <summary><code>public function storageAssertNotExists(string $area, string $name): void</code></summary>

<br/>
Assert that a storage item does not exist
<br/><br/>

</details>

<details>
  <summary><code>public function storageAssertValueEquals(string $area, string $name, string $value): void</code></summary>

<br/>
Assert that a storage item has a value
<br/><br/>

</details>

<details>
  <summary><code>public function storageDelete(string $area, string $name): void</code></summary>

<br/>
Delete a storage item from the site of the open page
<br/><br/>

</details>

<details>
  <summary><code>public function storageFindValue(string $area, string $name): ?string</code></summary>

<br/>
Find the value of a storage item
<br/><br/>

</details>

<details>
  <summary><code>public function storageSet(string $area, string $name, string $value): void</code></summary>

<br/>
Set a storage item for the site of the open page
<br/><br/>

</details>

## TableTrait

[Source](src/Steps/Web/TableTrait.php), [Steps](STEPS.md#tabletrait)

> Interact with HTML table elements and assert their content.

<details>
  <summary><code>public function tableFindRowByText(string $row_text): ?NodeElement</code></summary>

<br/>
Find a table row containing the given text
<br/><br/>

</details>

<details>
  <summary><code>public function tableFindRowByValues(NodeElement $table, array $values, string $selector): ?NodeElement</code></summary>

<br/>
Find the first body row whose cells hold the given values
<br/><br/>

</details>

<details>
  <summary><code>public function tableGet(string $selector): NodeElement</code></summary>

<br/>
Return the table element matching a CSS selector
<br/><br/>

</details>

<details>
  <summary><code>public function tableGetBodyRowSelector(): string</code></summary>

<br/>
Get the CSS selector for table body rows
<br/><br/>

</details>

<details>
  <summary><code>public function tableGetColumnIndex(NodeElement $table, string $column, string $selector): int</code></summary>

<br/>
Get the index of a column by its header text
<br/><br/>

</details>

<details>
  <summary><code>public function tableGetColumnValues(NodeElement $table, int $column_index): array</code></summary>

<br/>
Get the texts of a column's cells in the body rows of a table
<br/><br/>

</details>

<details>
  <summary><code>public function tableGetHeaderSelector(): string</code></summary>

<br/>
Get the CSS selector for table header cells
<br/><br/>

</details>

<details>
  <summary><code>public function tableGetHeaders(NodeElement $table): array</code></summary>

<br/>
Get the header texts from a table element
<br/><br/>

</details>

<details>
  <summary><code>public function tableGetRowByText(string $row_text): NodeElement</code></summary>

<br/>
Return the first row on the page containing the text
<br/><br/>

</details>

<details>
  <summary><code>public function tableGetRows(NodeElement $table): array</code></summary>

<br/>
Get the body rows from a table element
<br/><br/>

</details>

## WaitTrait

[Source](src/Steps/Web/WaitTrait.php), [Steps](STEPS.md#waittrait)

> Wait for time to pass, AJAX to finish or the page to change.

<details>
  <summary><code>public function waitForAjaxWithin(int $seconds): void</code></summary>

<br/>
Wait for the AJAX calls to finish within a number of seconds
<br/><br/>

</details>

<details>
  <summary><code>public function waitForElementToAppearWithin(string $selector, int $seconds): void</code></summary>

<br/>
Wait for an element to be visible within a number of seconds
<br/><br/>

</details>

<details>
  <summary><code>public function waitForElementToDisappearWithin(string $selector, int $seconds): void</code></summary>

<br/>
Wait for no matching element to be visible within a number of seconds
<br/><br/>

</details>

<details>
  <summary><code>public function waitForPathToBeWithin(string $path, int $seconds): void</code></summary>

<br/>
Wait for the page to be at a path within a number of seconds
<br/><br/>

</details>

<details>
  <summary><code>public function waitForTextToAppearWithin(string $text, int $seconds): void</code></summary>

<br/>
Wait for the page to show a text within a number of seconds
<br/><br/>

</details>

<details>
  <summary><code>public function waitGetAjaxTimeout(): int</code></summary>

<br/>
Return the configured AJAX timeout, in seconds
<br/><br/>

</details>

<details>
  <summary><code>public function waitGetTimeout(): int</code></summary>

<br/>
Return the configured timeout for an element, a text or a path, in seconds
<br/><br/>

</details>

<details>
  <summary><code>public function waitUntil(callable $condition, int $seconds, string $failure): void</code></summary>

<br/>
Wait until a condition holds, for up to a number of seconds
<br/><br/>

```
$this->waitUntil(fn(): bool => $this->cartCountItems() === 3, 10, 'The cart did not reach 3 items');
```

</details>

## XmlTrait

[Source](src/Steps/Web/XmlTrait.php), [Steps](STEPS.md#xmltrait)

> Assert XML responses with element and attribute checks.

<details>
  <summary><code>public function xmlAssertResponseMatchesDtd(string $dtd): void</code></summary>

<br/>
Assert that the response validates against a DTD
<br/><br/>

</details>

<details>
  <summary><code>public function xmlAssertResponseMatchesRelaxNg(string $schema, bool $is_isolated = FALSE): void</code></summary>

<br/>
Assert that the response validates against a RelaxNG schema
<br/><br/>

</details>

<details>
  <summary><code>public function xmlAssertResponseMatchesXsd(string $schema, bool $is_isolated = FALSE): void</code></summary>

<br/>
Assert that the response validates against an XSD schema
<br/><br/>

</details>

<details>
  <summary><code>public function xmlFindMissingChildElement(array $elements, array $names, ?string $namespace = NULL): ?string</code></summary>

<br/>
Find the first required child element that 1 of the elements lacks
<br/><br/>

</details>

<details>
  <summary><code>public function xmlGetAtomFeed(): DOMElement</code></summary>

<br/>
Get the feed element of an Atom response
<br/><br/>

</details>

<details>
  <summary><code>public function xmlGetContent(): string</code></summary>

<br/>
Get the response content, or the content a fixture step set in its place
<br/><br/>

</details>

<details>
  <summary><code>public function xmlGetFirstNode(string $element): DOMNode</code></summary>

<br/>
Return the first node matching an XPath expression
<br/><br/>

</details>

<details>
  <summary><code>public function xmlGetRssChannel(): DOMElement</code></summary>

<br/>
Get the channel element of an RSS 2.0 response
<br/><br/>

</details>

<details>
  <summary><code>public function xmlParse(string $content): array</code></summary>

<br/>
Parse XML content without altering the cached document
<br/><br/>

</details>

## DialogTrait

[Source](src/Steps/Helper/Web/DialogTrait.php)

> Answers the browser dialogs of a page and records their messages.

<details>
  <summary><code>public function dialogAnswerConfirmations(bool $is_accepted): void</code></summary>

<br/>
Answer every confirmation the same way for the rest of the scenario
<br/><br/>

</details>

<details>
  <summary><code>public function dialogAnswerPrompts(string $value): void</code></summary>

<br/>
Answer every prompt with a value for the rest of the scenario
<br/><br/>

</details>

<details>
  <summary><code>public function dialogAssertMessageExists(string $message): void</code></summary>

<br/>
Assert that a dialog with a message opened
<br/><br/>

</details>

<details>
  <summary><code>public function dialogAssertMessageNotExists(string $message): void</code></summary>

<br/>
Assert that no dialog with a message opened
<br/><br/>

</details>

<details>
  <summary><code>public function dialogGetMessages(): array</code></summary>

<br/>
Return the message of every dialog recorded in this scenario
<br/><br/>

</details>

<details>
  <summary><code>public function dialogStartRecording(): void</code></summary>

<br/>
Record the dialogs that open from the next step on
<br/><br/>

</details>

## FixtureDirectoryTrait

[Source](src/Steps/Helper/Web/FixtureDirectoryTrait.php)

> Resolves fixture files in the directory Mink's `files_path` parameter names.

<details>
  <summary><code>public function fixtureDirectoryFind(): ?string</code></summary>

<br/>
Find the fixtures directory
<br/><br/>

</details>

<details>
  <summary><code>public function fixtureDirectoryFindFile(string $path): ?string</code></summary>

<br/>
Find a file in the fixtures directory
<br/><br/>

</details>

<details>
  <summary><code>public function fixtureDirectoryGet(): string</code></summary>

<br/>
Get the fixtures directory
<br/><br/>

</details>

<details>
  <summary><code>public function fixtureDirectoryGetFile(string $path): string</code></summary>

<br/>
Get a file in the fixtures directory
<br/><br/>

</details>

<details>
  <summary><code>public function fixtureDirectoryReadFile(string $path): string</code></summary>

<br/>
Read a file in the fixtures directory
<br/><br/>

</details>

## HeadingTrait

[Source](src/Steps/Helper/Web/HeadingTrait.php)

> Finds a heading by its text within the page or an element of it.

<details>
  <summary><code>public function headingFind(TraversableElement $container, string $heading): ?NodeElement</code></summary>

<br/>
Find a heading whose text matches exactly
<br/><br/>

</details>

<details>
  <summary><code>public function headingFindWithLevel(TraversableElement $container, string $heading, int $level): ?NodeElement</code></summary>

<br/>
Find a heading whose text matches exactly and whose level is the given one
<br/><br/>

</details>

## JsonPathTrait

[Source](src/Steps/Helper/Web/JsonPathTrait.php)

> Looks up values in decoded JSON with JSONPath expressions.

<details>
  <summary><code>public function jsonPathDecode(string $content): array</code></summary>

<br/>
Decode a JSON string into an array
<br/><br/>

</details>

<details>
  <summary><code>public function jsonPathGetScalar(array $data, string $path): mixed</code></summary>

<br/>
Get the scalar value a JSONPath expression matches in decoded JSON
<br/><br/>

</details>

<details>
  <summary><code>public function jsonPathGetValue(array $data, string $path): mixed</code></summary>

<br/>
Get the value a JSONPath expression matches in decoded JSON
<br/><br/>

</details>

<details>
  <summary><code>public function jsonPathQuery(array $data, string $path): array</code></summary>

<br/>
Run a JSONPath expression against decoded JSON
<br/><br/>

</details>

## OriginTrait

[Source](src/Steps/Helper/Web/OriginTrait.php)

> Reads the origin of the open page and returns to an origin at teardown.

<details>
  <summary><code>public function originFind(): ?string</code></summary>

<br/>
Find the origin of the open page
<br/><br/>

</details>

<details>
  <summary><code>public function originGet(): string</code></summary>

<br/>
Get the origin of the open page
<br/><br/>

</details>

## PageChangeTrait

[Source](src/Steps/Helper/Web/PageChangeTrait.php)

> Waits for the page in the browser to change.

<details>
  <summary><code>public function pageChangeWaitForAjax(int $seconds): void</code></summary>

<br/>
Wait for the AJAX calls to finish within a number of seconds
<br/><br/>

</details>

<details>
  <summary><code>public function pageChangeWaitUntil(callable $condition, int $seconds, string $failure): mixed</code></summary>

<br/>
Wait until a condition holds, for up to a number of seconds
<br/><br/>

</details>

## PageFetchTrait

[Source](src/Steps/Helper/Web/PageFetchTrait.php)

> Requests pages as the scenario's visitor and reads how they respond.

<details>
  <summary><code>public function pageFetchGetStatusFailures(array $paths, int $min, int $max): array</code></summary>

<br/>
Get a line for each path that responds with a status code out of a range
<br/><br/>

</details>

## PageTrait

[Source](src/Steps/Helper/Web/PageTrait.php)

> Reads the path and the visible elements of the page in the browser.

<details>
  <summary><code>public function pageFindVisibleElement(string $selector): ?NodeElement</code></summary>

<br/>
Find the first visible element on the page matching a CSS selector
<br/><br/>

</details>

<details>
  <summary><code>public function pageGetPath(): string</code></summary>

<br/>
Get the path of the page's URL
<br/><br/>

</details>

<details>
  <summary><code>public function pageIsAtPath(string $path): bool</code></summary>

<br/>
Check whether the page's URL is at a path
<br/><br/>

</details>

## RequestHeadersTrait

[Source](src/Steps/Helper/Web/RequestHeadersTrait.php)

> Holds the request headers shared by the traits that issue HTTP requests.

<details>
  <summary><code>public function requestHeadersSet(string $name, string $value): void</code></summary>

<br/>
Set a request header for subsequent requests
<br/><br/>

```
$this->requestHeadersSet('X-Acme-Token', 'secret');
```

</details>

## RestResponseTrait

[Source](src/Steps/Helper/Web/RestResponseTrait.php)

> Reads the last response of the REST session.

<details>
  <summary><code>public function restResponseFindHeader(string $name): ?string</code></summary>

<br/>
Find a header of the last REST response
<br/><br/>

</details>

<details>
  <summary><code>public function restResponseGetContent(): string</code></summary>

<br/>
Get the content of the last REST response
<br/><br/>

</details>

<details>
  <summary><code>public function restResponseGetStatusCode(): int</code></summary>

<br/>
Get the status code of the last REST response
<br/><br/>

</details>

## RobotsTrait

[Source](src/Steps/Helper/Web/RobotsTrait.php)

> Finds the "robots.txt" rule that applies to a path, as RFC 9309 defines it.

<details>
  <summary><code>public function robotsFindRule(string $content, string $name, string $path): ?array</code></summary>

<br/>
Find the "robots.txt" rule that applies to a path for a crawler
<br/><br/>

</details>

## SavedValueTrait

[Source](src/Steps/Helper/Web/SavedValueTrait.php)

> Saves values that later steps use as `{{ name }}` tokens.

<details>
  <summary><code>public function savedValueExists(string $name): bool</code></summary>

<br/>
Whether the scenario has saved a value under a name
<br/><br/>

</details>

<details>
  <summary><code>public function savedValueGetRegistry(): SavedValueRegistryInterface</code></summary>

<br/>
Returns the saved value registry, creating a standalone one on first use
<br/><br/>

</details>

<details>
  <summary><code>public function savedValueSet(string $name, string $value): void</code></summary>

<br/>
Save a value for later steps to use as a `{{ name }}` token
<br/><br/>

```
$this->savedValueSet('order_id', '42');
```

</details>

<details>
  <summary><code>public function savedValueSubstitute(string $text): string</code></summary>

<br/>
Substitute the tokens naming saved values in a string
<br/><br/>

</details>

## SitemapTrait

[Source](src/Steps/Helper/Web/SitemapTrait.php)

> Reads the pages an XML sitemap or a sitemap index lists.

<details>
  <summary><code>public function sitemapGetPaths(string $path, ?int $max_depth = NULL, ?int $limit = NULL): array</code></summary>

<br/>
Return the paths of the pages a sitemap lists
<br/><br/>

</details>

## TableTransposeTrait

[Source](src/Steps/Helper/Web/TableTransposeTrait.php)

> Reads a vertical Gherkin table as 1 set of values per entity.

<details>
  <summary><code>public function tableTransposeFields(TableNode $table): array</code></summary>

<br/>
Transpose a vertical table that describes 1 entity
<br/><br/>

</details>

<details>
  <summary><code>public function tableTransposeHorizontal(array $entities): TableNode</code></summary>

<br/>
Convert vertical format entities to horizontal TableNode
<br/><br/>

</details>

<details>
  <summary><code>public function tableTransposeVertical(TableNode $table): array</code></summary>

<br/>
Transpose a vertical table format (field/value columns) to entity arrays
<br/><br/>

</details>

## Drupal\BigPipeTrait

[Source](src/Steps/Drupal/BigPipeTrait.php), [Steps](STEPS.md#drupalbigpipetrait)

> Wait for Drupal BigPipe placeholders to be replaced on JavaScript scenarios.

<details>
  <summary><code>public function bigPipeGetWaitTimeout(): int</code></summary>

<br/>
Maximum time to wait for BigPipe placeholders, in milliseconds
<br/><br/>

</details>

<details>
  <summary><code>public function bigPipeWaitForPlaceholders(int $timeout_ms): void</code></summary>

<br/>
Wait until no BigPipe placeholder markers remain in the DOM
<br/><br/>

</details>

## Drupal\BlockTrait

[Source](src/Steps/Drupal/BlockTrait.php), [Steps](STEPS.md#drupalblocktrait)

> Manage Drupal blocks.

<details>
  <summary><code>public function blockApplyConfiguration(EntityStubInterface $block, array $configuration): void</code></summary>

<br/>
Apply a configuration to a block and save it
<br/><br/>

</details>

<details>
  <summary><code>public function blockCreate(string $admin_label): EntityStubInterface</code></summary>

<br/>
Create a block in the default theme from the plugin with an admin label
<br/><br/>

</details>

<details>
  <summary><code>public function blockFindByLabel(string $label): ?EntityStubInterface</code></summary>

<br/>
Find a block by its label
<br/><br/>

</details>

<details>
  <summary><code>public function blockGetByLabel(string $label): EntityStubInterface</code></summary>

<br/>
Return the block carrying a label
<br/><br/>

</details>

<details>
  <summary><code>public function blockSetVisibilityCondition(EntityStubInterface $block, string $condition, array $configuration): void</code></summary>

<br/>
Set a visibility condition on a block and save it
<br/><br/>

</details>

<details>
  <summary><code>public function blockUnsetVisibilityCondition(EntityStubInterface $block, string $condition): void</code></summary>

<br/>
Remove a visibility condition from a block and save it
<br/><br/>

</details>

## Drupal\CacheTrait

[Source](src/Steps/Drupal/CacheTrait.php), [Steps](STEPS.md#drupalcachetrait)

> Invalidate Drupal caches, check page caching and run cron.

<details>
  <summary><code>public function cacheDeletePagePath(string $path, bool $is_pattern = FALSE): void</code></summary>

<br/>
Delete the internal page cache entries stored for a path
<br/><br/>

</details>

<details>
  <summary><code>public function cacheGetPageCacheBin(): string</code></summary>

<br/>
Get the cache bin used for the page cache
<br/><br/>

</details>

<details>
  <summary><code>public function cacheGetPageHeaders(): array</code></summary>

<br/>
Get the page cache headers of the response
<br/><br/>

</details>

<details>
  <summary><code>public function cacheIsPageCacheable(): bool</code></summary>

<br/>
Check whether the internal or the dynamic page cache can hold the page
<br/><br/>

</details>

<details>
  <summary><code>public function cacheIsPageServedFromCache(): bool</code></summary>

<br/>
Check whether the internal or the dynamic page cache served the page
<br/><br/>

</details>

## Drupal\ConfigTrait

[Source](src/Steps/Drupal/ConfigTrait.php), [Steps](STEPS.md#drupalconfigtrait)

> Assert and set stored Drupal configuration values with automatic revert.

<details>
  <summary><code>public function configFindEffectiveValue(string $name, string $key): mixed</code></summary>

<br/>
Find an effective configuration value, with overrides applied
<br/><br/>

</details>

<details>
  <summary><code>public function configFindStoredValue(string $name, string $key): mixed</code></summary>

<br/>
Find a stored configuration value, ignoring runtime overrides
<br/><br/>

</details>

<details>
  <summary><code>public function configSetValue(string $name, string $key, mixed $value): void</code></summary>

<br/>
Set a stored configuration value, restored after the scenario
<br/><br/>

</details>

## Drupal\ContentBlockTrait

[Source](src/Steps/Drupal/ContentBlockTrait.php), [Steps](STEPS.md#drupalcontentblocktrait)

> Manage Drupal content blocks.

<details>
  <summary><code>public function contentBlockCreate(string $content_block_type, array $values): EntityStubInterface</code></summary>

<br/>
Create a block content entity with the specified type and field values
<br/><br/>

</details>

<details>
  <summary><code>public function contentBlockDelete(string $content_block_type, array $conditions): void</code></summary>

<br/>
Delete the content blocks of a type that match conditions
<br/><br/>

</details>

<details>
  <summary><code>public function contentBlockGetByDescription(string $content_block_type, string $description): EntityStubInterface</code></summary>

<br/>
Get the newest content block with a description
<br/><br/>

</details>

<details>
  <summary><code>public function contentBlockLoadMultiple(string $content_block_type, array $conditions = []): array</code></summary>

<br/>
Load multiple content blocks with specified type and conditions
<br/><br/>

</details>

## Drupal\ContentTrait

[Source](src/Steps/Drupal/ContentTrait.php), [Steps](STEPS.md#drupalcontenttrait)

> Manage Drupal content with workflow and moderation support.

<details>
  <summary><code>public function contentCreate(string $content_type, array $values): EntityStubInterface</code></summary>

<br/>
Create a node of a content type
<br/><br/>

</details>

<details>
  <summary><code>public function contentDelete(string $content_type, array $conditions): void</code></summary>

<br/>
Delete the nodes of a content type that match conditions
<br/><br/>

</details>

<details>
  <summary><code>public function contentGetNidByTitle(string $content_type, string $title): int</code></summary>

<br/>
Return the ID of the node with the specified type and title
<br/><br/>

</details>

<details>
  <summary><code>public function contentGetNodeByTitle(string $content_type, string $title): EntityStubInterface</code></summary>

<br/>
Return the node with the specified type and title
<br/><br/>

</details>

<details>
  <summary><code>public function contentRebuildAccessGrants(EntityStubInterface $node): void</code></summary>

<br/>
Rebuild the access grants of a node
<br/><br/>

</details>

<details>
  <summary><code>public function contentSetModerationState(EntityStubInterface $node, string $state): void</code></summary>

<br/>
Set the moderation state of a node and save it
<br/><br/>

</details>

<details>
  <summary><code>public function contentSetPathAlias(EntityStubInterface $node, string $alias): void</code></summary>

<br/>
Set the path alias of a node, replacing any existing alias
<br/><br/>

</details>

<details>
  <summary><code>public function contentUpdate(EntityStubInterface $node, array $values): EntityStubInterface</code></summary>

<br/>
Update the fields of a node
<br/><br/>

</details>

<details>
  <summary><code>public function contentVisitActionPageWithTitle(string $content_type, string $title, string $rel = 'canonical'): void</code></summary>

<br/>
Visit a page of the content with a specified title
<br/><br/>

</details>

## Drupal\DraggableviewsTrait

[Source](src/Steps/Drupal/DraggableviewsTrait.php), [Steps](STEPS.md#drupaldraggableviewstrait)

> Order items in the Drupal Draggable Views.

<details>
  <summary><code>public function draggableviewsFindNode(string $type, array $conditions): ?EntityStubInterface</code></summary>

<br/>
Find a node using provided conditions
<br/><br/>

</details>

<details>
  <summary><code>public function draggableviewsGetNodesByTitle(string $type, array $titles): array</code></summary>

<br/>
Get nodes of a type by title, keyed like the titles
<br/><br/>

</details>

<details>
  <summary><code>public function draggableviewsSetOrder(string $view_id, string $view_display_id, array $nodes): void</code></summary>

<br/>
Set the order of nodes in a Draggable Views display
<br/><br/>

</details>

## Drupal\DrushTrait

[Source](src/Steps/Drupal/DrushTrait.php), [Steps](STEPS.md#drupaldrushtrait)

> Run Drush commands and assert their output.

<details>
  <summary><code>public function drushGetBackend(): DrushCapabilityInterface</code></summary>

<br/>
Return the backend that runs Drush commands
<br/><br/>

</details>

<details>
  <summary><code>public function drushGetOutput(): string</code></summary>

<br/>
Return the output of the most recent Drush command
<br/><br/>

</details>

<details>
  <summary><code>public function drushRunExpectingFailure(string $command, ?string $arguments = NULL): void</code></summary>

<br/>
Run a Drush command expecting a non-zero exit, keeping its output
<br/><br/>

</details>

<details>
  <summary><code>public function drushRunExpectingSuccess(string $command, ?string $arguments = NULL): void</code></summary>

<br/>
Run a Drush command expecting a zero exit, keeping its output
<br/><br/>

</details>

## Drupal\EckTrait

[Source](src/Steps/Drupal/EckTrait.php), [Steps](STEPS.md#drupalecktrait)

> Manage Drupal ECK entities of an existing entity type and bundle.

<details>
  <summary><code>public function eckCreate(EntityStub $stub): void</code></summary>

<br/>
Create a single content entity
<br/><br/>

</details>

<details>
  <summary><code>public function eckDelete(string $entity_type, string $bundle, array $conditions): void</code></summary>

<br/>
Delete the entities of a type and bundle that match conditions
<br/><br/>

</details>

<details>
  <summary><code>public function eckGetEntityByTitle(string $entity_type, string $bundle, string $title): EntityStubInterface</code></summary>

<br/>
Get an entity of a type and bundle by title
<br/><br/>

</details>

<details>
  <summary><code>public function eckGetEntityUrlByTitle(string $entity_type, string $bundle, string $title, string $rel = 'canonical'): string</code></summary>

<br/>
Get the URL of a page of the entity of a type and bundle with a title
<br/><br/>

</details>

<details>
  <summary><code>public function eckLoadMultiple(string $entity_type, string $bundle, array $conditions = []): array</code></summary>

<br/>
Load multiple entities with specified type and conditions
<br/><br/>

</details>

## Drupal\EmailTrait

[Source](src/Steps/Drupal/EmailTrait.php), [Steps](STEPS.md#drupalemailtrait)

> Test Drupal email functionality with content verification.

<details>
  <summary><code>public function emailCollectorIsEnabled(?string $type = NULL): bool</code></summary>

<br/>
Check whether this scenario's collector has replaced a handler type
<br/><br/>

</details>

<details>
  <summary><code>public function emailDisableCollector(): void</code></summary>

<br/>
Restore the mail system of every handler type, and clear the collector
<br/><br/>

</details>

<details>
  <summary><code>public function emailEnableCollector(): void</code></summary>

<br/>
Switch every handler type to the test mail collector, and clear it
<br/><br/>

</details>

<details>
  <summary><code>public static function emailExtractLinks(string $string): array</code></summary>

<br/>
Extract all links from provided string
<br/><br/>

</details>

<details>
  <summary><code>public function emailFindLinkContaining(string $partial_url): ?string</code></summary>

<br/>
Find the first link in a collected email whose URL contains a value
<br/><br/>

</details>

<details>
  <summary><code>public function emailFindMessage(string $field, PyStringNode $string, bool $is_exact = FALSE): ?array</code></summary>

<br/>
Find the first collected email whose field matches a value
<br/><br/>

</details>

<details>
  <summary><code>public function emailFindMessageBySubject(string $subject, bool $is_partial = FALSE): ?array</code></summary>

<br/>
Find the first collected email by exact or partial subject
<br/><br/>

</details>

<details>
  <summary><code>public function emailGetCollectedMessages(): array</code></summary>

<br/>
Get email messages collected during the test
<br/><br/>

</details>

<details>
  <summary><code>public function emailGetMessageBySubject(string $subject, bool $is_partial = FALSE): array</code></summary>

<br/>
Get the first collected email by exact or partial subject
<br/><br/>

</details>

<details>
  <summary><code>public function emailGetMessagesToAddress(string $address): array</code></summary>

<br/>
Get the collected emails sent to an address
<br/><br/>

</details>

<details>
  <summary><code>public function emailGetMessagesToAddressWithSubject(string $address, string $subject): array</code></summary>

<br/>
Get the collected emails sent to an address with a subject
<br/><br/>

</details>

<details>
  <summary><code>public function emailGetMessagesWithSubject(string $subject): array</code></summary>

<br/>
Get the collected emails with a subject
<br/><br/>

</details>

## Drupal\EntityTrait

[Source](src/Steps/Drupal/EntityTrait.php), [Steps](STEPS.md#drupalentitytrait)

> Create entities of a type that has no dedicated trait, and reference them.

<details>
  <summary><code>public function entityFillAutocompleteField(string $field, string $entity_type, string $label, ?string $bundle = NULL): void</code></summary>

<br/>
Fill in an entity reference autocomplete field with an entity's label
<br/><br/>

</details>

<details>
  <summary><code>public function entityGetIdByLabel(string $entity_type, string $label, ?string $bundle = NULL): string</code></summary>

<br/>
Get the id of the newest entity of a type with a label
<br/><br/>

</details>

<details>
  <summary><code>public function entitySubstituteIdTokens(string $value): string</code></summary>

<br/>
Replace every entity ID token in a string with the ID of its entity
<br/><br/>

</details>

## Drupal\FileTrait

[Source](src/Steps/Drupal/FileTrait.php), [Steps](STEPS.md#drupalfiletrait)

> Manage Drupal file entities with upload and storage operations.

<details>
  <summary><code>public function fileCreateEntity(string $path, EntityStubInterface $stub, ?string $uri = NULL): EntityStubInterface</code></summary>

<br/>
Create file entity
<br/><br/>

</details>

<details>
  <summary><code>public function fileCreateManaged(string $path, EntityStubInterface $stub, ?string $uri = NULL): EntityStubInterface</code></summary>

<br/>
Create a single managed file
<br/><br/>

</details>

<details>
  <summary><code>public function fileDeleteManaged(array $conditions): void</code></summary>

<br/>
Delete the managed files that match conditions
<br/><br/>

</details>

<details>
  <summary><code>public function fileGetUnmanagedContent(string $uri): string</code></summary>

<br/>
Get the content of an unmanaged file
<br/><br/>

</details>

<details>
  <summary><code>public function fileLoadMultiple(array $conditions = []): array</code></summary>

<br/>
Load multiple files with specified conditions
<br/><br/>

</details>

<details>
  <summary><code>public function fileWriteUnmanaged(string $uri, string $content): void</code></summary>

<br/>
Write an unmanaged file, creating its directory when it is missing
<br/><br/>

</details>

## Drupal\MediaLibraryTrait

[Source](src/Steps/Drupal/MediaLibraryTrait.php), [Steps](STEPS.md#drupalmedialibrarytrait)

> Fill in media fields through the media library dialog.

<details>
  <summary><code>public function mediaLibraryApplySelection(string $field): void</code></summary>

<br/>
Insert the selected items of the open media library into its field
<br/><br/>

</details>

<details>
  <summary><code>public function mediaLibraryAttachFile(string $path, string $field): void</code></summary>

<br/>
Add a file to the open media library as a new media item
<br/><br/>

</details>

<details>
  <summary><code>public function mediaLibraryCountItems(string $field): int</code></summary>

<br/>
Count the media items a media library field holds
<br/><br/>

</details>

<details>
  <summary><code>public function mediaLibraryGetField(string $field): NodeElement</code></summary>

<br/>
Get a media library field by its label or ID
<br/><br/>

</details>

<details>
  <summary><code>public function mediaLibraryGetItem(string $name, string $field): NodeElement</code></summary>

<br/>
Get the element that selects an item in the open media library
<br/><br/>

</details>

<details>
  <summary><code>public function mediaLibraryGetTimeout(): int</code></summary>

<br/>
Return the longest time to wait for the media library, in seconds
<br/><br/>

</details>

<details>
  <summary><code>public function mediaLibraryOpen(string $field): void</code></summary>

<br/>
Open the media library dialog of a field
<br/><br/>

</details>

## Drupal\MediaTrait

[Source](src/Steps/Drupal/MediaTrait.php), [Steps](STEPS.md#drupalmediatrait)

> Manage Drupal media entities with type-specific field handling.

<details>
  <summary><code>public function mediaCreate(EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Create a single media item
<br/><br/>

</details>

<details>
  <summary><code>public function mediaCreateEntity(EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Create media entity
<br/><br/>

</details>

<details>
  <summary><code>public function mediaDelete(string $media_type, array $conditions): void</code></summary>

<br/>
Delete the media of a type that match conditions
<br/><br/>

</details>

<details>
  <summary><code>public function mediaLoadMultiple(string $media_type, array $conditions = []): array</code></summary>

<br/>
Load multiple media entities with specified type and conditions
<br/><br/>

</details>

<details>
  <summary><code>public function mediaVisitActionPageWithName(string $media_type, string $name, string $rel = 'canonical'): void</code></summary>

<br/>
Visit a page of the media with a specified name
<br/><br/>

</details>

## Drupal\MenuTrait

[Source](src/Steps/Drupal/MenuTrait.php), [Steps](STEPS.md#drupalmenutrait)

> Manage Drupal menus and menu links.

<details>
  <summary><code>public function menuCreate(array $values): EntityStubInterface</code></summary>

<br/>
Create a menu
<br/><br/>

</details>

<details>
  <summary><code>public function menuCreateLink(EntityStubInterface $menu, array $values): EntityStubInterface</code></summary>

<br/>
Create a link in a menu
<br/><br/>

</details>

<details>
  <summary><code>public function menuDeleteLink(string $menu_name, array $conditions): void</code></summary>

<br/>
Delete the links of a menu that match conditions
<br/><br/>

</details>

<details>
  <summary><code>public function menuFindByLabel(string $label): ?EntityStubInterface</code></summary>

<br/>
Find a menu by its label
<br/><br/>

</details>

<details>
  <summary><code>public function menuFindLinkByTitle(string $title, string $menu_name): ?EntityStubInterface</code></summary>

<br/>
Find a menu link by title and menu label
<br/><br/>

</details>

<details>
  <summary><code>public function menuLoadMultiple(array $conditions = []): array</code></summary>

<br/>
Load multiple menus with specified conditions
<br/><br/>

</details>

## Drupal\ModuleTrait

[Source](src/Steps/Drupal/ModuleTrait.php), [Steps](STEPS.md#drupalmoduletrait)

> Enable and disable Drupal modules with automatic state restoration.

<details>
  <summary><code>public function moduleDisable(string $module): void</code></summary>

<br/>
Disable a module
<br/><br/>

</details>

<details>
  <summary><code>public function moduleEnable(string $module): void</code></summary>

<br/>
Enable a module
<br/><br/>

</details>

<details>
  <summary><code>public function moduleIsEnabled(string $module): bool</code></summary>

<br/>
Check if a module is enabled
<br/><br/>

</details>

<details>
  <summary><code>public function moduleIsPresent(string $module): bool</code></summary>

<br/>
Check if a module's code is present
<br/><br/>

</details>

<details>
  <summary><code>public function moduleSetEnabled(string $module, bool $is_enabled): void</code></summary>

<br/>
Enable or disable a module, restored after the scenario
<br/><br/>

</details>

## Drupal\ParagraphsTrait

[Source](src/Steps/Drupal/ParagraphsTrait.php), [Steps](STEPS.md#drupalparagraphstrait)

> Manage Drupal paragraphs entities with structured field data.

<details>
  <summary><code>public function paragraphsAttachFromStubToEntity(EntityStubInterface $parent_entity, string $parent_field, string $paragraph_type, EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Create a paragraphs item from a stub and attach it to an entity
<br/><br/>

</details>

<details>
  <summary><code>public function paragraphsAttachFromStubToNewWrapper(EntityStubInterface $parent_entity, string $parent_field, string $wrapper_type, string $wrapper_field, string $paragraph_type, EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Create a paragraphs item from a stub within a new wrapper paragraph
<br/><br/>

</details>

<details>
  <summary><code>public function paragraphsBuildStub(string $paragraph_type, array $fields): EntityStub</code></summary>

<br/>
Build a paragraph stub from field values
<br/><br/>

</details>

<details>
  <summary><code>public function paragraphsFindEntity(string $entity_type, string $bundle, string $field_name, string $field_value): ?EntityStubInterface</code></summary>

<br/>
Find entity
<br/><br/>

</details>

<details>
  <summary><code>public function paragraphsGetParentEntity(string $entity_type, string $bundle, string $field_name, string $lookup_field, string $lookup_value): EntityStubInterface</code></summary>

<br/>
Get the entity to attach a paragraph to
<br/><br/>

</details>

## Drupal\QueueTrait

[Source](src/Steps/Drupal/QueueTrait.php), [Steps](STEPS.md#drupalqueuetrait)

> Manage and assert Drupal queue state.

<details>
  <summary><code>public function queueClear(string $queue): void</code></summary>

<br/>
Delete every item of a queue
<br/><br/>

</details>

<details>
  <summary><code>public function queueCountItems(string $queue): int</code></summary>

<br/>
Count the items in a queue
<br/><br/>

</details>

<details>
  <summary><code>public function queueGetLeaseTime(): int</code></summary>

<br/>
Get the lease time for claiming queue items
<br/><br/>

</details>

<details>
  <summary><code>public function queueGetProcessLimit(): int</code></summary>

<br/>
Get the maximum number of items to process
<br/><br/>

</details>

<details>
  <summary><code>public function queueProcess(string $queue, int $limit): int</code></summary>

<br/>
Process items from a queue with the queue's worker
<br/><br/>

</details>

## Drupal\RedirectTrait

[Source](src/Steps/Drupal/RedirectTrait.php), [Steps](STEPS.md#drupalredirecttrait)

> Manage Drupal redirect entities provided by the contrib `redirect` module.

<details>
  <summary><code>public function redirectCreate(string $from, string $to, int $status_code = 301): EntityStubInterface</code></summary>

<br/>
Create a redirect
<br/><br/>

</details>

<details>
  <summary><code>public function redirectDelete(string $from): void</code></summary>

<br/>
Delete the redirects from a source path
<br/><br/>

</details>

<details>
  <summary><code>public function redirectExists(string $from, ?string $to = NULL, ?int $status_code = NULL): bool</code></summary>

<br/>
Check whether a redirect exists
<br/><br/>

</details>

## Drupal\SearchApiTrait

[Source](src/Steps/Drupal/SearchApiTrait.php), [Steps](STEPS.md#drupalsearchapitrait)

> Run Drupal Search API indexing and cron hooks.

<details>
  <summary><code>public function searchApiFindNodeByTitle(string $content_type, string $title): ?EntityStubInterface</code></summary>

<br/>
Find a node of a content type by title
<br/><br/>

</details>

<details>
  <summary><code>public function searchApiIndexItems(int $count): void</code></summary>

<br/>
Index items on every active search index
<br/><br/>

</details>

<details>
  <summary><code>public function searchApiIndexNode(EntityStubInterface $node): void</code></summary>

<br/>
Track a node in the search indexes, then index it on each
<br/><br/>

</details>

## Drupal\StateTrait

[Source](src/Steps/Drupal/StateTrait.php), [Steps](STEPS.md#drupalstatetrait)

> Manage and assert Drupal State API values with automatic revert.

<details>
  <summary><code>public function stateExists(string $name): bool</code></summary>

<br/>
Determine whether a state key exists, a key holding NULL included
<br/><br/>

</details>

<details>
  <summary><code>public function stateFindValue(string $name): mixed</code></summary>

<br/>
Find a state value
<br/><br/>

</details>

<details>
  <summary><code>public function stateSetValue(string $name, mixed $value): void</code></summary>

<br/>
Set a state value, restored after the scenario
<br/><br/>

</details>

## Drupal\TaxonomyTrait

[Source](src/Steps/Drupal/TaxonomyTrait.php), [Steps](STEPS.md#drupaltaxonomytrait)

> Manage Drupal taxonomy terms with vocabulary organization.

<details>
  <summary><code>public function taxonomyCreate(string $vocabulary, array $values): EntityStubInterface</code></summary>

<br/>
Create a term in a vocabulary
<br/><br/>

</details>

<details>
  <summary><code>public function taxonomyDelete(string $vocabulary, array $conditions): void</code></summary>

<br/>
Delete the terms of a vocabulary that match conditions
<br/><br/>

</details>

<details>
  <summary><code>public function taxonomyFindVocabulary(string $vocabulary): ?EntityStubInterface</code></summary>

<br/>
Find a vocabulary by machine name
<br/><br/>

</details>

<details>
  <summary><code>public function taxonomyGetVocabulary(string $vocabulary): EntityStubInterface</code></summary>

<br/>
Get a vocabulary by machine name
<br/><br/>

</details>

<details>
  <summary><code>public function taxonomyLoadMultiple(string $vocabulary, array $conditions = []): array</code></summary>

<br/>
Load multiple terms with specified vocabulary and conditions
<br/><br/>

</details>

<details>
  <summary><code>public function taxonomyVisitActionPageWithName(string $vocabulary, string $name, string $rel = 'canonical'): void</code></summary>

<br/>
Visit a page of the term with a specified name
<br/><br/>

</details>

## Drupal\TestmodeTrait

[Source](src/Steps/Drupal/TestmodeTrait.php), [Steps](STEPS.md#drupaltestmodetrait)

> Configure Drupal Testmode module for controlled testing scenarios.

<details>
  <summary><code>public function testmodeDisableTestMode(): void</code></summary>

<br/>
Disable test mode
<br/><br/>

</details>

<details>
  <summary><code>public function testmodeEnableTestMode(): void</code></summary>

<br/>
Enable test mode
<br/><br/>

</details>

## Drupal\UserTrait

[Source](src/Steps/Drupal/UserTrait.php), [Steps](STEPS.md#drupalusertrait)

> Manage Drupal users with role and permission assignments.

<details>
  <summary><code>public function userAssignRoles(UserCapabilityInterface $backend, EntityStubInterface $stub, string $roles): void</code></summary>

<br/>
Assign the roles named in a comma-separated list to a saved account
<br/><br/>

</details>

<details>
  <summary><code>public function userBuildStub(array $extra_fields = []): EntityStubInterface</code></summary>

<br/>
Build a user stub with a random name, password and email
<br/><br/>

</details>

<details>
  <summary><code>public function userCreate(array $values): EntityStubInterface</code></summary>

<br/>
Create a user
<br/><br/>

</details>

<details>
  <summary><code>public function userCreateAndLogin(string $roles, array $extra_fields = []): void</code></summary>

<br/>
Create a user carrying the roles and extra fields, and log in as them
<br/><br/>

</details>

<details>
  <summary><code>public function userCreateRoleWithPermissions(string $role, array $permissions): EntityStubInterface</code></summary>

<br/>
Create a role with permissions, replacing a role with the same ID
<br/><br/>

</details>

<details>
  <summary><code>public function userCreateWithPermissions(array $permissions): EntityStubInterface</code></summary>

<br/>
Create a user with a new role carrying permissions
<br/><br/>

</details>

<details>
  <summary><code>public function userDelete(array $values): void</code></summary>

<br/>
Delete the users with an email address or, without one, a name
<br/><br/>

</details>

<details>
  <summary><code>public function userExistsByMail(string $mail): bool</code></summary>

<br/>
Check whether a user with the given email address exists
<br/><br/>

</details>

<details>
  <summary><code>public function userGetByName(string $name): EntityStubInterface</code></summary>

<br/>
Return the user with a name
<br/><br/>

</details>

<details>
  <summary><code>public function userHasEntityAccess(string $name, string $operation, string $entity_type, string $label, ?string $bundle = NULL): bool</code></summary>

<br/>
Check whether a user can perform an operation on an entity
<br/><br/>

</details>

<details>
  <summary><code>public function userIsAnonymousRole(string $roles): bool</code></summary>

<br/>
Check whether a role list names only the 'anonymous' role
<br/><br/>

</details>

<details>
  <summary><code>public function userLoadMultiple(array $conditions = []): array</code></summary>

<br/>
Load multiple users with specified conditions
<br/><br/>

</details>

<details>
  <summary><code>public function userLoginThroughOneTimeLinkForUser(EntityStubInterface $user): void</code></summary>

<br/>
Log in as a user through their one-time login link
<br/><br/>

</details>

<details>
  <summary><code>public function userParseRoles(string $roles): array</code></summary>

<br/>
Parse a role list into the roles an account can be assigned
<br/><br/>

</details>

<details>
  <summary><code>public function userVisitActionPage(string $name, string $rel = 'canonical'): void</code></summary>

<br/>
Visit a page of a user
<br/><br/>

</details>

<details>
  <summary><code>public function userVisitPasswordResetLinkForUser(EntityStubInterface $user): void</code></summary>

<br/>
Visit the password reset link for a user
<br/><br/>

</details>

## Drupal\WatchdogTrait

[Source](src/Steps/Drupal/WatchdogTrait.php), [Steps](STEPS.md#drupalwatchdogtrait)

> Assert Drupal does not trigger PHP errors during scenarios using Watchdog.

<details>
  <summary><code>public function watchdogAssertErrorsNotExist(string $context): void</code></summary>

<br/>
Assert no errors at or above the severity threshold were logged
<br/><br/>

</details>

<details>
  <summary><code>public function watchdogClearErrors(): array</code></summary>

<br/>
Clear the errors logged since the scenario started, and return them
<br/><br/>

</details>

<details>
  <summary><code>public function watchdogGetFailOnErrors(): bool</code></summary>

<br/>
Return TRUE if a scenario that logged an error should fail
<br/><br/>

</details>

## Drupal\WebformTrait

[Source](src/Steps/Drupal/WebformTrait.php), [Steps](STEPS.md#drupalwebformtrait)

> Manage Drupal webforms.

<details>
  <summary><code>public function webformCreateFromTemplate(string $title, EntityStubInterface $template): EntityStubInterface</code></summary>

<br/>
Create a webform as a copy of a template
<br/><br/>

</details>

<details>
  <summary><code>public function webformFindTemplateByTitle(string $title): ?EntityStubInterface</code></summary>

<br/>
Find the newest webform template whose title contains the given string
<br/><br/>

</details>

<details>
  <summary><code>public function webformLoadMultiple(string $title): array</code></summary>

<br/>
Load all webforms whose title contains the given string
<br/><br/>

</details>

<details>
  <summary><code>public function webformLoadTemplateMultiple(string $title): array</code></summary>

<br/>
Load all webform templates whose title contains the given string
<br/><br/>

</details>

## Drupal\AuthTrait

[Source](src/Steps/Helper/Drupal/AuthTrait.php)

> Creates users and roles, logs them in, and removes them afterward.

<details>
  <summary><code>public function authCreateUser(EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Creates a user
<br/><br/>

</details>

<details>
  <summary><code>public function authGetAuthenticator(): AuthenticatorInterface</code></summary>

<br/>
Returns the authenticator that logs a user in and out
<br/><br/>

</details>

<details>
  <summary><code>public function authGetUserRegistry(): UserRegistryInterface</code></summary>

<br/>
Returns the user registry
<br/><br/>

</details>

<details>
  <summary><code>public function authIsLoggedIn(): bool</code></summary>

<br/>
Determines whether a user is logged in for this session
<br/><br/>

</details>

<details>
  <summary><code>public function authLogin(EntityStubInterface $user): void</code></summary>

<br/>
Logs the given user in
<br/><br/>

</details>

<details>
  <summary><code>public function authLoginWithUrl(EntityStubInterface $user, string $path): void</code></summary>

<br/>
Logs the given user in by visiting a URL that logs them in
<br/><br/>

</details>

<details>
  <summary><code>public function authLogout(bool $is_fast = FALSE): void</code></summary>

<br/>
Logs the current user out
<br/><br/>

</details>

## Drupal\EntityLifecycleTrait

[Source](src/Steps/Helper/Drupal/EntityLifecycleTrait.php)

> Creates Drupal entities and removes them when the scenario ends.

<details>
  <summary><code>public function entityLifecycleAssertFieldsEqual(EntityStubInterface $stub, array $values, string $description): void</code></summary>

<br/>
Assert that the stored fields of an entity equal the expected values
<br/><br/>

</details>

<details>
  <summary><code>public function entityLifecycleCreate(EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Creates an entity of a type that has no dedicated method
<br/><br/>

</details>

<details>
  <summary><code>public function entityLifecycleCreateLanguage(EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Creates a language
<br/><br/>

</details>

<details>
  <summary><code>public function entityLifecycleCreateNode(EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Creates a node
<br/><br/>

</details>

<details>
  <summary><code>public function entityLifecycleCreateTerm(EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Creates a taxonomy term
<br/><br/>

</details>

<details>
  <summary><code>public function entityLifecycleFindNewest(array $stubs, string $id_key): ?EntityStubInterface</code></summary>

<br/>
Find the newest of several entities whose ids carry no creation order
<br/><br/>

</details>

<details>
  <summary><code>public function entityLifecycleParseFields(EntityStubInterface $stub, array $ignored_properties = [], ?EntityDefinitionCapabilityInterface $backend = NULL): void</code></summary>

<br/>
Expands a stub's raw Gherkin values into the storage field shape
<br/><br/>

</details>

<details>
  <summary><code>public function entityLifecycleRegister(EntityStubInterface $stub, string $id_key): void</code></summary>

<br/>
Registers an entity created outside the create pipeline for cleanup
<br/><br/>

</details>

<details>
  <summary><code>public function entityLifecycleUpdate(EntityStubInterface $stub): EntityStubInterface</code></summary>

<br/>
Updates the fields of an existing entity
<br/><br/>

</details>

## Drupal\FixtureFileTrait

[Source](src/Steps/Helper/Drupal/FixtureFileTrait.php)

> Resolves a fixture file path for a field that stores a file.

<details>
  <summary><code>public function fixtureFileExpandEntityFields(string $entity_type, EntityStubInterface $stub): void</code></summary>

<br/>
Expand fixture file paths for the file fields of an entity stub
<br/><br/>

</details>

## Drupal\QueryTrait

[Source](src/Steps/Helper/Drupal/QueryTrait.php)

> Finds the entities a step reads, asserts on or deletes.

<details>
  <summary><code>public function queryEntityIds(string $entity_type, array $conditions = [], ?string $bundle = NULL): array</code></summary>

<br/>
Load the ids of the entities of a type matching the conditions
<br/><br/>

</details>

<details>
  <summary><code>public function queryEntityStubs(string $entity_type, string $id_key, array $conditions = [], ?string $bundle = NULL): array</code></summary>

<br/>
Load a stub for each entity of a type matching the conditions
<br/><br/>

</details>

<details>
  <summary><code>public function queryFindNewestEntityId(string $entity_type, array $conditions = [], ?string $bundle = NULL): ?string</code></summary>

<br/>
Find the id of the newest entity of a type matching the conditions
<br/><br/>

</details>

<details>
  <summary><code>public function queryFindNewestEntityIdByLabel(string $entity_type, string $label, ?string $bundle = NULL): ?string</code></summary>

<br/>
Find the id of the newest entity of a type with a label
<br/><br/>

</details>

<details>
  <summary><code>public function queryGetEntityId(EntityStubInterface $stub, string $id_key): string</code></summary>

<br/>
Get the id a stub carries
<br/><br/>

</details>

<details>
  <summary><code>public function queryNodeIds(string $content_type, array $conditions = []): array</code></summary>

<br/>
Load the ids of the nodes of a content type matching the conditions
<br/><br/>

</details>

## Drupal\StaticCacheTrait

[Source](src/Steps/Helper/Drupal/StaticCacheTrait.php)

> Clears the static caches a scenario left behind.

<details>
  <summary><code>public function staticCacheClear(): void</code></summary>

<br/>
Clears the static caches of the backends the scenario resolved
<br/><br/>

</details>

## WebRawContext

[Source](src/WebRawContext.php)

> Root context carrying the plumbing every suite needs.

<details>
  <summary><code>public function __construct(array $config = [])</code></summary>

<br/>
Constructs a WebRawContext object
<br/><br/>

</details>

<details>
  <summary><code>public function backendFor(string $capability): object</code></summary>

<br/>
Returns the highest-priority backend providing the given capability
<br/><br/>

</details>

<details>
  <summary><code>public function browserDriverFor(string $capability): object</code></summary>

<br/>
Returns the adapter providing a browser capability for this session
<br/><br/>

</details>

<details>
  <summary><code>public function browserDriverHas(string $capability): bool</code></summary>

<br/>
Whether this session's browser driver provides a browser capability
<br/><br/>

</details>

<details>
  <summary><code>public function getBackend(string $name): BackendInterface</code></summary>

<br/>
Returns a backend of this scenario by the name its suite gave it
<br/><br/>

</details>

<details>
  <summary><code>public function getBackendRegistry(): BackendRegistryInterface</code></summary>

<br/>
Returns the backend registry
<br/><br/>

</details>

<details>
  <summary><code>public function getBasicAuthenticator(): BasicAuthenticatorInterface</code></summary>

<br/>
Returns the basic authenticator
<br/><br/>

</details>

<details>
  <summary><code>public function getBrowserCapabilityResolver(): BrowserCapabilityResolver</code></summary>

<br/>
Returns the browser capability resolver, creating it on first use
<br/><br/>

</details>

<details>
  <summary><code>public function getHttpClientFactory(): HttpClientFactoryInterface</code></summary>

<br/>
Returns the factory that builds the detached and bare browsers
<br/><br/>

</details>

<details>
  <summary><code>public function getOption(string $group, string $key): mixed</code></summary>

<br/>
Returns a trait option at whatever type it resolved to
<br/><br/>

</details>

<details>
  <summary><code>public function getOptionArray(string $group, string $key): array</code></summary>

<br/>
Returns a trait option declared as a map
<br/><br/>

</details>

<details>
  <summary><code>public function getOptionBool(string $group, string $key): bool</code></summary>

<br/>
Returns a trait option declared as a boolean
<br/><br/>

</details>

<details>
  <summary><code>public function getOptionFloat(string $group, string $key): float</code></summary>

<br/>
Returns a trait option declared as a float
<br/><br/>

</details>

<details>
  <summary><code>public function getOptionInt(string $group, string $key): int</code></summary>

<br/>
Returns a trait option declared as an integer
<br/><br/>

</details>

<details>
  <summary><code>public function getOptionResolver(): TraitOptionResolverInterface</code></summary>

<br/>
Returns the resolver of the options this context's traits declare
<br/><br/>

</details>

<details>
  <summary><code>public function getOptionResolverFactory(): TraitOptionResolverFactoryInterface</code></summary>

<br/>
Returns the resolver factory, creating a standalone one on first use
<br/><br/>

</details>

<details>
  <summary><code>public function getOptionString(string $group, string $key): string</code></summary>

<br/>
Returns a trait option declared as a string
<br/><br/>

</details>

<details>
  <summary><code>public function getRandom(): RandomGeneratorInterface</code></summary>

<br/>
Returns the backend's random generator
<br/><br/>

</details>

<details>
  <summary><code>public function httpBareClient(array $options = []): AbstractBrowser</code></summary>

<br/>
Returns a one-off browser that carries no scenario state
<br/><br/>

</details>

<details>
  <summary><code>public function httpDetachedClient(array $options = []): AbstractBrowser</code></summary>

<br/>
Returns a one-off browser that acts as the scenario's visitor
<br/><br/>

</details>

<details>
  <summary><code>public function httpPageClient(): AbstractBrowser</code></summary>

<br/>
Returns the browser the Mink session drives
<br/><br/>

</details>

<details>
  <summary><code>public function httpRestSession(): Session</code></summary>

<br/>
Returns the Mink session the REST, JSON and XML steps read
<br/><br/>

</details>


[//]: # (END)
