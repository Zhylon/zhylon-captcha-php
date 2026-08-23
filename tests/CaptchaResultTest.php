<?php

use Zhylon\CaptchaPhp\CaptchaResult;

it('creates a successful result', function () {
    $result = CaptchaResult::ok();

    expect($result->success)->toBeTrue()
        ->and($result->reason)->toBeNull()
        ->and($result->message)->toBeNull();
});

it('creates a rejected result with a default message', function () {
    $result = CaptchaResult::rejected();

    expect($result->success)->toBeFalse()
        ->and($result->reason)->toBe('invalid_token')
        ->and($result->message)->toBe('Token invalid or expired');
});

it('creates a rejected result with a custom message', function () {
    $result = CaptchaResult::rejected('Token expired');

    expect($result->message)->toBe('Token expired');
});

it('creates a failed result', function () {
    $result = CaptchaResult::failed('network_error', 'HTTP 500');

    expect($result->success)->toBeFalse()
        ->and($result->reason)->toBe('network_error')
        ->and($result->message)->toBe('HTTP 500');
});

it('flags network and config errors as technical failures', function (string $reason) {
    $result = CaptchaResult::failed($reason, 'boom');

    expect($result->isTechnicalFailure())->toBeTrue();
})->with(['network_error', 'config_error']);

it('does not flag a rejected token as a technical failure', function () {
    $result = CaptchaResult::rejected();

    expect($result->isTechnicalFailure())->toBeFalse();
});
