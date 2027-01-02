---
title: "JSON responses - Web steps"
sidebar_label: "JSON responses"
sidebar_position: 15
description: "Assert JSON responses with path, document and schema checks."
custom_edit_url: null
---

# JSON responses

`DrevOps\BehatSteps\Steps\Web\JsonTrait` - [Source](../../../src/Steps/Web/JsonTrait.php), [Example](../../../tests/behat/features/json.feature), [Helpers](../../../HELPERS.md#jsontrait)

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

## Steps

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
