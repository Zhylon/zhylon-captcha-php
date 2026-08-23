<?php

namespace Zhylon\CaptchaPhp;

class CaptchaClient
{
    public function __construct(
        private readonly string $secretKey,
        private readonly string $verifyUrl = 'https://captcha.zhylon.net/captcha/siteverify',
        private readonly int $timeout = 5,
    ) {}

    public function verify(?string $token): CaptchaResult
    {
        if (empty($token)) {
            return CaptchaResult::rejected('No token provided');
        }

        if (empty($this->secretKey)) {
            return CaptchaResult::failed('config_error', 'Secret key is not set');
        }

        $ch = curl_init($this->verifyUrl);

        curl_setopt_array($ch, [
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'secret_key'         => $this->secretKey,
                'verification_token' => $token,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
        ]);

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (0 !== $errno) {
            return CaptchaResult::failed('network_error', $error);
        }

        if ($status < 200 || $status >= 300) {
            return CaptchaResult::failed('network_error', "HTTP {$status}");
        }

        $data = json_decode($body, true);

        if (! is_array($data)) {
            return CaptchaResult::failed('network_error', 'Invalid JSON response');
        }

        if (! ($data['success'] ?? false)) {
            return CaptchaResult::rejected($data['error'] ?? 'Captcha verification failed');
        }

        return CaptchaResult::ok();
    }
}
