<?php
namespace Opencart\System\Library\Extension\Internetdata;
/**
 * One lookup of the InternetData API.
 */
class Lookup {
    public const VERSION = '1.0.0';

    private const API = 'https://api.internetdata.io';

    /** A buyer is waiting: a lookup gets this many seconds, and no second try. */
    private const TIMEOUT = 3;

    /**
     * @throws \RuntimeException when there is no answer to go by, its message for the shop's error log
     *
     * @return array<string, mixed>
     */
    public static function find(string $key, string $ip, string $api = ''): array {
        $curl = curl_init(($api ?: self::API) . '/' . rawurlencode($ip));

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => self::TIMEOUT,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_HTTPHEADER     => ['X-Api-Key: ' . $key, 'Accept: application/json'],
            CURLOPT_USERAGENT      => 'internetdata-opencart/' . self::VERSION
        ]);

        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);

        curl_close($curl);

        $answer = is_string($body) ? json_decode($body, true) : null;

        if ($status !== 200 || !is_array($answer)) {
            throw new \RuntimeException(is_array($answer) && is_string($answer['error'] ?? null) ? $answer['error'] : ($error ?: 'HTTP ' . $status));
        }

        return $answer;
    }
}
