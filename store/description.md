Where was that order really placed from? InternetData looks up the address behind each order as it comes in, and gives the ones you want to look at a status you pick. You see them before anything ships.

## 🛒 What it can catch

- Orders placed through a VPN, Tor, or a public, residential, mobile, datacenter or ISP proxy
- Orders from a hosting or cloud server, which are mostly bots
- Orders from the countries you list, or from any country but those
- Orders from another country than the one they're billed to
- Orders from a whole network, by its AS number

## 🔎 How it works

1. Pick an order status for each kind, such as Pending.
2. An order that matches gets that status and keeps it, even once the payment service says it's paid.
3. A tab on the order's page says what was found: the country, the network and the VPN's name.
4. Move the order on when you've looked at it, and the rules leave it alone from then on.

## 🎁 Free to start

A free key takes no card, and covers countries, networks, Tor and privacy relays. VPNs, proxies and hosting servers take [a paid plan](https://internetdata.io/pricing?utm_source=opencart&utm_medium=referral&utm_campaign=listing) that includes them. Create a key at [app.internetdata.io](https://app.internetdata.io/api/keys?utm_source=opencart&utm_medium=referral&utm_campaign=listing).

## 📌 Good to know

- It's for OpenCart 4.1, on PHP 8.1 or later.
- The buyer's address is read from the connection, and a buyer can't hide it by writing a header of their own. If a load balancer or a CDN other than Cloudflare stands in front of your shop, name it under Trusted Proxies.
- iCloud Private Relay and other privacy relays have a rule of their own, and iPhone shoppers aren't taken for servers.
- If a lookup fails or your quota is used up, the order goes through and the error log says why.
- The billing country rule needs "Billing Address required" on in your shop's settings.

## 🔒 What it sends

The buyer's IP address and your API key, to api.internetdata.io. Nothing else about the buyer or the order leaves your shop. Our [privacy policy](https://internetdata.io/privacy?utm_source=opencart&utm_medium=referral&utm_campaign=listing) has the rest.

## 💬 Help

Write to support@internetdata.io, or read [the documentation](https://docs.internetdata.io/integrations/opencart?utm_source=opencart&utm_medium=referral&utm_campaign=listing).
