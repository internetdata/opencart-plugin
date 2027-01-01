<?php
// Installs the packed extension in the shop as its owner would, sets the rules, then buys as a guest from one address after another.
// Each order has to land on the status its rule names. Run by scripts/e2e.sh, inside its container.
const SHOP = 'http://localhost/';
$version = json_decode((string)file_get_contents('zip:///dist/internetdata.ocmod.zip#install.json'), true)['version'];
$checks = 0;

function check(string $what, bool $ok, mixed $seen = null): void {
    global $checks;
    $checks++;
    if (!$ok) {
        fwrite(STDERR, "FAIL $what: " . json_encode($seen) . "\n" . shell_exec('head -12 /var/www/storage/logs/error.log 2>/dev/null'));
        exit(1);
    }
}

function ask(string $jar, string $url, ?array $post = null, array $headers = []): string {
    $curl = curl_init(SHOP . $url);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 20,
        CURLOPT_USERAGENT => "Mozilla/5.0 (test)"]);
    if ($post !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = (string)curl_exec($curl);
    curl_close($curl);
    return $body;
}

$db = new mysqli('127.0.0.1', 'root', 'shop', 'shop');
$one = static fn (string $sql): ?array => $db->query($sql)->fetch_assoc();

// The admin: sign in, install the zip, turn the extension on.
$admin = '/tmp/admin.jar';
$page = ask($admin, 'admin/');
preg_match('/login_token=([a-z0-9]+)/', $page, $login);
$signed = json_decode(ask($admin, 'admin/index.php?route=common/login.login&login_token=' . ($login[1] ?? ''), ['username' => 'admin', 'password' => 'admin-pass-1']), true);
preg_match('/user_token=([a-z0-9]+)/', $signed['redirect'] ?? '', $token);
check('the admin signs in', isset($token[1]), [$signed, substr($page, 0, 300)]);
$go = static fn (string $route, ?array $post = null, string $more = ''): string => ask($admin, "admin/index.php?route=$route&user_token=$token[1]$more", $post);
$listed = $go('marketplace/installer') . $go('marketplace/installer.list');
$install = $one("SELECT * FROM oc_extension_install WHERE code = 'internetdata'");
check('the installer lists the zip', $install !== null && $install['version'] === $version, [$install, substr(strip_tags($listed), -500), glob('/var/www/storage/marketplace/*')]);
$done = $go('marketplace/installer.install', null, '&extension_install_id=' . $install['extension_install_id']);
check('the zip installs', is_file('/var/www/html/extension/internetdata/install.json'), $done);
$done = $go('extension/fraud.install', null, '&extension=internetdata&code=internetdata');
check('the extension installs', str_contains($done, 'success') && $one("SELECT COUNT(*) AS n FROM oc_event WHERE code = 'internetdata_order'")['n'] === '7', $done);
$page = $go('extension/internetdata/fraud/internetdata');
check('its settings page is drawn', str_contains($page, 'InternetData Order Check') && str_contains($page, 'A residential proxy') && str_contains($page, '>Germany<') && !str_contains($page, 'entry_') && !str_contains($page, 'help_'), substr(strip_tags($page), 0, 600));

[$pending, $processing, $denied, $reversed] = [1, 2, 8, 12];
$settings = [
    'fraud_internetdata_key' => 'test-key', 'fraud_internetdata_status' => 1, 'fraud_internetdata_vpn' => $denied, 'fraud_internetdata_hosting' => $reversed,
    'fraud_internetdata_country' => $reversed, 'fraud_internetdata_country_mode' => 'block', 'fraud_internetdata_countries' => ['DE'],
    'fraud_internetdata_asns' => '', 'fraud_internetdata_allowed' => '', 'fraud_internetdata_proxies' => ''
];
$save = static fn (array $changed): array => json_decode($go('extension/internetdata/fraud/internetdata.save', $changed + $settings), true) ?? [];
check('a line that means nothing is refused', isset($save(['fraud_internetdata_allowed' => "203.0.113.7\nmy office"])['error']['allowed']));
check('a proxy is no AS number', isset($save(['fraud_internetdata_proxies' => 'AS54113'])['error']['proxies']));
check('no key, no check', isset($save(['fraud_internetdata_key' => ''])['error']['key']));
$point = static function () use ($db): void {
    $db->query("DELETE FROM oc_setting WHERE `key` = 'fraud_internetdata_api'");
    $db->query("INSERT INTO oc_setting SET store_id = 0, code = 'fraud_internetdata', `key` = 'fraud_internetdata_api', value = 'http://127.0.0.1:8081', serialized = 0");
};
check('the settings save', isset(($seen = $save([]))['success']), $seen);
$point();

// So that an order has a country it's billed to, which OpenCart's checkout leaves out unless the shop asks for it. A new shop has no
// row for the setting at all.
$db->query("DELETE FROM oc_setting WHERE `key` = 'config_checkout_payment_address'");
$db->query("INSERT INTO oc_setting SET store_id = 0, code = 'config', `key` = 'config_checkout_payment_address', value = '1', serialized = 0");

// A guest's order, paid on delivery, whose request came through the proxies in $forwarded.
$buy = static function (string $forwarded, array $headers = [], bool $again = false) use ($one): array {
    static $buyer = 0;
    $jar = '/tmp/buyer' . ++$buyer . '.jar';
    @unlink($jar);
    $from = ["X-Forwarded-For: $forwarded", ...$headers];
    $ask = static fn (string $route, ?array $post = null): string => ask($jar, "index.php?route=$route&language=en-gb", $post, $from);
    $ask('common/home');
    $seen = [$ask('checkout/cart.add', ['product_id' => 40, 'quantity' => 1])];
    preg_match('/register_token=([a-z0-9]+)/', $ask('checkout/checkout'), $token);
    $address = ['firstname' => 'Test', 'lastname' => 'Buyer', 'company' => '', 'address_1' => '1 Test Street', 'address_2' => '', 'city' => 'London', 'postcode' => 'N1 1AA', 'country_id' => 222, 'zone_id' => 3553];
    $post = ['account' => 0, 'customer_group_id' => 1, 'firstname' => 'Test', 'lastname' => 'Buyer', 'email' => "buyer$buyer@example.com", 'telephone' => '02000000000', 'address_match' => 0];
    foreach ($address as $name => $value) {
        $post["payment_$name"] = $post["shipping_$name"] = $value;
    }
    // 4.1.0.1's checkout asks for these two under the wrong name, so nobody could buy from it by hand. It was out for a day.
    $post += ['country_id' => $address['country_id'], 'zone_id' => $address['zone_id']];
    $seen[] = $ask('checkout/register.save&register_token=' . ($token[1] ?? ''), $post);
    $seen[] = $ask('checkout/shipping_method.quote');
    $seen[] = $ask('checkout/shipping_method.save', ['shipping_method' => 'flat.flat']);
    $seen[] = $ask('checkout/payment_method.getMethods');
    $seen[] = $ask('checkout/payment_method.save', ['payment_method' => 'cod.cod']);
    $ask('checkout/confirm.confirm');
    $seen[] = $ask('extension/opencart/payment/cod.confirm');
    // As a payment service's own message does, once the buyer is back in the shop.
    $seen[] = $again ? $ask('extension/opencart/payment/cod.confirm') : '';
    $order = $one('SELECT o.order_id, o.ip AS opencart_ip, o.order_status_id, i.ip, i.found, i.date_checked FROM oc_order o LEFT JOIN oc_internetdata_order i USING (order_id) ORDER BY o.order_id DESC LIMIT 1');
    return ($order ?? []) + ['jar' => $jar, 'seen' => array_map(static fn (string $body): string => substr($body, 0, 160), $seen)];
};
$status = static fn (array $order): int => (int)($order['order_status_id'] ?? -1);

$home = $buy('81.2.69.160');
check('an ordinary order goes through', $status($home) === $pending && $home['ip'] === '81.2.69.160' && $home['date_checked'] !== null, $home);
$vpn = $buy('45.83.91.1');
check('a VPN matches its own rule alone', $status($vpn) === $denied && json_decode($vpn['found'], true)['matched'] === ['vpn'], $vpn);
$paid = $buy('45.83.91.1', [], true);
check('a payment service\'s second message doesn\'t release it', $status($paid) === $denied, $paid);
$told = $go('sale/order.call', ['order_id' => $paid['order_id'], 'order_status_id' => $processing, 'comment' => '', 'notify' => 0, 'override' => 0], '&call=history_add&store_id=0&language=en-gb&currency=USD');
$now = $one("SELECT o.order_status_id, i.date_released FROM oc_order o JOIN oc_internetdata_order i USING (order_id) WHERE order_id = $paid[order_id]");
check('staff do, and it stays where they put it', $status($now) === $processing && $now['date_released'] !== null, [$told, $now]);
$go('sale/order.delete', ['selected' => [$paid['order_id']]]);
check('a deleted order takes what was found with it', $one("SELECT COUNT(*) AS n FROM oc_internetdata_order WHERE order_id = $paid[order_id]")['n'] === '0');
// Staff who override the check, and staff who pick a status OpenCart doesn't check for, each followed by a late payment message.
foreach (['an order staff override' => [$processing, 1], 'one they put on another status' => [$reversed, 0]] as $what => [$to, $override]) {
    $held = $buy('45.83.91.1');
    $go('sale/order.call', ['order_id' => $held['order_id'], 'order_status_id' => $to, 'comment' => '', 'notify' => 0, 'override' => $override], '&call=history_add&store_id=0&language=en-gb&currency=USD');
    $moved = $one("SELECT order_status_id FROM oc_order WHERE order_id = $held[order_id]");
    ask($held['jar'], 'index.php?route=extension/opencart/payment/cod.confirm&language=en-gb', null, ['X-Forwarded-For: 45.83.91.1']);
    $later = $one("SELECT order_status_id FROM oc_order WHERE order_id = $held[order_id]");
    check("$what isn't held again", $status($held) === $denied && $status($moved) === $to && $status($later) === $pending, [$held, $moved, $later]);
}
$forged = $buy('81.2.69.160, 45.83.91.1', ['CF-Connecting-IP: 81.2.69.160', 'X-Real-IP: 81.2.69.160', 'Client-IP: 81.2.69.160']);
check('headers a buyer writes don\'t hide them', $forged['opencart_ip'] === '81.2.69.160' && $forged['ip'] === '45.83.91.1' && $status($forged) === $denied, $forged);
$relay = $buy('104.28.1.1');
check('a privacy relay is no hosting server', $status($relay) === $pending && $relay['date_checked'] !== null, $relay);
$country = $buy('93.104.1.2');
check('a country on the list', $status($country) === $reversed, $country);
$down = $buy('8.8.4.4');
check('an outage holds no order', $status($down) === $pending && $down['date_checked'] === null, $down);
$spent = $buy('9.9.9.9');
check('nor does a used-up quota, and the log says so', $status($spent) === $pending && str_contains((string)shell_exec('cat /var/www/storage/logs/error.log'), 'your quota is used up'), $spent);

$asked = explode("\n", trim((string)file_get_contents('/tmp/asked')));
check('one lookup an order, on the key, naming the plugin first', count($asked) === 10 && $asked[0] === "81.2.69.160 internetdata-opencart/$version test-key", $asked);
$tab = $go('sale/order.info', null, '&order_id=' . $vpn['order_id']);
check('the order\'s page says what was found', str_contains($tab, 'NordVPN') && str_contains($tab, 'AS9009 M247 Europe SRL') && str_contains($tab, 'https://internetdata.io/45.83.91.1'), substr(strip_tags($tab), -600));

// What staff do short of moving an order on. It is held by its status, and one not checked yet by the check still to come.
$staff = static fn (array $order, int $to, int $override = 0): string => $go('sale/order.call', ['order_id' => $order['order_id'], 'order_status_id' => $to, 'comment' => 'A note', 'notify' => 0, 'override' => $override], '&call=history_add&store_id=0&language=en-gb&currency=USD');
$paid = static fn (array $order): string => ask($order['jar'], 'index.php?route=extension/opencart/payment/cod.confirm&language=en-gb', null, ['X-Forwarded-For: 45.83.91.1']);
$at = static fn (array $order): int => $status($one("SELECT order_status_id FROM oc_order WHERE order_id = $order[order_id]"));
$pays = static fn (int $to) => $db->query("UPDATE oc_setting SET value = '$to' WHERE `key` = 'payment_cod_order_status_id'");
$noted = $buy('45.83.91.1');
$staff($noted, $denied);
$paid($noted);
check('a note on a held order doesn\'t release it', $at($noted) === $denied, $noted);
// An order OpenCart asks for no check of yet, since its payment method leaves it at a status outside both lists.
$unpaid = 10;
$pays($unpaid);
[$noted, $moved, $approved] = [$buy('45.83.91.1'), $buy('45.83.91.1'), $buy('45.83.91.1')];
check('an order still to be paid isn\'t checked', $status($noted) === $unpaid && $noted['date_checked'] === null, $noted);
$staff($noted, $unpaid);
$staff($moved, $processing);
check('one staff are first to move is checked then', $at($moved) === $denied, $moved);
$staff($moved, $processing);
check('and goes where they put it the second time', $at($moved) === $processing, $moved);
$staff($approved, $processing, 1);
$pays($pending);
$paid($noted);
check('a note on it doesn\'t spare it the check once it is paid', $at($noted) === $denied, $noted);
$paid($approved);
check('staff\'s override does', $at($approved) === $pending, $approved);

foreach (['address', 'ranges', 'buyer'] as $file) {
    require_once "/var/www/html/extension/internetdata/system/library/$file.php";
}
$from = static fn (array $server, array $trusted): ?string => Opencart\System\Library\Extension\Internetdata\Buyer::address($server, $trusted);
$seen = $from(['REMOTE_ADDR' => '173.245.48.5', 'HTTP_CF_CONNECTING_IP' => '81.2.69.160'], ['173.245.48.0/20']);
check('Cloudflare named as a trusted proxy still names the buyer', $seen === '81.2.69.160', $seen);
$seen = $from(['REMOTE_ADDR' => '203.0.113.9'], ['203.0.113.0/24']);
check('a trusted proxy that names nobody is no buyer', $seen === null, $seen);
// This script's own request names no connection, so all there is to read is what was written into $_SERVER.
$_SERVER = ['REMOTE_ADDR' => '81.2.69.160', 'HTTP_CLIENT_IP' => '81.2.69.160'] + $_SERVER;
$seen = Opencart\System\Library\Extension\Internetdata\Buyer::connection('4.1.0.3');
check('a header is never taken for a connection the server didn\'t name', $seen === '', $seen);
$seen = Opencart\System\Library\Extension\Internetdata\Buyer::connection('4.1.0.4');
check('what the shop itself wrote there counts, once OpenCart leaves it alone', $seen === '81.2.69.160', $seen);

// Upgrading an existing shop replaces the files but leaves its five registered events and orders in place.
$db->query("DELETE FROM oc_event
    WHERE
        code = 'internetdata_order'
        AND `trigger` IN ('catalog/model/checkout/order.addHistory/before', 'catalog/model/checkout/order.editOrder/before')");
check('the upgrade saves without uninstalling', isset($save([])['success']));
$point();
check('saving restores just the two missing events', $one("SELECT COUNT(*) AS n FROM oc_event WHERE code = 'internetdata_order'")['n'] === '7');
check('the original hold survives the upgrade', $at($vpn) === $denied, $vpn);

// Editing a field uses Confirm, which is separate from changing the status under History.
$edit = [
    'order_id' => $vpn['order_id'], 'customer_id' => 0, 'customer_group_id' => 1, 'payment_address_id' => 0, 'shipping_address_id' => 0,
    'firstname' => 'Test', 'lastname' => 'Buyer', 'email' => 'buyer@example.com', 'telephone' => '02000000000',
    'product' => [['product_id' => 40, 'quantity' => 1]],
    'shipping_method' => ['name' => 'Flat Shipping Rate', 'code' => 'flat.flat', 'cost' => 5, 'tax_class_id' => 9],
    'payment_method' => ['name' => 'Cash On Delivery', 'code' => 'cod.cod'], 'comment' => 'Please ring the bell.'
];
foreach (['shipping_', 'payment_'] as $prefix) {
    $address = ['firstname' => 'Test', 'lastname' => 'Buyer', 'address_1' => '2 Test Street', 'city' => 'London', 'postcode' => 'N1 1AA', 'country_id' => 222, 'zone_id' => 3553];
    foreach ($address as $field => $value) {
        $edit[$prefix . $field] = $value;
    }
}
$reply = $go('sale/order.call', $edit, '&call=confirm&store_id=0&language=en-gb&currency=USD');
$after = $one("SELECT o.order_status_id, o.shipping_address_1, i.date_released
    FROM oc_order o
    JOIN oc_internetdata_order i USING (order_id)
    WHERE order_id = $vpn[order_id]");
check('editing the shipping address keeps the hold', $after['shipping_address_1'] === '2 Test Street' && $status($after) === $denied && $after['date_released'] === null, [$after, substr($reply, 0, 360)]);

// No answer on the first attempt means the order proceeds. A later payment message cannot change that decision.
$attempts = file_get_contents('/tmp/asked');
touch('/tmp/recovered');
$paid($down);
check('no repeat lookup after a failed check', $at($down) === $pending && file_get_contents('/tmp/asked') === $attempts, $down);
$race = $buy('45.83.91.8');
check('a late error honors the result already saved for the order', $status($race) === $denied, $race);

// A payment service can refund an order without going through the admin's History form.
$refund = $buy('45.83.91.1');
$pays(11);
$paid($refund);
$pays($pending);
check('the payment service set the refund status', $at($refund) === 11, $refund);
$edit['order_id'] = $refund['order_id'];
$go('sale/order.call', $edit, '&call=confirm&store_id=0&language=en-gb&currency=USD');
check('an address edit does not reopen a refunded order', $at($refund) === 11, $at($refund));

$staff($vpn, $processing, 1);
$paid($vpn);
check('a staff override releases the edited order', $at($vpn) === $pending, $vpn);

check('the allowed list saves', isset($save(['fraud_internetdata_allowed' => 'AS9009'])['success']));
$point();
$allowed = $buy('45.83.91.1');
check('a network on the shop\'s list goes through', $status($allowed) === $pending, $allowed);
check('the billing rule saves', isset($save(['fraud_internetdata_vpn' => 0, 'fraud_internetdata_hosting' => 0, 'fraud_internetdata_country' => 0, 'fraud_internetdata_billing' => $reversed])['success']));
$point();
$abroad = $buy('93.104.1.2');
check('an order from another country than it\'s billed to', $status($abroad) === $reversed && json_decode($abroad['found'], true)['matched'] === ['billing'], $abroad);
$jersey = $buy('212.9.0.1');
check('Jersey is no other country than the United Kingdom', $status($jersey) === $pending && $jersey['date_checked'] !== null, $jersey);
$same = $buy('81.2.69.160');
check('nor is the country it\'s billed to', $status($same) === $pending && $same['date_checked'] !== null, $same);
$proxies = ['fraud_internetdata_vpn' => 0, 'fraud_internetdata_resproxy' => $denied];
check('the proxy rule saves', isset($save($proxies)['success']));
$point();
$shared = $buy('85.255.232.2');
check('a proxy still takes precedence over a country by default', $status($shared) === $denied && json_decode($shared['found'], true)['matched'] === ['resproxy', 'country'], $shared);
check('the carrier exception saves', isset($save($proxies + ['fraud_internetdata_skip_carrier_proxies' => 1])['success']));
$page = $go('extension/internetdata/fraud/internetdata');
check('the carrier switch stays on', preg_match('/id="input-skip-carrier-proxies"[^>]+ checked/', $page) === 1 && str_contains($page, 'Skip proxy checks on carrier networks'));
$point();
$shared = $buy('85.255.232.1');
check('a proxy on a carrier network goes through', $status($shared) === $pending && $shared['date_checked'] !== null, $shared);
$unknown = $buy('81.2.69.161');
check('no carrier flag grants no exception', $status($unknown) === $denied, $unknown);
$abroad = $buy('85.255.232.2');
check('the country still counts', $status($abroad) === $reversed && json_decode($abroad['found'], true)['matched'] === ['country'], $abroad);
$server = $buy('45.83.91.1');
check('hosting alone does not catch a VPN', $status($server) === $pending && $server['date_checked'] !== null, $server);
$go('extension/fraud.uninstall', null, '&extension=internetdata&code=internetdata');
check('nothing is left of it', $db->query("SHOW TABLES LIKE 'oc_internetdata_order'")->num_rows === 0 && $one("SELECT COUNT(*) AS n FROM oc_event WHERE code = 'internetdata_order'")['n'] === '0');
$save([]);
check('an old settings tab cannot register events after uninstall', $one("SELECT COUNT(*) AS n FROM oc_event WHERE code = 'internetdata_order'")['n'] === '0');

echo "e2e: ok, $checks checks\n";
