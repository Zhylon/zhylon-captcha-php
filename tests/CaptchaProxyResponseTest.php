<?php

use Zhylon\CaptchaPhp\CaptchaProxyResponse;

it('builds a pass-through response from the upstream', function () {
    $response = CaptchaProxyResponse::fromUpstream(200, ['token' => 'abc']);

    expect($response->status)->toBe(200)
        ->and($response->body)->toBe(['token' => 'abc'])
        ->and($response->isError())->toBeFalse();
});

it('builds an error response', function () {
    $response = CaptchaProxyResponse::error(502, 'upstream_unreachable');

    expect($response->status)->toBe(502)
        ->and($response->body)->toBe(['error' => 'upstream_unreachable'])
        ->and($response->isError())->toBeTrue();
});
