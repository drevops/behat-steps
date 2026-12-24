---
title: Extending the step vocabulary
sidebar_label: Step vocabulary
sidebar_position: 1
description: Write steps of your own on the helpers, override a trait's seams and a context's HTTP client, declare options for a trait of your own and follow the rules Behat applies when a context composes or overrides steps and hooks.
---

# Extending the step vocabulary

The step vocabulary is the step and helper traits under `src/Steps` and the 3 contexts that compose them: `WebRawContext`, `WebContext` and `DrupalContext`. [Usage](../guides/usage.md) explains how to use it as it ships. This page covers what you add on top:

- Steps of your own.
- Overrides for what no option reaches.
- Options for a trait of your own.
- The rules Behat applies when your context composes or overrides what it inherits.

You'll need it when a flow deserves a step in your project's own words, or a trait needs a value its options can't give it.

## Writing a step of your own

A step of your own is a method with a Behat step attribute on a context of your own, built on the same helpers the shipped steps call. [HELPERS.md](../../../HELPERS.md) lists every one of them, and the [quick start](../quick-start.md#7-add-a-step-of-your-own) shows where the class lives and how Behat finds it. [Contexts](../guides/contexts.md#your-own-steps-in-traits-of-your-own) shows how to group your steps into traits of your own, and [Anatomy of a trait](../architecture/anatomy-of-a-trait.md) walks through a trait with options and hooks.

An AI coding agent can write the step for you with the `create-behat-step` skill, which ships with the package. The skill writes the step on the public helpers, in a trait your `FeatureContext` uses. [Writing tests with AI assistants](../guides/ai-assistants.md#write-a-step-of-your-own) shows how to run it.

If you write your own Drupal steps, compose the helper trait for the concern they touch. `EntityLifecycleTrait` brings entity creation and the `AfterScenario` pass that removes what was created:

```php
<?php

use Behat\Step\When;
use DrevOps\BehatSteps\Backend\Entity\EntityStub;
use DrevOps\BehatSteps\WebRawContext;
use DrevOps\BehatSteps\Steps\Helper\Drupal\EntityLifecycleTrait;

class SpecContext extends WebRawContext {

  use EntityLifecycleTrait;

  #[When('I publish a page titled :title')]
  public function publish(string $title): void {
    $this->entityLifecycleCreateNode(new EntityStub('node', 'page', [
      'title' => $title,
    ]));
  }

}
```

`WebRawContext` also composes 4 of the web helper traits (`LastStepTrait`, `RequestHeadersTrait`, `SavedValueTrait` and `StringTrait`), so your own step definitions reach them on `$this`. A step trait that composes 1 of those helper traits as well shares its state with the context.

### Register what it creates

The `entityLifecycleCreate*()` helpers register each entity they create, so the end-of-scenario pass in [Automatic cleanup](../guides/usage.md#automatic-cleanup) deletes it. A step that creates an entity through a capability directly registers the entity itself. It passes `entityLifecycleRegister()` the stub the capability returned and the key its entity type stores the ID under, such as `mid` for a media item:

```php
$stub = new EntityStub('media', 'document', ['name' => 'Annual report']);
$created = $this->backendFor(ContentCapabilityInterface::class)
  ->createEntity($stub);
$this->entityLifecycleRegister($created, 'mid');
```

### Save a value for later steps

To let later steps use a value your step has, save it with `savedValueSet()`:

```php
#[When('I save the ID of the current order as :name')]
public function orderSaveId(string $name): void {
  $this->savedValueSet($name, $this->orderGetCurrentId());
}
```

`orderGetCurrentId()` stands for a method of your own that returns a string. [Reuse a value in later steps](../guides/usage.md#reuse-a-value-in-later-steps) covers how the `{{ name }}` token resolves.

If a step of your own runs its argument as code, add the `#[KeepSavedValueTokens]` attribute from `DrevOps\BehatSteps\Extension\Call\Attribute` to it. The step then receives each token as written, so you can escape the value before you use it.

### A step that sends its own request

[HTTP clients](../guides/http-clients.md) covers the 4 clients a step sends its own requests through.

A domain step that needs a response without disturbing the page uses the detached client, as the shipped traits do. The detached client starts with no history, so pass it an absolute URL:

```php
#[Then('the sitemap should list the path :path')]
public function sitemapAssertListsPath(string $path): void {
  $browser = $this->httpDetachedClient();
  $browser->request('GET', $this->locatePath('/sitemap.xml'));
  $content = $browser->getInternalResponse()->getContent();

  if (!str_contains($content, $this->locatePath($path))) {
    $message = sprintf('The sitemap does not list the path "%s".', $path);
    throw new ExpectationException($message, $this->getSession()->getDriver());
  }
}
```

The page stays where the scenario left it. The detached client fetches the sitemap as the scenario's visitor, so the step works behind basic auth or a login.

## Go further than the options

An option covers the values a trait expects to vary. For anything else, override the trait's own seam in your context:

```php
class UiContext extends WebRawContext {

  use ModalTrait;

  public function modalGetSelectors(): array {
    return ['.acme-dialog'];
  }

}
```

In a `FeatureContext` that extends `WebContext` or `DrupalContext`, override the same seam by redeclaring the method, without repeating any Behat attribute:

```php
class FeatureContext extends WebContext {

  public function modalGetSelectors(): array {
    return ['.acme-dialog'];
  }

}
```

An override replaces the resolution entirely, so the option, the `steps` default and any tag no longer reach that value. [HELPERS.md](../../../HELPERS.md) lists every seam a context can override.

### A context override: a flaky staging server

A context also overrides how its traits send their own requests. `getHttpClientFactory()` returns the factory behind the detached and bare clients and the default REST session, as [How a step reaches each client](../guides/http-clients.md#how-a-step-reaches-each-client) describes.

Decorate the transport in the context, and every client the factory builds retries a failed request:

```php
use DrevOps\BehatSteps\DrupalContext;
use DrevOps\BehatSteps\Extension\Http\HttpClientFactoryInterface;
use Symfony\Component\HttpClient\RetryableHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class FeatureContext extends DrupalContext {

  public function getHttpClientFactory(): HttpClientFactoryInterface {
    return parent::getHttpClientFactory()->withTransport(
      static fn(HttpClientInterface $transport): HttpClientInterface
        => new RetryableHttpClient($transport),
    );
  }

}
```

That covers downloads, the hreflang check, the engine fetch and the requests of the REST steps for every trait in that context. The decorator receives the shared transport, so the site's settings still apply. Page requests aren't affected, because Mink builds the page client.

To leave the REST steps out, [declare a Mink session named `rest`](../guides/http-clients.md#where-the-settings-come-from), which skips the factory. Without that session, the first context to send a REST request builds it, and the session lasts for the run. So in a run with several contexts, that context's factory serves them all.

`RetryableHttpClient` retries a request up to 3 times. Its default strategy retries a request that failed in transit only for an idempotent method such as `GET`. It retries a 423, 425, 429, 502 or 503 response whatever the method, so a `POST` a step sends can reach the server twice, as `When I send a REST "POST" request to "/api/orders"` can. For a context whose steps send writes, pass `RetryableHttpClient` a `GenericRetryStrategy` that limits those status codes to `GenericRetryStrategy::IDEMPOTENT_METHODS`.

## Declare options for a trait of your own

A configurable trait of your own declares each option as a `DrevOps\BehatSteps\Extension\Config\Option` returned from a `<prefix>ConfigSchema()` method, where `<prefix>` is the prefix the trait's other members carry:

```php
protected function acmeConfigSchema(): array {
  return [
    new Option(
      'enabled',
      default: TRUE,
      description: 'Whether the Acme hook runs.',
    ),
    new Option(
      'wait_timeout',
      default: 5000,
      description: 'How long to wait, in milliseconds.',
      tags: ['slow' => 30000],
    ),
  ];
}
```

The declared default carries the option's type, and your trait reads it at that type with `getOptionBool()`, `getOptionInt()`, `getOptionFloat()`, `getOptionString()` or `getOptionArray()`. A default of `NULL` names no type, and `getOption()` reads it. `tags` maps a tag, without its `@`, to the value it sets, so `@slow` on a scenario or its feature sets `wait_timeout` to 30000.

Behat Steps finds the method by its name, so the trait needs no registration. The group is the method's prefix in snake case: `acmeConfigSchema()` declares the `acme` group, and its options resolve through the layers [Trait options](../guides/configuration.md#trait-options) lists, from `steps` and the context's `config` to the tags.

## The rules that govern composition

Behat's attribute inheritance works in opposite directions for a trait that's composed and a class that's extended:

| What the project does | Result |
| --- | --- |
| Registers 2 contexts composing the same trait | Fatal, `RedundantStepException` |
| A subclass re-composes a trait its parent already has | Fatal, every step in it registers twice |
| A subclass overrides an inherited step, no attribute | Works, the subclass body runs, the step text and `#[KeepSavedValueTokens]` are inherited |
| A subclass overrides an inherited step and repeats the attribute | Fatal, the pattern registers twice |
| A subclass overrides an inherited step with a different pattern | Both patterns register, both run the subclass body |
| A composed trait's method is redeclared without the attribute | The step is silently removed |
| A composed trait is aliased `as protected` and the attribute redeclared | Works, wraps the original |
| A subclass overrides an inherited hook, no attribute | Works, the subclass body runs |
| A subclass overrides an inherited hook and repeats the attribute | Runs twice, silently |

The last row is the least discoverable: `HookRepository` doesn't deduplicate, so a hook whose attribute is repeated on the override fires once for the parent declaration and once for the subclass one. Override an inherited hook without repeating its attribute.

## Where to next

- [Scenario styles](../guides/scenario-styles.md) explains when a domain step pays off, and when the shipped vocabulary is the better fit.
- [Extending the extension layer](extension.md) covers replacing the services behind these helpers for every context at once.
- [Extending the backend layer](backend.md) covers the field handlers and creation aliases an entity you create passes through.
