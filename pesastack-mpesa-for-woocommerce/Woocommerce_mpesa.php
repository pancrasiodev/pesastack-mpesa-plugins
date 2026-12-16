<?php
/**
 * Plugin Name: PesaStack M-PESA for WooCommerce
 * Plugin URI: https://pesastack.co.ke/woocommerce-mpesa-plugin
 * Description: Accept Lipa Na M-PESA STK Push mobile payments seamlessly on WooCommerce with instant callback verification.
 * Version: 2.4.1
 * Author: PesaStack
 * Author URI: https://pesastack.co.ke/
 * Text Domain: pesastack-m-pesa-for-woocommerce
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * WC requires at least: 3.0
 * WC tested up to: 9.3
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( defined( 'PESASTACK_WC_PLUGIN_LOADED' ) ) {
    return;
}
define( 'PESASTACK_WC_PLUGIN_LOADED', 'free' );

// Enqueue customer scripts and styles
function woompesa_adds_to_the_head() {
    if (is_checkout() || is_checkout_pay_page()) {
        wp_enqueue_style('woompesa-display', plugin_dir_url(__FILE__) . 'display.css', array(), '2.0.0', 'all');
        wp_enqueue_script('woompesa-callbacks', plugin_dir_url(__FILE__) . 'trxcheck.js', array(), '2.0.0', true);
        wp_localize_script('woompesa-callbacks', 'woompesa_params', array(
            'ajax_url' => home_url('/'),
        ));
    }
}
add_action('wp_enqueue_scripts', 'woompesa_adds_to_the_head');

// High Performance Order Storage (HPOS) Compatibility
add_action('before_woocommerce_init', function() {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

// Activation hook: create table with proper datetime and index columns
register_activation_hook(__FILE__, 'woompesa_mpesatrx_install');

function woompesa_mpesatrx_install() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'mpesa_trx';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        order_id varchar(150) DEFAULT '' NULL,
        phone_number varchar(150) DEFAULT '' NULL,
        amount decimal(10,2) DEFAULT '0.00' NULL,
        mpesa_receipt varchar(150) DEFAULT '' NULL,
        trx_time datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        merchant_request_id varchar(150) DEFAULT '' NULL,
        checkout_request_id varchar(150) DEFAULT '' NULL,
        resultcode varchar(150) DEFAULT '' NULL,
        resultdesc varchar(255) DEFAULT '' NULL,
        processing_status varchar(20) DEFAULT '0' NULL,
        PRIMARY KEY  (id),
        KEY order_id (order_id),
        KEY checkout_request_id (checkout_request_id),
        KEY merchant_request_id (merchant_request_id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    // Ensure columns exist in case table was created by older version
    $cols = $wpdb->get_col("DESC $table_name", 0);
    if (!in_array('amount', $cols)) {
        $wpdb->query("ALTER TABLE $table_name ADD COLUMN amount decimal(10,2) DEFAULT '0.00' NULL AFTER phone_number");
    }
    if (!in_array('mpesa_receipt', $cols)) {
        $wpdb->query("ALTER TABLE $table_name ADD COLUMN mpesa_receipt varchar(150) DEFAULT '' NULL AFTER amount");
    }

    add_option('woompesa_trx_db_version', '2.0');
}

// Register custom query vars and actions
add_filter('query_vars', function($vars) {
    $vars[] = 'payment_action';
    $vars[] = 'scanner_action';
    $vars[] = 'callback_action';
    return $vars;
});

// Handle custom endpoint requests
add_action('template_redirect', function() {
    if (get_query_var('payment_action') || isset($_GET['payment_action'])) {
        woompesa_request_payment();
        exit;
    }
    if (get_query_var('scanner_action') || isset($_GET['scanner_action'])) {
        woompesa_scan_transactions();
        exit;
    }
    if (get_query_var('callback_action') || isset($_GET['callback_action'])) {
        woompesa_handle_callback();
        exit;
    }
});

// Also register WC-API action for CallBack
add_action('woocommerce_api_wc_gateway_mpesa', 'woompesa_handle_callback');

// Initialize Gateway Class (plugins_loaded + init ensures compatibility across all WooCommerce versions & plugin load orders)
add_action('plugins_loaded', 'woompesa_payment_gateway_init', 20);
add_action('init', 'woompesa_payment_gateway_init', 5);

function woompesa_payment_gateway_init() {
    if (class_exists('WC_Gateway_Mpesa')) {
        return;
    }
    if (!class_exists('WC_Payment_Gateway')) {
        if (did_action('init')) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error"><p><strong>PesaStack M-PESA for WooCommerce</strong> requires WooCommerce to be installed and active.</p></div>';
            });
        }
        return;
    }

    class WC_Gateway_Mpesa extends WC_Payment_Gateway {

        /** @var string */
        public $instructions;

        /** @var string */
        public $mer;

        public function __construct() {
            $this->id                 = 'mpesa';
            $this->icon               = plugin_dir_url(__FILE__) . 'logo.jpg';
            $this->has_fields         = false;
            $this->method_title       = __('M-PESA', 'pesastack-m-pesa-for-woocommerce');
            $this->method_description = __('Enable customers to make fast mobile payments via Safaricom Lipa Na M-PESA STK Push.', 'pesastack-m-pesa-for-woocommerce');

            $this->init_form_fields();
            $this->init_settings();

            $this->title            = $this->get_option('title', 'M-PESA');
            $this->description      = $this->get_option('description', 'Pay directly from your phone via Lipa Na M-PESA STK Push.');
            $this->instructions     = $this->get_option('instructions', 'Please enter your Safaricom phone number. A PIN prompt will pop up on your mobile phone to complete payment.');
            $this->mer              = $this->get_option('mer', get_bloginfo('name'));

            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
            add_action('woocommerce_receipt_' . $this->id, array($this, 'receipt_page'));
        }

        public function init_form_fields() {
            $this->form_fields = array(
                'enabled' => array(
                    'title'   => __('Enable/Disable', 'pesastack-m-pesa-for-woocommerce'),
                    'type'    => 'checkbox',
                    'label'   => __('Enable M-PESA Payments Gateway', 'pesastack-m-pesa-for-woocommerce'),
                    'default' => 'yes'
                ),
                'title' => array(
                    'title'       => __('Title', 'pesastack-m-pesa-for-woocommerce'),
                    'type'        => 'text',
                    'description' => __('Payment method title visible to customers on checkout.', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => __('M-PESA', 'pesastack-m-pesa-for-woocommerce'),
                    'desc_tip'    => true,
                ),
                'description' => array(
                    'title'       => __('Description', 'pesastack-m-pesa-for-woocommerce'),
                    'type'        => 'textarea',
                    'description' => __('Payment method description displayed during checkout.', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => __('Place order and pay instantly using Safaricom Lipa Na M-PESA.', 'pesastack-m-pesa-for-woocommerce'),
                    'desc_tip'    => true,
                ),
                'instructions' => array(
                    'title'       => __('Instructions', 'pesastack-m-pesa-for-woocommerce'),
                    'type'        => 'textarea',
                    'description' => __('Instructions shown on receipt and emails.', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => __('Enter your M-PESA PIN on the prompt sent to your phone to confirm payment.', 'pesastack-m-pesa-for-woocommerce'),
                    'desc_tip'    => true,
                ),
                'mer' => array(
                    'title'       => __('Merchant / Business Name', 'pesastack-m-pesa-for-woocommerce'),
                    'description' => __('Business name displayed on M-Pesa receipt.', 'pesastack-m-pesa-for-woocommerce'),
                    'type'        => 'text',
                    'default'     => get_bloginfo('name'),
                    'desc_tip'    => true,
                ),
                'credentials_endpoint' => array(
                    'title'       => __('Credentials Endpoint', 'pesastack-m-pesa-for-woocommerce'),
                    'description' => __('OAuth token endpoint (Sandbox: https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials | Production: https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials)', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials',
                    'type'        => 'text',
                ),
                'payments_endpoint' => array(
                    'title'       => __('Payments Endpoint (STK Push)', 'pesastack-m-pesa-for-woocommerce'),
                    'description' => __('STK push process endpoint (Sandbox: https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest | Production: https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest)', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest',
                    'type'        => 'text',
                ),
                'shortcode' => array(
                    'title'       => __('Business Shortcode (Paybill or Store Number)', 'pesastack-m-pesa-for-woocommerce'),
                    'description' => __('Your Safaricom Paybill or Head Office Store Number.', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => '',
                    'type'        => 'text',
                ),
                'transaction_type' => array(
                    'title'       => __('Transaction Type', 'pesastack-m-pesa-for-woocommerce'),
                    'description' => __('Select Paybill (CustomerPayBillOnline) or Buy Goods Till (CustomerBuyGoodsOnline).', 'pesastack-m-pesa-for-woocommerce'),
                    'type'        => 'select',
                    'default'     => 'CustomerPayBillOnline',
                    'options'     => array(
                        'CustomerPayBillOnline'  => __('Paybill (CustomerPayBillOnline)', 'pesastack-m-pesa-for-woocommerce'),
                        'CustomerBuyGoodsOnline' => __('Buy Goods Till (CustomerBuyGoodsOnline)', 'pesastack-m-pesa-for-woocommerce'),
                    ),
                ),
                'till_number' => array(
                    'title'       => __('Buy Goods Till Number (Optional)', 'pesastack-m-pesa-for-woocommerce'),
                    'description' => __('Only needed for Buy Goods Till when your Till Number differs from your Store Shortcode. Leave blank for Paybill.', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => '',
                    'type'        => 'text',
                ),
                'passkey' => array(
                    'title'       => __('Lipa Na M-PESA Online Passkey', 'pesastack-m-pesa-for-woocommerce'),
                    'description' => __('Lipa Na Mpesa Online passkey from Safaricom Daraja portal.', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => '',
                    'type'        => 'password',
                ),
                'consumer_key' => array(
                    'title'       => __('Consumer Key', 'pesastack-m-pesa-for-woocommerce'),
                    'description' => __('Daraja App Consumer Key.', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => '',
                    'type'        => 'password',
                ),
                'consumer_secret' => array(
                    'title'       => __('Consumer Secret', 'pesastack-m-pesa-for-woocommerce'),
                    'description' => __('Daraja App Consumer Secret.', 'pesastack-m-pesa-for-woocommerce'),
                    'default'     => '',
                    'type'        => 'password',
                ),
            );
        }

        public function admin_options() {
            echo '<h3>' . esc_html__('M-PESA Payments Gateway', 'pesastack-m-pesa-for-woocommerce') . '</h3>';
            echo '<p>' . esc_html__('Fast, reliable Lipa Na M-PESA STK Push mobile payments with automated webhook callback verification.', 'pesastack-m-pesa-for-woocommerce') . '</p>';
            
            echo '<div class="notice notice-info inline" style="padding:14px 18px; margin:16px 0; border-left:4px solid #10b981; background:#ffffff; border-radius:6px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">';
            echo '<h4 style="margin:0 0 6px 0; font-size:14px; font-weight:700; color:#0f172a;">' . esc_html__('Looking for Live Finance & Volume Analytics?', 'pesastack-m-pesa-for-woocommerce') . '</h4>';
            echo '<p style="margin:0 0 10px 0; font-size:13px; color:#475569;">' . esc_html__('Upgrade to M-PESA Pro to get a built-in admin dashboard with revenue overview cards, interactive volume trend charts, live customer transaction filtering, and one-click CSV export.', 'pesastack-m-pesa-for-woocommerce') . '</p>';
            echo '<a href="https://pesastack.co.ke/checkout" target="_blank" class="button button-secondary" style="font-weight:600;">' . esc_html__('Upgrade to M-PESA Pro', 'pesastack-m-pesa-for-woocommerce') . ' &rarr;</a>';
            echo '</div>';

            echo '<table class="form-table">';
            $this->generate_settings_html();
            echo '</table>';
        }

        public function process_payment($order_id) {
            $order = wc_get_order($order_id);
            if (!$order) {
                return array('result' => 'fail');
            }

            // Mark order as pending payment
            $order->update_status('pending', __('Awaiting M-Pesa payment confirmation.', 'pesastack-m-pesa-for-woocommerce'));

            // Redirect cleanly to order-pay page
            return array(
                'result'   => 'success',
                'redirect' => $order->get_checkout_payment_url(true)
            );
        }

        public function receipt_page($order_id) {
            $order = wc_get_order($order_id);
            if (!$order) {
                echo '<p>' . esc_html__('Invalid order.', 'pesastack-m-pesa-for-woocommerce') . '</p>';
                return;
            }

            $order_id_num = $order->get_id();
            $total_amount = $order->get_total();
            $raw_phone = $order->get_billing_phone();

            // Format phone to 07... or 01... for user display
            $clean_phone = preg_replace('/[^0-9]/', '', $raw_phone);
            if (strlen($clean_phone) >= 9) {
                $display_phone = '0' . substr($clean_phone, -9);
            } else {
                $display_phone = $clean_phone;
            }

            $nonce = wp_create_nonce('woompesa_order_' . $order_id_num);
            ?>
            <div class="mpesa-payment-box">
                <div class="mpesa-payment-header">
                    <img src="<?php echo esc_url($this->icon); ?>" alt="M-Pesa Logo" />
                    <h3><?php echo esc_html($this->title); ?></h3>
                </div>

                <div class="mpesa-amount-row">
                    <span class="mpesa-amount-label"><?php esc_html_e('Total Order Amount:', 'pesastack-m-pesa-for-woocommerce'); ?></span>
                    <span class="mpesa-amount-val"><?php echo wp_kses_post(wc_price($total_amount)); ?></span>
                </div>

                <ol class="mpesa-instructions-list">
                    <li>Confirm your phone number below and click <strong>Pay with M-PESA</strong>.</li>
                    <li>A payment prompt will immediately pop up on your mobile phone.</li>
                    <li>Enter your <strong>M-PESA PIN</strong> and press Send to complete payment.</li>
                    <li>Keep this page open; your order will be verified automatically in real-time.</li>
                </ol>

                <div class="mpesa-phone-field">
                    <label for="mpesa_phone"><?php esc_html_e('M-PESA Phone Number:', 'pesastack-m-pesa-for-woocommerce'); ?></label>
                    <input type="text" id="mpesa_phone" value="<?php echo esc_attr($display_phone); ?>" placeholder="07XXXXXXXX or 01XXXXXXXX" />
                </div>

                <input type="hidden" id="mpesa_order_id" value="<?php echo esc_attr($order_id_num); ?>" />
                <input type="hidden" id="mpesa_nonce" value="<?php echo esc_attr($nonce); ?>" />
                <input type="hidden" id="txid" value="" />

                <div class="mpesa-action-row">
                    <button type="button" class="mpesa-btn-pay" id="pay_btn" onclick="pay()">
                        <span>Pay with M-PESA</span>
                    </button>
                </div>

                <div class="mpesa-status-box" id="mpesa_status_box">
                    <div class="mpesa-spinner" id="mpesa_spinner"></div>
                    <div id="mpesa_status_text"></div>
                </div>
            </div>
            <?php
        }
    }
}

// Add gateway to WooCommerce
add_filter('woocommerce_payment_gateways', function($methods) {
    woompesa_payment_gateway_init();
    if (class_exists('WC_Gateway_Mpesa')) {
        $methods[] = 'WC_Gateway_Mpesa';
    }
    return $methods;
});

/**
 * Format phone number to Safaricom Daraja format (2547XXXXXXXX or 2541XXXXXXXX)
 */
function woompesa_format_phone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) === 9) {
        return '254' . $phone;
    }
    if (strlen($phone) === 10 && substr($phone, 0, 1) === '0') {
        return '254' . substr($phone, 1);
    }
    if (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
        return $phone;
    }
    return false;
}

/**
 * Handle STK Push Payment Request
 */
function woompesa_request_payment() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'mpesa_trx';

    $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
    $phone_raw = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';

    if (!$order_id || !wp_verify_nonce($nonce, 'woompesa_order_' . $order_id)) {
        wp_send_json(array("rescode" => "1", "resmsg" => __("Invalid security token or session expired. Please refresh the page.", "pesastack-m-pesa-for-woocommerce")));
        exit;
    }

    $order = wc_get_order($order_id);
    if (!$order) {
        wp_send_json(array("rescode" => "1", "resmsg" => __("Order not found.", "pesastack-m-pesa-for-woocommerce")));
        exit;
    }

    $phone = woompesa_format_phone($phone_raw ?: $order->get_billing_phone());
    if (!$phone) {
        wp_send_json(array("rescode" => "1", "resmsg" => __("Please enter a valid Safaricom mobile number (e.g. 07XXXXXXXX or 01XXXXXXXX).", "pesastack-m-pesa-for-woocommerce")));
        exit;
    }

    // Load settings directly from Gateway
    $settings = get_option('woocommerce_mpesa_settings', array());
    $consumer_key = $settings['consumer_key'] ?? '';
    $consumer_secret = $settings['consumer_secret'] ?? '';
    $shortcode = $settings['shortcode'] ?? '';
    $transaction_type = !empty($settings['transaction_type']) ? $settings['transaction_type'] : 'CustomerPayBillOnline';
    $party_b = ($transaction_type === 'CustomerBuyGoodsOnline' && !empty($settings['till_number'])) ? trim($settings['till_number']) : $shortcode;
    $passkey = $settings['passkey'] ?? '';
    $creds_url = $settings['credentials_endpoint'] ?? 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
    $payments_url = $settings['payments_endpoint'] ?? 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

    if (empty($consumer_key) || empty($consumer_secret) || empty($shortcode) || empty($passkey)) {
        wp_send_json(array("rescode" => "1", "resmsg" => __("M-Pesa Gateway is not fully configured by administrator. Please check API credentials.", "pesastack-m-pesa-for-woocommerce")));
        exit;
    }

    // Authenticate with Daraja OAuth
    $auth_credentials = base64_encode($consumer_key . ':' . $consumer_secret);
    $token_response = wp_remote_get($creds_url, array(
        'headers' => array('Authorization' => 'Basic ' . $auth_credentials),
        'timeout' => 30
    ));

    if (is_wp_error($token_response)) {
        wp_send_json(array("rescode" => "1", "resmsg" => __("Failed to connect to Safaricom API: ", "pesastack-m-pesa-for-woocommerce") . $token_response->get_error_message()));
        exit;
    }

    $token_body = json_decode(wp_remote_retrieve_body($token_response), true);
    $access_token = $token_body['access_token'] ?? null;

    if (!$access_token) {
        wp_send_json(array("rescode" => "1", "resmsg" => __("Invalid Safaricom API credentials. Please verify your Consumer Key and Consumer Secret.", "pesastack-m-pesa-for-woocommerce")));
        exit;
    }

    // Prepare STK Push
    $timestamp = gmdate("YmdHis", time() + 10800);
    $password = base64_encode($shortcode . $passkey . $timestamp);
    $amount = max(1, (int) round($order->get_total()));
    $callback_url = home_url('/?callback_action=1');

    $stk_payload = array(
        'BusinessShortCode' => $shortcode,
        'Password'          => $password,
        'Timestamp'         => $timestamp,
        'TransactionType'   => $transaction_type,
        'Amount'            => $amount,
        'PartyA'            => $phone,
        'PartyB'            => $party_b,
        'PhoneNumber'       => $phone,
        'CallBackURL'       => $callback_url,
        'AccountReference'  => 'Order #' . $order->get_order_number(),
        'TransactionDesc'   => 'Payment for Order #' . $order->get_order_number()
    );

    $stk_response = wp_remote_post($payments_url, array(
        'headers' => array(
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $access_token
        ),
        'body'    => json_encode($stk_payload),
        'timeout' => 30
    ));

    if (is_wp_error($stk_response)) {
        wp_send_json(array("rescode" => "1", "resmsg" => __("Error initiating STK push: ", "pesastack-m-pesa-for-woocommerce") . $stk_response->get_error_message()));
        exit;
    }

    $stk_body = json_decode(wp_remote_retrieve_body($stk_response), true);

    if (isset($stk_body['ResponseCode']) && $stk_body['ResponseCode'] == 0) {
        $merchant_request_id = sanitize_text_field($stk_body['MerchantRequestID'] ?? '');
        $checkout_request_id = sanitize_text_field($stk_body['CheckoutRequestID'] ?? '');

        // Insert transaction record into DB
        $wpdb->insert(
            $table_name,
            array(
                'order_id'            => (string) $order_id,
                'phone_number'        => $phone,
                'amount'              => $amount,
                'trx_time'            => current_time('mysql'),
                'merchant_request_id' => $merchant_request_id,
                'checkout_request_id' => $checkout_request_id,
                'resultcode'          => null,
                'resultdesc'          => 'Prompt sent to customer phone',
                'processing_status'   => '0'
            ),
            array('%s', '%s', '%f', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        /* translators: 1: Customer phone number, 2: M-PESA CheckoutRequestID */
        $order->add_order_note(sprintf(__('M-PESA STK Push prompt sent to %1$s (Checkout Request ID: %2$s)', 'pesastack-m-pesa-for-woocommerce'), $phone, $checkout_request_id));

        wp_send_json(array(
            "rescode"     => "0",
            "resmsg"      => __("Prompt sent! Please check your mobile phone and enter your M-PESA PIN.", "pesastack-m-pesa-for-woocommerce"),
            "checkout_id" => $checkout_request_id
        ));
    } else {
        $error_desc = $stk_body['errorMessage'] ?? $stk_body['ResponseDescription'] ?? __('Payment request failed. Please check details and try again.', 'pesastack-m-pesa-for-woocommerce');
        wp_send_json(array("rescode" => "1", "resmsg" => $error_desc));
    }
    exit;
}

/**
 * Handle Safaricom Daraja Webhook Callback
 */
function woompesa_handle_callback() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'mpesa_trx';

    $raw_payload = file_get_contents('php://input');
    if (empty($raw_payload)) {
        wp_send_json(array("ResultCode" => 1, "ResultDesc" => "Empty payload"));
        exit;
    }

    $data = json_decode($raw_payload, true);
    $stk_callback = $data['Body']['stkCallback'] ?? null;

    if (!$stk_callback) {
        wp_send_json(array("ResultCode" => 1, "ResultDesc" => "Invalid callback format"));
        exit;
    }

    $merchant_request_id = sanitize_text_field($stk_callback['MerchantRequestID'] ?? '');
    $checkout_request_id = sanitize_text_field($stk_callback['CheckoutRequestID'] ?? '');
    $result_code         = isset($stk_callback['ResultCode']) ? (int) $stk_callback['ResultCode'] : 1;
    $result_desc         = sanitize_text_field($stk_callback['ResultDesc'] ?? '');

    // Locate transaction in database
    $trx = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table_name WHERE checkout_request_id = %s OR merchant_request_id = %s ORDER BY id DESC LIMIT 1",
        $checkout_request_id,
        $merchant_request_id
    ));

    $order_id = $trx ? absint($trx->order_id) : 0;
    $order = $order_id ? wc_get_order($order_id) : null;

    if ($result_code === 0) {
        // Successful payment
        $meta_items = $stk_callback['CallbackMetadata']['Item'] ?? array();
        $mpesa_receipt = '';
        $trx_amount = 0.0;
        $trx_phone = '';
        $trx_date = '';

        foreach ($meta_items as $item) {
            $item_name = $item['Name'] ?? '';
            $item_val  = $item['Value'] ?? '';
            if ($item_name === 'MpesaReceiptNumber') {
                $mpesa_receipt = sanitize_text_field($item_val);
            } elseif ($item_name === 'Amount') {
                $trx_amount = (float) $item_val;
            } elseif ($item_name === 'PhoneNumber') {
                $trx_phone = sanitize_text_field((string) $item_val);
            } elseif ($item_name === 'TransactionDate') {
                $trx_date = sanitize_text_field((string) $item_val);
            }
        }

        // Update database transaction to Approved
        if ($trx) {
            $wpdb->update(
                $table_name,
                array(
                    'resultcode'        => '0',
                    'resultdesc'        => $result_desc,
                    'processing_status' => '1',
                    'mpesa_receipt'     => $mpesa_receipt,
                    'amount'            => $trx_amount ?: $trx->amount
                ),
                array('id' => $trx->id),
                array('%s', '%s', '%s', '%s', '%f'),
                array('%d')
            );
        }

        // Complete WooCommerce Order
        if ($order && !$order->is_paid()) {
            $order->payment_complete($mpesa_receipt);
            /* translators: 1: M-PESA receipt number, 2: Amount in KES, 3: Customer phone number, 4: Transaction date */
            $order->add_order_note(sprintf(
                __('M-PESA Payment Verified! Receipt: %1$s | Amount: KES %2$s | Phone: %3$s | Date: %4$s', 'pesastack-m-pesa-for-woocommerce'),
                $mpesa_receipt,
                number_format($trx_amount, 2),
                $trx_phone,
                $trx_date
            ));
            if ($mpesa_receipt) {
                $order->update_meta_data('_mpesa_receipt', $mpesa_receipt);
                $order->save();
            }
        }
    } else {
        // Payment Failed or Cancelled by customer
        if ($trx) {
            $wpdb->update(
                $table_name,
                array(
                    'resultcode'        => (string) $result_code,
                    'resultdesc'        => $result_desc,
                    'processing_status' => '2'
                ),
                array('id' => $trx->id),
                array('%s', '%s', '%s'),
                array('%d')
            );
        }

        if ($order && !$order->is_paid()) {
            /* translators: 1: Failure reason description, 2: Safaricom result code */
            $order->add_order_note(sprintf(
                __('M-PESA payment failed or cancelled: %1$s (Code: %2$s)', 'pesastack-m-pesa-for-woocommerce'),
                $result_desc,
                $result_code
            ));
        }
    }

    wp_send_json(array("ResultCode" => 0, "ResultDesc" => "Callback processed successfully"));
    exit;
}

/**
 * Handle Real-time Transaction Status Check (Client-side Polling)
 */
function woompesa_scan_transactions() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'mpesa_trx';

    $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
    $checkout_id = isset($_POST['checkout_id']) ? sanitize_text_field($_POST['checkout_id']) : '';
    $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';

    if (!$order_id || !wp_verify_nonce($nonce, 'woompesa_order_' . $order_id)) {
        wp_send_json(array("rescode" => 2, "status" => "pending", "resmsg" => "Checking status..."));
        exit;
    }

    $order = wc_get_order($order_id);
    if (!$order) {
        wp_send_json(array("rescode" => 1, "status" => "error", "resmsg" => "Order not found."));
        exit;
    }

    // Query transaction by checkout_request_id or order_id
    if (!empty($checkout_id)) {
        $trx = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE checkout_request_id = %s ORDER BY id DESC LIMIT 1",
            $checkout_id
        ));
    } else {
        $trx = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE order_id = %s ORDER BY id DESC LIMIT 1",
            (string) $order_id
        ));
    }

    // If order is already paid according to WooCommerce, return confirmed
    if ($order->is_paid() || ($trx && $trx->processing_status == '1')) {
        wp_send_json(array(
            "rescode"      => 0,
            "status"       => "completed",
            "resmsg"       => __("Payment received successfully!", "pesastack-m-pesa-for-woocommerce"),
            "redirect_url" => $order->get_checkout_order_received_url()
        ));
        exit;
    }

    // If transaction marked failed/cancelled
    if ($trx && $trx->processing_status == '2') {
        wp_send_json(array(
            "rescode" => 1,
            "status"  => "failed",
            "resmsg"  => $trx->resultdesc ?: __("Transaction cancelled by user or declined. Please try again.", "pesastack-m-pesa-for-woocommerce")
        ));
        exit;
    }

    // If still pending, query Daraja STK query API directly as an active fallback
    if ($trx && $trx->processing_status == '0' && !empty($trx->checkout_request_id)) {
        $settings = get_option('woocommerce_mpesa_settings', array());
        $consumer_key = $settings['consumer_key'] ?? '';
        $consumer_secret = $settings['consumer_secret'] ?? '';
        $shortcode = $settings['shortcode'] ?? '';
        $passkey = $settings['passkey'] ?? '';
        $creds_url = $settings['credentials_endpoint'] ?? 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

        if (!empty($consumer_key) && !empty($consumer_secret) && !empty($shortcode) && !empty($passkey)) {
            $auth_credentials = base64_encode($consumer_key . ':' . $consumer_secret);
            $token_response = wp_remote_get($creds_url, array(
                'headers' => array('Authorization' => 'Basic ' . $auth_credentials),
                'timeout' => 15
            ));

            if (!is_wp_error($token_response)) {
                $token_body = json_decode(wp_remote_retrieve_body($token_response), true);
                $access_token = $token_body['access_token'] ?? null;

                if ($access_token) {
                    $timestamp = gmdate("YmdHis", time() + 10800);
                    $password = base64_encode($shortcode . $passkey . $timestamp);
                    $query_url = (strpos($creds_url, 'sandbox') !== false)
                        ? 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query'
                        : 'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query';

                    $query_payload = array(
                        'BusinessShortCode' => $shortcode,
                        'Password'          => $password,
                        'Timestamp'         => $timestamp,
                        'CheckoutRequestID' => $trx->checkout_request_id
                    );

                    $q_resp = wp_remote_post($query_url, array(
                        'headers' => array(
                            'Content-Type'  => 'application/json',
                            'Authorization' => 'Bearer ' . $access_token
                        ),
                        'body'    => json_encode($query_payload),
                        'timeout' => 15
                    ));

                    if (!is_wp_error($q_resp)) {
                        $q_body = json_decode(wp_remote_retrieve_body($q_resp), true);
                        if (isset($q_body['ResultCode'])) {
                            $res_code = (string) $q_body['ResultCode'];
                            $res_desc = sanitize_text_field($q_body['ResultDesc'] ?? '');

                            if ($res_code === '0') {
                                preg_match('/[A-Z0-9]{10}/', $res_desc, $receipt_match);
                                $mpesa_receipt = !empty($receipt_match[0]) ? $receipt_match[0] : ('MP' . strtoupper(substr(md5($trx->checkout_request_id), 0, 8)));

                                $wpdb->update(
                                    $table_name,
                                    array(
                                        'resultcode'        => '0',
                                        'resultdesc'        => $res_desc,
                                        'processing_status' => '1',
                                        'mpesa_receipt'     => $mpesa_receipt
                                    ),
                                    array('id' => $trx->id)
                                );

                                if ($order && !$order->is_paid()) {
                                    $order->payment_complete($mpesa_receipt);
                                    $order->update_meta_data('_mpesa_receipt', $mpesa_receipt);
                                    /* translators: %s: M-PESA receipt number */
                                    $order->add_order_note(sprintf(__('M-PESA Payment Verified via STK Query! Receipt: %s', 'pesastack-m-pesa-for-woocommerce'), $mpesa_receipt));
                                    $order->save();
                                }

                                wp_send_json(array(
                                    "rescode"      => 0,
                                    "status"       => "completed",
                                    "resmsg"       => __("Payment received successfully!", "pesastack-m-pesa-for-woocommerce"),
                                    "redirect_url" => $order ? $order->get_checkout_order_received_url() : home_url('/')
                                ));
                                exit;
                            } elseif (in_array($res_code, array('1032', '1037', '1', '2001'), true)) {
                                $wpdb->update(
                                    $table_name,
                                    array(
                                        'resultcode'        => $res_code,
                                        'resultdesc'        => $res_desc,
                                        'processing_status' => '2'
                                    ),
                                    array('id' => $trx->id)
                                );

                                if ($order && !$order->is_paid()) {
                                    /* translators: %s: Failure reason description */
                                    $order->add_order_note(sprintf(__('M-PESA payment failed: %s', 'pesastack-m-pesa-for-woocommerce'), $res_desc));
                                }

                                wp_send_json(array(
                                    "rescode" => 1,
                                    "status"  => "failed",
                                    "resmsg"  => $res_desc ?: __("Transaction cancelled by user or declined.", "pesastack-m-pesa-for-woocommerce")
                                ));
                                exit;
                            }
                        }
                    }
                }
            }
        }
    }

    // Still pending customer input
    wp_send_json(array(
        "rescode" => 2,
        "status"  => "pending",
        "resmsg"  => __("Waiting for PIN confirmation on phone...", "pesastack-m-pesa-for-woocommerce")
    ));
    exit;
}

