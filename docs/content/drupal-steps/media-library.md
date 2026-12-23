---
title: "Media library - Drupal steps"
sidebar_label: "Media library"
sidebar_position: 17
description: "Fill in media fields through the media library dialog."
custom_edit_url: null
---

# Media library

`DrevOps\BehatSteps\Steps\Drupal\MediaLibraryTrait` - [Source](../../../src/Steps/Drupal/MediaLibraryTrait.php), [Example](../../../tests/behat/features/drupal_media_library.feature), [Helpers](../../../HELPERS.md#drupalmedialibrarytrait)

>  Fill in media fields through the media library dialog.
>  - Select an existing media item by its name.
>  - Upload a file from the fixtures directory as a new media item.
>  
>  Each step opens the dialog, chooses or adds the item, inserts it and waits
>  for the field to show it. When the field accepts several media types, every
>  type is tried, starting with the one the dialog opens on.
>  <br/><br/>
>  An upload reads the file in the browser with the Chrome browser driver, so a
>  browser on another machine or in another container needs the fixtures
>  directory at the same path. Selenium2 sends the file to the browser.
>  <br/><br/>
>  An uploaded item is created by the site, so the scenario does not delete it.
>  Tag the scenario with `@behat-steps-entity-cleanup:media` and
>  `@behat-steps-entity-cleanup:file` to delete the item and its file.

## Options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `media_library.timeout` | integer | `10` | - | The longest time, in seconds, the media library steps wait for each request of the dialog, such as opening it, uploading a file or inserting the selection. |

## Steps

<details>
  <summary><code>@When I select the media :name in the media library field :field</code></summary>

<br/>
Select an existing media item in a media library field
<br/><br/>

```gherkin
When I select the media "Team photo" in the media library field "Image"
```

</details>

<details>
  <summary><code>@When I upload the file :file in the media library field :field</code></summary>

<br/>
Upload a file as a new media item in a media library field
<br/><br/>

```gherkin
When I upload the file "photo.jpg" in the media library field "Image"
```

</details>
