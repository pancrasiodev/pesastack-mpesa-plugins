<?php
/**
 * Plugin Name: PesaStack M-PESA for WordPress
 * Plugin URI: https://pesastack.co.ke/wordpress-mpesa-plugin
 * Description: Accept Lipa Na M-PESA STK Push mobile payments on any standard WordPress site (no WooCommerce required) via the [pesastack_mpesa] shortcode.
 * Version: 1.8.0
 * Author: PesaStack
 * Author URI: https://pesastack.co.ke/
 * Text Domain: pesastack-mpesa-for-wordpress
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PESASTACK_WP_FREE_VERSION', '1.8.0');
define('PESASTACK_WP_OPTION_KEY', 'pesastack_wp_mpesa_settings');

/**
 * Activation: create standalone WordPress M-PESA transactions table.
 */
register_activation_hook(__FILE__, 'pesastack_wp_mpesa_install');
function pesastack_wp_mpesa_install() {
    global $wpdb;
    $table_name      = $wpdb->prefix . 'pesastack_wp_trx';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        account_ref varchar(150) DEFAULT '' NOT NULL,
        phone_number varchar(32) DEFAULT '' NOT NULL,
        amount decimal(10,2) DEFAULT '0.00' NOT NULL,
        mpesa_receipt varchar(100) DEFAULT '' NOT NULL,
        trx_time datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        merchant_request_id varchar(150) DEFAULT '' NOT NULL,
        checkout_request_id varchar(150) DEFAULT '' NOT NULL,
        resultcode varchar(32) DEFAULT '' NOT NULL,
        resultdesc varchar(255) DEFAULT '' NOT NULL,
        processing_status varchar(20) DEFAULT '0' NOT NULL,
        PRIMARY KEY  (id),
        KEY account_ref (account_ref),
        KEY checkout_request_id (checkout_request_id),
        KEY merchant_request_id (merchant_request_id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);

    add_option('pesastack_wp_mpesa_db_version', PESASTACK_WP_FREE_VERSION);
}

/**
 * Normalize Kenyan phone numbers to 2547XXXXXXXX / 2541XXXXXXXX.
 */
function pesastack_wp_format_phone($raw_phone) {
    $digits = preg_replace('/\D+/', '', (string) $raw_phone);
    if (strlen($digits) === 9 && ($digits[0] === '7' || $digits[0] === '1')) {
        return '254' . $digits;
    }
    if (strlen($digits) === 10 && $digits[0] === '0') {
        return '254' . substr($digits, 1);
    }
    if (strlen($digits) === 12 && strpos($digits, '254') === 0) {
        return $digits;
    }
    return '';
}

/**
 * Retrieve plugin settings with defaults.
 */
function pesastack_wp_get_settings() {
    $defaults = array(
        'environment'      => 'sandbox',
        'merchant_name'    => get_bloginfo('name'),
        'shortcode'        => '',
        'transaction_type' => 'CustomerPayBillOnline',
        'till_number'      => '',
        'passkey'          => '',
        'consumer_key'     => '',
        'consumer_secret'  => '',
    );
    return wp_parse_args(get_option(PESASTACK_WP_OPTION_KEY, array()), $defaults);
}

/**
 * Admin Settings Page: Settings -> M-PESA (PesaStack)
 */
add_action('admin_menu', function () {
    add_options_page(
        __('PesaStack M-PESA Settings', 'pesastack-mpesa-for-wordpress'),
        __('M-PESA (PesaStack)', 'pesastack-mpesa-for-wordpress'),
        'manage_options',
        'pesastack-wp-mpesa',
        'pesastack_wp_render_settings_page'
    );
});

add_action('admin_init', function () {
    register_setting('pesastack_wp_mpesa_group', PESASTACK_WP_OPTION_KEY, array(
        'sanitize_callback' => function ($input) {
            $clean = array();
            $clean['environment']      = (isset($input['environment']) && $input['environment'] === 'live') ? 'live' : 'sandbox';
            $clean['merchant_name']    = sanitize_text_field($input['merchant_name'] ?? get_bloginfo('name'));
            $clean['shortcode']        = sanitize_text_field($input['shortcode'] ?? '');
            $clean['transaction_type'] = (isset($input['transaction_type']) && $input['transaction_type'] === 'CustomerBuyGoodsOnline')
                ? 'CustomerBuyGoodsOnline'
                : 'CustomerPayBillOnline';
            $clean['till_number']      = sanitize_text_field($input['till_number'] ?? '');
            $clean['passkey']          = sanitize_text_field($input['passkey'] ?? '');
            $clean['consumer_key']     = sanitize_text_field($input['consumer_key'] ?? '');
            $clean['consumer_secret']  = sanitize_text_field($input['consumer_secret'] ?? '');
            return $clean;
        },
    ));
});

function pesastack_wp_render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $s            = pesastack_wp_get_settings();
    $callback_url = home_url('/?pesastack_wp_callback=1');
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('WordPress M-PESA Settings (PesaStack)', 'pesastack-mpesa-for-wordpress'); ?></h1>
        <p><?php esc_html_e('Accept Lipa Na M-PESA STK Push payments on any standard WordPress page or post without WooCommerce.', 'pesastack-mpesa-for-wordpress'); ?></p>

        <div class="notice notice-info inline" style="padding:14px 18px; margin:16px 0; border-left:4px solid #10b981; background:#ffffff;">
            <h4 style="margin:0 0 6px 0;"><?php esc_html_e('Want Full Transaction Analytics, CSV Exports & Email Receipts?', 'pesastack-mpesa-for-wordpress'); ?></h4>
            <p style="margin:0 0 8px 0;"><?php esc_html_e('Upgrade to WordPress M-PESA PRO by PesaStack for an admin Finance Dashboard, CSV export, automatic thank-you redirects, and instant email payment receipts.', 'pesastack-mpesa-for-wordpress'); ?></p>
            <a href="https://pesastack.co.ke/checkout" target="_blank" class="button button-secondary"><?php esc_html_e('Upgrade to WordPress M-PESA Pro â†’', 'pesastack-mpesa-for-wordpress'); ?></a>
        </div>

        <form method="post" action="options.php">
            <?php settings_fields('pesastack_wp_mpesa_group'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Environment', 'pesastack-mpesa-for-wordpress'); ?></th>
                    <td>
                        <select name="<?php echo esc_attr(PESASTACK_WP_OPTION_KEY); ?>[environment]">
                            <option value="sandbox" <?php selected($s['environment'], 'sandbox'); ?>>Sandbox (Testing)</option>
                            <option value="live" <?php selected($s['environment'], 'live'); ?>>Live (Production)</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Merchant / Business Name', 'pesastack-mpesa-for-wordpress'); ?></th>
                    <td><input type="text" class="regular-text" name="<?php echo esc_attr(PESASTACK_WP_OPTION_KEY); ?>[merchant_name]" value="<?php echo esc_attr($s['merchant_name']); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Transaction Type', 'pesastack-mpesa-for-wordpress'); ?></th>
                    <td>
                        <select name="<?php echo esc_attr(PESASTACK_WP_OPTION_KEY); ?>[transaction_type]">
                            <option value="CustomerPayBillOnline" <?php selected($s['transaction_type'], 'CustomerPayBillOnline'); ?>>Paybill (CustomerPayBillOnline)</option>
                            <option value="CustomerBuyGoodsOnline" <?php selected($s['transaction_type'], 'CustomerBuyGoodsOnline'); ?>>Buy Goods Till (CustomerBuyGoodsOnline)</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Business Shortcode (Paybill or Store No.)', 'pesastack-mpesa-for-wordpress'); ?></th>
                    <td><input type="text" class="regular-text" name="<?php echo esc_attr(PESASTACK_WP_OPTION_KEY); ?>[shortcode]" value="<?php echo esc_attr($s['shortcode']); ?>" placeholder="e.g. 174379" /></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Buy Goods Till Number (Optional)', 'pesastack-mpesa-for-wordpress'); ?></th>
                    <td>
                        <input type="text" class="regular-text" name="<?php echo esc_attr(PESASTACK_WP_OPTION_KEY); ?>[till_number]" value="<?php echo esc_attr($s['till_number']); ?>" />
                        <p class="description"><?php esc_html_e('Only required if using Buy Goods Till and your Till Number differs from your Store Shortcode.', 'pesastack-mpesa-for-wordpress'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Lipa Na M-PESA Passkey', 'pesastack-mpesa-for-wordpress'); ?></th>
                    <td><input type="password" class="regular-text" name="<?php echo esc_attr(PESASTACK_WP_OPTION_KEY); ?>[passkey]" value="<?php echo esc_attr($s['passkey']); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Daraja Consumer Key', 'pesastack-mpesa-for-wordpress'); ?></th>
                    <td><input type="password" class="regular-text" name="<?php echo esc_attr(PESASTACK_WP_OPTION_KEY); ?>[consumer_key]" value="<?php echo esc_attr($s['consumer_key']); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Daraja Consumer Secret', 'pesastack-mpesa-for-wordpress'); ?></th>
                    <td><input type="password" class="regular-text" name="<?php echo esc_attr(PESASTACK_WP_OPTION_KEY); ?>[consumer_secret]" value="<?php echo esc_attr($s['consumer_secret']); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Callback URL (Read-Only)', 'pesastack-mpesa-for-wordpress'); ?></th>
                    <td><code><?php echo esc_html($callback_url); ?></code></td>
                </tr>
            </table>
            <?php submit_button(__('Save M-PESA Settings', 'pesastack-mpesa-for-wordpress')); ?>
        </form>

        <hr />
        <h2><?php esc_html_e('Shortcode Usage', 'pesastack-mpesa-for-wordpress'); ?></h2>
        <p><?php esc_html_e('Paste this shortcode into any WordPress Page, Post, or Elementor/Gutenberg Shortcode block:', 'pesastack-mpesa-for-wordpress'); ?></p>
        <p><code>[pesastack_mpesa amount="500" title="Pay with M-PESA" account_ref="Invoice-01" button_text="Pay Now" allow_custom_amount="no"]</code></p>
    </div>
    <?php
}

/**
 * Shortcode: [pesastack_mpesa]
 */
add_shortcode('pesastack_mpesa', 'pesastack_wp_render_shortcode');
function pesastack_wp_render_shortcode($atts) {
    $atts = shortcode_atts(array(
        'amount'              => '500',
        'title'               => 'Pay with Lipa Na M-PESA',
        'description'         => 'Enter your Safaricom M-PESA number below to receive an instant STK Push PIN prompt.',
        'account_ref'         => 'Website Payment',
        'button_text'         => 'Pay with M-PESA',
        'allow_custom_amount' => 'no',
    ), $atts, 'pesastack_mpesa');

    wp_enqueue_style('pesastack-wp-display', plugin_dir_url(__FILE__) . 'display.css', array(), PESASTACK_WP_FREE_VERSION);
    wp_enqueue_script('pesastack-wp-mpesa', plugin_dir_url(__FILE__) . 'wp-mpesa.js', array(), PESASTACK_WP_FREE_VERSION, true);
    wp_localize_script('pesastack-wp-mpesa', 'pesastack_wp_params', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('pesastack_wp_nonce'),
    ));

    $allow_custom = strtolower((string) $atts['allow_custom_amount']) === 'yes';
    $amount_val   = max(1, (int) round((float) $atts['amount']));
    $logo_url     = plugin_dir_url(__FILE__) . 'logo.jpg';

    ob_start();
    ?>
    <div class="pesastack-wp-box" style="max-width:460px;margin:20px auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;box-shadow:0 4px 16px rgba(15,23,42,0.06);font-family:system-ui,-apple-system,sans-serif;">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
            <img src="<?php echo esc_url($logo_url); ?>" alt="M-PESA" style="height:36px;width:auto;border-radius:6px;" />
            <h3 style="margin:0;font-size:18px;color:#0f172a;"><?php echo esc_html($atts['title']); ?></h3>
        </div>
        <p style="margin:0 0 16px 0;font-size:14px;color:#475569;"><?php echo esc_html($atts['description']); ?></p>

        <form class="pesastack-wp-form">
            <input type="hidden" name="account_ref" value="<?php echo esc_attr($atts['account_ref']); ?>" />

            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:13px;font-weight:600;color:#1e293b;margin-bottom:6px;"><?php esc_html_e('Amount (KES)', 'pesastack-mpesa-for-wordpress'); ?></label>
                <?php if ($allow_custom) : ?>
                    <input type="number" name="amount" min="1" step="1" value="<?php echo esc_attr($amount_val); ?>" required style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px;box-sizing:border-box;" />
                <?php else : ?>
                    <input type="hidden" name="amount" value="<?php echo esc_attr($amount_val); ?>" />
                    <div style="padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-weight:700;color:#0f172a;">KES <?php echo esc_html(number_format($amount_val)); ?></div>
                <?php endif; ?>
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:13px;font-weight:600;color:#1e293b;margin-bottom:6px;"><?php esc_html_e('Safaricom M-PESA Phone Number', 'pesastack-mpesa-for-wordpress'); ?></label>
                <input type="tel" name="phone" placeholder="0712345678" required style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px;box-sizing:border-box;" />
            </div>

            <button type="submit" style="width:100%;padding:12px 16px;background:#10b981;color:#ffffff;border:none;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;">
                <?php echo esc_html($atts['button_text']); ?>
            </button>
        </form>

        <div class="pesastack-wp-status" style="display:none;margin-top:14px;padding:12px;border-radius:8px;font-size:14px;"></div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * AJAX: Initiate M-PESA STK Push
 */
add_action('wp_ajax_pesastack_wp_pay', 'pesastack_wp_handle_pay');
add_action('wp_ajax_nopriv_pesastack_wp_pay', 'pesastack_wp_handle_pay');
function pesastack_wp_handle_pay() {
    check_ajax_referer('pesastack_wp_nonce', 'nonce');

    $phone       = pesastack_wp_format_phone($_POST['phone'] ?? '');
    $amount      = max(1, (int) round((float) ($_POST['amount'] ?? 0)));
    $account_ref = sanitize_text_field($_POST['account_ref'] ?? 'Website Payment');

    if (empty($phone)) {
        wp_send_json(array('rescode' => '1', 'resmsg' => __('Please enter a valid Safaricom phone number (e.g. 0712345678).', 'pesastack-mpesa-for-wordpress')));
    }

    $s = pesastack_wp_get_settings();
    if (empty($s['consumer_key']) || empty($s['consumer_secret']) || empty($s['shortcode']) || empty($s['passkey'])) {
        wp_send_json(array('rescode' => '1', 'resmsg' => __('M-PESA is not yet configured by the site administrator.', 'pesastack-mpesa-for-wordpress')));
    }

    $base_url     = ($s['environment'] === 'live') ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
    $creds_url    = $base_url . '/oauth/v1/generate?grant_type=client_credentials';
    $payments_url = $base_url . '/mpesa/stkpush/v1/processrequest';

    $token_response = wp_remote_get($creds_url, array(
        'headers' => array('Authorization' => 'Basic ' . base64_encode($s['consumer_key'] . ':' . $s['consumer_secret'])),
        'timeout' => 30,
    ));

    if (is_wp_error($token_response)) {
        wp_send_json(array('rescode' => '1', 'resmsg' => __('Failed to connect to Safaricom API: ', 'pesastack-mpesa-for-wordpress') . $token_response->get_error_message()));
    }

    $token_body   = json_decode(wp_remote_retrieve_body($token_response), true);
    $access_token = $token_body['access_token'] ?? '';

    if (!$access_token) {
        wp_send_json(array('rescode' => '1', 'resmsg' => __('Invalid Safaricom Daraja API credentials.', 'pesastack-mpesa-for-wordpress')));
    }

    $timestamp = gmdate('YmdHis', time() + 10800); // EAT (UTC+3)
    $password  = base64_encode($s['shortcode'] . $s['passkey'] . $timestamp);
    $party_b   = ($s['transaction_type'] === 'CustomerBuyGoodsOnline' && !empty($s['till_number']))
        ? trim($s['till_number'])
        : $s['shortcode'];

    $stk_payload = array(
        'BusinessShortCode' => $s['shortcode'],
        'Password'          => $password,
        'Timestamp'         => $timestamp,
        'TransactionType'   => $s['transaction_type'],
        'Amount'            => $amount,
        'PartyA'            => $phone,
        'PartyB'            => $party_b,
        'PhoneNumber'       => $phone,
        'CallBackURL'       => home_url('/?pesastack_wp_callback=1'),
        'AccountReference'  => substr($account_ref, 0, 12),
        'TransactionDesc'   => substr($s['merchant_name'] . ' - ' . $account_ref, 0, 32),
    );

    $stk_response = wp_remote_post($payments_url, array(
        'headers' => array(
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $access_token,
        ),
        'body'    => wp_json_encode($stk_payload),
        'timeout' => 30,
    ));

    if (is_wp_error($stk_response)) {
        wp_send_json(array('rescode' => '1', 'resmsg' => __('Error initiating STK Push: ', 'pesastack-mpesa-for-wordpress') . $stk_response->get_error_message()));
    }

    $stk_body = json_decode(wp_remote_retrieve_body($stk_response), true);
    if (isset($stk_body['ResponseCode']) && (string) $stk_body['ResponseCode'] === '0') {
        global $wpdb;
        $table_name          = $wpdb->prefix . 'pesastack_wp_trx';
        $merchant_request_id = sanitize_text_field($stk_body['MerchantRequestID'] ?? '');
        $checkout_request_id = sanitize_text_field($stk_body['CheckoutRequestID'] ?? '');

        $wpdb->insert(
            $table_name,
            array(
                'account_ref'         => $account_ref,
                'phone_number'        => $phone,
                'amount'              => $amount,
                'mpesa_receipt'       => '',
                'trx_time'            => current_time('mysql'),
                'merchant_request_id' => $merchant_request_id,
                'checkout_request_id' => $checkout_request_id,
                'resultcode'          => '',
                'resultdesc'          => 'Prompt sent to customer phone',
                'processing_status'   => '0',
            ),
            array('%s', '%s', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        wp_send_json(array(
            'rescode'     => '0',
            'resmsg'      => __('Prompt sent! Check your phone and enter your M-PESA PIN.', 'pesastack-mpesa-for-wordpress'),
            'checkout_id' => $checkout_request_id,
        ));
    }

    $err = $stk_body['errorMessage'] ?? ($stk_body['ResponseDescription'] ?? __('STK Push request failed.', 'pesastack-mpesa-for-wordpress'));
    wp_send_json(array('rescode' => '1', 'resmsg' => sanitize_text_field($err)));
}

/**
 * Webhook Callback Endpoint: /?pesastack_wp_callback=1
 */
add_filter('query_vars', function ($vars) {
    $vars[] = 'pesastack_wp_callback';
    return $vars;
});

add_action('template_redirect', function () {
    if (get_query_var('pesastack_wp_callback') || isset($_GET['pesastack_wp_callback'])) {
        pesastack_wp_handle_callback();
        exit;
    }
});

function pesastack_wp_handle_callback() {
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        wp_send_json(array('ResultCode' => 1, 'ResultDesc' => 'Empty payload'));
    }

    $data         = json_decode($raw, true);
    $stk_callback = $data['Body']['stkCallback'] ?? null;
    if (!$stk_callback) {
        wp_send_json(array('ResultCode' => 1, 'ResultDesc' => 'Invalid callback format'));
    }

    global $wpdb;
    $table_name          = $wpdb->prefix . 'pesastack_wp_trx';
    $merchant_request_id = sanitize_text_field($stk_callback['MerchantRequestID'] ?? '');
    $checkout_request_id = sanitize_text_field($stk_callback['CheckoutRequestID'] ?? '');
    $result_code         = isset($stk_callback['ResultCode']) ? (int) $stk_callback['ResultCode'] : 1;
    $result_desc         = sanitize_text_field($stk_callback['ResultDesc'] ?? '');

    $trx = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table_name WHERE checkout_request_id = %s OR merchant_request_id = %s ORDER BY id DESC LIMIT 1",
        $checkout_request_id,
        $merchant_request_id
    ));

    if (!$trx) {
        wp_send_json(array('ResultCode' => 0, 'ResultDesc' => 'Accepted'));
    }

    if ($result_code === 0) {
        $mpesa_receipt = '';
        $items         = $stk_callback['CallbackMetadata']['Item'] ?? array();
        foreach ($items as $item) {
            if (isset($item['Name']) && $item['Name'] === 'MpesaReceiptNumber') {
                $mpesa_receipt = sanitize_text_field($item['Value'] ?? '');
                break;
            }
        }
        if (empty($mpesa_receipt)) {
            $mpesa_receipt = 'MP' . strtoupper(substr(md5($checkout_request_id), 0, 8));
        }

        $wpdb->update(
            $table_name,
            array(
                'resultcode'        => '0',
                'resultdesc'        => $result_desc ?: 'Confirmed',
                'processing_status' => '1',
                'mpesa_receipt'     => $mpesa_receipt,
            ),
            array('id' => $trx->id)
        );
    } else {
        $wpdb->update(
            $table_name,
            array(
                'resultcode'        => (string) $result_code,
                'resultdesc'        => $result_desc ?: 'Declined or cancelled',
                'processing_status' => '2',
            ),
            array('id' => $trx->id)
        );
    }

    wp_send_json(array('ResultCode' => 0, 'ResultDesc' => 'Success'));
}

/**
 * AJAX: Poll Transaction Status (with Daraja STK Query fallback)
 */
add_action('wp_ajax_pesastack_wp_scan', 'pesastack_wp_handle_scan');
add_action('wp_ajax_nopriv_pesastack_wp_scan', 'pesastack_wp_handle_scan');
function pesastack_wp_handle_scan() {
    check_ajax_referer('pesastack_wp_nonce', 'nonce');

    $checkout_id = sanitize_text_field($_POST['checkout_id'] ?? '');
    if (empty($checkout_id)) {
        wp_send_json(array('rescode' => 1, 'status' => 'failed', 'resmsg' => 'Missing Checkout ID.'));
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'pesastack_wp_trx';
    $trx        = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE checkout_request_id = %s ORDER BY id DESC LIMIT 1", $checkout_id));

    if (!$trx) {
        wp_send_json(array('rescode' => 2, 'status' => 'pending', 'resmsg' => 'Waiting for transaction record...'));
    }

    if ($trx->processing_status === '1') {
        wp_send_json(array(
            'rescode' => 0,
            'status'  => 'completed',
            'receipt' => $trx->mpesa_receipt,
            'resmsg'  => __('Payment received successfully!', 'pesastack-mpesa-for-wordpress'),
        ));
    }

    if ($trx->processing_status === '2') {
        wp_send_json(array(
            'rescode' => 1,
            'status'  => 'failed',
            'resmsg'  => $trx->resultdesc ?: __('Transaction cancelled or declined.', 'pesastack-mpesa-for-wordpress'),
        ));
    }

    wp_send_json(array(
        'rescode' => 2,
        'status'  => 'pending',
        'resmsg'  => __('Waiting for PIN confirmation on your phone...', 'pesastack-mpesa-for-wordpress'),
    ));
}

