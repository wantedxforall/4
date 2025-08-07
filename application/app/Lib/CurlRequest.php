<?php

namespace App\Lib;

class CurlRequest
{
    /**
     * Validate a URL against a whitelist or custom callback.
     *
     * @throws \InvalidArgumentException
     */
    private static function validateUrl(string $url, ?array $allowedUrls, ?callable $validator): void
    {
        if ($allowedUrls !== null && !in_array($url, $allowedUrls, true)) {
            throw new \InvalidArgumentException('URL is not allowed.');
        }

        if ($validator !== null && !$validator($url)) {
            throw new \InvalidArgumentException('URL failed validation.');
        }
    }

    /**
     * Perform a GET request using curl.
     */
    public static function curlContent($url, $header = null, $verify = true, array $options = [])
    {
        self::validateUrl($url, $options['allowed_urls'] ?? null, $options['url_validator'] ?? null);

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $options['connect_timeout'] ?? 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, $options['timeout'] ?? 30);

        $env = env('APP_ENV', 'production');
        $shouldVerify = $verify && $env === 'production';

        if ($shouldVerify) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            if (!empty($options['cainfo'])) {
                curl_setopt($ch, CURLOPT_CAINFO, $options['cainfo']);
            }
        } else {
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        }

        if ($header) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        }

        $result = curl_exec($ch);

        if ($result === false) {
            $errorNo = curl_errno($ch);
            $error = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('Curl error: ' . $error, $errorNo);
        }

        curl_close($ch);
        return $result;
    }

    /**
     * Perform a POST request using curl (form-encoded).
     */
    public static function curlPostContent($url, $arr = null, $header = null, $verify = true, array $options = [])
    {
        self::validateUrl($url, $options['allowed_urls'] ?? null, $options['url_validator'] ?? null);

        $params = $arr ? http_build_query($arr) : '';

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $options['connect_timeout'] ?? 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, $options['timeout'] ?? 30);

        $env = env('APP_ENV', 'production');
        $shouldVerify = $verify && $env === 'production';

        if ($shouldVerify) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            if (!empty($options['cainfo'])) {
                curl_setopt($ch, CURLOPT_CAINFO, $options['cainfo']);
            }
        } else {
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        }

        if ($header) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        }

        $result = curl_exec($ch);

        if ($result === false) {
            $errorNo = curl_errno($ch);
            $error = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('Curl error: ' . $error, $errorNo);
        }

        curl_close($ch);
        return $result;
    }

    /**
     * Perform a POST request with JSON using curl.
     */
    public static function curlPostJson($url, $jsonData, $header = null, array $options = [])
    {
        self::validateUrl($url, $options['allowed_urls'] ?? null, $options['url_validator'] ?? null);

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $options['connect_timeout'] ?? 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, $options['timeout'] ?? 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        if (!empty($options['cainfo'])) {
            curl_setopt($ch, CURLOPT_CAINFO, $options['cainfo']);
        }

        $defaultHeader = [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($jsonData),
        ];

        if ($header && is_array($header)) {
            $defaultHeader = array_merge($defaultHeader, $header);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $defaultHeader);

        $result = curl_exec($ch);

        if ($result === false) {
            $errorNo = curl_errno($ch);
            $error = curl_error($ch);
            curl_close($ch);

            if (in_array($errorNo, [
                CURLE_SSL_CONNECT_ERROR,
                CURLE_PEER_FAILED_VERIFICATION,
                CURLE_SSL_PEER_CERTIFICATE,
                CURLE_SSL_CACERT_BADFILE,
                CURLE_SSL_CERTPROBLEM
            ])) {
                throw new \RuntimeException('SSL certificate or host verification failed: ' . $error, $errorNo);
            }

            throw new \RuntimeException('Curl error: ' . $error, $errorNo);
        }

        curl_close($ch);
        return $result;
    }
}
