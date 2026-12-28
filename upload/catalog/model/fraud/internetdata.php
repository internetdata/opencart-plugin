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

    public function release(int $order_id): void {
        $this->db->query("UPDATE `" . DB_PREFIX . "internetdata_order` SET `date_released` = NOW() WHERE `order_id` = '" . (int)$order_id . "' AND `date_released` IS NULL");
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

        // Staff move an order through OpenCart's own API, and the move itself releases it.
        if (str_starts_with((string)($this->request->get['route'] ?? ''), 'api/')) {
            return 0;
        }

        if ($query->row['date_checked'] !== null) {
            return (int)$query->row['order_status_id'];
        }

        $ip = (string)$query->row['ip'];

        if ($ip === '' || !Buyer::isPublic($ip)) {
            // Behind a proxy the shop isn't told of, every order looks like this one.
            $this->log->write('InternetData: order ' . $order_id . ' came from ' . ($ip ?: 'no address') . ', which is no buyer\'s. If a proxy stands in front of this shop, name it under Trusted Proxies.');

            return 0;
        }

        $allowed = (string)$this->config->get('fraud_internetdata_allowed');

        if (Rules::isAllowed($ip, 0, $allowed)) {
            return 0;
        }

        $settings = [];

        foreach ([...array_keys(Rules::SIGNALS), 'asn', 'asns', 'country', 'countries', 'country_mode', 'billing'] as $name) {
            $settings[$name] = $this->config->get('fraud_internetdata_' . $name);
        }

        try {
            $answer = Lookup::find(trim((string)$this->config->get('fraud_internetdata_key')), $ip, (string)$this->config->get('fraud_internetdata_api'));
        } catch (\Throwable $e) {
            // An outage or a used-up quota never holds an order.
            $this->log->write('InternetData: order ' . $order_id . ' couldn\'t be checked: ' . $e->getMessage());

            return 0;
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

        $this->db->query("UPDATE `" . DB_PREFIX . "internetdata_order` SET `found` = '" . $this->db->escape(json_encode($found)) . "', `order_status_id` = '" . $status . "', `date_checked` = NOW() WHERE `order_id` = '" . $order_id . "'");

        return $status;
    }
}
