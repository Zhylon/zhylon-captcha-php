[![Zhylon Captcha PHP][zhylon-captcha-php-image]][zhylon-captcha-php-edit-link]

[![Latest Version on Packagist](https://img.shields.io/packagist/v/zhylon/captcha-php.svg?style=flat-square)](https://packagist.org/packages/zhylon/captcha-php)
[![Tests](https://img.shields.io/github/actions/workflow/status/Zhylon/zhylon-captcha-php/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/Zhylon/zhylon-captcha-php/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/packagist/dependency-v/zhylon/captcha-php/php?style=flat-square)](https://packagist.org/packages/zhylon/captcha-php)
[![MIT Licensed](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Total Downloads](https://img.shields.io/packagist/dt/zhylon/captcha-php.svg?style=flat-square)](https://packagist.org/packages/zhylon/captcha-php)

PHP client for server-side verification of [Zhylon Captcha](https://captcha.zhylon.net) tokens.
Framework-agnostic and without dependencies. For Laravel use
[`zhylon/captcha-laravel`](https://github.com/Zhylon/zhylon-captcha-laravel), which builds on this package.

## Requirements

- PHP 8.3+ with `ext-curl` and `ext-json`
- A site key and secret key from the [Zhylon Captcha dashboard](https://captcha.zhylon.net/dashboard)

## Installation

```bash
composer require zhylon/captcha-php
```

## Usage

### 1. Add the widget to your form

```html
<script src="https://captcha.zhylon.net/captcha/widget.js" defer></script>

<form method="post">
    <div class="pow-captcha" data-sitekey="your-site-key"></div>
    <button type="submit">Send</button>
</form>
```

Once solved, the widget adds the hidden field `pow_captcha_token` to the form. Widget 3.x needs
HTTPS (or `localhost`).

### 2. Check the token on your server

```php
use Zhylon\CaptchaPhp\CaptchaClient;

$client = new CaptchaClient(secretKey: 'your-secret-key');

$result = $client->verify($_POST['pow_captcha_token'] ?? null);

if (! $result->success) {
    // $result->reason is one of: invalid_token, config_error, network_error
    // $result->message contains a human-readable explanation
    http_response_code($result->isTechnicalFailure() ? 502 : 403);
    exit('Captcha check failed.');
}
```

A token can be checked successfully only once and expires after a short time. If the API cannot be
reached, `success` is `false`, so the check fails closed.

### `CaptchaClient`

| Parameter   | Type     | Default                                         | Description                    |
|-------------|----------|-------------------------------------------------|--------------------------------|
| `secretKey` | `string` | —                                               | Secret key of the site, or an API key (`zck_…`) |
| `verifyUrl` | `string` | `https://captcha.zhylon.net/captcha/siteverify` | Verification endpoint          |
| `timeout`   | `int`    | `5`                                             | Request timeout in seconds     |

### `CaptchaResult`

| Property  | Type      | Description                                                    |
|-----------|-----------|----------------------------------------------------------------|
| `success` | `bool`    | Whether verification succeeded                                 |
| `reason`  | `?string` | `invalid_token`, `config_error`, or `network_error` on failure |
| `message` | `?string` | Human-readable explanation                                     |

Use `$result->isTechnicalFailure()` to distinguish infrastructure problems (`config_error`, `network_error`) from a genuinely invalid token.

## Self-hosted challenge/verify proxy

If your widget's JS talks to your own domain instead of `captcha.zhylon.net` directly, use `CaptchaProxy` to forward the `captcha/challenge` and `captcha/verify` calls to the real Zhylon Captcha host. It reuses the host already configured on your `CaptchaClient`, so no extra configuration is needed, and it never lets an upstream failure (e.g. a misconfigured endpoint) turn into an uncaught exception — you always get back a status code and a JSON body to relay as-is.

Note: `CaptchaProxy::verify()` forwards the proof-of-work `captcha/verify` call (used to obtain a `verification_token`). It is unrelated to `CaptchaClient::verify()`, which is the server-side `siteverify` check performed with your secret key.

```php
use Zhylon\CaptchaPhp\CaptchaClient;
use Zhylon\CaptchaPhp\CaptchaProxy;

$proxy = CaptchaProxy::forClient(new CaptchaClient(secretKey: 'your-secret-key'));

$headers = [
    'Origin'     => $_SERVER['HTTP_ORIGIN'] ?? null,
    'Referer'    => $_SERVER['HTTP_REFERER'] ?? null,
    'User-Agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
];

// GET /captcha/challenge
$response = $proxy->challenge(array_intersect_key($_GET, array_flip(['sitekey', 'v'])), $headers);

// POST /captcha/verify (the widget sends JSON, so $_POST is empty)
$response = $proxy->verify((array) json_decode(file_get_contents('php://input'), true), $headers);

// In both cases: relay the answer
http_response_code($response->status);
header('Content-Type: application/json');
echo json_encode($response->body);
```

Point the widget at your routes with `data-endpoint="/captcha"`. The script itself still comes from `captcha.zhylon.net`. To serve it from your domain too, download it from <https://captcha.zhylon.net/captcha/download>.

**Forwarded headers:** only `Origin`, `Referer` and `User-Agent` are passed on, everything else is ignored. `Origin` or `Referer` is required if the site has allowed domains, otherwise the API answers `403 Domain not allowed`. `User-Agent` is used for the browser and OS statistics. The visitor's IP address is not forwarded.

### `CaptchaProxy`

| Parameter | Type     | Default                      | Description                                      |
|-----------|----------|------------------------------|--------------------------------------------------|
| `baseUrl` | `string` | `https://captcha.zhylon.net` | Host the challenge/verify calls are forwarded to |
| `timeout` | `int`    | `5`                          | Request timeout in seconds                       |

Use `CaptchaProxy::forClient($client)` to derive `baseUrl` automatically from an existing `CaptchaClient`'s `verifyUrl`.

4xx answers of the API that carry an `error` are relayed unchanged, including status and `retry_after`, because the widget reacts to them. On any other upstream failure (unreachable host, other non-2xx response, or invalid JSON), `challenge()`/`verify()` return a `CaptchaProxyResponse` with `status = 502` and a body of `['error' => '...']` instead of throwing.

### Upgrading from 1.1

Version 1.1 cannot proxy widget 3.x. If you call `CaptchaProxy` yourself, pass `v` to `challenge()`, the complete JSON body to `verify()`, and the visitor's headers to both, as shown above. 4xx answers now keep their status instead of becoming a 502.

## Security

Please review [our security policy](SECURITY.md) on how to report security vulnerabilities — in short: use GitHub's private vulnerability reporting or mail [security@zhylon.net](mailto:security@zhylon.net), not the issue tracker.

 Please also note:

- Keep the secret key on your server, e.g. in an environment variable. Only the site key belongs in your HTML.
- `$result->message` can contain technical details such as curl errors. Log it, but do not show it to visitors.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Testing

```bash
composer test
```

## License

MIT — see [LICENSE](LICENSE).


[zhylon-captcha-php-image]: https://socialify.git.ci/Zhylon/zhylon-captcha-php/image?description=1&font=Raleway&issues=1&language=1&owner=1&pattern=Charlie%20Brown&pulls=1&stargazers=1&theme=Light
[zhylon-captcha-php-edit-link]: https://socialify.git.ci/Zhylon/zhylon-captcha-php?description=1&font=Raleway&issues=1&language=1&owner=1&pattern=Charlie%20Brown&pulls=1&stargazers=1&theme=Light
