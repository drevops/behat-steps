---
title: Mocking external services
sidebar_position: 8
description: Replace the external service your Drupal site calls with a mock API server for 1 scenario, queue its replies and check the requests your site sent.
---

<!-- cspell:ignore apiserver phpserver -->

# Mocking external services

Follow this guide to test an integration, such as a CRM or a payment provider, without calling the real service. It's for developers whose Drupal site calls an external API and who have a working Behat suite. By the end, you have a scenario that submits a form and checks the request your site sent to the CRM.

The scenario combines 2 parts:

- `ApiServerContext`, from the `drevops/behat-phpserver` package, runs a mock API server. The server replies with the responses you queue and records every request it receives.
- The step `the config :name with the key :key has the value :value` sets the service's URL in your site's config to the address of that server. Behat Steps restores the config when the scenario ends.

## Before you begin

Make sure you have the following:

- A Behat suite whose `FeatureContext` extends `DrupalContext`, as the [quick start](../quick-start.md) sets up.
- An integration that reads the service's URL from config. If yours has the URL in its code, [change that first](#the-url-is-fixed-in-code).

The example's form is at `/contact-us`. It sends the visitor's email address to the CRM at the `base_url` of `my_crm.settings`.

## Set up the mock server

To add the mock server to your suite:

1. In your project's root, install the package:

   ```bash
   composer require --dev drevops/behat-phpserver:^3.1
   ```

2. In `behat.php`, import the context:

   ```php
   use DrevOps\BehatPhpServer\ApiServerContext;
   ```

3. Register the context in your suite, beside the contexts you already have:

   ```php
   $suite = (new Suite('default'))
     ->withPaths('%paths.base%/tests/behat/features')
     ->addContext(FeatureContext::class)
     ->addContext(MinkContext::class)
     ->addContext(ApiServerContext::class, [
       'host' => '127.0.0.1',
       'port' => 8889,
     ]);
   ```

With these settings, the server answers only on `127.0.0.1`, so your site has to run where Behat runs: both on your machine, or both in 1 container. For any other setup, see [Behat and the site run in different containers](#behat-and-the-site-run-in-different-containers).

## Write the scenario

The `@apiserver` tag starts the server before the scenario and stops it afterward. Queue the response before the step that makes your site call the service.

To test the form:

1. Create `tests/behat/features/crm.feature` with the following content:

   ```gherkin
   Feature: CRM

     @apiserver
     Scenario: A contact form submission reaches the CRM
       Given the config "my_crm.settings" with the key "base_url" has the value "http://127.0.0.1:8889"
       And the API will respond with JSON and 201 code:
         """
         {"id": "123"}
         """
       When I visit "/contact-us"
       And I fill in "Email" with "jane@example.com"
       And I press "Send"
       Then I should see "Your message has been sent."
       And the API server should have received a "POST" request to "/contacts" with JSON:
         """
         {"email": "jane@example.com"}
         """
   ```

2. Replace the config name, the form and the request with those of your integration.
3. Run the scenario, and confirm that the summary reads `1 scenario (1 passed)`:

   ```bash
   vendor/bin/behat tests/behat/features/crm.feature
   ```

The last step passes when the request body holds every key and value you list. The body can hold other keys too. When no request matches, the step fails and lists the requests or bodies the server received.

To test how your site handles an outage, queue an error in place of the `201` response:

```gherkin
And the API will respond with:
  """
  {"code": 503, "reason": "Service Unavailable"}
  """
```

The package's [step definitions](https://github.com/drevops/behat-phpserver#-step-definitions) also cover responses from files, request headers and request counts.

## Limits to plan for

The following 4 cases need more than the example shows.

### Behat and the site run in different containers

The server runs in Behat's container, and the site can't reach it at `127.0.0.1`. Set `host` to `0.0.0.0`, so the server accepts requests from other containers:

```php
->addContext(ApiServerContext::class, [
  'host' => '0.0.0.0',
  'port' => 8889,
])
```

Then use the host name of Behat's container in the config step. In a Docker Compose project where Behat runs in the `cli` service, the step reads:

```gherkin
Given the config "my_crm.settings" with the key "base_url" has the value "http://cli:8889"
```

The server has no authentication, so keep port `8889` inside the containers' network.

### `settings.php` overrides the URL

A value set through `$config` in `settings.php` wins over the stored value that the config step changes. Your site then keeps calling the URL from `settings.php`. To catch this, check the value your site uses, right after the config step:

```gherkin
Then the config "my_crm.settings" with the key "base_url" should have the effective value "http://127.0.0.1:8889"
```

If the check fails, change `settings.php` so it doesn't set the override in the environment that runs your tests.

### A page sends several requests

The server replays responses in the order you queued them, whatever path a request asks for. Every request uses up 1 response. If your client requests an access token from the same server before it sends the data, queue the token response first.

When the queue is empty, the server replies with status `500` and the message `No responses in queue`.

If a page calls 2 services in an unpredictable order, each service's client can get the response meant for the other. Point only 1 of the 2 clients at the server, and switch the other integration off for that scenario.

### The URL is fixed in code

The config step can't redirect a client that has the service's URL in its code. Read the URL from config instead:

```php
$base_url = $this->config('my_crm.settings')->get('base_url');

$this->httpClient->request('POST', $base_url . '/contacts', [
  'json' => ['email' => $email],
]);
```

Set the real URL as the value of `base_url` in your site's config, so the site works as before outside your tests.

## What's next

- [Configuration steps](../drupal-steps/config.md) lists every step that sets or checks config.
- [REST APIs](../web-steps/rest.md) covers the opposite direction: requests your scenario sends to your site's own API.
- The [`drevops/behat-phpserver` README](https://github.com/drevops/behat-phpserver#readme) lists every option of `ApiServerContext`.
