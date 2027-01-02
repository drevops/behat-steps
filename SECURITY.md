# 🔒 Security Policy

This page is for anyone who finds a security issue in Behat Steps.

## Supported versions

Security fixes are released for the `4.x` series and for the latest `3.x` minor, both until 1 July 2027. After 5.0.0 is released, only the latest `4.x` minor receives them. Earlier series are available on the `1.x` and `2.x` branches but receive no security updates. To leave an older series, follow the [3.x to 4.0 guide](https://github.com/drevops/behat-steps/blob/4.x/MIGRATION.md) or the [4.x to 5.0 guide](MIGRATION.md).

| Version | Supported |
| --- | --- |
| 4.x | Yes, until 1 July 2027 |
| 3.x | The latest minor, until 1 July 2027 |
| 2.x | No |
| 1.x | No |

## Reporting a vulnerability

Report a vulnerability privately, so it stays hidden until a fix is out. Use either channel:

- Open a [private security advisory](https://github.com/drevops/behat-steps/security/advisories/new). The same form opens from **Report a vulnerability** on the repository's **Security** tab.
- Email the maintainer at security@drevops.com.

Keep the details out of public issues, pull requests and discussions.

Include the following in your report:

- The affected version, or the branch and commit
- What an attacker can do with the issue
- The steps or configuration that reproduce it. A minimal Behat scenario that shows the issue is the most useful reproduction.
- Any fix or workaround you know of

## What happens after you report

We reply to every report within 14 days. When we confirm the issue, we agree a disclosure date with you and prepare the fix in a private fork.

We disclose the issue in a GitHub security advisory, published with the release that fixes it. The advisory and the release notes credit you unless you ask to stay anonymous. The advisory carries a CVE identifier when the issue needs one. When we decline a report, we tell you why.

## Scope

This package is a test-only library: consumers install it under `require-dev` and run it against their own test environments, never in production. Reports are most relevant where a step definition could expose data outside the test environment, execute unintended commands on the machine running the suite, or write outside the paths a test controls.

Findings in the fixture Drupal site under `build/`, in the test suite, or in development dependencies are not vulnerabilities in this library. Report those as ordinary issues.
