<?php

use Zhylon\CaptchaPhp\CaptchaClient;

it('rejects when no token is provided', function () {
    $client = new CaptchaClient(secretKey: 'secret');

    $result = $client->verify(null);

    expect($result->success)->toBeFalse()
        ->and($result->message)->toBe('No token provided');
});

it('rejects when the token is an empty string', function () {
    $client = new CaptchaClient(secretKey: 'secret');

    $result = $client->verify('');

    expect($result->success)->toBeFalse()
        ->and($result->message)->toBe('No token provided');
});

it('fails with a config error when the secret key is missing', function () {
    $client = new CaptchaClient(secretKey: '');

    $result = $client->verify('some-token');

    expect($result->success)->toBeFalse()
        ->and($result->reason)->toBe('config_error')
        ->and($result->isTechnicalFailure())->toBeTrue();
});
