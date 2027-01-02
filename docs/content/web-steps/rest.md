---
title: "REST APIs - Web steps"
sidebar_label: "REST APIs"
sidebar_position: 30
description: "Test REST APIs with lightweight steps."
custom_edit_url: null
---

# REST APIs

`DrevOps\BehatSteps\Steps\Web\RestTrait` - [Source](../../../src/Steps/Web/RestTrait.php), [Example](../../../tests/behat/features/rest.feature), [Helpers](../../../HELPERS.md#resttrait)

>  Test REST APIs with lightweight steps.
>  - Set HTTP headers for subsequent requests, literally or from a JSON path
>  in the last response.
>  - Send requests with any HTTP method (GET, POST, PUT, PATCH, DELETE), with
>  a body written inline or read from a fixture file.
>  - Send form fields, multipart fields with files, and query parameters.
>  - Assert the response status code, headers, body content and time.
>  
>  Requests go through the `rest` Mink session, apart from the browser's: they
>  carry no browser cookies, and the browser keeps its page. The JSON and XML
>  steps read the same session.
>  <br/><br/>
>  To fake an external API that the site itself calls, see
>  [Mocking external services](https://behat-steps.drevops.com/guides/mocking-services).
>  <br/><br/>
>  The JSON path header steps require the optional `softcreatr/jsonpath`
>  package: `composer require --dev softcreatr/jsonpath:^2.0`.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:RestTrait`.

## Options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `rest.enabled` | boolean | `TRUE` | `@behat-steps-skip:RestTrait` | If `TRUE`, clears the REST headers before each scenario. If `FALSE`, they aren't cleared, which changes nothing, because Behat builds a new context for each scenario and its headers start empty. |
| `rest.trusted_hosts` | map | `[]` | - | The hosts, besides the site itself, that keep the headers, the credentials and the body of a REST request when a saved value or a redirect takes the request there. The site is the scheme, host and port the request starts from, with or without `www.`, so list a subdomain, or the host itself when it uses another port. An entry is a whole host name, without a scheme, a port, a path or a wildcard, and it matches every port. Every listed host receives the API tokens and the data of the suite, so list only hosts you control. A redirect to another scheme, host or port drops the `Authorization` and `Cookie` headers even when the list holds its host. A change from HTTPS to HTTP drops the other credentials and the body too, whatever the list holds. |

## Steps

<details>
  <summary><code>@Given the REST header :name has the value :value</code></summary>

<br/>
Set a REST header for subsequent requests
<br/><br/>

```gherkin
Given the REST header "Accept" has the value "application/json"
Given the REST header "Authorization" has the value "Bearer abc123"
```

</details>

<details>
  <summary><code>@Given the REST header :name has the value from the JSON path :path</code></summary>

<br/>
Set a REST header to the value at a JSON path in the last REST response
<br/><br/>

```gherkin
Given the REST header "X-Session-Id" has the value from the JSON path "$.session_id"
```

</details>

<details>
  <summary><code>@Given the REST header :name has the value from the JSON path :path with the prefix :prefix</code></summary>

<br/>
Set a REST header to a prefix and the value at a JSON path
<br/><br/>

```gherkin
Given the REST header "Authorization" has the value from the JSON path "$.access_token" with the prefix "Bearer "
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url</code></summary>

<br/>
Send a REST request to a URL
<br/><br/>

```gherkin
When I send a REST "GET" request to "/api/resource"
When I send a REST "DELETE" request to "/api/resource/1"
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the body:</code></summary>

<br/>
Send a REST request to a URL with a body
<br/><br/>

```gherkin
When I send a REST "POST" request to "/api/resource" with the body:
  """
  {"name": "example"}
  """
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the body from the file :filename</code></summary>

<br/>
Send a REST request to a URL with a body read from a fixture file
<br/><br/>

```gherkin
When I send a REST "POST" request to "/api/import" with the body from the file "items.xml"
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the following form fields:</code></summary>

<br/>
Send a REST request to a URL with URL-encoded form fields
<br/><br/>

```gherkin
When I send a REST "POST" request to "/api/profile" with the following form fields:
  | name         | Jane |
  | address[zip] | 3000 |
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the following multipart fields:</code></summary>

<br/>
Send a REST request to a URL with multipart fields, files included
<br/><br/>

```gherkin
When I send a REST "POST" request to "/api/documents" with the following multipart fields:
  | title  | Report      |
  | author | @@jane      |
  | file   | @report.pdf |
```

</details>

<details>
  <summary><code>@When I send a REST :method request to :url with the following query parameters:</code></summary>

<br/>
Send a REST request to a URL with query parameters
<br/><br/>

```gherkin
When I send a REST "GET" request to "/api/items" with the following query parameters:
  | page         | 2    |
  | filter[type] | book |
```

</details>

<details>
  <summary><code>@When I print the last REST response</code></summary>

<br/>
Print the last REST response
<br/><br/>

```gherkin
When I print the last REST response
```

</details>

<details>
  <summary><code>@Then the REST response status code should be :code</code></summary>

<br/>
Assert the REST response status code
<br/><br/>

```gherkin
Then the REST response status code should be 200
Then the REST response status code should be 404
```

</details>

<details>
  <summary><code>@Then the REST response status code should be in the group :group</code></summary>

<br/>
Assert the REST response status code is in a group
<br/><br/>

```gherkin
Then the REST response status code should be in the group "success"
Then the REST response status code should be in the group "client error"
```

</details>

<details>
  <summary><code>@Then the REST response should arrive in less than :seconds second(s)</code></summary>

<br/>
Assert the REST response arrived in less than a number of seconds
<br/><br/>

```gherkin
Then the REST response should arrive in less than 2 seconds
```

</details>

<details>
  <summary><code>@Then the REST response should be empty</code></summary>

<br/>
Assert the REST response has an empty body
<br/><br/>

```gherkin
Then the REST response should be empty
```

</details>

<details>
  <summary><code>@Then the REST response should contain :value</code></summary>

<br/>
Assert the REST response contains text
<br/><br/>

```gherkin
Then the REST response should contain "success"
```

</details>

<details>
  <summary><code>@Then the REST response should contain the header :name</code></summary>

<br/>
Assert the REST response contains a header
<br/><br/>

```gherkin
Then the REST response should contain the header "Content-Type"
```

</details>

<details>
  <summary><code>@Then the REST response should not contain the header :name</code></summary>

<br/>
Assert the REST response does not contain a header
<br/><br/>

```gherkin
Then the REST response should not contain the header "Set-Cookie"
```

</details>

<details>
  <summary><code>@Then the REST response header :name should be :value</code></summary>

<br/>
Assert a header of the REST response has an exact value
<br/><br/>

```gherkin
Then the REST response header "Content-Type" should be "application/json"
```

</details>

<details>
  <summary><code>@Then the REST response header :name should contain :value</code></summary>

<br/>
Assert a header of the REST response contains a value
<br/><br/>

```gherkin
Then the REST response header "Content-Type" should contain "application/json"
```

</details>

<details>
  <summary><code>@Then the REST response header :name should not contain :value</code></summary>

<br/>
Assert a header of the REST response does not contain a value
<br/><br/>

```gherkin
Then the REST response header "Cache-Control" should not contain "public"
```

</details>
