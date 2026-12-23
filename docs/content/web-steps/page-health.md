---
title: "Page health - Web steps"
sidebar_label: "Page health"
sidebar_position: 20
description: "Check a site for broken pages, redirects, crawler rules and images."
custom_edit_url: null
---

# Page health

`DrevOps\BehatSteps\Steps\Web\PageHealthTrait` - [Source](../../../src/Steps/Web/PageHealthTrait.php), [Example](../../../tests/behat/features/page_health.feature), [Helpers](../../../HELPERS.md#pagehealthtrait)

>  Check a site for broken pages, redirects, crawler rules and images.
>  - Assert the status code of every page in a sitemap.
>  - Assert where a path redirects and with which status code.
>  - Assert whether `robots.txt` allows or blocks a path for a crawler.
>  - Assert that every image on the page loaded, lazy images included.
>  
>  The sitemap, redirect and `robots.txt` steps send their own requests as the
>  scenario's visitor, so the page in the browser stays where it was. The image
>  step needs a browser driver that runs JavaScript.

## Options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `page_health.image_timeout` | integer | `10` | - | The longest time, in seconds, `all images on the page should be loaded` waits for the images on the page to load, counted from the first image it scrolls to. |

## Steps

<details>
  <summary><code>@Then the pages in the sitemap :path should respond with the status code :code</code></summary>

<br/>
Assert that every page in a sitemap responds with a status code
<br/><br/>

```gherkin
Then the pages in the sitemap "/sitemap.xml" should respond with the status code 200
```

</details>

<details>
  <summary><code>@Then the pages in the sitemap :path with a limit of :count page(s) should respond with the status code :code</code></summary>

<br/>
Assert that a number of pages in a sitemap respond with a status code
<br/><br/>

```gherkin
Then the pages in the sitemap "/sitemap.xml" with a limit of 50 pages should respond with the status code 200
```

</details>

<details>
  <summary><code>@Then the path :path should redirect to :destination with the status code :code</code></summary>

<br/>
Assert that a path redirects to a destination with a status code
<br/><br/>

```gherkin
Then the path "/old-page" should redirect to "/new-page" with the status code 301
Then the path "/promo" should redirect to "https://example.com/promo" with the status code 302
```

</details>

<details>
  <summary><code>@Then the path :path should be allowed for the crawler :name</code></summary>

<br/>
Assert that `robots.txt` allows a path for a crawler
<br/><br/>

```gherkin
Then the path "/about" should be allowed for the crawler "Googlebot"
```

</details>

<details>
  <summary><code>@Then the path :path should be blocked for the crawler :name</code></summary>

<br/>
Assert that `robots.txt` blocks a path for a crawler
<br/><br/>

```gherkin
Then the path "/admin/" should be blocked for the crawler "Googlebot"
```

</details>

<details>
  <summary><code>@Then all images on the page should be loaded</code></summary>

<br/>
Assert that every image on the page is loaded
<br/><br/>

```gherkin
Then all images on the page should be loaded
```

</details>
