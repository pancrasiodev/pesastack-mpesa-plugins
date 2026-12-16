=== PesaStack M-PESA for WordPress ===
Contributors: pesastack
Tags: mpesa, lipa na mpesa, stk push, kenya, payments, shortcode
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept Lipa Na M-PESA STK Push payments on any standard WordPress site (no WooCommerce required) using a simple shortcode.

== Description ==

Accept Safaricom Lipa Na M-PESA STK Push payments directly into your Paybill or Buy Goods Till on any WordPress page or post without needing WooCommerce.

Features:
* Works on standard WordPress sites (no WooCommerce dependency)
* `[pesastack_mpesa]` shortcode with fixed or custom amount support
* Supports both Paybill (`CustomerPayBillOnline`) and Buy Goods Till (`CustomerBuyGoodsOnline`)
* Automatic Safaricom Daraja callback verification + active STK Query fallback
* 0% platform commission — funds settle directly to your Safaricom Paybill or Till

== Installation ==

1. Upload the `pesastack-wordpress-mpesa-free` folder to `/wp-content/plugins/`.
2. Activate the plugin in **Plugins**.
3. Configure your Daraja API keys under **Settings → M-PESA (PesaStack)**.
4. Add `[pesastack_mpesa amount="500" title="Pay with M-PESA"]` to any page or post.
