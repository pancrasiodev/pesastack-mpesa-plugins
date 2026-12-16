# PesaStack M-PESA Plugins for WooCommerce & WordPress (Free Edition)

Accept **Safaricom Lipa Na M-PESA STK Push** payments directly into your **Paybill** or **Buy Goods Till** with **0% platform commission** — built for Kenyan businesses and developers by [PesaStack](https://pesastack.co.ke/).

## Included Free Plugins

1. **`pesastack-mpesa-for-woocommerce/`** — **PesaStack M-PESA for WooCommerce** (`v2.4.1`)
   - Native WooCommerce payment gateway (`WC_Gateway_Mpesa`)
   - HPOS (High-Performance Order Storage) compatible
   - Supports Paybill (`CustomerPayBillOnline`) and Buy Goods Till (`CustomerBuyGoodsOnline`)
   - Real-time Safaricom Daraja callback verification + active STK Query fallback

2. **`pesastack-mpesa-for-wordpress/`** — **PesaStack M-PESA for WordPress** (`v1.8.0`)
   - Works on any standard WordPress site (**no WooCommerce required**)
   - Embed anywhere with `[pesastack_mpesa amount="500" title="Pay with M-PESA" account_ref="Invoice-01"]`
   - Supports fixed or custom amounts, Kenyan phone normalization (`07...` / `01...` / `254...`), and instant STK confirmation

## Looking for PRO Analytics, CSV Exports & Email Receipts?

Upgrade to **PesaStack M-PESA PRO** at [https://pesastack.co.ke/checkout](https://pesastack.co.ke/checkout) for:
- Built-in **M-PESA Finance & Analytics PRO** dashboard inside `wp-admin`
- One-click **CSV financial report exports**
- Thank-you page redirects (`redirect_url`) & automated email receipts (WordPress PRO)
- Priority Kenyan developer support & Done-For-You Daraja Go-Live setup

## Installation

1. Download the folder you need (`pesastack-mpesa-for-woocommerce` or `pesastack-mpesa-for-wordpress`) and zip it, or upload it to `/wp-content/plugins/`.
2. Activate the plugin in **WordPress Admin → Plugins**.
3. Enter your **Safaricom Daraja API** credentials (Consumer Key, Consumer Secret, Shortcode, and Passkey).

## License

Licensed under **GPLv2 or later**.
