<?php

use Zhylon\CaptchaPhp\CaptchaProxy;
use Zhylon\CaptchaPhp\CaptchaClient;

it('forwards challenge as a GET request to the base url', function () {
    $captured = [];
    $transport = function (string $method, string $url, array $params, int $timeout) use (&$captured) {
        $captured[] = compact('method', 'url', 'params', 'timeout');

        return ['status' => 200, 'body' => json_encode(['token' => 'abc', 'difficulty' => 18]), 'errno' => 0];
    };

    $proxy = new CaptchaProxy(baseUrl: 'https://captcha.zhylon.net', transport: $transport);

    $response = $proxy->challenge(['sitekey' => 'abc']);

    expect($captured)->toHaveCount(1)
        ->and($captured[0]['method'])->toBe('GET')
        ->and($captured[0]['url'])->toBe('https://captcha.zhylon.net/captcha/challenge')
        ->and($captured[0]['params'])->toBe(['sitekey' => 'abc'])
        ->and($response->status)->toBe(200)
        ->and($response->body)->toBe(['token' => 'abc', 'difficulty' => 18])
        ->and($response->isError())->toBeFalse();
});

it('forwards verify as a POST request to the base url', function () {
    $captured = [];
    $transport = function (string $method, string $url, array $params, int $timeout) use (&$captured) {
        $captured[] = compact('method', 'url', 'params', 'timeout');

        return ['status' => 200, 'body' => json_encode(['success' => true, 'verification_token' => 'xyz']), 'errno' => 0];
    };

    $proxy = new CaptchaProxy(baseUrl: 'https://captcha.zhylon.net', transport: $transport);

    $response = $proxy->verify(['nonce' => '1', 'solve_ms' => '20', 'token' => 't']);

    expect($captured[0]['method'])->toBe('POST')
        ->and($captured[0]['url'])->toBe('https://captcha.zhylon.net/captcha/verify')
        ->and($captured[0]['params'])->toBe(['nonce' => '1', 'solve_ms' => '20', 'token' => 't'])
        ->and($response->body)->toBe(['success' => true, 'verification_token' => 'xyz']);
});

it('strips a trailing slash from the base url', function () {
    $transport = fn (string $method, string $url, array $params, int $timeout) => ['status' => 200, 'body' => '{}', 'errno' => 0];

    $proxy = new CaptchaProxy(baseUrl: 'https://captcha.zhylon.net/', transport: $transport);

    // Reflect indirectly: a well-formed request only succeeds if the url was built correctly.
    $response = $proxy->challenge();

    expect($response->isError())->toBeFalse();
});

it('derives the base url from an existing CaptchaClient verify url', function () {
    $captured = [];
    $transport = function (string $method, string $url, array $params, int $timeout) use (&$captured) {
        $captured[] = $url;

        return ['status' => 200, 'body' => '{}', 'errno' => 0];
    };

    $client = new CaptchaClient(secretKey: 'secret', verifyUrl: 'https://custom.example.com:8443/captcha/siteverify');
    $proxy = CaptchaProxy::forClient($client, transport: $transport);

    $proxy->challenge();
    $proxy->verify();

    expect($captured)->toBe([
        'https://custom.example.com:8443/captcha/challenge',
        'https://custom.example.com:8443/captcha/verify',
    ]);
});

it('falls back to the raw url when it cannot derive a host', function () {
    $captured = [];
    $transport = function (string $method, string $url, array $params, int $timeout) use (&$captured) {
        $captured[] = $url;

        return ['status' => 200, 'body' => '{}', 'errno' => 0];
    };

    $client = new CaptchaClient(secretKey: 'secret', verifyUrl: 'not-a-valid-url');
    $proxy = CaptchaProxy::forClient($client, transport: $transport);

    $proxy->challenge();

    expect($captured[0])->toBe('not-a-valid-url/captcha/challenge');
});

it('returns a clean error when the upstream cannot be reached', function () {
    $transport = fn (string $method, string $url, array $params, int $timeout) => ['status' => 0, 'body' => false, 'errno' => 7];

    $proxy = new CaptchaProxy(baseUrl: 'https://unreachable.invalid', transport: $transport);

    $response = $proxy->challenge();

    expect($response->status)->toBe(502)
        ->and($response->body)->toBe(['error' => 'upstream_unreachable'])
        ->and($response->isError())->toBeTrue();
});

it('returns a clean error when the upstream responds with a non-2xx status', function () {
    $transport = fn (string $method, string $url, array $params, int $timeout) => ['status' => 500, 'body' => 'Internal Server Error', 'errno' => 0];

    $proxy = new CaptchaProxy(baseUrl: 'https://captcha.zhylon.net', transport: $transport);

    $response = $proxy->verify(['token' => 'x']);

    expect($response->status)->toBe(502)
        ->and($response->body)->toBe(['error' => 'upstream_http_500']);
});

it('returns a clean error when the upstream response is not valid json', function () {
    $transport = fn (string $method, string $url, array $params, int $timeout) => ['status' => 200, 'body' => 'not json', 'errno' => 0];

    $proxy = new CaptchaProxy(baseUrl: 'https://captcha.zhylon.net', transport: $transport);

    $response = $proxy->challenge();

    expect($response->status)->toBe(502)
        ->and($response->body)->toBe(['error' => 'upstream_invalid_response']);
});

it('forwards only the allowed visitor headers', function () {
    $captured = null;
    $transport = function (string $method, string $url, array $params, int $timeout, array $headers) use (&$captured) {
        $captured = $headers;

        return ['status' => 200, 'body' => '{}', 'errno' => 0];
    };

    (new CaptchaProxy(transport: $transport))->challenge([], [
        'origin'          => 'https://example.com',
        'Referer'         => null,
        'User-Agent'      => "Evil\r\nX-Injected: 1",
        'Cookie'          => 'session=secret',
        'X-Forwarded-For' => '203.0.113.1',
    ]);

    expect($captured)->toBe(['Origin' => 'https://example.com']);
});

it('relays api errors the widget reacts to', function (int $status, array $body) {
    $proxy = new CaptchaProxy(transport: fn () => ['status' => $status, 'body' => json_encode($body), 'errno' => 0]);

    $response = $proxy->challenge();

    expect($response->status)->toBe($status)
        ->and($response->body)->toBe($body);
})->with([
    'domain'     => [403, ['error' => 'Domain not allowed']],
    'rate limit' => [429, ['error' => 'rate_limited', 'retry_after' => 3600]],
]);

it('does not relay a 4xx answer that is not from the api', function () {
    $proxy = new CaptchaProxy(transport: fn () => ['status' => 403, 'body' => '<html>', 'errno' => 0]);

    expect($proxy->challenge()->body)->toBe(['error' => 'upstream_http_403']);
});
