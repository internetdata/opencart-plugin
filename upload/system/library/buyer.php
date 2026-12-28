<?php
namespace Opencart\System\Library\Extension\Internetdata;
/**
 * The address a request comes from. OpenCart's own oc_get_ip() believes headers a buyer can write, so this one starts from the
 * connection and reads a header only from a proxy: one with a private address, one the shop names, or Cloudflare.
 */
class Buyer {
    /**
     * @param array<string, mixed> $server
     * @param list<string>         $trusted
     */
    public static function address(array $server, array $trusted): ?string {
        $proxies = Address::blocks($trusted);
        $hops = array_values(array_filter(array_map('trim', explode(',', (string)($server['HTTP_X_FORWARDED_FOR'] ?? ''))), 'strlen'));
        $buyer = Address::normalize((string)($server['REMOTE_ADDR'] ?? ''));

        while ($buyer !== null && $hops !== [] && (!self::isPublic($buyer) || Address::inBlocks($buyer, $proxies))) {
            $before = Address::normalize((string)end($hops));

            if ($before === null) {
                break;
            }

            array_pop($hops);
            $buyer = $before;
        }

        // A proxy that says nothing of who it speaks for isn't the buyer.
        if ($buyer !== null && Address::inBlocks($buyer, $proxies)) {
            return null;
        }

        // Cloudflare names its caller here whatever the caller sent, and is never the buyer itself.
        if ($buyer !== null && Address::inBlocks($buyer, Address::blocks(Ranges::CLOUDFLARE))) {
            return Address::normalize((string)($server['HTTP_CF_CONNECTING_IP'] ?? '')) ?? Address::normalize((string)end($hops));
        }

        return $buyer;
    }

    public static function isPublic(string $ip): bool {
        // PHP's ranges leave out the one hosts share behind their load balancers.
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
            && !Address::inBlocks($ip, Address::blocks(['100.64.0.0/10']));
    }
}
