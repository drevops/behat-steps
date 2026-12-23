---
title: "Page access - Web steps"
sidebar_label: "Page access"
sidebar_position: 22
description: "Check which pages the visitor has access to."
custom_edit_url: null
---

# Page access

`DrevOps\BehatSteps\Steps\Web\AccessTrait` - [Source](../../../src/Steps/Web/AccessTrait.php), [Example](../../../tests/behat/features/access.feature)

>  Check which pages the visitor has access to.
>  - Assert that the visitor has access to every page in a table.
>  - Assert that the visitor has no access to any page in a table.
>  
>  Each page is requested with the visitor's cookies, so a step checks access
>  as the user logged in, or as an anonymous visitor. The page in the browser
>  stays where it was, and the steps work with every browser driver.
>  <br/><br/>
>  A status code from 200 to 299 means access, and only 403 means no access. A
>  redirect is not followed, so a page that redirects fails both steps, such as
>  one that sends an anonymous visitor to a login page.

## Steps

<details>
  <summary><code>@Then I should have access to the following pages:</code></summary>

<br/>
Assert that the visitor has access to every page in a table
<br/><br/>

```gherkin
Then I should have access to the following pages:
  | /node/add/article |
  | /admin/content    |
```

</details>

<details>
  <summary><code>@Then I should not have access to the following pages:</code></summary>

<br/>
Assert that the visitor has no access to any page in a table
<br/><br/>

```gherkin
Then I should not have access to the following pages:
  | /admin/people |
  | /admin/config |
```

</details>
