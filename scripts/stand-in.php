<?php
// The API stood in for: one address of each kind the test orders from, and what it was asked, kept for the test to read.
$ip = rawurldecode(trim((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
file_put_contents('/tmp/asked', $ip . ' ' . ($_SERVER['HTTP_USER_AGENT'] ?? '') . ' ' . ($_SERVER['HTTP_X_API_KEY'] ?? '') . "\n", FILE_APPEND);
header('Content-Type: application/json');
$no = array_fill_keys(['is_vpn', 'is_tor', 'is_relay', 'is_resproxy', 'is_dcproxy', 'is_mobproxy', 'is_ispproxy', 'is_pubproxy', 'is_hosting'], false);
$place = static fn (string $code, string $name): array => ['location' => ['country' => $code, 'country_name' => $name]];
$asn = static fn (int $asn, string $name): array => ['asn' => ['asn' => $asn, 'name' => $name]];
$answers = [
    '45.83.91.1'   => ['is_vpn' => true, 'is_hosting' => true, 'vpn' => ['provider_name' => 'NordVPN']] + $place('SE', 'Sweden') + $asn(9009, 'M247 Europe SRL'),
    '104.28.1.1'   => ['is_relay' => true, 'is_hosting' => true] + $place('GB', 'United Kingdom') + $asn(13335, 'Cloudflare, Inc.'),
    '81.2.69.160'  => $place('GB', 'United Kingdom') + $asn(20712, 'Andrews & Arnold Ltd'),
    '81.2.69.161'  => ['is_resproxy' => true] + $place('GB', 'United Kingdom'),
    '85.255.232.1' => ['is_resproxy' => true, 'is_carrier' => true] + $place('GB', 'United Kingdom'),
    '85.255.232.2' => ['is_resproxy' => true, 'is_carrier' => true] + $place('DE', 'Germany'),
    '212.9.0.1'    => $place('JE', 'Jersey') + $asn(8680, 'Sure (Jersey) Limited'),
    '93.104.1.2'   => $place('DE', 'Germany') + $asn(8767, 'M-net Telekommunikations GmbH')
];
if ($ip === '8.8.4.4' && is_file('/tmp/recovered')) {
    $answers[$ip] = $answers['45.83.91.1'];
}
if ($ip === '45.83.91.8') {
    // A second payment request saves a hold while this one waits for the lookup to fail.
    $db = new mysqli('127.0.0.1', 'root', 'shop', 'shop');
    $db->query("UPDATE oc_internetdata_order
        SET order_status_id = 8
            , date_checked = NOW()
        WHERE ip = '45.83.91.8'");
}
if (!isset($answers[$ip])) {
    http_response_code($ip === '9.9.9.9' ? 429 : 500);
    echo json_encode(['error' => $ip === '9.9.9.9' ? 'your quota is used up' : 'down']);
    exit;
}
echo json_encode(['ip' => $ip] + $answers[$ip] + $no);
