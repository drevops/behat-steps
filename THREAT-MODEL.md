# Threat model: Behat Steps
<!-- threat-model-format: 1 -->

## System
Behat Steps is a PHP library of Behat step definitions. Its backend layer creates and reads Drupal data in-process or through Drush.
Consumers install it with Composer under `require-dev` and run it from the command line against their own test environments, never in production.
A developer or a CI job operates it, with shell access to the machine that runs the suite. The site under test is a local, CI or shared test environment (assumed), and it can hold a copy of real data (assumed).
`src/`, `skills/`, `STEPS.md`, `HELPERS.md` and `MIGRATION.md` ship in the Composer package. `.gitattributes` marks `tests/`, `scripts/`, `docs/`, `docs.php` and the tooling configuration `export-ignore`, so they don't ship.
GitHub Actions tests every pull request and publishes the documentation site. Packagist publishes a release from its Git tag (assumed).

## Principals
- P1 Site under test: the site the suite reads, including content other people wrote to it. Controls: response bodies, headers, redirects, downloaded files and log entries. Trusted for: nothing.
- P2 Pull request author: anyone who opens a pull request on GitHub. Controls: the code that CI runs. Trusted for: nothing until a maintainer merges the change.
- P3 Suite author: the developer who writes the feature files, the contexts and `behat.php`. Controls: step arguments, options, tags and the backends. Trusted for: running code and shell commands on the machine that runs the suite.
- P4 Maintainer: the people who merge and release. Controls: `main`, the maintenance branches, the release tags and the repository secrets. Trusted for: everything in this repository.
- P5 CI log reader: anyone who can read the output of a suite run, which on a public project is everyone (assumed). Controls: nothing. Trusted for: nothing.

## Assets
- A1 The machine that runs the suite: its files and its shell, under the account of P3 or of the CI job.
- A2 Credentials of the suite: basic-auth credentials, session cookies, request headers and the passwords of the users a scenario creates.
- A3 The site under test: its data, its users and its configuration.
- A4 The release: a malicious change in the package runs on the machine of every consumer.

## Wanted
- W1 A response, header or file from the site under test that writes, overwrites or deletes a file outside the directory a step writes to. Where: S2. Why: `SECURITY.md` names it as in scope.
- W2 Data from the site under test that runs a command or PHP code on the machine that runs the suite. Where: S1, S2, S3. Why: `SECURITY.md` names it as in scope.
- W3 A step that sends the credentials, cookies or headers of the suite to another host, such as after a redirect. Where: S4. Why: `SECURITY.md` names data exposed outside the test environment as in scope.
- W4 An XML response that reads a local file or sends a network request through an external entity. Where: S1. Why: it exposes data outside the test environment (assumed).
- W5 A pull request that reads a repository secret or changes a release. Where: S5. Why: a changed release reaches every consumer (assumed).

## Not wanted

## Validation
- V1 A finding names the principal that controls the input, the step or helper that reads it and the path to the harmful operation (assumed).
- V2 P3 already runs code on the machine. A finding that needs a hostile feature file or `behat.php` shows how a less trusted principal supplies it (assumed).
- V3 `SECURITY.md` asks for a minimal Behat scenario that shows the issue. Run it with `ahoy test-bdd <path>`.

## Surfaces
### S1 Response parsing and reports
- paths: `src/Steps/Web/XmlTrait.php`, `src/Steps/Web/JsonTrait.php`, `src/Steps/Web/MetatagTrait.php`, `src/Steps/Web/AccessibilityTrait.php`, `src/Steps/Web/DiagnosticsTrait.php`, `src/Steps/Web/WaitTrait.php`, `src/Steps/Web/AutocompleteTrait.php`, `src/Steps/Web/FieldTrait.php`, `src/Steps/Drupal/MediaLibraryTrait.php`, `src/Steps/Web/PageHealthTrait.php`, `src/Steps/Web/AccessTrait.php`, `src/Steps/Helper/Web/PageFetchTrait.php`, `src/Steps/Web/ElementTrait.php`, `src/Steps/Helper/Web/DialogTrait.php`, `src/Steps/Helper/Web/HeadingTrait.php`, `src/Steps/Helper/Web/PageChangeTrait.php`, `src/Steps/Helper/Web/PageTrait.php`, `src/Steps/Helper/Web/RestResponseTrait.php`, `src/Steps/Helper/Web/RobotsTrait.php`, `src/Steps/Helper/Web/SitemapTrait.php`, `src/Extension/Output/**`
- reached by: P1
- input: response bodies, page markup, accessibility findings, the YAML file of accepted violations that P3 names in `accessibility.baseline_file`, XML sitemaps, `robots.txt` rules, redirect locations and image sources, and the page text, URL, element visibility and pending AJAX URLs a wait reads, autocomplete suggestions, WYSIWYG content and the errors of the media library. A wait only compares those values or names them in a failure message. A failed REST status or empty body assertion quotes up to 200 characters of the body, without control characters, and a failed media library step quotes the errors of the dialog the same way. The JSON document steps compare a whole response body with a document from P3. A failure names the keys and values that differ, with control characters escaped. Each `@pattern:...@` regular expression comes from P3, and the response is only the text it matches. The dialog steps compare the messages a page passes to `alert()`, `confirm()` and `prompt()`, and a failed one quotes every recorded message without control characters. The page title steps read the `<title>` markup, and a failed one quotes the title without control characters. The heading level step compares the text, `role` and `aria-level` of page elements, and the text order step compares the page text, and a failed one names only the values from P3. Every page a scenario with a dialog step acts on, including a page of another host, can read the configured confirmation and prompt answers.
- invariants:
  - I1 Validating a response against a DTD resolves no external entity: the entity loader returns NULL and `LIBXML_NONET` is set. Enforced: `src/Steps/Web/XmlTrait.php` `xmlAssertResponseMatchesDtd`.
  - I2 Every value from a page or from the accessibility baseline file is escaped before it enters the HTML or JUnit accessibility report. Enforced: `src/Steps/Web/AccessibilityTrait.php` `accessibilityRenderIssueList`, `accessibilityRenderJunit`, `accessibilityRenderAggregate`.
  - I18 A failure message raised through this package, and the text a print step or the diagnostics write, holds no control character except a line feed and a tab, and no line that a CI runner reads as a command. A failure message also holds no credentials of a URL and no hash of a one-time login link, and neither does the rest of the text Behat prints for the failure at any verbosity or the reason of a skipped page in an accessibility report. Enforced: `src/Extension/Output/OutputSanitizer.php`, `src/Extension/Output/FailureStringer.php`, `src/Extension/Call/FailureMessageFilter.php`, `src/Steps/Web/AccessibilityTrait.php` `accessibilityAssessPages`, `accessibilitySanitizeResult`.
  - I19 A JSON schema names another document only where P3 writes the reference. A document it loads refers only to the sites that the schema names. An XSD or RelaxNG schema that holds a saved value loads no other document. Enforced: `src/Steps/Web/JsonTrait.php` `jsonRequireWrittenReferences`, `jsonCreateSchemaRetriever`, `src/Steps/Web/XmlTrait.php` `xmlValidateSchema`.
  - I11 Reading a sitemap loads no network resource and substitutes no entity: `LIBXML_NONET` is set and `LIBXML_NOENT` isn't. Enforced: `src/Steps/Helper/Web/SitemapTrait.php` `sitemapParse`.
- sinks: `DOMDocument::loadXML()`, `DOMDocument::loadHTML()`, report files

### S2 Files on the machine that runs the suite
- paths: `src/Steps/Helper/Web/FixtureDirectoryTrait.php`, `src/Steps/Web/FileDownloadTrait.php`
- reached by: P1, P3
- input: fixture paths, and the headers and body of a download
- invariants:
  - I3 A fixture path resolves only to a file inside the directory the Mink `files_path` parameter names. Enforced: `src/Steps/Helper/Web/FixtureDirectoryTrait.php` `fixtureDirectoryFindFile`.
  - I20 The name of a downloaded file holds no directory, and the download directory is created for each scenario, open to its owner only. Enforced: `src/Steps/Web/FileDownloadTrait.php` `fileDownloadParseHeaders`, `fileDownloadPrepareTempDir`.
  - I21 A saved value in a file path, a CSV file path, a file URI or a file field adds no URL scheme, absolute path or `..` segment, and fills no file input. One that starts a file path names a fixture or a managed file, one that starts a file URI fails the step, and one in the URI of a file to create names no file that the site already has. That includes the attach and fill steps of Mink's `MinkContext`. A Selenium session types each line that can hold a saved value, and every login credential, as text. The BrowserKit and Chrome drivers set a value without reading a file. On any other browser driver that doesn't implement `TextInputDriverInterface`, a step that fills a form field takes no saved value, a login takes no credential that is a file path or can hold a saved value, and an append to a WYSIWYG field with content fails without JavaScript. A credential that a project's own PHP code reads from the site isn't recognized. Enforced: `src/Extension/Call/SavedValueValidator.php` `requireRelativePath`, `startsPath`, `requireTextInput`, `requireTypedText`, `requireTypedCredential`, `src/Extension/Registry/SavedValueRegistry.php` `mayHoldSavedValueOfScenario`, called through `src/Steps/Helper/Web/SavedValueTrait.php` and by `src/Extension/Call/SavedValueFilter.php` `validateMinkStep`, `src/Extension/Browser/Driver/TextInputSelenium2Driver.php` `setValue`, `src/Extension/Auth/Authenticator.php` `fillLoginField`, `src/Steps/Web/FieldTrait.php` `fieldAppendWysiwyg`, `src/Steps/Drupal/FileTrait.php` `fileRequireUnusedUri` and `src/Steps/Helper/Drupal/FixtureFileTrait.php` `fixtureFileExpandSavedCell`.
  - I22 A multipart field sends a file only when P3 writes the `@`. Enforced: `src/Steps/Web/RestTrait.php` `restCreatePartValue`.
  - I4 A ZIP assertion reads the entry names of a downloaded archive and extracts nothing. Enforced: `src/Steps/Web/FileDownloadTrait.php` `fileDownloadZipHasEntry`.
- sinks: `file_put_contents()`, recursive removal of the `file_download.temp_dir` directory, a multipart REST request that sends a fixture file (`restSendMultipartFields` in `src/Steps/Web/RestTrait.php`), a browser upload that sends a fixture file (`mediaLibraryUploadFile` in `src/Steps/Drupal/MediaLibraryTrait.php`)

### S3 Commands and the Drupal backends
- paths: `src/Steps/Web/CommandTrait.php`, `src/Backend/**`, `src/Steps/Drupal/**`, `src/Steps/Helper/Drupal/EntityLifecycleTrait.php`, `src/Steps/Helper/Drupal/FixtureFileTrait.php`, `src/Steps/Helper/Drupal/QueryTrait.php`, `src/Steps/Helper/Web/SavedValueTrait.php`, `src/Extension/Call/**`, `src/Extension/Registry/SavedValueRegistry.php`
- reached by: P1, P3
- input: the command of a step, the arguments of a Drush command, the log entries the site stored, the recipients, subject, body, headers and attachment names of the email it sent, and the field values it stored with the labels, account names and file URIs of the entities they reference, which the field assertions only compare or name in a failure message, and the user, role, permission and entity names of an access check, which only reads, the `X-Drupal-Cache` and `X-Drupal-Dynamic-Cache` response headers, which the page cache assertions quote in a failure message without control characters, and saved values. A step argument, table cell or multi-line text with a `{{ name }}` token can hold a saved value, which P1 controls when it came from the site.
- invariants:
  - I5 A Drush command runs from an argument list without a shell, so an argument can't add a command. A positional argument that Drush would read as an option fails the step. Enforced: `src/Backend/Drupal/DrushBackend.php` `runProcess`, `src/Backend/Drupal/Drush/Commands.php` `drush`.
  - I6 The variables of a log entry are unserialized with `allowed_classes` set to `FALSE`. Enforced: `src/Backend/Drupal/Core/Core.php`, the `unserialize()` call.
  - I12 A saved value reaches the shell only through an environment variable, as 1 word that isn't an option. A token after a command substitution, shell arithmetic, a here-document or a `$'` quote, in a numeric comparison of `[[ ]]`, in an array subscript, in `let`, in an integer variable, as a variable name for `unset`, `test -v` or `printf -v`, or inside `${ }`, fails the step. So does a value that isn't digits in a command that evaluates a variable as arithmetic or as a variable name. Enforced: `src/Steps/Web/CommandTrait.php` `commandBindSavedValues`, and `src/Extension/Call/SavedValueFilter.php` `keepsTokens` for a step that a context overrides.
  - I13 A saved value can't add a word or an option to a Drush command. Enforced: `src/Steps/Drupal/DrushTrait.php` `drushQuoteSavedValues`.
  - I16 A cache tag, which can hold a saved value, can't add an option to `drush cache:tags`. Enforced: `src/Backend/Drupal/Drush/Commands.php` `cacheInvalidateTags`.
  - I23 A saved value in a field cell adds no value, column or reference syntax. Enforced: `src/Steps/Helper/Drupal/EntityLifecycleTrait.php` `entityLifecycleParseFields` and, for a compound cell of a file field, `src/Steps/Helper/Drupal/FixtureFileTrait.php` `fixtureFileExpandSavedCell`. Both put placeholders in place of the saved values through `src/Steps/Helper/Web/SavedValueTrait.php` `savedValueExtract`.
  - I33 A password reaches Drush through the standard input of the process, never through an argument. The code that reads it is constant. When the command receives no input, the step fails. Enforced: `src/Backend/Drupal/Drush/Commands.php` `changePassword`, `src/Backend/Drupal/DrushBackend.php` `drushResultWithInput`.
  - I24 A Drush user command selects the account by its ID when the stub holds one, and rejects a name with a comma otherwise. Enforced: `src/Backend/Drupal/Drush/Commands.php` `buildUserLookup`.
  - I29 On Drush 14 and later, some operations send generated PHP to `php:eval` on the site under test. A module name enters that code only through `var_export()` and a limit only as an integer, so a saved value adds no code. Enforced: `src/Backend/Drupal/Drush14/Commands.php` `searchIndexItems`, `src/Backend/Drupal/Drush15/Commands.php` `moduleIsEnabled`, `moduleIsPresent`.
  - I30 The Drush backend changes its binary only to the `dr` beside it, and only after the binary printed nothing but the Drush 15 notice. `dr` runs against the codebase it's installed in, and a site alias fails. Enforced: `src/Backend/Drupal/DrushBackend.php` `drushResult`, `resolveDoctorBinary`, `getSiteArguments`.
  - I14 A saved value isn't scanned again for `{{ name }}` tokens. Enforced: `src/Extension/Registry/SavedValueRegistry.php` `split`.
  - I15 Saved values are cleared before each scenario. Enforced: `src/Extension/Listener/BackendListener.php` `prepareScenarioBackends`.
- sinks:
  - `proc_open()` with a shell in `commandExecute`, which runs a command that P3 writes. P1 can supply a saved value in it.
  - `Process::run()`
  - Drupal's entity, configuration and state APIs. `TestmodeTrait` switches the site's test mode, which on Testmode 3 also applies the config overrides that the site owner declares in `settings.php`. A `@behat-steps-entity-cleanup:` tag that P3 writes makes the teardown delete every entity of the named type with an ID above the highest one before the scenario, including one that another user or a parallel run created on the site (A3) in the meantime.

### S4 HTTP clients and authentication
- paths: `src/Extension/Http/**`, `src/Extension/ServiceContainer/Driver/BrowserKitFactory.php`, `src/WebRawContext.php`, `src/Extension/Auth/**`, `src/Extension/Browser/AllowedHostsTrait.php`, `src/Extension/Browser/Driver/**`, `src/Steps/Web/BasicAuthTrait.php`, `src/Steps/Web/RestTrait.php`, `src/Steps/Web/PageHealthTrait.php`, `src/Steps/Web/AccessTrait.php`, `src/Steps/Helper/Web/PageFetchTrait.php`, `src/Steps/Helper/Web/SitemapTrait.php`
- reached by: P1
- input: redirects and links the site returns, and a saved value used as the URL of `I send a REST :method request to :url` or `I visit :path`
- invariants:
  - I7 When the base URL names a host, a detached client sends the scenario's headers and credentials to that host only. Enforced: `src/Extension/Http/HttpClientFactory.php` `createDetached`.
  - I31 A `browserkit_http` session and a bare, detached or REST client send the credentials in the base URL as an option to the scheme, host and port of the base URL only, and leave them out of the URL of each request. The URL keeps them when the host of the base URL has characters outside ASCII. An `Authorization` header doesn't follow a redirect to another origin, and a redirect from another host to the site adds the base URL credentials only. Enforced: `src/Extension/Http/HttpClientFactory.php` `withSiteCredentials`, `src/Extension/Http/SiteHttpBrowser.php` `request`.
  - I8 A detached client sends each of the session's cookies to the exact host it was read from, or to every host its `Domain` attribute covers, which can include sibling hosts. It holds none when that host is unknown, leaves out the cookies of a selected iframe of another host and sends a `Secure` cookie over HTTPS only. Enforced: `src/Extension/Http/HttpClientFactory.php` `cookieJar`, `src/Extension/Http/ScopedCookieJar.php` `filterByHost`, `src/WebRawContext.php` `httpIdentity`.
  - I25 A redirect of a REST request to another site, or from HTTPS to HTTP, carries no body and only the headers that negotiate content. A request that a saved value takes to another site carries only those and `Content-Type`, and fails when it has a body or a table of query parameters. A site is a scheme, host and port, where `www.` doesn't count and HTTP on port 80 may become HTTPS on port 443. The `rest.trusted_hosts` option adds hosts and is empty by default. A listed host receives the headers, the credentials and the body on every port, but no `Authorization` header on a redirect. Enforced: `src/Steps/Web/RestTrait.php` `restFollowRedirects`, `restHasSavedSite`, `restIsTrustedSite`, `restSendContent`.
  - I34 A response to a bare or detached client, a download or the default REST session can't exceed 512 MB after decompression or the free PHP memory, or take longer than 600 seconds with its redirects, unless P3 raises the limit. A page visit and a declared `rest` session have no such limit. Enforced: `src/Extension/Http/LimitedHttpClient.php` `request`, `src/Extension/Http/HttpClientFactory.php` `limit`, `src/Steps/Web/FileDownloadTrait.php` `fileDownloadProcess`.
  - I27 With the `allowed_hosts` option set, the login types credentials only on a page of the base URL's host or a listed one, and an email link to any other host isn't opened. The browser follows redirects on its own, so a redirect chain that ends on another host fails the step afterward, and one that only passes through another host isn't detected. The login checks the page again right before it types the password and right before it submits the form, so a script has only the time of 1 browser call to move the page. The option is off by default. Enforced: `src/Extension/Browser/AllowedHostsTrait.php` `visitAllowedHost`, `src/Extension/Auth/Authenticator.php` `login`.
  - I32 With the `credential_hosts` option set, a `browserkit_http` or Chrome session sends the basic-auth credentials and the step headers only to the scheme, host and port of the base URL and to the listed hosts, on every hop of a redirect. A redirect to a listed host then keeps the `Authorization` header, which I31 drops without the option. A session named `rest` and the `http_client_parameters` of a session aren't limited. The option is off by default, and both sessions then send them to every host a scenario visits, and the step headers to every host it's redirected to. Enforced: `src/Extension/Http/CredentialScope.php` `covers`, `src/Extension/Http/ScopedHttpBrowser.php` `request`, `doRequest`, `src/Extension/Browser/Driver/ScopedChromePage.php` `processResponse`, `src/Extension/ServiceContainer/BehatStepsExtension.php` `limitSessionDriver`.
  - I28 A `browserkit_http` session and a bare, detached or REST client ignore a received cookie whose `Domain` attribute doesn't cover the host that sent it, or names another single-label domain. A public suffix of several labels, such as `co.uk`, isn't recognized. Enforced: `src/Extension/Http/ScopedCookieJar.php` `updateFromSetCookie`, `resolveDomain`.
- sinks: outgoing HTTP requests

### S5 CI and release
- paths: `.github/workflows/**`, `scripts/**`, `docs.php`, `docs/scripts/**`, `docs/src/versions.js`, `composer.json`
- reached by: P2, P4
- input: the code of a pull request into `main` or a maintenance branch, the repository's tags, which decide the 2 versions the documentation site is built from, and the built documentation site, which passes from the build job to the deployment job as an artifact of the same workflow run
- invariants:
  - I9 Every workflow sets `permissions: {}` at the top, and each job lists the permissions it needs. Enforced: `.github/workflows/lint.yml` `permissions`, `.github/workflows/test.yml` `permissions`.
  - I10 No workflow runs on `pull_request_target`, so a pull request from a fork gets no repository secret. Enforced: `.github/workflows/lint.yml` `on`, `.github/workflows/test.yml` `on`.
  - I26 Composer plugins run without the package token, and the Ahoy binary is checked against a pinned checksum. Enforced: `.github/workflows/lint.yml` `lint`, `.github/workflows/test.yml` `test`, `browser-kit`.
  - I27 A job that runs npm package code holds no write permission and no secret, and a job that deploys the documentation site runs actions only. Enforced: `.github/workflows/test.yml` `docs`, `docs-deploy`, `.github/workflows/release-docs.yml` `build`, `deploy`.
- sinks: `scripts/install-site.php`, which drops every table of the fixture database that `scripts/provision.php` names, repository secrets, the Netlify and GitHub Pages deployments, the draft release

### S6 Test servers of the suite
- paths: `behat.php`, `docker-compose.yml`
- reached by: other containers on the networks of the `cli` container
- input: HTTP requests to the static file server on port 8888 and the mock API server on port 8889, neither of which authenticates a client
- invariants:
  - I12 Docker Compose lists both ports under `expose` only, so neither is published on the host. Every published port binds to `127.0.0.1`. Enforced: `docker-compose.yml` `cli`.
- sinks: the recorded requests and queued responses of the running scenario, and the fixture files

### S7 Browser state
- paths: `src/Steps/Web/CookieTrait.php`, `src/Steps/Web/StorageTrait.php`, `src/Steps/Helper/Web/OriginTrait.php`, `src/Extension/Browser/Adapter/**`
- reached by: P1, P3
- input: the current URL after redirects, cookie attributes, `Set-Cookie` headers and storage values. The teardown of the cookie and storage steps can visit `<origin>/robots.txt` on each origin where a scenario set state.
- invariants:
  - I16 The name and value of a storage item enter the evaluated script only through `json_encode()`, and the storage area is `local` or `session`. Enforced: `src/Steps/Web/StorageTrait.php` `storageSet`, `storageCall`, `storageGetExpression`.
  - I17 An origin holds no credentials of the URL it was read from. Enforced: `src/Steps/Helper/Web/OriginTrait.php` `originFind`.
- sinks: the browser's cookie jar and storage, page script evaluation, failure messages

## Global invariants
- G1 A log entry from the site under test never becomes an object. Enforced: `src/Backend/Drupal/Core/Core.php`, the `unserialize()` call.
