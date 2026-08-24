<?php

namespace Zhylon\CaptchaPhp;

final readonly class CaptchaProxy
{
    private string $challengeUrl;

    private string $verifyUrl;

    public function __construct(
        string $baseUrl = 'https://captcha.zhylon.net',
        private int $timeout = 5,
        private ?\Closure $transport = null,
    ) {
        $base = rtrim($baseUrl, '/');
        $this->challengeUrl = $base.'/captcha/challenge';
        $this->verifyUrl = $base.'/captcha/verify';
    }

    public static function forClient(CaptchaClient $client, int $timeout = 5, ?\Closure $transport = null): self
    {
        return new self(baseUrl: self::baseUrlFrom($client->verifyUrl), timeout: $timeout, transport: $transport);
    }

    public function challenge(array $params = []): CaptchaProxyResponse
    {
        return $this->forward('GET', $this->challengeUrl, $params);
    }

    public function verify(array $params = []): CaptchaProxyResponse
    {
        return $this->forward('POST', $this->verifyUrl, $params);
    }

    private static function baseUrlFrom(string $url): string
    {
        $parts = parse_url($url);

        if (! isset($parts['scheme'], $parts['host'])) {
            return $url;
        }

        $base = $parts['scheme'].'://'.$parts['host'];

        if (isset($parts['port'])) {
            $base .= ':'.$parts['port'];
        }

        return $base;
    }

    private function forward(string $method, string $url, array $params): CaptchaProxyResponse
    {
        $transport = $this->transport ?? self::curlTransport();

        ['status' => $status, 'body' => $body, 'errno' => $errno] = $transport($method, $url, $params, $this->timeout);

        if (0 !== $errno) {
            return CaptchaProxyResponse::error(502, 'upstream_unreachable');
        }

        if ($status < 200 || $status >= 300) {
            return CaptchaProxyResponse::error(502, "upstream_http_{$status}");
        }

        $data = json_decode((string) $body, true);

        if (! is_array($data)) {
            return CaptchaProxyResponse::error(502, 'upstream_invalid_response');
        }

        return CaptchaProxyResponse::fromUpstream($status, $data);
    }

    private static function curlTransport(): \Closure
    {
        return static function (string $method, string $url, array $params, int $timeout): array {
            $ch = 'GET' === $method
                ? curl_init($url.(empty($params) ? '' : '?'.http_build_query($params)))
                : curl_init($url);

            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => $timeout,
            ];

            if ('POST' === $method) {
                $options[CURLOPT_POST] = true;
                $options[CURLOPT_POSTFIELDS] = http_build_query($params);
            }

            curl_setopt_array($ch, $options);

            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return ['status' => $status, 'body' => $body, 'errno' => $errno];
        };
    }
}
