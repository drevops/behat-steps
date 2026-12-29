---
title: "Basic authentication - Web steps"
sidebar_label: "Basic authentication"
sidebar_position: 3
description: "Keep HTTP basic authentication applied across session resets."
custom_edit_url: null
---

# Basic authentication

`DrevOps\BehatSteps\Steps\Web\BasicAuthTrait` - [Source](../../../src/Steps/Web/BasicAuthTrait.php), [Example](../../../tests/behat/features/basic_auth.feature), [Helpers](../../../HELPERS.md#basicauthtrait)

>  Keep HTTP basic authentication applied across session resets.
>  - Re-apply the configured credentials before every scenario and step.
>  
>  Mink resets the session before every scenario and on every fast logout,
>  which clears request headers and drops the credentials. Without the
>  re-application, a site behind webserver-level basic auth answers 401
>  mid-scenario.
>  <br/><br/>
>  The hooks are a no-op when no credentials are configured.
>  <br/><br/>
>  BrowserKit and Chrome send the credentials to every host a scenario visits,
>  unless the `credential_hosts` extension option limits them. Selenium2 sends only the
>  credentials in `base_url`, and only to that site.
>  <br/><br/>
>  Skip with tag: `@behat-steps-skip:BasicAuthTrait`.

## Options

| Option | Type | Default | Tag | Description |
| --- | --- | --- | --- | --- |
| `basic_auth.enabled` | boolean | `TRUE` | `@behat-steps-skip:BasicAuthTrait` | If `TRUE`, applies the user name and password in Mink's `base_url`, as in `https://user:pass@example.com`, to the browser session before each scenario and each step. If `FALSE`, those hooks don't apply them, though a `browserkit_http` session, a logout and the HTTP clients still send them to the site. |
