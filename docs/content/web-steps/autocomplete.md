---
title: "Autocomplete fields - Web steps"
sidebar_label: "Autocomplete fields"
sidebar_position: 2
description: "Type in autocomplete fields and pick from their suggestions."
custom_edit_url: null
---

# Autocomplete fields

`DrevOps\BehatSteps\Steps\Web\AutocompleteTrait` - [Source](../../../src/Steps/Web/AutocompleteTrait.php), [Example](../../../tests/behat/features/autocomplete.feature), [Helpers](../../../HELPERS.md#autocompletetrait)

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

## Options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `autocomplete.timeout` | integer | `5` | - | The longest time, in seconds, the autocomplete steps wait for a suggestion to appear. |

## Steps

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
