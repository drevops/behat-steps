---
title: "Caches and cron - Drupal steps"
sidebar_label: "Caches and cron"
sidebar_position: 4
description: "Invalidate Drupal caches, check page caching and run cron."
custom_edit_url: null
---

# Caches and cron

`DrevOps\BehatSteps\Steps\Drupal\CacheTrait` - [Source](../../../src/Steps/Drupal/CacheTrait.php), [Example](../../../tests/behat/features/drupal_cache.feature), [Helpers](../../../HELPERS.md#drupalcachetrait)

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

## Prerequisites

| Prerequisite | Capability |
| --- | --- |
| A backend in the scenario's list provides "CacheCapabilityInterface" | `CacheCapabilityInterface` |

## Options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `cache.page_cache_bin` | string | `'page'` | - | The cache bin that holds Drupal's internal page cache, which the steps clearing the page cache for a path delete entries from. The Drush backend empties the whole bin. |

## Steps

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
