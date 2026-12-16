=== PesaStack M-PESA for WordPress ===
Contributors: pesastack
Tags: mpesa, wordpress, lipa na mpesa, stk push, kenya
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept Lipa Na M-PESA STK Push payments on any WordPress site without WooCommerce using the [pesastack_mpesa] shortcode. 0% commission, Paybill & Till.

== Description ==

**PesaStack M-PESA for WordPress** lets you accept **Safaricom Lipa Na M-PESA STK Push** payments on any standard WordPress website — **no WooCommerce required**.

Perfect for Kenyan service providers, schools, churches, NGOs, bookings, event tickets, and invoices. Add a clean M-PESA payment form anywhere using a single shortcode.

= Key Features =

* **No WooCommerce Needed:** Lightweight standalone WordPress M-PESA plugin that works on any theme, Gutenberg, or Elementor page.
* **Simple Shortcode:** Embed `[pesastack_mpesa amount="1000" title="Pay with M-PESA" account_ref="Invoice-01" button_text="Pay Now"]` anywhere.
* **Fixed or Custom Amounts:** Lock the payment amount or set `allow_custom_amount="yes"` for donations and variable invoices.
* **Paybill & Buy Goods Till Support:** Supports `CustomerPayBillOnline` and `CustomerBuyGoodsOnline` directly via Safaricom Daraja 2.0.
* **Automatic Receipt Verification:** Normalizes Kenyan phone numbers (`07XX`, `01XX`, `+254...`), sends the STK Push prompt, and displays the confirmed M-PESA Receipt Number live on screen.
* **0% Platform Commission:** Funds settle directly into your Safaricom Paybill or Till.

= Want Transaction Analytics, CSV Exports & Email Receipts? =

Upgrade to **PesaStack M-PESA PRO for WordPress** at [pesastack.co.ke](https://pesastack.co.ke/checkout) for a built-in Finance & Analytics Dashboard, CSV exports, automatic thank-you redirects (`redirect_url`), and instant email payment receipts.

== Installation ==

1. Upload `pesastack-mpesa-for-wordpress` to `/wp-content/plugins/` or install the `.zip` via **Plugins → Add New → Upload Plugin**.
2. Activate **PesaStack M-PESA for WordPress**.
3. Go to **Settings → M-PESA (PesaStack)** and enter your Safaricom Daraja API credentials.
4. Paste `[pesastack_mpesa amount="500" title="Pay with M-PESA"]` into any page or post.

== Frequently Asked Questions ==

= Do I need WooCommerce installed? =
No. This plugin works independently on any standard WordPress installation.

= Can customers enter their own amount (e.g. for donations or custom invoices)? =
Yes. Add `allow_custom_amount="yes"` to your shortcode: `[pesastack_mpesa amount="500" allow_custom_amount="yes"]`.

= Does it support both Paybill and Buy Goods Till? =
Yes. Select Paybill or Buy Goods Till under **Settings → M-PESA (PesaStack)**.

== Changelog ==

= 1.8.0 =
* Initial standalone WordPress release with `[pesastack_mpesa]` shortcode, Daraja 2.0 OAuth + STK Push, webhook callback endpoint, and live receipt verification.
