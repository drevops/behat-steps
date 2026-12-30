---
title: HTTP clients
sidebar_position: 7
description: The 4 clients a step sends its own requests through, where their settings come from and how to change them.
---

<!-- cspell:ignore Metatag -->

# HTTP clients

Most steps read the page the Mink session holds. A few send HTTP requests of their own from PHP:

- `FileDownloadTrait` downloads a file.
- `MetatagTrait` fetches the hreflang alternates of a page.
- `AccessibilityTrait` fetches its engine script and the XML sitemap its sitemap steps read.
- `AccessTrait` requests the pages its steps list, to read the status code of each.
- `PageHealthTrait` fetches an XML sitemap and its pages, the paths its redirect step checks and `robots.txt`.
- `RestTrait` sends API requests, and the JSON and XML steps read their responses.
- `JsonTrait` fetches the documents that a JSON schema refers to by URL.

Every one of those requests goes through 1 of 4 clients. This page covers which is which, where their settings come from and how to change them.

Read it when your site needs special connection settings, such as a self-signed certificate or a proxy. Read it also when you write a step that sends a request of its own.

This page uses 3 terms that [CONTRIBUTING.md](../../../CONTRIBUTING.md#backend-browser-driver-and-http-client) defines for the whole codebase:

- A backend is Drupal, Drush or Blackbox under `src/Backend`, reached with `backendFor()`. This page doesn't cover backends.
- A browser driver is Mink's driver behind the session: BrowserKit, Selenium2 or Chrome. A step reaches it through an adapter with `browserDriverFor()`. [Browsers](browsers.md) compares the 3.
- An HTTP client is 1 of the 4 clients that [The 4 clients](#the-4-clients) describes. None of them is a backend or a browser driver.

## The 4 clients

Each client starts from a different state, and its response goes to a different place:

| Client | `WebRawContext` method | What it starts with | Its response | Used by |
| --- | --- | --- | --- | --- |
| REST | `httpRestSession()` | A Mink session of its own, with no cookies and the `base_url` basic-auth credentials, or its own options when declared | Stays in the REST session for the REST, JSON and XML steps | `RestTrait`, `JsonTrait`, `XmlTrait` |
| Page | `httpPageClient()` | The Mink session's own browser, with its cookies, history and credentials | Becomes the page | None |
| Detached | `httpDetachedClient()` | A fresh browser holding the scenario's identity: the session's cookies, the headers steps set, the basic-auth credentials | Stays inside the step | `AccessTrait`, `FileDownloadTrait`, `PageHealthTrait`, the hreflang return-link check in `MetatagTrait` and the sitemap fetch in `AccessibilityTrait` |
| Bare | `httpBareClient()` | A fresh browser with an empty cookie jar and the `base_url` basic-auth credentials | Stays inside the step | The engine fetch in `AccessibilityTrait` and the schema document fetch in `JsonTrait` |

`httpRestSession()` returns a Mink session, and the other 3 return BrowserKit's `AbstractBrowser`. Each one sends a request with the same `request()` call, from a different starting state:

```php
// REST: the response stays in the REST session.
$client = $this->httpRestSession()->getDriver()->getClient();
$client->request('POST', $url, [], [], $server, $body);

// Page: the response becomes the page.
$this->httpPageClient()->request('POST', $url, [], [], $server, $body);

// Detached: a separate instance carrying the scenario's identity.
$browser = $this->httpDetachedClient();
$browser->request('GET', $url);
$content = $browser->getInternalResponse()->getContent();

// Bare: a blank instance with the site settings and no cookies.
$browser = $this->httpBareClient(['timeout' => $timeout]);
$browser->request('GET', $engine_url);
```

Pick the client by what the response is for:

- If API steps assert against the response, use the REST session. It runs beside the browser under every browser driver, so the browser keeps its page and its login.
- If the response has to become the browser's page, use the page client. Only a BrowserKit session has one. Under Selenium or Chrome, `httpPageClient()` throws `UnsupportedDriverActionException`, because a real browser has no PHP client.
- If the request is the visitor's own but its response isn't the page, use the detached client. A file behind a login and another page to compare against are 2 examples.
- If the request isn't the visitor's at all, such as a script from a CDN or a third-party service, use the bare client.

`request()` takes no connection options, so pass a different timeout to `httpDetachedClient()` or `httpBareClient()`, as the bare example does. Those options merge over the site's.

## Where the settings come from

Connection settings come from the `browserkit_http` sessions, and per-trait settings from the `steps` options. Select the diagram to zoom in.

[![Where HTTP client settings come from: the browserkit_http session's options reach the page client through Mink and the detached and bare clients and the REST session through 1 shared transport, a declared rest session keeps its own options, and the steps options reach the detached and bare clients per request](http-client-settings.svg#gh-light-mode-only)](http-client-settings.svg)
[![Where HTTP client settings come from: the browserkit_http session's options reach the page client through Mink and the detached and bare clients and the REST session through 1 shared transport, a declared rest session keeps its own options, and the steps options reach the detached and bare clients per request](http-client-settings.dark.svg#gh-dark-mode-only)](http-client-settings.dark.svg)

Connection settings are `http_client_parameters` on a `browserkit_http` session. They're the Symfony HttpClient options Mink documents, such as `verify_peer`, `proxy`, `resolve`, `headers` and `timeout`. `BehatStepsExtension` registers its own factory for the `browserkit_http` browser driver with Mink's extension. The factory extends Mink's own and keeps its configuration tree. It receives each session's options when Mink builds that session. The factory builds the session on a client of its own, as Mink does, so the page client applies the options to every host.

The factory also records the options. `BehatStepsExtension` turns them into 1 shared transport, the `behat_steps.http_client` service. The REST session and the detached and bare clients send through it. So a setting that lets the page load also lets the download and the API request through.

To give the REST session settings of its own, such as for an API on another host, declare a Mink session named `rest`. Give `rest` a BrowserKit browser driver such as `browserkit_http`, even when the browser runs on Selenium or Chrome. A step that sends a REST request fails when `rest` runs on any other browser driver. The REST, JSON and XML steps then use that session, with its own options in place of the shared transport:

```php
'default_session' => 'default',
'sessions' => [
  'default' => ['browserkit_http' => [
    'http_client_parameters' => ['verify_peer' => FALSE],
  ]],
  'rest' => ['browserkit_http' => [
    'http_client_parameters' => [
      'timeout' => 60,
      'auth_basic' => ['api', 'secret'],
    ],
  ]],
],
```

Set `default_session`, because Mink otherwise picks the first session as the browser's. A declared `rest` session sends the `base_url` credentials to the site's own host only, and its own `auth_basic` or `auth_bearer` option replaces them. Put any credentials another host needs in its options.

As with stock Mink, you register only Mink's own extension and `BehatStepsExtension`. `BehatStepsExtension` registers the factory.

Per-trait settings live under `behat_steps: steps` and apply to each request a step makes:

| Option | Default | Applies to |
| --- | --- | --- |
| `file_download.timeout` | `120` | How long each download may wait for data, in seconds |
| `file_download.max_duration` | `600` | How long each download may take in total, redirects included, in seconds. `0` sets no limit |
| `file_download.max_size` | `512` | The largest download, in megabytes after decompression. `0` sets no limit |
| `accessibility.fetch_timeout` | `10` | How long each attempt at fetching the engine may wait for data, in seconds |
| `accessibility.fetch_attempts` | `3` | How many times the engine fetch is attempted |
| `rest.trusted_hosts` | `[]` | The hosts beside the site that a REST request may [take its headers and body to](#what-the-rest-session-carries) |

Both timeouts are idle timeouts: a slow download that keeps receiving data never hits one. The hreflang return-link check waits up to 30 seconds for data from each alternate.

### Size and time limits

The detached client, the bare client and the default REST session stop at 512 MB of decompressed data and at 600 seconds. A redirect doesn't restart the clock. A response above either limit, or one that doesn't fit in PHP's `memory_limit`, fails the step. An HTML or XML page can fit when parsing it doesn't. Its text is then complete, but it has no elements to find, so raise `memory_limit` to parse it.

To allow a larger or slower download, raise `file_download.max_size` or `file_download.max_duration`. For the other requests, set `max_duration` in the `http_client_parameters` of the `browserkit_http` session. A client you build yourself takes `max_duration` and `'extra' => ['max_size' => $bytes]` among its options. `0` removes the limit, so use it only for a site you trust.

Page visits and a declared `rest` session keep the limits of their own `http_client_parameters`, where Symfony sets none by default.

### The rules the clients follow

- The page client applies the settings to every host, as stock Mink does. It's Mink's own client, so a redirect to a single sign-on provider on another domain gets the same `verify_peer`, `proxy` and `headers` as the site. So does a visit to another domain of a multi-domain site.
- The detached and bare clients apply them to the site only. The options reach a request whose scheme, host and port match `base_url`. Credentials in the URL and the letter case of the host don't matter. A request to any other host gets Symfony's defaults plus the step's own options, such as its timeout. So `verify_peer: false` for a staging site leaves certificate checks on a CDN in place. A header meant for the site stays off every other host.
- A proxy that every host needs belongs in the environment. Symfony reads `HTTPS_PROXY`, `HTTP_PROXY` and `NO_PROXY` for any request that carries no `proxy` option. When a suite reaches the internet only through a proxy, set those variables. The accessibility engine's fetch from the CDN then goes through that proxy too.
- A step's own options win over the site's. A download from the site waits `file_download.timeout` for data even when the session declares a `timeout` of its own.
- The detached and bare clients follow up to 20 redirects. A step can set a lower limit, as `FileDownloadTrait` does.
- A `base_url` without a host applies the options to every request, and the detached client sends no step headers or credentials.
- A suite without a `browserkit_http` session sends every request with Symfony's defaults and the step's own options.
- Every `browserkit_http` session except `rest` has to declare the same options. A suite can declare several named sessions on the `browserkit_http` browser driver, but the detached and bare clients send with 1 set of options. When the sessions differ, Behat stops at startup, so no set of options wins silently. Key order doesn't count as a difference. This suite fails:

  ```php
  'sessions' => [
    'default' => ['browserkit_http' => [
      'http_client_parameters' => ['verify_peer' => FALSE],
    ]],
    'slow' => ['browserkit_http' => [
      'http_client_parameters' => ['timeout' => 60],
    ]],
    'selenium2' => ['selenium2' => []],
  ],
  ```

  Behat stops with this error:

  ```text
  The 2 "browserkit_http" sessions declare different "http_client_parameters".
  Behat Steps sends its own requests with 1 set of connection options, so give
  every "browserkit_http" session the same options, apart from a session named
  "rest".
  ```

## How the `base_url` credentials are sent

A `base_url` can hold a user name and a password, as in `https://user:pass@staging.example.com`. The 4 clients and every `browserkit_http` session send them in an `Authorization` header, through Symfony's `auth_basic` option. The current URL, the browser's history and the `Referer` header leave them out. Encode a special character in them, such as `%40` for `@`.

The credentials reach every request to the scheme, host and port of `base_url`. That includes an absolute URL in a step, a link and a redirect that comes back from another host. These cases differ:

- An `auth_basic` or `auth_bearer` option under `http_client_parameters` replaces them, except on the detached client and the default REST session.
- An `Authorization` header set by a step replaces both. In a `browserkit_http` session, the header stops at a redirect to another scheme, host or port, unless the [`credential_hosts` option](#what-the-browser-session-carries) lists that host. The detached client sends the header to the site's own host only, whatever the list holds.
- A URL with the credentials of another user keeps them, and the request sends those instead.
- A host with characters outside ASCII keeps the credentials in the URL. To send them as an option, write the host in its encoded form, which starts with `xn--`.

Selenium and Chrome have no such option, so they open `base_url` with the credentials in it.

## What the detached client carries

The detached client sends what makes the site recognize the scenario's visitor:

- The session's cookies. They're read through the browser driver's cookie capability, so they come across under BrowserKit, Selenium and Chrome alike. Before the scenario opens a page, the session has none.
- The headers the steps set: the `X-Config-No-Override` header `ConfigOverrideTrait` sets, and the header the credentials step records.
- Basic-auth credentials, from the `base_url` userinfo (`https://user:pass@staging.example.com`) or from `I am using basic authentication with the username :username and the password :password`. That step hands the credentials to the browser driver, which can't return them. So the step also records them as an `Authorization` header for the detached client. An `Authorization` header a step set takes precedence over the credentials.

Headers and credentials go to the site's own host only. Each cookie goes [where a browser would send it](#where-a-cookie-goes). While an iframe of another site is selected, the browser reports the iframe's cookies, and the client leaves them out. A download link or an hreflang alternate on another domain gets a request with none of the scenario's identity. So a multi-domain site whose other domains sit behind the same basic auth returns 401 on those domains.

## What the browser session carries

The browser session has the same credentials and step headers as the detached client. Without further settings, BrowserKit and Chrome send both to every host the scenario visits. On a redirect to another host, BrowserKit drops the `Authorization` header but still sends the others. When BrowserKit sends a `Referer` header to another scheme, host or port, it holds only the scheme and host of the last page. In Chrome, the referrer policy of the page decides.

To keep both on your site, set the `credential_hosts` option to a list. An empty list means the site only, matched by the scheme, host and port of `base_url`:

```php
->withExtension(new Extension(BehatStepsExtension::class, [
  'credential_hosts' => [],
]))
```

When several hosts sit behind the same basic auth, list the others:

```php
->withExtension(new Extension(BehatStepsExtension::class, [
  'credential_hosts' => ['www.example.com', 'files.example.com'],
]))
```

An entry is a whole host name, and it matches every scheme and port of that host. Write a host with characters outside ASCII in its encoded form, which starts with `xn--`, both in the list and in `base_url`. Behat stops at startup on any other form. The rule covers a direct visit, a link, a form and each hop of a redirect, so a visitor sent to a single sign-on provider and back carries the credentials on your site only.

Here's what each browser driver does with a list:

- BrowserKit sends any other host only what the browser sets itself.
- Chrome adds the headers to each request for a covered host, scripts and images included. The browser holds each of those requests until PHP answers, and PHP answers only while a step talks to the browser. So during a fixed wait, such as `I wait for 5 seconds`, a request the page starts can stay on hold until the wait ends. Wait for an element or a text instead. The Chrome session needs `dmore/chrome-mink-driver` 2.11.2 or newer, and Behat stops at startup on an older one.
- Selenium2 can't send step headers, and the browser itself keeps the credentials in `base_url` on that site. A list changes nothing, so a listed host doesn't receive the credentials either.
- On any other browser driver that sends request headers, Behat stops at startup, because the headers can't be limited.

The option leaves these alone:

- The `http_client_parameters` of a session, which are connection settings. A `headers` or `auth_basic` value there still goes to every host.
- A session named `rest`, which can belong to an API on another host.
- The detached client, which sends headers and credentials to the site's own host only, whatever the list holds.

## Where a cookie goes

Behat Steps scopes a cookie by the rules a browser follows, whether it's sent by the detached client, the REST session or a `browserkit_http` session:

- A cookie without a `Domain` attribute goes to the exact host that set it. A cookie from `example.com` doesn't reach `files.example.com`. A cookie that `the cookie :name has the value :value` sets has this scope too.
- A cookie with a `Domain` attribute goes to that domain and its subdomains. With `Domain=example.com`, a cookie from `www.example.com` reaches `example.com` and `files.example.com`.
- A cookie with the `Secure` flag goes over HTTPS only.

A cookie whose `Domain` attribute doesn't cover the host that sent it is ignored, and so is one for a top-level domain such as `com`. A browser also rejects a public suffix of several labels, such as `co.uk`, which Behat Steps doesn't recognize, so it accepts such a cookie.

When a download from a subdomain returns 401 or 403 although the visitor is logged in, check the `Domain` attribute of the site's session cookie: a browser wouldn't send the cookie there either.

## What the REST session carries

The REST session calls an API, so it carries no browser cookies. The browser keeps its login. Each REST request carries the following, and the first item wins when 2 set the `Authorization` header:

1. The headers from `the REST header :name has the value :value` and its JSON path variants, sent with REST requests only.
2. The headers the other steps set, such as the `Authorization` header the credentials step records and the `X-Config-No-Override` header.
3. The basic-auth credentials from the `base_url` userinfo, sent to the site's own host only. In place of these credentials, a declared `rest` session sends its own `auth_basic` or `auth_bearer` option.

A request follows up to 20 redirects, and 1 more fails the step. A redirect to another site, or from HTTPS to HTTP, gets no request body and only the `Accept` and `Accept-Language` headers. The same site is the same scheme, host and port, with or without `www.`, and a redirect from HTTP to HTTPS on the default ports stays on it. A subdomain or another port is another site. A redirect to another scheme, host or port drops the `Authorization` and `Cookie` headers, even when it stays on the site, as from `example.com` to `www.example.com`.

A URL can hold a saved value, as in `{{ next_url }}`. When the saved value sends the request to another site, the request carries only the `Accept`, `Accept-Language` and `Content-Type` headers. The headers and credentials that a declared `rest` session configures stay out too. A request with a body or a table of query parameters fails instead of being sent. A query that you write after the token, as in `{{ next_url }}?page=2`, is part of the URL and goes to the other site, so write no secret there. To send every header and the body, write the host in the step: `https://api.example.com/{{ path }}`.

When the site redirects API requests to another host you trust, or returns URLs on one, list that host:

```php
->withExtension(new Extension(BehatStepsExtension::class, [
  'steps' => ['rest' => ['trusted_hosts' => ['api.example.com']]],
]))
```

An entry is a whole host name without a scheme, a port or a wildcard. A listed host receives the request's headers, credentials and body on every port, so list only hosts that may see them. Going from HTTPS to HTTP still drops them, and a redirect to a listed host drops the `Authorization` and `Cookie` headers.

A request carries 1 `Authorization` header. A site behind basic auth whose API also requires `Authorization: Bearer ...` gets only the bearer token, so the basic-auth layer has to let the API paths through.

## JavaScript scenarios: the sidecar client

In a `@javascript` scenario, 3 things talk to the site:

[![The sidecar client: in a JavaScript scenario, visits, clicks and AJAX go through the browser, while a file download or the hreflang check goes through the detached client in PHP, and the REST, JSON and XML steps go through the REST session in PHP](http-client-sidecar.svg#gh-light-mode-only)](http-client-sidecar.svg)
[![The sidecar client: in a JavaScript scenario, visits, clicks and AJAX go through the browser, while a file download or the hreflang check goes through the detached client in PHP, and the REST, JSON and XML steps go through the REST session in PHP](http-client-sidecar.dark.svg#gh-dark-mode-only)](http-client-sidecar.dark.svg)

The browser makes the page's requests, and its capabilities or flags configure them. Some steps still send requests from PHP while the scenario runs. In the browser, the response would land out of PHP's reach, or the browser would leave the page. `FileDownloadTrait` is the clearest case: it reads the browser's cookies and downloads the file itself. The REST steps send their API requests through the REST session, so the browser keeps its page.

Those PHP requests take their settings from `http_client_parameters`, which only a `browserkit_http` session holds. A JavaScript-only suite that tests a site with a self-signed certificate needs settings in 2 places:

- `acceptInsecureCerts` in the browser's capabilities, so the browser accepts the certificate.
- `verify_peer: false` and `verify_host: false` on a `browserkit_http` session, so PHP accepts it too.

Declare that session even if no scenario browses with it, because the requests that steps send from PHP need it. Mink builds every session it's given, and building the session hands the options over:

```php
->withExtension(new Extension(MinkExtension::class, [
  'base_url' => 'https://staging.example.com',
  'default_session' => 'selenium2',
  'javascript_session' => 'selenium2',
  'sessions' => [
    'selenium2' => ['selenium2' => [
      'wd_host' => 'http://localhost:4444/wd/hub',
    ]],
    'browserkit_http' => ['browserkit_http' => ['http_client_parameters' => [
      'verify_peer' => FALSE,
      'verify_host' => FALSE,
    ]]],
  ],
]))
```

## Where content lives

Each kind of content lives in its own place:

- The page lives in the Mink session: the browser's DOM under JavaScript, the last response under BrowserKit. Page visits and the page client replace it, and page assertions read it.
- The API response lives in the REST session. Only the next REST request replaces it, and only the REST, JSON and XML steps read it. A REST request never touches the page.
- The downloaded file lives in `FileDownloadTrait`'s own state. Only the next download replaces it, and only the `the downloaded file ...` steps read it. A download never writes to the session.
- The hreflang alternates, the XML sitemap, the accessibility engine and the JSON schema documents live only inside the step that fetches them. They're discarded when that step ends.

So a scenario can mix page steps and download steps freely:

```text
When I visit "/reports"                       writes the page (browser DOM)
And I download the file from the link "CSV"   writes the downloaded file
Then the downloaded file should contain:      reads the downloaded file
And I should see "Reports"                    reads the page, still /reports
```

After a download, `Then the response status code should be 200` still reads the page's response. The download step checks its own status and fails on 400 or higher.

## How a step reaches each client

The page client is a browser capability, the REST session is a Mink session, and the other 2 come from a factory:

[![How a step reaches each HTTP client: httpPageClient() resolves a browser capability that only BrowserKit provides, httpRestSession() returns the rest Mink session, declared or built on first use, while httpDetachedClient() and httpBareClient() ask the HTTP client factory for a fresh browser](http-client-methods.svg#gh-light-mode-only)](http-client-methods.svg)
[![How a step reaches each HTTP client: httpPageClient() resolves a browser capability that only BrowserKit provides, httpRestSession() returns the rest Mink session, declared or built on first use, while httpDetachedClient() and httpBareClient() ask the HTTP client factory for a fresh browser](http-client-methods.dark.svg#gh-dark-mode-only)](http-client-methods.dark.svg)

- Whether a page client exists depends on the browser driver, so `httpPageClient()` resolves `HttpClientCapabilityInterface` through `browserDriverFor()`, like any other capability. The BrowserKit adapter provides it; the Selenium2 and Chrome adapters don't.
- `httpRestSession()` returns the Mink session named `rest`. When the configuration declares none, the first call builds a session on a `createDetached()` browser with no cookies, from the context's `getHttpClientFactory()`, and registers it with Mink. Mink resets the session before each scenario, declared or not, so its cookies last for 1 scenario.
- The detached and bare clients exist under every browser driver, so no capability has to resolve them. `HttpClientFactoryInterface` builds them. The context initializer injects the `behat_steps.http_client_factory` service into `WebRawContext`, as it injects the option resolver factory. The scenario's identity reaches the factory as an `HttpIdentity` value object: the cookies with their domains, the URL they were read from, the headers and the credentials.

`HttpClientFactoryInterface` declares 3 methods:

```php
interface HttpClientFactoryInterface {

  public function createBare(array $options = []): AbstractBrowser;

  public function createDetached(
    HttpIdentity $identity,
    array $options = [],
  ): AbstractBrowser;

  public function withTransport(callable $decorator): static;

}
```

Traits never call the factory. They call `httpRestSession()`, `httpPageClient()`, `httpDetachedClient()` or `httpBareClient()`, so the choice is visible where it's made. A context Behat hasn't initialized, such as one built by hand in a unit test, builds a standalone factory on first use. That factory applies no connection options.

## Changing it

The following sections go from the lightest change to the heaviest.

### Configuration: a staging site with a self-signed certificate behind Docker's DNS

Take a staging site with a self-signed certificate and a name that only Docker resolves. To reach it, accept the certificate and pin the name to the container's address on the `browserkit_http` session:

```php
->withExtension(new Extension(MinkExtension::class, [
  'base_url' => 'https://staging.example.com',
  'sessions' => [
    'default' => ['browserkit_http' => ['http_client_parameters' => [
      'verify_peer' => FALSE,
      'verify_host' => FALSE,
      'resolve' => ['staging.example.com' => '172.18.0.5'],
    ]]],
  ],
]))
```

On Behat 3, set the same in `behat.yml`:

```yaml
default:
  extensions:
    Behat\MinkExtension:
      base_url: https://staging.example.com
      sessions:
        default:
          browserkit_http:
            http_client_parameters:
              verify_peer: false
              verify_host: false
              resolve:
                staging.example.com: 172.18.0.5
```

Page visits, downloads and the hreflang check all reach the container and accept its certificate. The accessibility engine's fetch from the CDN gets none of these settings, because the bare client applies them only to `base_url`.

### A per-trait option: an export that takes minutes to generate

A server that takes longer than 120 seconds to start sending an export fails the download. Raise the timeout for the whole profile. When the whole download can take longer than 600 seconds, raise `max_duration` too:

```php
->withExtension(new Extension(BehatStepsExtension::class, [
  'steps' => ['file_download' => ['timeout' => 900, 'max_duration' => 1800]],
]))
```

To change it for 1 context only, pass it through that context's `config` argument, like every other [trait option](configuration.md#context-constructor-arguments).

### Changes in code

The extending guides cover the changes in code:

- Extending the step vocabulary has [a context that retries a flaky server](../extending/steps.md#a-context-override-a-flaky-staging-server) and [a step of your own that sends a request](../extending/steps.md#a-step-that-sends-its-own-request).
- Extending the extension layer covers [replacing the client factory for every context at once](../extending/extension.md#the-http-client-factory-and-browser-adapters).
