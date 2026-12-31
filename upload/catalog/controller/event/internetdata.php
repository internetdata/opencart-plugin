<?php
namespace Opencart\Catalog\Controller\Extension\Internetdata\Event;
/**
 * Class Internetdata
 *
 * Keeps the address an order is placed from as the buyer places it. OpenCart checks the order later, and that can be in a request
 * of a payment service's own.
 */
class Internetdata extends \Opencart\System\Engine\Controller {
    /**
     * After catalog/model/checkout/order.addOrder
     *
     * @param array<mixed> $args
     * @param mixed        $output the order's ID
     */
    public function added(string &$route, array &$args, &$output): void {
        $this->keep((int)$output);
    }

    /**
     * After catalog/model/checkout/order.editOrder, which the checkout calls when its buyer comes back to change something
     *
     * @param array<mixed> $args
     * @param mixed        $output
     */
    public function edited(string &$route, array &$args, &$output): void {
        $this->keep((int)($args[0] ?? 0));
    }

    /**
     * The order editor can send the default status or zero with an address change. Keep the saved hold before
     * OpenCart moves the order or adjusts stock, including when that status would skip the fraud checks.
     *
     * @param array<mixed> $args
     */
    public function preserve(string &$route, array &$args): void {
        if (($this->request->get['route'] ?? '') !== 'api/order' || ($this->request->get['call'] ?? '') !== 'confirm'
            || !$this->config->get('fraud_internetdata_status')) {
            return;
        }

        $order_id = (int)($args[0] ?? 0);
        $query = $this->db->query("SELECT `order_status_id`
            FROM `" . DB_PREFIX . "internetdata_order`
            WHERE
                `order_id` = '" . $order_id . "'
                AND `date_released` IS NULL
                AND `order_status_id` > 0");

        if ($query->num_rows) {
            $args[1] = (int)$query->row['order_status_id'];
        }
    }

    /**
     * After catalog/model/checkout/order.addHistory
     *
     * OpenCart asks for no check when staff override it or pick a status that is neither processing nor complete, so an order they
     * have moved is told from here, by the API the admin moves it through.
     *
     * @param array<mixed> $args
     * @param mixed        $output
     */
    public function moved(string &$route, array &$args, &$output): void {
        if (($this->request->get['route'] ?? '') === 'api/order' && ($this->request->get['call'] ?? '') === 'history_add') {
            $this->load->model('extension/internetdata/fraud/internetdata');

            $this->model_extension_internetdata_fraud_internetdata->release((int)($args[0] ?? 0), !empty($args[4]));
        }
    }

    /**
     * After catalog/model/checkout/order.deleteOrder
     *
     * @param array<mixed> $args
     * @param mixed        $output
     */
    public function deleted(string &$route, array &$args, &$output): void {
        $this->db->query("DELETE FROM `" . DB_PREFIX . "internetdata_order` WHERE `order_id` = '" . (int)($args[0] ?? 0) . "'");
    }

    private function keep(int $order_id): void {
        $route = (string)($this->request->get['route'] ?? '');

        // An order made in the admin or by a subscription comes from staff or from the server, never from its buyer. The cron job
        // names no route, run by hand or by itself.
        if (!$order_id || $route === '' || !$this->config->get('fraud_internetdata_status') || preg_match('/^(api|cron)\/|^common\/cron/', $route)) {
            return;
        }

        $trusted = \Opencart\System\Library\Extension\Internetdata\Rules::lines((string)$this->config->get('fraud_internetdata_proxies'));
        $server = ['REMOTE_ADDR' => \Opencart\System\Library\Extension\Internetdata\Buyer::connection(VERSION)] + $_SERVER;
        $ip = \Opencart\System\Library\Extension\Internetdata\Buyer::address($server, $trusted);

        $this->load->model('extension/internetdata/fraud/internetdata');

        $this->model_extension_internetdata_fraud_internetdata->keepAddress($order_id, (string)$ip);
    }
}
