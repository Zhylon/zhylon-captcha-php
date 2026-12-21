# Changelog

All notable changes to this package are documented here.
Format loosely follows [Keep a Changelog](https://keepachangelog.com/), versioning is semver.

## [1.2.0] - 2026-12-21

`CaptchaProxy` works with widget 3.x and with sites that have allowed domains. No changes to
`CaptchaClient`. If you call `CaptchaProxy` yourself, you have to pass more data, see
"Upgrading from 1.1" in the [README](README.md#upgrading-from-11).

### Added
- `CaptchaProxy::challenge()` and `verify()` take the visitor's headers as optional second argument.
  Only `Origin`, `Referer` and `User-Agent` are forwarded, everything else is ignored. The API needs
  `Origin` or `Referer` for sites with allowed domains, otherwise it answers 403 `Domain not allowed`.
- A custom `transport` closure receives these headers as fifth argument.
- `SECURITY.md` and this changelog.

### Changed
- Requires PHP 8.3 or newer. PHP 8.2 reaches its end of life on 2026-12-31; projects on 8.2 stay on 1.1.
- 4xx answers of the API that carry an `error` keep their status and body (e.g. 429 `rate_limited`
  with `retry_after`), because the widget reacts to them. Before, they became a 502
  `upstream_http_<status>`. Other upstream failures are still a 502.

### Fixed
- `CaptchaProxy::verify()` sends JSON instead of form data. Form data turned numbers into strings,
  so the API rejected every widget 3.x solution as `invalid_token`.
- README: the widget's form field is `pow_captcha_token`, not `captcha_token`.

## [1.1.0] - 2026-08-24

### Added
- `CaptchaProxy` and `CaptchaProxyResponse`: forward the widget's `captcha/challenge` and
  `captcha/verify` calls through your own domain. Upstream failures are returned as a 502 with a
  JSON body instead of an exception.
- `CaptchaProxy::forClient()` derives the host from an existing `CaptchaClient`.

### Changed
- `CaptchaClient::$verifyUrl` is public (readonly).

## [1.0.1] - 2026-08-23

### Changed
- `CaptchaClient` is a `readonly` class. Classes that extend it have to be `readonly` too.
- Code style with Laravel Pint.

## [1.0.0] - 2026-08-23

### Added
- `CaptchaClient::verify()`: server-side check of a verification token with the site's secret key.
- `CaptchaResult` with `success`, `reason` (`invalid_token`, `config_error`, `network_error`),
  `message` and `isTechnicalFailure()`.
