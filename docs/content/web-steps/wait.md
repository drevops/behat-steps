---
title: "Waits - Web steps"
sidebar_label: "Waits"
sidebar_position: 33
description: "Wait for time to pass, AJAX to finish or the page to change."
custom_edit_url: null
---

# Waits

`DrevOps\BehatSteps\Steps\Web\WaitTrait` - [Source](../../../src/Steps/Web/WaitTrait.php), [Example](../../../tests/behat/features/wait.feature), [Helpers](../../../HELPERS.md#waittrait)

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

## Options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `wait.enabled` | boolean | `TRUE` | `@behat-steps-skip:WaitTrait` | If `TRUE`, waits for AJAX before and after every step of a `@javascript` scenario whose text, outside its quoted values, holds `follow`, `press`, `click`, `submit` or `attach`. If `FALSE`, only the wait steps wait. |
| `wait.ajax_timeout` | integer | `5` | - | The longest time, in seconds, to wait for jQuery's AJAX calls and animations and Drupal's AJAX requests to finish, in the automatic waits and in `I wait for AJAX to finish`. |
| `wait.timeout` | integer | `5` | - | The longest time, in seconds, the steps that wait for an element, a text or a path wait when they name no number of seconds. On a browser driver that cannot run JavaScript they check the page once instead. |

## Steps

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
