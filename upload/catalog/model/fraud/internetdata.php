<?php
namespace Opencart\Catalog\Model\Extension\Internetdata\Fraud;

use Opencart\System\Library\Extension\Internetdata\Buyer;
use Opencart\System\Library\Extension\Internetdata\Lookup;
use Opencart\System\Library\Extension\Internetdata\Rules;
/**
 * Class Internetdata
 *
 * Can be called from $this->load->model('extension/internetdata/fraud/internetdata');
 */
class Internetdata extends \Opencart\System\Engine\Model {
    public function keepAddress(int $order_id, string $ip): void {
        // One already checked keeps what it was checked by.
        $this->db->query("INSERT INTO `" . DB_PREFIX . "internetdata_order` SET `order_id` = '" . (int)$order_id . "', `ip` = '" . $this->db->escape($ip) . "', `date_added` = NOW() ON DUPLICATE KEY UPDATE `ip` = IF(`date_checked` IS NULL, VALUES(`ip`), `ip`)");
    }

    /**
     * Release
     *
     * Leaves an order to staff once they have moved it off the status it was held at. One that wasn't checked yet is theirs only if
     * they overrode the check: a note, or a move to a status OpenCart asks for no check at, says nothing of the address.
     */
    public function release(int $order_id, bool $override): void {
        $this->db->query("UPDATE `" . DB_PREFIX . "internetdata_order` `i` JOIN `" . DB_PREFIX . "order` `o` ON (`o`.`order_id` = `i`.`order_id`) SET `i`.`date_released` = NOW() WHERE `i`.`order_id` = '" . (int)$order_id . "' AND `i`.`date_released` IS NULL AND `o`.`order_status_id` != `i`.`order_status_id`" . ($override ? "" : " AND `i`.`date_checked` IS NOT NULL"));
    }

    /**
     * Check
     *
     * OpenCart calls this each time an order moves to a processing or complete status, and gives it the status this answers, 0 being
     * none. An order that matched keeps its status until staff move it, whatever a payment service says of it meanwhile, and one
     * that staff have moved is theirs from then on.
     *
     * @param array<string, mixed> $order_info
     */
    public function check(array $order_info): int {
        $order_id = (int)$order_info['order_id'];
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "internetdata_order` WHERE `order_id` = '" . $order_id . "'");

        if (!$query->num_rows || $query->row['date_released'] !== null) {
            return 0;
        }

        if ($query->row['date_checked'] !== null) {
            // Staff move an order through OpenCart's own API, and one that was checked goes where they put it.
            $history = ($this->request->get['route'] ?? '') === 'api/order' && ($this->request->get['call'] ?? '') === 'history_add';

            return $history ? 0 : (int)$query->row['order_status_id'];
        }

        $ip = (string)$query->row['ip'];

        if ($ip === '' || !Buyer::isPublic($ip)) {
            // Behind a proxy the shop isn't told of, every order looks like this one.
            $this->log->write('InternetData: order ' . $order_id . ' came from ' . ($ip ?: 'no address') . ', which is no buyer\'s. If a proxy stands in front of this shop, name it under Trusted Proxies.');

            return $this->decide($order_id);
        }

        $allowed = (string)$this->config->get('fraud_internetdata_allowed');

        if (Rules::isAllowed($ip, 0, $allowed)) {
            return $this->decide($order_id);
        }

        $settings = [];

        foreach ([...array_keys(Rules::SIGNALS), 'skip_carrier_proxies', 'asn', 'asns', 'country', 'countries', 'country_mode', 'billing'] as $name) {
            $settings[$name] = $this->config->get('fraud_internetdata_' . $name);
        }

        try {
            $answer = Lookup::find(trim((string)$this->config->get('fraud_internetdata_key')), $ip, (string)$this->config->get('fraud_internetdata_api'));
        } catch (\Throwable $e) {
            // An outage or a used-up quota never holds an order.
            $this->log->write('InternetData: order ' . $order_id . ' couldn\'t be checked: ' . $e->getMessage());

            return $this->decide($order_id);
        }

        $asn = (int)($answer['asn']['asn'] ?? 0);
        $matched = Rules::isAllowed($ip, $asn, $allowed) ? [] : Rules::matched($answer, $settings, (string)($order_info['payment_iso_code_2'] ?? ''));

        $found = [
            'matched' => array_keys($matched),
            'vpn'     => (string)($answer['vpn']['provider_name'] ?? ''),
            'country' => (string)($answer['location']['country_name'] ?? ''),
            'asn'     => $asn,
            'network' => (string)($answer['asn']['name'] ?? '')
        ];

        $status = $matched ? (int)reset($matched) : 0;

        return $this->decide($order_id, $status, $found);
    }

    /**
     * The buyer's return and a payment message can overlap. Whichever finishes first decides for both, even if
     * the lookup failed and the shop accepted the order. Only a successful lookup belongs on the order page.
     *
     * @param array<string, mixed>|null $found
     */
    private function decide(int $order_id, int $status = 0, ?array $found = null): int {
        $decision = $found === null
            ? "`date_released` = NOW()"
            : "`date_checked` = NOW()
                , `order_status_id` = '" . $status . "'
                , `found` = '" . $this->db->escape(json_encode($found)) . "'";

        $this->db->query("UPDATE `" . DB_PREFIX . "internetdata_order`
            SET " . $decision . "
            WHERE
                `order_id` = '" . $order_id . "'
                AND `date_checked` IS NULL
                AND `date_released` IS NULL");

        $query = $this->db->query("SELECT `order_status_id`
            FROM `" . DB_PREFIX . "internetdata_order`
            WHERE
                `order_id` = '" . $order_id . "'
                AND `date_released` IS NULL");

        return (int)($query->row['order_status_id'] ?? 0);
    }
}
