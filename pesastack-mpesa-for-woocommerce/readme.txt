=== PesaStack M-PESA for WooCommerce ===
Contributors: pesastack
Tags: mpesa, woocommerce, lipa na mpesa, stk push, kenya
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept Lipa Na M-PESA STK Push payments on WooCommerce in Kenya with 0% platform commission, instant Daraja callback verification, Paybill & Buy Goods Till support.

== Description ==

**PesaStack M-PESA for WooCommerce** is a fast, lightweight **WooCommerce M-PESA payment gateway for Kenya** that lets your store accept **Lipa Na M-PESA STK Push** payments directly into your **Safaricom Paybill** or **Buy Goods Till** — with **0% platform fees**.

Unlike third-party aggregators that hold your funds or charge 2%–3.5% per transaction, payments settle straight from Safaricom Daraja 2.0 into your own M-PESA Till or Paybill.

= Key Features =

* **Instant Lipa Na M-PESA STK Push:** Customers enter their Safaricom phone number (`07XX` or `01XX`) at checkout and receive an immediate M-PESA PIN prompt on their phone.
* **Paybill & Buy Goods Till Support:** Supports both `CustomerPayBillOnline` (Paybill) and `CustomerBuyGoodsOnline` (Buy Goods Till / Store Number).
* **Real-Time Order Confirmation:** Automatic Safaricom Daraja webhook callback verification plus active STK Query fallback automatically marks WooCommerce orders as Paid and records the M-PESA Receipt Number.
* **HPOS Compatible:** Fully compatible with WooCommerce High-Performance Order Storage (Custom Order Tables).
* **0% Platform Commission:** Keep 100% of your WooCommerce sales revenue.
* **Sandbox & Live Modes:** Test safely with Safaricom Daraja Sandbox credentials before going live.

= Looking for Finance Analytics, Revenue Charts & CSV Exports? =

Upgrade to **PesaStack M-PESA PRO** at [pesastack.co.ke](https://pesastack.co.ke/checkout) for an integrated WooCommerce M-PESA Finance & Analytics dashboard, live search/filtering, and one-click CSV financial reports.

== Installation ==

1. Upload the `pesastack-mpesa-for-woocommerce` folder to `/wp-content/plugins/` or install the `.zip` file via **Plugins → Add New → Upload Plugin**.
2. Activate **PesaStack M-PESA for WooCommerce**.
3. Go to **WooCommerce → Settings → Payments → M-PESA**.
4. Enter your Safaricom Daraja **Consumer Key**, **Consumer Secret**, **Business Shortcode**, and **Lipa Na M-PESA Online Passkey**.
5. Select Paybill or Buy Goods Till and save changes.

== Frequently Asked Questions ==

= Does this plugin work with both M-PESA Paybill and Buy Goods Till? =
Yes. You can choose **Paybill (`CustomerPayBillOnline`)** or **Buy Goods Till (`CustomerBuyGoodsOnline`)** in the gateway settings, including an optional Till Number field when your Till differs from your Head Office Store Number.

= Does PesaStack charge a transaction fee? =
No. PesaStack charges 0% commission on your WooCommerce transactions. Only standard Safaricom M-PESA tariffs apply.

= Is it compatible with WooCommerce HPOS? =
Yes. HPOS (`custom_order_tables`) compatibility is declared and tested on WooCommerce 9.x/10.x.

== Changelog ==

= 2.4.1 =
* Added Paybill (`CustomerPayBillOnline`) and Buy Goods Till (`CustomerBuyGoodsOnline`) selector plus optional Till Number (`PartyB`).
* Improved WooCommerce hook initialization order (`plugins_loaded` + `init` + `woocommerce_payment_gateways`).
* Fixed PHP 8.2 dynamic property deprecations and updated timezone-safe `gmdate()` timestamps.
* Updated WordPress.org compliance headers and text domain (`pesastack-mpesa-for-woocommerce`).

= 2.0.0 =
* Initial public release with Lipa Na M-PESA STK Push, callback handler, and STK Query fallback.
