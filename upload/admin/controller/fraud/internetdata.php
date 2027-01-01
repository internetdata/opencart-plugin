<?php
namespace Opencart\Admin\Controller\Extension\Internetdata\Fraud;

use Opencart\System\Library\Extension\Internetdata\Rules;
/**
 * Class Internetdata
 *
 * The settings page, and what the check found on an order's own page.
 */
class Internetdata extends \Opencart\System\Engine\Controller {
    /** Each rule's setting holds the order status it leads to, 0 being none. */
    private const RULES = ['tor', 'vpn', 'pubproxy', 'resproxy', 'mobproxy', 'dcproxy', 'ispproxy', 'hosting', 'relay'];

    public function index(): void {
        $this->load->language('extension/internetdata/fraud/internetdata');

        $this->document->setTitle($this->language->get('heading_title'));

        $token = 'user_token=' . $this->session->data['user_token'];

        $data['breadcrumbs'] = [
            ['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', $token)],
            ['text' => $this->language->get('text_extension'), 'href' => $this->url->link('marketplace/extension', $token . '&type=fraud')],
            ['text' => $this->language->get('heading_title'), 'href' => $this->url->link('extension/internetdata/fraud/internetdata', $token)]
        ];

        $data['save'] = $this->url->link('extension/internetdata/fraud/internetdata.save', $token);
        $data['back'] = $this->url->link('marketplace/extension', $token . '&type=fraud');

        $this->load->model('localisation/order_status');

        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

        $data['rules'] = [];

        foreach (self::RULES as $rule) {
            $data['rules'][] = [
                'code'  => $rule,
                'name'  => $this->language->get('entry_' . $rule),
                'help'  => $rule == 'hosting' || $rule == 'relay' ? $this->language->get('help_' . $rule) : '',
                'value' => (int)$this->config->get('fraud_internetdata_' . $rule)
            ];
        }

        $this->load->model('localisation/country');

        $chosen = array_map('strval', (array)$this->config->get('fraud_internetdata_countries'));

        $data['countries'] = [];

        foreach ($this->model_localisation_country->getCountries() as $country) {
            if (in_array($country['iso_code_2'], Rules::NEVER_ANSWERED, true)) {
                continue;
            }

            $data['countries'][] = ['code' => $country['iso_code_2'], 'name' => $country['name'], 'chosen' => in_array($country['iso_code_2'], $chosen, true)];
        }

        foreach (['key', 'skip_carrier_proxies', 'country', 'country_mode', 'billing', 'asn', 'asns', 'allowed', 'proxies', 'status'] as $name) {
            $data['fraud_internetdata_' . $name] = $this->config->get('fraud_internetdata_' . $name);
        }

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/internetdata/fraud/internetdata', $data));
    }

    public function save(): void {
        $this->load->language('extension/internetdata/fraud/internetdata');

        $json = [];
        $post = $this->request->post;

        if (!$this->user->hasPermission('modify', 'extension/internetdata/fraud/internetdata')) {
            $json['error']['warning'] = $this->language->get('error_permission');
        }

        if (!empty($post['fraud_internetdata_status']) && trim((string)($post['fraud_internetdata_key'] ?? '')) === '') {
            $json['error']['key'] = $this->language->get('error_key');
        }

        // A line that can match nobody is refused as it is saved, or the shop would count on it.
        foreach (['asns' => [true, false], 'allowed' => [true, true], 'proxies' => [false, true]] as $name => [$asns, $addresses]) {
            $invalid = Rules::invalid((string)($post['fraud_internetdata_' . $name] ?? ''), $asns, $addresses);

            if ($invalid) {
                $json['error'][$name] = sprintf($this->language->get('error_' . $name), implode(', ', $invalid));
            }
        }

        if (isset($json['error']) && !isset($json['error']['warning'])) {
            $json['error']['warning'] = $this->language->get('error_warning');
        }

        if (!$json && !$this->registerOrderEdit()) {
            $json['error']['warning'] = $this->language->get('error_install');
        }

        if (!$json) {
            $this->load->model('setting/setting');

            $this->model_setting_setting->editSetting('fraud_internetdata', $post);

            $json['success'] = $this->language->get('text_success');
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function install(): void {
        if (!$this->user->hasPermission('modify', 'extension/fraud')) {
            return;
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "internetdata_order` (
            `order_id` INT(11) NOT NULL,
            `ip` VARCHAR(45) NOT NULL,
            `found` TEXT DEFAULT NULL,
            `order_status_id` INT(11) NOT NULL DEFAULT 0,
            `date_added` DATETIME NOT NULL,
            `date_checked` DATETIME DEFAULT NULL,
            `date_released` DATETIME DEFAULT NULL,
            PRIMARY KEY (`order_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->load->model('setting/event');

        $this->model_setting_event->deleteEventByCode('internetdata_order');

        $events = [
            'catalog/model/checkout/order.addOrder'    => 'added',
            'catalog/model/checkout/order.editOrder'   => 'edited',
            'catalog/model/checkout/order.addHistory'  => 'moved',
            'catalog/model/checkout/order.deleteOrder' => 'deleted',
            'admin/model/sale/order.deleteOrder'       => 'deleted'
        ];

        foreach ($events as $method => $action) {
            $this->model_setting_event->addEvent([
                'code'        => 'internetdata_order',
                'description' => 'InternetData Order Check keeps the address an order is placed from, and leaves an order alone once staff have moved it.',
                'trigger'     => $method . '/after',
                'action'      => 'extension/internetdata/event/internetdata.' . $action,
                'status'      => 1,
                'sort_order'  => 1
            ]);
        }

        $this->registerOrderEdit();
    }

    // Shops upgrading the files save their settings once. Uninstalling first would erase the order decisions.
    private function registerOrderEdit(): bool {
        $query = $this->db->query("SELECT `trigger`
            FROM `" . DB_PREFIX . "event`
            WHERE `code` = 'internetdata_order'");
        $installed = array_column($query->rows, 'trigger');

        // Someone may have uninstalled the extension since the settings page was opened.
        if (!in_array('catalog/model/checkout/order.addOrder/after', $installed, true)) {
            return false;
        }

        $events = [
            'catalog/model/checkout/order.editOrder/before'  => 'remember',
            'catalog/model/checkout/order.addHistory/before' => 'preserve'
        ];

        $this->load->model('setting/event');

        foreach ($events as $trigger => $action) {
            if (!in_array($trigger, $installed, true)) {
                $this->model_setting_event->addEvent([
                    'code'        => 'internetdata_order',
                    'description' => 'Keep the order status when staff edit an address.',
                    'trigger'     => $trigger,
                    'action'      => 'extension/internetdata/event/internetdata.' . $action,
                    'status'      => 1,
                    'sort_order'  => 1
                ]);
            }
        }

        return true;
    }

    public function uninstall(): void {
        if (!$this->user->hasPermission('modify', 'extension/fraud')) {
            return;
        }

        $this->load->model('setting/event');

        $this->model_setting_event->deleteEventByCode('internetdata_order');

        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "internetdata_order`");
    }

    /**
     * The tab OpenCart adds to an order's page, empty for an order that wasn't checked.
     */
    public function order(): string {
        $this->load->language('extension/internetdata/fraud/internetdata');

        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "internetdata_order` WHERE `order_id` = '" . (int)($this->request->get['order_id'] ?? 0) . "' AND `date_checked` IS NOT NULL");

        if (!$query->num_rows) {
            return '';
        }

        $found = json_decode((string)$query->row['found'], true) ?: [];

        $data['ip'] = $query->row['ip'];
        $data['country'] = $found['country'] ?? '';
        $data['network'] = trim((($found['asn'] ?? 0) ? 'AS' . $found['asn'] . ' ' : '') . ($found['network'] ?? ''));
        $data['vpn'] = $found['vpn'] ?? '';
        $data['matched'] = array_map(fn (string $rule): string => $this->language->get('entry_' . $rule), $found['matched'] ?? []);
        $data['more'] = 'https://internetdata.io/' . rawurlencode((string)$query->row['ip']);

        return $this->load->view('extension/internetdata/fraud/internetdata_order', $data);
    }
}
