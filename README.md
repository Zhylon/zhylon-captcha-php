# captcha-php

[![Latest Stable Version](http://poser.pugx.org/zhylon/captcha-php/v)](https://packagist.org/packages/zhylon/captcha-php)
[![Tests](https://github.com/Zhylon/zhylon-captcha-php/actions/workflows/tests.yml/badge.svg)](https://github.com/Zhylon/zhylon-captcha-php/actions/workflows/tests.yml)
[![License](http://poser.pugx.org/zhylon/captcha-php/license)](https://packagist.org/packages/zhylon/captcha-php)

PHP client for server-side verification of [Zhylon Captcha](https://captcha.zhylon.net) tokens.

## Installation

```bash
composer require zhylon/captcha-php
```

## Usage

```php
use Zhylon\CaptchaPhp\CaptchaClient;

$client = new CaptchaClient(secretKey: 'your-secret-key');

$result = $client->verify($_POST['pow_captcha_token'] ?? null);

if (! $result->success) {
    // $result->reason is one of: invalid_token, config_error, network_error
    // $result->message contains a human-readable explanation
    abort(403, $result->message);
}
```

### `CaptchaClient`

| Parameter   | Type     | Default                                         | Description                    |
|-------------|----------|-------------------------------------------------|--------------------------------|
| `secretKey` | `string` | —                                               | Your Zhylon Captcha secret key |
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

Point the widget at your routes with `data-endpoint="/captcha"`.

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

## Testing

```bash
composer test
```

## License

The MIT License (MIT). See [LICENSE](LICENSE) for more information.
