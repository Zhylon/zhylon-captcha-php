<?php

use Zhylon\CaptchaPhp\CaptchaProxy;

// Runs the real curl transport against a local server.
beforeEach(function () {
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);

    $this->server = proc_open(
        [PHP_BINARY, '-S', $address, __DIR__.'/Fixtures/echo-server.php'],
        [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
        $pipes,
    );

    // Wait until the server accepts connections.
    for ($i = 0; $i < 100; $i++) {
        $ch = curl_init("http://{$address}/");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        if (false !== curl_exec($ch)) {
            break;
        }
        usleep(20_000);
    }

    $this->proxy = new CaptchaProxy("http://{$address}");
});

afterEach(function () {
    proc_terminate($this->server);
    proc_close($this->server);
});

it('sends the challenge query and headers', function () {
    $body = $this->proxy->challenge(['v' => '3.0.0', 'sitekey' => 'abc'], ['Origin' => 'https://example.com', 'User-Agent' => 'Browser'])->body;

    expect($body)->toMatchArray([
        'method'     => 'GET',
        'uri'        => '/captcha/challenge?v=3.0.0&sitekey=abc',
        'origin'     => 'https://example.com',
        'user_agent' => 'Browser',
    ]);
});

it('sends the verify body as json and keeps the types', function () {
    $params = [
        'payload'  => ['challenge' => ['parameters' => ['cost' => 1000]], 'solution' => ['counter' => 42, 'derivedKey' => 'ff']],
        'solve_ms' => 12.5,
        'meta'     => ['interacted' => true],
    ];

    $body = $this->proxy->verify($params, ['Origin' => 'https://example.com'])->body;

    expect($body['method'])->toBe('POST')
        ->and($body['content_type'])->toBe('application/json')
        ->and($body['origin'])->toBe('https://example.com')
        ->and($body['json'])->toBe($params);
});
