---
title: "Cookies - Web steps"
sidebar_label: "Cookies"
sidebar_position: 5
description: "Set, remove and assert browser cookies."
custom_edit_url: null
---

# Cookies

`DrevOps\BehatSteps\Steps\Web\CookieTrait` - [Source](../../../src/Steps/Web/CookieTrait.php), [Example](../../../tests/behat/features/cookie.feature), [Helpers](../../../HELPERS.md#cookietrait)

>  Set, remove and assert browser cookies.
>  - Set or remove a cookie, such as a dismissed banner or a chosen region.
>  - Assert cookie existence and values with exact or partial matching.
>  - Assert the `Secure`, `HttpOnly` and `SameSite` attributes of a cookie.
>  - Remove every cookie a step set after the scenario.
>  
>  A cookie belongs to a site, so visit a page of the site before a step that
>  sets or removes one. The site receives the cookie from the next page load.
>  <br/><br/>
>  The Chrome browser driver reports all 3 attributes. Over HTTP, BrowserKit
>  reports `Secure` only for a cookie that the last response set. Selenium2
>  reports `SameSite` only when it is `Strict`, because a browser returns its
>  default for a cookie without the attribute. A step that needs an attribute
>  the driver cannot report fails as unsupported.
>  <br/><br/>
>  Skip processing with tag: `@behat-steps-skip:CookieTrait`.

## Options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `cookie.enabled` | boolean | `TRUE` | `@behat-steps-skip:CookieTrait` | If `TRUE`, removes the cookies a scenario set after it ends. If `FALSE`, only the reset of the browser session between scenarios removes cookies. |

## Steps

<details>
  <summary><code>@Given the cookie :name has the value :value</code></summary>

<br/>
Set a cookie for the site of the open page
<br/><br/>

```gherkin
Given the cookie "region" has the value "vic"
```

</details>

<details>
  <summary><code>@Given the cookie :name does not exist</code></summary>

<br/>
Remove a cookie from the site of the open page
<br/><br/>

```gherkin
Given the cookie "region" does not exist
```

</details>

<details>
  <summary><code>@Then the cookie :name should exist</code></summary>

<br/>
Assert that a cookie exists
<br/><br/>

```gherkin
Then the cookie "session_id" should exist
```

</details>

<details>
  <summary><code>@Then the cookie :name with the value :value should exist</code></summary>

<br/>
Assert that a cookie exists with a specific value
<br/><br/>

```gherkin
Then the cookie "language" with the value "en" should exist
```

</details>

<details>
  <summary><code>@Then the cookie :name with a value containing :partial_value should exist</code></summary>

<br/>
Assert that a cookie exists with a value containing a partial value
<br/><br/>

```gherkin
Then the cookie "preferences" with a value containing "darkmode" should exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name should exist</code></summary>

<br/>
Assert that a cookie with a partial name exists
<br/><br/>

```gherkin
Then a cookie with a name containing "session" should exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name and the value :value should exist</code></summary>

<br/>
Assert that a cookie with a partial name and value exists
<br/><br/>

```gherkin
Then a cookie with a name containing "user" and the value "admin" should exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name and a value containing :partial_value should exist</code></summary>

<br/>
Assert that a cookie with a partial name and partial value exists
<br/><br/>

```gherkin
Then a cookie with a name containing "user" and a value containing "admin" should exist
```

</details>

<details>
  <summary><code>@Then the cookie :name should not exist</code></summary>

<br/>
Assert that a cookie does not exist
<br/><br/>

```gherkin
Then the cookie "old_session" should not exist
```

</details>

<details>
  <summary><code>@Then the cookie :name with the value :value should not exist</code></summary>

<br/>
Assert that a cookie with a specific value does not exist
<br/><br/>

```gherkin
Then the cookie "language" with the value "fr" should not exist
```

</details>

<details>
  <summary><code>@Then the cookie :name with a value containing :partial_value should not exist</code></summary>

<br/>
Assert that a cookie with a value containing a partial value does not exist
<br/><br/>

```gherkin
Then the cookie "preferences" with a value containing "lightmode" should not exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name should not exist</code></summary>

<br/>
Assert that a cookie with a partial name does not exist
<br/><br/>

```gherkin
Then a cookie with a name containing "old" should not exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name and the value :value should not exist</code></summary>

<br/>
Assert that a cookie with a partial name and value does not exist
<br/><br/>

```gherkin
Then a cookie with a name containing "user" and the value "guest" should not exist
```

</details>

<details>
  <summary><code>@Then a cookie with a name containing :partial_name and a value containing :partial_value should not exist</code></summary>

<br/>
Assert that a cookie with a partial name and partial value does not exist
<br/><br/>

```gherkin
Then a cookie with a name containing "user" and a value containing "guest" should not exist
```

</details>

<details>
  <summary><code>@Then the cookie :name should have the flag :flag</code></summary>

<br/>
Assert that a cookie has a security flag
<br/><br/>

```gherkin
Then the cookie "SESSabc" should have the flag "HttpOnly"
```

</details>

<details>
  <summary><code>@Then the cookie :name should not have the flag :flag</code></summary>

<br/>
Assert that a cookie does not have a security flag
<br/><br/>

```gherkin
Then the cookie "XSRF-TOKEN" should not have the flag "HttpOnly"
```

</details>

<details>
  <summary><code>@Then the cookie :name should have the attribute :attribute with the value :value</code></summary>

<br/>
Assert that a cookie has a security attribute with a value
<br/><br/>

```gherkin
Then the cookie "SESSabc" should have the attribute "SameSite" with the value "Lax"
```

</details>
