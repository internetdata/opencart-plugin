# Changelog

What each release changed for you, newest first. Each line is a commit's summary, linked to its full description and diff.

## 1.1.0 - 2027-01-01

### Features

- Turn on **Skip proxy checks on carrier networks** under **Placed through** when shoppers share an IP address with a proxy. This also skips proxies on a carrier’s home connections. The setting starts off. ([`b8eda52`](https://github.com/internetdata/opencart-plugin/commit/b8eda52ed6dbd5064518cd15beedf4d29d71cfc9))

### Fixes

- The hosting rule no longer catches orders from a VPN. Select the VPN rule to keep checking those orders. ([`b8eda52`](https://github.com/internetdata/opencart-plugin/commit/b8eda52ed6dbd5064518cd15beedf4d29d71cfc9))

## 1.0.2 - 2027-01-01

### Fixes

- Keep an order on hold when you edit its shipping address. OpenCart took it off hold, though nobody had changed its status ([`96e6d1e`](https://github.com/internetdata/opencart-plugin/commit/96e6d1e442e2472564fd19b3712501fa663402e9), [`5c3f946`](https://github.com/internetdata/opencart-plugin/commit/5c3f9469ffc6f23ec93a137ab49e66c118776ead))
- Use the first decision the shop saved when two payment confirmations arrive for the same order. The second could hold an order already accepted, or let a held one through ([`96e6d1e`](https://github.com/internetdata/opencart-plugin/commit/96e6d1e442e2472564fd19b3712501fa663402e9))

### Updating

Leave the extension installed so you keep your order records. Copy the contents of the zip over `extension/internetdata/`, reload PHP, then open InternetData Order Check under Anti-Fraud and save your settings once.

## 1.0.1 - 2026-12-29

### Fixes

- Read the buyer's address from the connection on OpenCart 4.1.0.0 to 4.1.0.3 too. Those versions put a request's `Client-IP` header in its place, so a buyer who wrote one could pass every rule ([`67409df`](https://github.com/internetdata/opencart-plugin/commit/67409df8ac4e6ce070944cfdff099c3457b7d43a), [`e20c77b`](https://github.com/internetdata/opencart-plugin/commit/e20c77b555f5d04c5829af4564585afc6964c94c))

## 1.0.0 - 2026-12-28

### Features

- Look up where each OpenCart order is placed from, and give it the status you pick when it comes through a VPN, a proxy or Tor, from a country or a network on your list, or from another country than it's billed to ([`1cf0064`](https://github.com/internetdata/opencart-plugin/commit/1cf00647b3124237d9f967544a1448bbb5d5077d))
- Keep a matching order at that status until you move it on, whatever the payment service reports meanwhile ([`9fd7dc5`](https://github.com/internetdata/opencart-plugin/commit/9fd7dc5685351cf6cf68028020bc6be12494815d))
- Read the buyer's address from the connection, or from a proxy you name, never from a header the buyer can write ([`434657f`](https://github.com/internetdata/opencart-plugin/commit/434657f2354a53b44c8e70244e0907b9bbb80e7d))
