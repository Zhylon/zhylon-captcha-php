# captcha-php

[![Tests](https://github.com/Zhylon/zhylon-captcha-php/actions/workflows/tests.yml/badge.svg)](https://github.com/Zhylon/zhylon-captcha-php/actions/workflows/tests.yml)

PHP client for server-side verification of [Zhylon Captcha](https://captcha.zhylon.net) tokens.

## Installation

```bash
composer require zhylon/captcha-php
```

## Usage

```php
use Zhylon\CaptchaPhp\CaptchaClient;

$client = new CaptchaClient(secretKey: 'your-secret-key');

$result = $client->verify($_POST['captcha_token'] ?? null);

if (! $result->success) {
    // $result->reason is one of: invalid_token, config_error, network_error
    // $result->message contains a human-readable explanation
    abort(403, $result->message);
}
```

### `CaptchaClient`

| Parameter    | Type     | Default                                          | Description                            |
|--------------|----------|---------------------------------------------------|-----------------------------------------|
| `secretKey`  | `string` | —                                                  | Your Zhylon Captcha secret key          |
| `verifyUrl`  | `string` | `https://captcha.zhylon.net/captcha/siteverify`    | Verification endpoint                   |
| `timeout`    | `int`    | `5`                                                | Request timeout in seconds              |

### `CaptchaResult`

| Property   | Type      | Description                                                     |
|------------|-----------|-------------------------------------------------------------------|
| `success`  | `bool`    | Whether verification succeeded                                    |
| `reason`   | `?string` | `invalid_token`, `config_error`, or `network_error` on failure    |
| `message`  | `?string` | Human-readable explanation                                        |

Use `$result->isTechnicalFailure()` to distinguish infrastructure problems (`config_error`, `network_error`) from a genuinely invalid token.

## Testing

```bash
composer test
```

## License

The MIT License (MIT). See [LICENSE](LICENSE) for more information.
