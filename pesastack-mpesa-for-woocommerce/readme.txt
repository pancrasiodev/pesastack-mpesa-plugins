=== PesaStack M-PESA for WooCommerce ===
Contributors: pesastack
Plugin Name: Woocommerce M-Pesa Plugin by Pesastack
Tags: mobile, money, m-pesa, mpesa, woocommerce, daraja, safaricom, stk-push, pesastack
Author: Pesastack
Author URI: https://pesastack.com/
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
WC requires at least: 3.0
WC tested up to: 9.3
Stable tag: 2.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

== Description ==

Enable seamless Lipa Na M-PESA mobile payments on your WooCommerce store using Safaricom's Daraja STK Push API.

When a customer checks out using M-PESA, an instant payment prompt appears on their phone. Once they enter their M-PESA PIN, the payment is securely confirmed via real-time Daraja webhook callbacks, the order is automatically marked as paid, and the customer is redirected to the official order confirmation page.

### Features
* **Instant Lipa Na M-PESA STK Push**: Prompts customer directly on their mobile phone.
* **Automated Webhook Callbacks**: Confirms orders in real-time as soon as the PIN is entered.
* **Automatic Status Polling**: Customers don't need to refresh; payment verification happens automatically.
* **Modern WooCommerce & HPOS Compatible**: Fully compatible with WooCommerce High Performance Order Storage (HPOS).
* **Secure & Parameterized**: Cleanly authenticated API calls and prepared SQL statements with CSRF nonce verification.

== Pro Version Features ==

Need deep financial insights and business tracking? **M-PESA Pro** adds:
* **Finance & Analytics Dashboard**: Built-in administration panel with gross/net volume, approved transactions, and customer metrics.
* **Interactive SVG Revenue Chart**: Visual daily volume trend chart for the past 12 days.
* **Live Transactions Explorer**: Search by Customer Name, Order #, Receipt, or Phone Number with status filters.
* **Channel Volume Breakdown**: Real-time sales breakdown across STK Push, Paybill, and Till.
* **Accounting CSV Export**: One-click download of all transaction details.

== Installation ==

1. Upload the `woo-m-pesa-payment-gateway` folder to your `/wp-content/plugins/` directory, or install the zip file via Plugins > Add New > Upload Plugin.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. In WordPress Admin, navigate to **WooCommerce > Settings > Payments > M-PESA** (or click Manage).
4. Enter your Safaricom Daraja API credentials (Consumer Key, Consumer Secret, Business Shortcode, Passkey, and Endpoints).
5. Save changes. Your store is now ready to accept Lipa Na M-PESA payments!

== Frequently Asked Questions ==

= How does the customer pay? =
The customer enters their phone number and clicks "Pay with M-PESA". A prompt appears immediately on their handset requesting their M-PESA PIN. Once entered, the funds are deducted and the order is confirmed automatically.

= What happens if the customer cancels the prompt on their phone? =
The gateway detects the cancellation via the Safaricom callback, records the status as declined, and prompts the user on screen to try again.

== Changelog ==

= 2.0.0 =
* Fixed missing webhook callback handler preventing order confirmation.
* Added `$order->payment_complete()` with M-Pesa receipt recording.
* Added automated real-time status polling on checkout/pay page with instant Thank You page redirect.
* Removed paywall restriction and fixed premature redirects.
* Added full HPOS (High Performance Order Storage) compatibility and fixed deprecated WooCommerce properties.
* Fixed SQL injection and removed PHP `$_SESSION` dependency.
