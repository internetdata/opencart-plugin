<?php
namespace Opencart\Admin\Controller\Extension\Internetdata\Event;
/**
 * Class Internetdata
 */
class Internetdata extends \Opencart\System\Engine\Controller {
    /**
     * After admin/model/sale/order.deleteOrder: what was found of an order goes with it.
     *
     * @param array<mixed> $args
     * @param mixed        $output
     */
    public function deleted(string &$route, array &$args, &$output): void {
        $this->db->query("DELETE FROM `" . DB_PREFIX . "internetdata_order` WHERE `order_id` = '" . (int)($args[0] ?? 0) . "'");
    }
}
