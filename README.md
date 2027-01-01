# [<img src="https://s3.internetdata.io/internetdata-public/brand/mark.svg" alt="InternetData" height="28"/>](https://internetdata.io/?utm_source=readme&utm_medium=referral&utm_campaign=opencart-plugin) InternetData Order Check for OpenCart

[![release](https://img.shields.io/github/v/release/internetdata/opencart-plugin)](https://github.com/internetdata/opencart-plugin/releases)
[![license](https://img.shields.io/github/license/internetdata/opencart-plugin)](LICENSE)

An [OpenCart](https://www.opencart.com) extension that looks up the address each order is placed from with the [InternetData](https://internetdata.io/?utm_source=readme&utm_medium=referral&utm_campaign=opencart-plugin) API. An order that comes through a VPN, a proxy or Tor, from a country or a network you choose, or from another country than the one it's billed to gets the order status you pick, so you can look at it before you ship.

## Getting Started

It takes OpenCart 4.1, on PHP 8.1 or later.

1. Download `internetdata.ocmod.zip` from [OpenCart's marketplace](https://www.opencart.com/index.php?route=marketplace/extension/info&extension_id=52912), signed in to your OpenCart account, or from the [latest release](https://github.com/internetdata/opencart-plugin/releases/latest). Keep its name, since OpenCart installs it under that.
2. In the admin, open **Extensions** > **Installer**, upload the file and press **Install**.
3. Open **Extensions** > **Extensions**, choose **Anti-Fraud**, and press **Install** beside **InternetData Order Check**, then **Edit**.
4. Paste your API key. Create one at [app.internetdata.io/api/keys](https://app.internetdata.io/api/keys?utm_source=readme&utm_medium=referral&utm_campaign=opencart-plugin). A free key, with no card, answers the country, the network, Tor and privacy relays. The other rules take [a paid plan](https://internetdata.io/pricing?utm_source=readme&utm_medium=referral&utm_campaign=opencart-plugin) that includes them, at the volume you need.
5. Give each kind of order you want to look at a status, such as **Pending**, turn on **Status** and save.

## Updating an existing shop

Keep the extension installed. Uninstalling it deletes the records that tell the shop which orders are on hold.

1. Back up your shop. Download `internetdata.ocmod.zip` from the [latest release](https://github.com/internetdata/opencart-plugin/releases/latest).
2. Extract the contents over the files in `extension/internetdata/` on your server. You should see `extension/internetdata/install.json` alongside the `admin`, `catalog` and `system` folders.
3. Reload PHP or clear its opcode cache so the shop uses the new files.
4. In **Extensions** > **Extensions** > **Anti-Fraud**, click **Edit** beside **InternetData Order Check** and save once. This adds the check that keeps an order on hold when you edit its address.

## Settings

| Setting | What it does |
|---|---|
| Placed through | A status each for Tor, a VPN, a public, residential, mobile, datacenter or ISP proxy, a hosting or cloud server, and a privacy relay. |
| Skip proxy checks on carrier networks | Many phones can share one IP address with a proxy. Turn this on to skip all five proxy rules when InternetData identifies a carrier network. That can include home connections too. The other rules still apply. This is off by default. |
| A network on your list | A status for orders from the AS numbers you list, such as `AS15169`. |
| A country on your list | A status for orders from the countries you pick, or from any other than those. |
| Another country than it's billed to | A status for orders whose billing address is in another country. People also travel, so pick one that lets you look first. It needs **Billing Address required** on, under **System** > **Settings** > **Option**, which OpenCart leaves off. |
| Never Match | Addresses, ranges and AS numbers that no rule applies to, such as `203.0.113.7`, `2001:db8::/32` or `AS15169`. |
| Trusted Proxies | The addresses of a load balancer or a CDN in front of your shop. Cloudflare and private addresses are known already. |

## How it works

- **When.** OpenCart asks its anti-fraud extensions about an order as it moves to a processing or complete status, which for most payment methods is as it's placed. The two lists are under **System** > **Settings** > **Option**.
- **Until you decide.** An order that matches keeps the status you chose, even if the payment service reports it as paid afterwards. Editing the shipping address or adding a note keeps the hold in place. Change the status in the order's history to release it.
- **Which orders.** The ones a buyer places. Orders you make in the admin, a subscription's renewals and orders of customers you marked as safe aren't checked.
- **Several rules.** An order that matches more than one gets the status of the first on the settings page.
- **On the order's page.** A tab says what matched, with the address, the country, the network and the VPN's name.
- **The buyer's address.** OpenCart's own IP address field takes the first header it finds, and a buyer can write those. This extension starts from the connection, and reads a header only from a proxy it knows.
- **VPNs and privacy relays.** The hosting rule skips VPNs and privacy relays. Give them their own statuses under **Placed through**. The proxy rules also skip relays such as iCloud Private Relay.
- **What your plan leaves out.** A rule on something your key isn't answered matches no order.
- **Failures.** A lookup gets three seconds. If it fails, or your quota is used up, the order goes through and **System** > **Maintenance** > **Error Logs** says why. If the payment service confirms the order again after the lookup service recovers, the order still goes through.

## What it sends

For each order, the buyer's IP address, with your key, to `https://api.internetdata.io`, naming `internetdata-opencart/<version>` in the User-Agent. Nothing else about the buyer or the order leaves your shop. What was found stays in your shop's database with the order, and goes when you delete the order. Our privacy policy is at [internetdata.io/privacy](https://internetdata.io/privacy?utm_source=readme&utm_medium=referral&utm_campaign=opencart-plugin), and questions go to support@internetdata.io.

## Development

`bash scripts/e2e.sh` installs the packed extension in every OpenCart 4.1 release, in Docker, and buys as a guest from one address after another. `bash scripts/pack.sh` makes the file OpenCart installs.

## Other Libraries

There are official InternetData client libraries available for many languages including PHP, Python, Go, Java, and Ruby. See our GitHub at https://github.com/internetdata for more.

## About InternetData

Geolocation, anonymity, ownership, network, service and domain data for any IP address, AS or domain, by API or as databases you download.

[<picture><source media="(prefers-color-scheme: dark)" srcset="https://s3.internetdata.io/internetdata-public/brand/logo-dark.svg"><img src="https://s3.internetdata.io/internetdata-public/brand/logo.svg" alt="InternetData" height="40"/></picture>](https://internetdata.io/?utm_source=readme&utm_medium=referral&utm_campaign=opencart-plugin)

## License

This project is licensed under the [MIT License](LICENSE).
