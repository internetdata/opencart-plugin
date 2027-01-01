<?php
namespace Opencart\System\Library\Extension\Internetdata;
/**
 * What an order matches, from the API's answer and the shop's settings.
 */
class Rules {
    /** Each signal by the API's name for it. */
    public const SIGNALS = [
        'tor' => 'is_tor', 'vpn' => 'is_vpn', 'pubproxy' => 'is_pubproxy', 'resproxy' => 'is_resproxy', 'mobproxy' => 'is_mobproxy',
        'dcproxy' => 'is_dcproxy', 'ispproxy' => 'is_ispproxy', 'hosting' => 'is_hosting', 'relay' => 'is_relay'
    ];

    private const PROXIES = ['pubproxy', 'resproxy', 'mobproxy', 'dcproxy', 'ispproxy'];

    /** Places with a country code of their own, which an address there may give as the country they belong to. */
    private const PART_OF = [
        'AS' => 'US', 'GU' => 'US', 'MP' => 'US', 'PR' => 'US', 'VI' => 'US', 'BL' => 'FR', 'GF' => 'FR', 'GP' => 'FR',
        'MF' => 'FR', 'MQ' => 'FR', 'NC' => 'FR', 'PF' => 'FR', 'PM' => 'FR', 'RE' => 'FR', 'WF' => 'FR', 'YT' => 'FR',
        'GG' => 'GB', 'IM' => 'GB', 'JE' => 'GB', 'AX' => 'FI', 'BQ' => 'NL', 'SJ' => 'NO',
        'IC' => 'ES', 'AC' => 'SH', 'TA' => 'SH'
    ];

    /** On OpenCart's list of countries and in no answer, so a rule on one would never match. */
    public const NEVER_ANSWERED = ['AN', 'IC', 'AC', 'TA'];

    /**
     * Every rule the order matches, in the settings page's order, each with the order status it leads to.
     *
     * @param array<string, mixed> $answer
     * @param array<string, mixed> $settings the extension's own, without their prefix
     *
     * @return array<string, int>
     */
    public static function matched(array $answer, array $settings, string $billing): array {
        $matched = [];
        $relay = ($answer['is_relay'] ?? null) === true;
        $skip_hosting = $relay || ($answer['is_vpn'] ?? null) === true;
        $skip_proxies = $relay || (!empty($settings['skip_carrier_proxies']) && ($answer['is_carrier'] ?? null) === true);

        foreach (self::SIGNALS as $signal => $field) {
            $status = (int)($settings[$signal] ?? 0);
            // What the key's plan doesn't answer is absent, which is not a no: it matches nothing.
            $holds = ($answer[$field] ?? null) === true;

            if (($skip_hosting && $signal === 'hosting') || ($skip_proxies && in_array($signal, self::PROXIES, true))) {
                continue;
            }

            if ($status && $holds) {
                $matched[$signal] = $status;
            }
        }

        $asn = (int)($answer['asn']['asn'] ?? 0);

        if ((int)($settings['asn'] ?? 0) && $asn && in_array($asn, self::asns((string)($settings['asns'] ?? '')), true)) {
            $matched['asn'] = (int)$settings['asn'];
        }

        // An order from an unknown country matches neither kind of list, nor differs from the one it is billed to.
        $country = (string)($answer['location']['country'] ?? '');

        if ($country === '') {
            return $matched;
        }

        $countries = array_map('strval', (array)($settings['countries'] ?? []));

        if ((int)($settings['country'] ?? 0) && $countries !== []
            && in_array($country, $countries, true) !== (($settings['country_mode'] ?? '') === 'allow')) {
            $matched['country'] = (int)$settings['country'];
        }

        if ((int)($settings['billing'] ?? 0) && $billing !== ''
            && (self::PART_OF[$billing] ?? $billing) !== (self::PART_OF[$country] ?? $country)) {
            $matched['billing'] = (int)$settings['billing'];
        }

        return $matched;
    }

    /**
     * Whether the shop lets the address in whatever the rules say.
     */
    public static function isAllowed(string $ip, int $asn, string $list): bool {
        return Address::inBlocks($ip, Address::blocks(self::lines($list))) || ($asn > 0 && in_array($asn, self::asns($list), true));
    }

    /**
     * The entries that are none of what the setting takes.
     *
     * @return list<string>
     */
    public static function invalid(string $list, bool $takes_asns, bool $takes_addresses): array {
        return array_values(array_filter(self::lines($list), static function (string $entry) use ($takes_asns, $takes_addresses): bool {
            return !($takes_asns && self::asns($entry) !== []) && !($takes_addresses && Address::block($entry) !== null);
        }));
    }

    /**
     * @return list<string>
     */
    public static function lines(string $list): array {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $list) ?: []), 'strlen'));
    }

    /**
     * @return list<int>
     */
    private static function asns(string $list): array {
        $asns = [];

        foreach (self::lines($list) as $entry) {
            if (preg_match('/^AS(\d{1,10})$/i', $entry, $match) === 1 && (int)$match[1] > 0 && (int)$match[1] <= 4294967295) {
                $asns[] = (int)$match[1];
            }
        }

        return $asns;
    }
}
