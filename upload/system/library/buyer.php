<?php
namespace Opencart\System\Library\Extension\Internetdata;
/**
 * The address a request comes from. OpenCart's own oc_get_ip() believes headers a buyer can write, so this one starts from the
 * connection and reads a header only from a proxy: one with a private address, one the shop names, or Cloudflare.
 */
class Buyer {
    /**
     * The other end of the connection. OpenCart up to 4.1.0.3 writes a buyer's own Client-IP header over it in $_SERVER, so for a
     * request with that header it comes from where no script's write reaches. Under FastCGI the first of the two is empty where PHP
     * filled $_ENV before $_SERVER, which its variables_order decides.
     */
    public static function connection(string $opencart): string {
        if (version_compare($opencart, '4.1.0.4', '>=') || empty($_SERVER['HTTP_CLIENT_IP'])) {
            return (string)($_SERVER['REMOTE_ADDR'] ?? '');
        }

        return (string)(filter_input(INPUT_SERVER, 'REMOTE_ADDR', FILTER_UNSAFE_RAW) ?: getenv('REMOTE_ADDR'));
    }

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

        // Cloudflare names its caller here whatever the caller sent, and is never the buyer itself.
        if ($buyer !== null && Address::inBlocks($buyer, Address::blocks(Ranges::CLOUDFLARE))) {
            return Address::normalize((string)($server['HTTP_CF_CONNECTING_IP'] ?? '')) ?? Address::normalize((string)end($hops));
        }

        // A proxy that says nothing of who it speaks for isn't the buyer.
        if ($buyer !== null && Address::inBlocks($buyer, $proxies)) {
            return null;
        }

        return $buyer;
    }

    public static function isPublic(string $ip): bool {
        // PHP's ranges leave out the one hosts share behind their load balancers.
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
            && !Address::inBlocks($ip, Address::blocks(['100.64.0.0/10']));
    }
}
