<?php

namespace Zhylon\CaptchaPhp;

final readonly class CaptchaProxy
{
    /**
     * Visitor headers that may be forwarded. Anything else (cookies, authorization, IPs) never leaves your server.
     */
    private const FORWARDED_HEADERS = ['origin' => 'Origin', 'referer' => 'Referer', 'user-agent' => 'User-Agent'];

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

    /**
     * @param  array<string, mixed>  $params  Query of the widget: "sitekey" and "v"
     * @param  array<string, string|null>  $headers  Headers of the visitor's request. Sites with allowed domains need Origin or Referer.
     */
    public function challenge(array $params = [], array $headers = []): CaptchaProxyResponse
    {
        return $this->forward('GET', $this->challengeUrl, $params, $headers);
    }

    /**
     * @param  array<string, mixed>  $params  Decoded JSON body of the widget. Keep the types, numbers must stay numbers.
     * @param  array<string, string|null>  $headers  Headers of the visitor's request. Sites with allowed domains need Origin or Referer.
     */
    public function verify(array $params = [], array $headers = []): CaptchaProxyResponse
    {
        return $this->forward('POST', $this->verifyUrl, $params, $headers);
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

    private function forward(string $method, string $url, array $params, array $headers): CaptchaProxyResponse
    {
        $transport = $this->transport ?? self::curlTransport();

        ['status' => $status, 'body' => $body, 'errno' => $errno] = $transport($method, $url, $params, $this->timeout, self::forwardableHeaders($headers));

        if (0 !== $errno) {
            return CaptchaProxyResponse::error(502, 'upstream_unreachable');
        }

        $data = json_decode((string) $body, true);

        // The widget needs these answers as they are, e.g. "Domain not allowed" or "rate_limited" with retry_after.
        if ($status >= 400 && $status < 500 && isset($data['error'])) {
            return CaptchaProxyResponse::fromUpstream($status, $data);
        }

        if ($status < 200 || $status >= 300) {
            return CaptchaProxyResponse::error(502, "upstream_http_{$status}");
        }

        if (! is_array($data)) {
            return CaptchaProxyResponse::error(502, 'upstream_invalid_response');
        }

        return CaptchaProxyResponse::fromUpstream($status, $data);
    }

    /**
     * @return array<string, string>
     */
    private static function forwardableHeaders(array $headers): array
    {
        $forward = [];

        foreach ($headers as $name => $value) {
            $canonical = self::FORWARDED_HEADERS[strtolower((string) $name)] ?? null;

            // Line breaks would allow header injection.
            if (null !== $canonical && is_string($value) && '' !== $value && ! preg_match('/[\r\n]/', $value)) {
                $forward[$canonical] = $value;
            }
        }

        return $forward;
    }

    private static function curlTransport(): \Closure
    {
        return static function (string $method, string $url, array $params, int $timeout, array $headers): array {
            $ch = 'GET' === $method
                ? curl_init($url.(empty($params) ? '' : '?'.http_build_query($params)))
                : curl_init($url);

            $headerLines = ['Accept: application/json'];
            foreach ($headers as $name => $value) {
                $headerLines[] = "{$name}: {$value}";
            }

            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => $timeout,
            ];

            if ('POST' === $method) {
                $options[CURLOPT_POST] = true;
                // JSON like the widget sends it: form encoding would turn numbers into strings, which the API rejects.
                $options[CURLOPT_POSTFIELDS] = json_encode($params, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
                $headerLines[] = 'Content-Type: application/json';
            }

            $options[CURLOPT_HTTPHEADER] = $headerLines;

            curl_setopt_array($ch, $options);

            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return ['status' => $status, 'body' => $body, 'errno' => $errno];
        };
    }
}
