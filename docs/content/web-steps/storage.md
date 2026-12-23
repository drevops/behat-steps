---
title: "Browser storage - Web steps"
sidebar_label: "Browser storage"
sidebar_position: 4
description: "Set, remove and assert the browser's local and session storage items."
custom_edit_url: null
---

# Browser storage

`DrevOps\BehatSteps\Steps\Web\StorageTrait` - [Source](../../../src/Steps/Web/StorageTrait.php), [Example](../../../tests/behat/features/storage.feature), [Helpers](../../../HELPERS.md#storagetrait)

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

## Options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `storage.enabled` | boolean | `TRUE` | `@behat-steps-skip:StorageTrait` | If `TRUE`, removes the local and session storage items a scenario set after it ends. If `FALSE`, the browser keeps them. |

## Steps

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
