<?php
// Heading
$_['heading_title']      = 'InternetData Order Check';

// Text
$_['text_extension']     = 'Extensions';
$_['text_success']       = 'Success: You have modified InternetData Order Check!';
$_['text_edit']          = 'Edit InternetData Order Check';
$_['text_none']          = 'Leave the order alone';
$_['text_intro']         = 'Choose an order status for each kind of order you want to look at before you ship it, such as Pending. If an order matches several rules, it gets the status of the first one on this page.';
$_['text_once']          = 'An order is checked as it moves to a processing or complete status. One that matches keeps the status you chose until you move it on yourself, and the rules leave it alone from then on. Customers you marked as safe and orders you make in the admin aren\'t checked.';
$_['text_through']       = 'Placed through';
$_['text_where']         = 'Placed from';
$_['text_shop']          = 'Your shop';
$_['text_block']         = 'These countries';
$_['text_allow']         = 'Any country but these';
$_['text_nothing']       = 'It matched none of your rules.';
$_['text_matched']       = 'Matched';
$_['text_ip']            = 'IP address';
$_['text_country']       = 'Country';
$_['text_network']       = 'Network';
$_['text_vpn']           = 'VPN';
$_['text_more']          = 'See everything about this address';

// Entry
$_['entry_key']          = 'API Key';
$_['entry_tor']          = 'Tor';
$_['entry_vpn']          = 'A VPN';
$_['entry_pubproxy']     = 'A public proxy';
$_['entry_resproxy']     = 'A residential proxy';
$_['entry_mobproxy']     = 'A mobile proxy';
$_['entry_dcproxy']      = 'A datacenter proxy';
$_['entry_ispproxy']     = 'An ISP proxy';
$_['entry_hosting']      = 'A hosting or cloud server';
$_['entry_relay']        = 'A privacy relay';
$_['entry_skip_carrier_proxies'] = 'Skip proxy checks on carrier networks';
$_['entry_country']      = 'A country on your list';
$_['entry_country_mode'] = 'The rule is for';
$_['entry_countries']    = 'Countries';
$_['entry_billing']      = 'Another country than it\'s billed to';
$_['entry_asn']          = 'A network on your list';
$_['entry_asns']         = 'AS numbers';
$_['entry_allowed']      = 'Never Match';
$_['entry_proxies']      = 'Trusted Proxies';
$_['entry_status']       = 'Status';

// Help
$_['help_key']           = 'Create one at app.internetdata.io, free and with no card. A free key answers the country, the network, Tor and privacy relays. The other rules need a paid plan that includes them, and until then they match nothing.';
$_['help_hosting']       = 'This skips VPNs and privacy relays. Pick a status for each of those separately.';
$_['help_skip_carrier_proxies'] = 'Many phones can share one IP address with a proxy. This also skips proxies on home connections the carrier provides.';
$_['help_relay']         = 'Many iPhone shoppers have iCloud Private Relay on, so most shops leave these alone.';
$_['help_countries']     = 'Hold Ctrl, or Command on a Mac, to choose several.';
$_['help_billing']       = 'People also travel, so pick a status that lets you look first. It matches nothing unless your checkout asks for a billing address, which is a setting of your shop.';
$_['help_asns']          = 'Such as AS15169, one a line.';
$_['help_allowed']       = 'Addresses, ranges and AS numbers that no rule applies to, one a line: 203.0.113.7, 2001:db8::/32 or AS15169.';
$_['help_proxies']       = 'If a load balancer or a CDN stands in front of your shop, its addresses, one a line. Cloudflare and private addresses are known already.';

// Error
$_['error_warning']      = 'Warning: Please check the form carefully for errors!';
$_['error_permission']   = 'Warning: You do not have permission to modify InternetData Order Check!';
$_['error_install']      = 'Install InternetData Order Check before saving its settings.';
$_['error_key']          = 'An API key is required to turn the check on!';
$_['error_asns']         = 'Not an AS number: %s';
$_['error_allowed']      = 'Not an address, a range or an AS number: %s';
$_['error_proxies']      = 'Not an address or a range: %s';
