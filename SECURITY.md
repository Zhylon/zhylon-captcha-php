# Security Policy

## Reporting a Vulnerability

Please do **not** open a public GitHub issue for security vulnerabilities.

Report privately via GitHub's "Report a vulnerability" (Security tab → Advisories) on this
repository, or email **security@zhylon.net**. Include steps to reproduce and, if possible,
the affected version. Expect an initial response within 5 business days.

## Supported Versions

Only the latest tagged major version receives security fixes.

## Scope Notes

This package holds the site's secret key (or an API key) in memory at runtime. It sends the key
only to the configured `verifyUrl` and never writes it to logs or into a `CaptchaResult`. If you
believe a key has leaked through this package, please report it as a vulnerability.

`CaptchaClient::verify()` fails closed: if the API cannot be reached or gives no valid answer,
`success` is `false`. A code path that reports success without a positive answer from the API
is a bug worth reporting.

`CaptchaProxy` forwards only the parameters you pass and the headers `Origin`, `Referer` and
`User-Agent`. Any other visitor header (cookies, authorization, IP addresses) reaching the API
through this package is also a bug worth reporting.
