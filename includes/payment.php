<?php
/**
 * The admin-facing functionality of the plugin.
 *
 * @package    Payment Gateway for LANKAQR on WooCommerce
 * @subpackage Includes
 * @author     Maduka Jayalath
 */

// Add Gateway to WooCommerce
add_filter('woocommerce_payment_gateways', 'lankaqrwc_woocommerce_payment_add_gateway_class');

function lankaqrwc_woocommerce_payment_add_gateway_class(array $gateways): array
{
    $gateways[] = 'WC_Lanka_QR_Payment_Gateway';

    return $gateways;
}

/**
 * The class itself, initialized inside plugins_loaded action hook.
 */
add_action('plugins_loaded', 'lankaqrwc_payment_gateway_init');

function lankaqrwc_payment_gateway_init(): void
{
    // If the WooCommerce payment gateway class is not available, nothing will return
    if (! class_exists('WC_Payment_Gateway')) {
        return;
    }

    class WC_Lanka_QR_Payment_Gateway extends WC_Payment_Gateway
    {
        // API endpoints: [test_mode][0 = UAT, 1 = live]
        private array $api_url_qr_arr = [
            0 => ['', ''],
            1 => [
                'https://enuatqr.eftapme.com/UATCBCQRAPI/Merchant/generateSDKQRCode',
                'https://enqr.eftapme.com/CBCQRAPI/Merchant/generateSDKQRCode',
            ],
        ];

        private array $api_url_refund_arr = [
            0 => ['', ''],
            1 => [
                'https://enuatqr.eftapme.com/UATCBCQRAPI/Merchant/qrMerRefund',
                'https://enqr.eftapme.com/CBCQRAPI/Merchant/qrMerRefund',
            ],
        ];

        // Typed properties (PHP 8.2+)
        public string $id = 'wc-mj-lankaqr';
        public bool $has_fields = false;
        public array $supports = ['refunds'];
        public string $method_title = '';
        public string $method_description = '';
        public string $order_button_text = '';
        public string $title = '';
        public string $description = '';
        public string $instructions = '';
        public string $thank_you = '';
        public string $payment_status = 'on-hold';
        public bool $debug_mode = false;
        public bool $test_mode = false;
        public int $api_provider = 0;
        public string $api_url_qr = '';
        public string $api_url_refund = '';
        public string $institution_id = '';
        public string $channeluser_id = '';
        public string $channel_pass = '';
        public string $merlogin_id = '';
        public string $merlogin_pass = '';
        public string $mid = '';
        public string $tid = '';
        public string $check_value = '';
        public string $param1 = '';
        public string $param2 = '';
        public string $email_enabled = 'yes';
        public string $email_subject = '';
        public string $email_heading = '';
        public string $additional_content = '';
        public string $default_status = 'pending';
        public int $timeout_duration = 3;
        public int $ver = 0;
        public string $icon = '';

        /**
         * Constructor for the gateway.
         */
        public function __construct()
        {
            $this->id                 = 'wc-mj-lankaqr';
            $this->has_fields         = false;
            $this->supports           = ['refunds'];
            $this->method_title       = __('LANKAQR', 'wc-lankaqr-payment-gateway');
            $this->method_description = __('Take payments via LANKAQR to your bank account directly.', 'wc-lankaqr-payment-gateway');
            $this->order_button_text  = __('Generate QR Code', 'wc-lankaqr-payment-gateway');

            // Method with all the options fields
            $this->init_form_fields();

            // Load the settings
            $this->init_settings();

            // Define user set variables
            $this->title           = $this->get_option('title', '');
            $this->description     = $this->get_option('description', '');
            $this->instructions    = $this->get_option('instructions', '');
            $this->thank_you       = $this->get_option('thank_you', '');
            $this->payment_status  = $this->get_option('payment_status', 'on-hold');

            $this->debug_mode      = $this->get_option('debug_mode') === 'yes';
            $this->test_mode       = $this->get_option('test_mode') === 'yes';
            $this->api_provider    = (int) $this->get_option('api_provider', 0);
            $this->api_url_qr      = $this->test_mode ? $this->api_url_qr_arr[$this->api_provider][0] : $this->api_url_qr_arr[$this->api_provider][1];
            $this->api_url_refund  = $this->test_mode ? $this->api_url_refund_arr[$this->api_provider][0] : $this->api_url_refund_arr[$this->api_provider][1];

            $this->institution_id  = $this->get_option('institution_id', '');
            $this->channeluser_id  = $this->get_option('channeluser_id', '');
            $this->channel_pass    = $this->get_option('channel_pass', '');
            $this->merlogin_id     = $this->get_option('merlogin_id', '');
            $this->merlogin_pass   = $this->get_option('merlogin_pass', '');
            $this->mid             = $this->get_option('mid', '');
            $this->tid             = $this->get_option('tid', '');
            $this->check_value     = $this->get_option('check_value', '');
            $this->param1          = $this->get_option('param1', '');
            $this->param2          = $this->get_option('param2', '');

            $this->email_enabled   = $this->get_option('email_enabled', 'yes');
            $this->email_subject   = $this->get_option('email_subject', '');
            $this->email_heading   = $this->get_option('email_heading', '');
            $this->additional_content = $this->get_option('additional_content', '');
            $this->default_status  = apply_filters('lankaqrwc_process_payment_order_status', 'pending');

            $this->timeout_duration = (int) $this->get_option('timeout_duration', 3);

            $this->ver     = $this->debug_mode ? (int) time() : (int) LANKAQR_VERSION;
            $this->icon    = apply_filters('woocommerce_lankaqr_icon', LANKAQR_DIR . 'assets/img/lankaqr.png?' . $this->ver);

            // Actions
            add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);

            // We need custom JavaScript to obtain the transaction number
            add_action('wp_enqueue_scripts', [$this, 'payment_scripts']);

            // Thank you page output
            add_action('woocommerce_receipt_' . $this->id, [$this, 'generate_qr_code'], 10, 1);

            // Verify payment from redirection
            add_action('woocommerce_api_lankaqrwc-payment', [$this, 'capture_payment']);

            // Customize on-hold email template subject
            add_filter('woocommerce_email_subject_customer_on_hold_order', [$this, 'email_subject_pending_order'], 10, 3);

            // Customize on-hold email template heading
            add_filter('woocommerce_email_heading_customer_on_hold_order', [$this, 'email_heading_pending_order'], 10, 3);

            // Customize on-hold email template additional content
            add_filter('woocommerce_email_additional_content_customer_on_hold_order', [$this, 'email_additional_content_pending_order'], 10, 3);

            // Customer emails
            add_action('woocommerce_email_after_order_table', [$this, 'email_instructions'], 10, 4);

            // Add support for payment for on-hold orders
            add_action('woocommerce_valid_order_statuses_for_payment', [$this, 'on_hold_payment'], 10, 2);

            // Change WC payment link if payment method is QR Code
            add_filter('woocommerce_get_checkout_payment_url', [$this, 'custom_checkout_url'], 10, 2);

            // Add custom text on thankyou page
            add_filter('woocommerce_thankyou_order_received_text', [$this, 'order_received_text'], 10, 2);

            // Receive push notification
            add_action('woocommerce_api_wc_lankaqr', [$this, 'push_notification']);

            // Check order status
            add_action('woocommerce_api_check-order', [$this, 'check_order_status']);

            // Filter by _lankaqr_ref_num meta value
            add_filter('woocommerce_order_data_store_cpt_get_orders_query', [$this, 'handle_lankaqr_ref_num_query_var'], 10, 2);

            // Display timeout message in the cart page
            add_action('woocommerce_after_order_notes', [$this, 'timeout_cart_notice']);

            // Thank you page message
            add_action('woocommerce_before_thankyou', [$this, 'thank_you_message']);

            if (! $this->is_valid_for_use()) {
                $this->enabled = 'no';
            }
        }

        /**
         * Display thank you message.
         */
        public function thank_you_message(): void
        {
            echo '<p>' . esc_html__('Thank you!', 'wc-lankaqr-payment-gateway') . '</p>';
        }

        /**
         * Display timeout message in the cart page.
         */
        public function timeout_cart_notice(): void
        {
            if (isset($_REQUEST['timeout']) && sanitize_text_field($_REQUEST['timeout']) === 'true') {
                wc_add_notice(__('Timeout Exceeded, Please try again...', 'wc-lankaqr-payment-gateway'), 'error');
            }
        }

        /**
         * Check if this gateway is enabled and available in the user's country.
         *
         * @return bool
         */
        public function is_valid_for_use(): bool
        {
            if (! in_array(WC()->get_currency(), ['LKR', 'SLR', 'RS'], true)) {
                return false;
            }

            return true;
        }

        /**
         * Admin Panel Options.
         */
        public function admin_options(): void
        {
            if ($this->is_valid_for_use()) {
                parent::admin_options();
            } else {
                ?>
                <div class="inline error">
                    <p>
                        <strong><?php esc_html_e('Gateway disabled', 'wc-lankaqr-payment-gateway'); ?></strong>:
                        <?php esc_html_e("LANKAQR doesn't support your store currency, set it to Sri Lankan Rupee (Rs)", 'wc-lankaqr-payment-gateway'); ?>
                    </p>
                </div>
                <?php
            }
        }

        /**
         * Initialize Gateway Settings Form Fields.
         */
        public function init_form_fields(): void
        {
            $this->form_fields = [
                'enabled' => [
                    'title'       => __('Enable/Disable', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'checkbox',
                    'label'       => __('Enable LANKAQR Payment', 'wc-lankaqr-payment-gateway'),
                    'description' => __('Enable this if you want to collect payment via LANKAQR.', 'wc-lankaqr-payment-gateway'),
                    'default'     => 'yes',
                    'desc_tip'    => true,
                ],
                'title' => [
                    'title'       => __('Title', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('This controls the title for the payment method the customer sees during checkout.', 'wc-lankaqr-payment-gateway'),
                    'default'     => __('Pay with LANKAQR', 'wc-lankaqr-payment-gateway'),
                    'desc_tip'    => true,
                ],
                'description' => [
                    'title'       => __('Description', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'textarea',
                    'description' => __('Payment method description that the customer will see on your checkout.', 'wc-lankaqr-payment-gateway'),
                    'default'     => __('Make payment using LANKA QR, VISA QR or Mastercard QR', 'wc-lankaqr-payment-gateway'),
                    'desc_tip'    => true,
                ],
                'instructions' => [
                    'title'       => __('Instructions', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'textarea',
                    'description' => __('Instructions that will be added to the order pay page and emails.', 'wc-lankaqr-payment-gateway'),
                    'default'     => __('Please scan the above QR Code with any of LANKA QR, VISA QR or MasterCard QR mobile apps before the timeout is reached. After successful payment has been made through your QR mobile app you will be redirected to the order completed page automatically.', 'wc-lankaqr-payment-gateway'),
                    'desc_tip'    => true,
                ],
                'thank_you' => [
                    'title'       => __('Thank You Message', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'textarea',
                    'description' => __('This displays a message to customer after a successful payment is made.', 'wc-lankaqr-payment-gateway'),
                    'default'     => __('Thank you for your payment. Your transaction has been completed, and your order has been successfully placed. Please check you Email inbox for details. Please check your bank account statement to view transaction details.', 'wc-lankaqr-payment-gateway'),
                    'desc_tip'    => true,
                ],
                'timeout_duration' => [
                    'title'       => __('Timeout Duration', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'select',
                    'description' => __('Change this if you think you need to give more or less time for customers to make payments. Recommended value is 3 minutes.', 'wc-lankaqr-payment-gateway'),
                    'desc_tip'    => true,
                    'default'     => 3,
                    'options'     => apply_filters('lankaqrwc_settings_timeout_duration', [
                        1 => __('1 minute', 'wc-lankaqr-payment-gateway'),
                        2 => __('2 minutes', 'wc-lankaqr-payment-gateway'),
                        3 => __('3 minutes', 'wc-lankaqr-payment-gateway'),
                        4 => __('4 minutes', 'wc-lankaqr-payment-gateway'),
                        5 => __('5 minutes', 'wc-lankaqr-payment-gateway'),
                    ]),
                ],
                'lankaqr_parameters' => [
                    'title'       => __('LANKAQR Configuration', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'title',
                    'description' => __('Merchants should ensure they have below listed parameters before initiating integration. These values will be provided by Bank during initiation of merchant integration / merchant configuration.', 'wc-lankaqr-payment-gateway'),
                ],
                'api_provider' => [
                    'title'       => __('API Provider', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'select',
                    'description' => __('Select a bank or financial company where you got the LANKAQR API credentials.', 'wc-lankaqr-payment-gateway'),
                    'desc_tip'    => true,
                    'default'     => 0,
                    'options'     => apply_filters('lankaqrwc_settings_api_provider', [
                        0 => __('Please Select', 'wc-lankaqr-payment-gateway'),
                        1 => __('Commercial Bank', 'wc-lankaqr-payment-gateway'),
                    ]),
                ],
                'institution_id' => [
                    'title'       => __('Institution ID', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('Enter Institution ID provided by Bank', 'wc-lankaqr-payment-gateway'),
                    'default'     => '',
                    'desc_tip'    => true,
                ],
                'channeluser_id' => [
                    'title'       => __('Channel User ID', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('Enter Channel User ID provided by Bank', 'wc-lankaqr-payment-gateway'),
                    'default'     => '',
                    'desc_tip'    => true,
                ],
                'channel_pass' => [
                    'title'       => __('Channel Password', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'textarea',
                    'description' => __('Enter Channel Password provided by Bank', 'wc-lankaqr-payment-gateway'),
                    'default'     => '',
                    'desc_tip'    => true,
                ],
                'merlogin_id' => [
                    'title'       => __('Merchant Login ID', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('Enter Merchant Login ID provided by Bank', 'wc-lankaqr-payment-gateway'),
                    'default'     => '',
                    'desc_tip'    => true,
                ],
                'merlogin_pass' => [
                    'title'       => __('Merchant Password', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('Enter Merchant Password provided by Bank', 'wc-lankaqr-payment-gateway'),
                    'default'     => '',
                    'desc_tip'    => true,
                ],
                'mid' => [
                    'title'       => __('Merchant ID', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('Enter Merchant ID provided by Bank', 'wc-lankaqr-payment-gateway'),
                    'default'     => '',
                    'desc_tip'    => true,
                ],
                'tid' => [
                    'title'       => __('Terminal ID', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('Enter Terminal ID provided by Bank', 'wc-lankaqr-payment-gateway'),
                    'default'     => '',
                    'desc_tip'    => true,
                ],
                'check_value' => [
                    'title'       => __('Checksum Key', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('Enter Checksum Key provided by Bank', 'wc-lankaqr-payment-gateway'),
                    'default'     => '',
                    'desc_tip'    => true,
                ],
                'push_notification' => [
                    'title'       => __('Push Notification', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'title',
                    'description' => sprintf(
                        // phpcs:ignore WordPress.XSS.EscapeOutput
                        __('You must share this URL <strong style="background-color:#ddd;">&nbsp;%s&nbsp;</strong> with <strong style="background-color:#ddd;">&nbsp;param1&nbsp;</strong> and <strong style="background-color:#ddd;">&nbsp;param2&nbsp;</strong> values in the below to the bank when you request a merchant account. This required to complete the payment process smoothly. You can change the pre-populated values below as you wish.', 'wc-lankaqr-payment-gateway'),
                        esc_url(add_query_arg('wc-api', 'wc_lankaqr', trailingslashit(home_url())))
                    ),
                ],
                'param1' => [
                    'title'       => __('param1 (username)', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('User Name for Push Notification', 'wc-lankaqr-payment-gateway'),
                    'default'     => $this->generate_random_string(12, false, 'lu'),
                    'desc_tip'    => true,
                ],
                'param2' => [
                    'title'       => __('param2 (password)', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'description' => __('Password for Push Notification', 'wc-lankaqr-payment-gateway'),
                    'default'     => $this->generate_random_string(16, false, 'luds'),
                    'desc_tip'    => true,
                ],
                'testing' => [
                    'title'       => __('Gateway Testing', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'title',
                    'description' => __('Place the payment gateway in test mode using test keys provided by the bank.', 'wc-lankaqr-payment-gateway'),
                ],
                'test_mode' => [
                    'title'       => __('Test Mode', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'checkbox',
                    'label'       => __('Enable Test Mode', 'wc-lankaqr-payment-gateway'),
                    'default'     => 'no',
                    'description' => __('Test mode enables you to test payments before go live. If you ready to start receiving payment on your site, kindly uncheck this.', 'wc-lankaqr-payment-gateway'),
                    'desc_tip'    => true,
                ],
                'debug_mode' => [
                    'title'       => __('Debug Mode', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'checkbox',
                    'label'       => __('Enable Debug Mode', 'wc-lankaqr-payment-gateway'),
                    'default'     => 'no',
                    'description' => __('Debug mode enables you to get more information. Please uncheck this on production sites as there will be sensitive information will be exposed to the outside.', 'wc-lankaqr-payment-gateway'),
                    'desc_tip'    => true,
                ],
                'email' => [
                    'title'       => __('Configure Email', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'title',
                    'description' => __('Enable this option if you want to send a pending order email notification to customer when they started to paying via LANKAQR.', 'wc-lankaqr-payment-gateway'),
                ],
                'email_enabled' => [
                    'title'       => __('Enable/Disable', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'checkbox',
                    'label'       => __('Enable Additional Email Notification', 'wc-lankaqr-payment-gateway'),
                    'description' => __('Enable this option if you want to send payment link to the customer via email after started placing the order.', 'wc-lankaqr-payment-gateway'),
                    'default'     => 'yes',
                    'desc_tip'    => true,
                ],
                'email_subject' => [
                    'title'       => __('Email Subject', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'desc_tip'    => true,
                    'description' => sprintf(
                        __('Available placeholders: %s', 'wc-lankaqr-payment-gateway'),
                        '<code>' . esc_html('{site_title}, {site_address}, {order_date}, {order_number}') . '</code>'
                    ),
                    'default'     => __('[{site_title}]: Payment pending #{order_number}', 'wc-lankaqr-payment-gateway'),
                ],
                'email_heading' => [
                    'title'       => __('Email Heading', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'text',
                    'desc_tip'    => true,
                    'description' => sprintf(
                        __('Available placeholders: %s', 'wc-lankaqr-payment-gateway'),
                        '<code>' . esc_html('{site_title}, {site_address}, {order_date}, {order_number}') . '</code>'
                    ),
                    'default'     => __('Thank you for your order', 'wc-lankaqr-payment-gateway'),
                ],
                'additional_content' => [
                    'title'       => __('Email Body Additional Text', 'wc-lankaqr-payment-gateway'),
                    'type'        => 'textarea',
                    'description' => __('This text will be attached to the On Hold email template sent to customer. Use {lanka_qr_pay_link} to add the link of payment page.', 'wc-lankaqr-payment-gateway'),
                    'default'     => __('Please complete the payment via LANKAQR by clicking this link: {lanka_qr_pay_link} (ignore if already done).', 'wc-lankaqr-payment-gateway'),
                    'desc_tip'    => true,
                ],
            ];
        }

        /**
         * Custom CSS and JS.
         */
        public function payment_scripts(): void
        {
            // If our payment gateway is disabled, we do not have to enqueue JS too
            if ('no' === $this->enabled) {
                return;
            }

            wp_register_style('lankaqr-css', LANKAQR_DIR . 'assets/css/lankaqr.css', [], $this->ver);
            wp_register_script('lankaqr-js', LANKAQR_DIR . 'assets/js/lankaqr.js', ['jquery'], $this->ver, true);

            // Localize script with secure params
            wp_localize_script('lankaqr-js', 'lankaqr_params', [
                'ajaxurl'           => esc_url_raw(admin_url('admin-ajax.php')),
                'order_id'          => absint($_GET['order-pay'] ?? 0),
                'order_key'         => sanitize_text_field($_GET['key'] ?? ''),
                'processing_text'   => apply_filters('lankaqrwc_payment_processing_text', __('Please wait while we are processing your request...', 'wc-lankaqr-payment-gateway')),
                'callback_url'      => esc_url_raw(add_query_arg(['wc-api' => 'lankaqrwc-payment'], trailingslashit(home_url()))),
                'timeout_url'       => esc_url_raw(add_query_arg(['timeout' => 'true'], trailingslashit(wc_get_checkout_url()))),
                'cancel_url'        => esc_url_raw(apply_filters('lankaqrwc_payment_cancel_url', wc_get_checkout_url(), $this->get_return_url(null))),
                'return_url'        => esc_url_raw(apply_filters('lankaqrwc_payment_redirect_url', $this->get_return_url(null))),
                'ajax_check_url'    => esc_url_raw(add_query_arg(['wc-api' => 'check-order'], trailingslashit(home_url()))),
                'prevent_reload'    => apply_filters('lankaqrwc_enable_payment_reload', true),
                'app_version'       => LANKAQR_VERSION,
                'timeout_duration'  => $this->timeout_duration * 60 * 1000,
            ]);
        }

        /**
         * Process the payment and return the result.
         *
         * @param int $order_id Order ID.
         * @return array
         */
        public function process_payment(int $order_id): array
        {
            $order = wc_get_order($order_id);

            if (! $order instanceof \WC_Order) {
                return [
                    'result'   => 'failure',
                    'redirect' => esc_url_raw(wc_get_checkout_url()),
                ];
            }

            // Mark as pending (we're awaiting the payment)
            $order->update_status($this->default_status);

            // Add order note
            $order->add_order_note(apply_filters('lankaqrwc_process_payment_note', __('Awaiting LANKAQR Payment...', 'wc-lankaqr-payment-gateway'), $order), false);

            // Update meta using modern WC API
            $order->update_meta_data('_lankaqrwc_order_paid', 'no');

            if (apply_filters('lankaqrwc_payment_empty_cart', false)) {
                // Empty cart
                WC()->cart->empty_cart();
            }

            do_action('lankaqrwc_after_payment_init', $order_id, $order);

            // Save order meta
            $order->save();

            // Check plugin settings
            if ('yes' === $this->enabled && 'yes' === $this->email_enabled && $order->has_status('pending')) {
                // Get an instance of the WC_Email_Customer_On_Hold_Order object
                $wc_email = WC()->mailer()->get_emails()['WC_Email_Customer_On_Hold_Order'] ?? null;

                if ($wc_email) {
                    // Send "New Email" notification
                    $wc_email->trigger($order_id);
                }
            }

            // Return redirect
            return [
                'result'   => 'success',
                'redirect' => apply_filters('lankaqrwc_process_payment_redirect', $order->get_checkout_payment_url(true), $order),
            ];
        }

        /**
         * Show LANKAQR details as HTML output.
         *
         * @param int $order_id Order ID.
         * @return void
         */
        public function generate_qr_code(int $order_id): void
        {
            // Get order object from ID
            $order = wc_get_order($order_id);

            if (! $order instanceof \WC_Order) {
                return;
            }

            $total = (float) apply_filters('lankaqrwc_order_total_amount', $order->get_total(), $order);

            // Generate 12 digit random number
            $reqrefno = $this->generate_random_string(12, false, 'd');

            // Enqueue required CSS & JS files
            wp_enqueue_style('lankaqr-css');
            wp_enqueue_script('lankaqr-js');

            // Add localized scripts
            wp_localize_script('lankaqr-js', 'lankaqr_params', [
                'ajaxurl'           => esc_url_raw(admin_url('admin-ajax.php')),
                'order_id'          => $order_id,
                'order_key'         => $order->get_order_key(),
                'processing_text'   => apply_filters('lankaqrwc_payment_processing_text', __('Please wait while we are processing your request...', 'wc-lankaqr-payment-gateway')),
                'callback_url'      => esc_url_raw(add_query_arg(['wc-api' => 'lankaqrwc-payment'], trailingslashit(home_url()))),
                'timeout_url'       => esc_url_raw(add_query_arg(['timeout' => 'true'], trailingslashit(wc_get_checkout_url()))),
                'cancel_url'        => esc_url_raw(apply_filters('lankaqrwc_payment_cancel_url', wc_get_checkout_url(), $this->get_return_url($order), $order)),
                'return_url'        => esc_url_raw(apply_filters('lankaqrwc_payment_redirect_url', $this->get_return_url($order), $order)),
                'ajax_check_url'    => esc_url_raw(add_query_arg(['wc-api' => 'check-order'], trailingslashit(home_url()))),
                'reqrefno'          => $reqrefno,
                'prevent_reload'    => apply_filters('lankaqrwc_enable_payment_reload', true),
                'app_version'       => LANKAQR_VERSION,
                'timeout_duration'  => $this->timeout_duration * 60 * 1000,
            ]);

            $html = '<h6 class="lankaqr-waiting-text">';
            $html .= esc_html__('Please wait and don\'t press back or refresh this page while we are processing your payment.', 'wc-lankaqr-payment-gateway');
            $html .= '</h6>';
            $html .= '<button id="lankaqr-processing" class="btn button" disabled="disabled">';
            $html .= esc_html__('Waiting for QR Code...', 'wc-lankaqr-payment-gateway');
            $html .= '</button>';

            $str_array = [
                'mid'          => $this->mid,
                'tid'          => $this->tid,
                'merloginId'   => $this->merlogin_id,
                'deviceId'     => '',
                'type'         => 1,
                'txnamount'    => $total * 100,
                'billno'       => '',
                'mobileno'     => '',
            ];
            $string = implode('|', $str_array);
            $sig = hash_hmac('sha512', $string, $this->clean_value($this->check_value));
            $sig = base64_encode(strtoupper($sig));

            $response = wp_remote_post($this->api_url_qr, [
                'method'      => 'POST',
                'timeout'     => 45,
                'redirection' => 5,
                'httpversion' => '1.1',
                'blocking'    => true,
                'headers'     => ['content-type' => 'application/json'],
                'body'        => wp_json_encode([
                    'institutionId'     => $this->institution_id,
                    'channeluserId'     => $this->channeluser_id,
                    'channelpass'       => $this->clean_value($this->channel_pass),
                    'reqrefno'          => $reqrefno,
                    'merloginId'        => $this->merlogin_id,
                    'merloginpass'      => $this->clean_value($this->merlogin_pass),
                    'deviceId'          => '',
                    'type'              => '1',
                    'mid'               => $this->mid,
                    'tid'               => $this->tid,
                    'txnamount'         => $total * 100,
                    'txncurrency'       => '144',
                    'billno'            => '',
                    'mobileno'          => '',
                    'storelabel'        => '',
                    'loyaltynumber'     => '',
                    'referencelabel'    => $order_id,
                    'customerlabel'     => $reqrefno,
                    'terminallabel'     => '',
                    'purposeoftxn'      => '',
                    'additionalcustdatareq' => '',
                    'sessionId'         => '',
                    'ipaddress'         => '',
                    'checkvalue'        => $sig,
                ]),
                'cookies'       => [],
                'data_format'   => 'body',
            ]);

            $error_html = '<h6 class="lankaqr-waiting-text">';
            $error_html .= esc_html__('Something went wrong...', 'wc-lankaqr-payment-gateway');
            $error_html .= '</h6>';
            $error_html .= '<button id="lankaqr-error-btn" class="btn button">';
            $error_html .= esc_html__('Go back', 'wc-lankaqr-payment-gateway');
            $error_html .= '</button>';

            $qr_response = false;
            $response_data = null;

            if (is_wp_error($response)) {
                $html = $error_html;
            } else {
                $response_data = json_decode($response['body'], true);

                if (is_array($response_data)) {
                    $res_str_array = [
                        'reqRefNo' => $reqrefno,
                        'respCode' => $response_data['respcode'] ?? '',
                    ];
                    $res_string = implode('|', $res_str_array);
                    $res_sig = hash_hmac('sha512', $res_string, $this->check_value);
                    $res_sig = base64_encode(strtoupper($res_sig));

                    if (($response_data['respcode'] ?? '') === 'EN00' && hash_equals($response_data['checkvalue'] ?? '', $res_sig)) {
                        $order->update_meta_data('_lankaqr_ref_num', $reqrefno);
                        $order->save();
                        $qr_response = true;
                        $html = '<div class="lankaqr-logo">';
                        $html .= '<img src="' . esc_url(apply_filters('woocommerce_lankaqr_logo', LANKAQR_DIR . 'assets/img/lankaqr-logo.jpg?' . $this->ver)) . '" />';
                        $html .= '</div>';
                        $html .= '<div id="lankaqr-qrcode">';
                        $html .= '<img class="lankaqr-qrcode-img" src="' . esc_url($response_data['qrcode'] ?? '') . '" />';
                        $html .= '</div>';
                    } else {
                        $html = $error_html;
                    }
                } else {
                    $html = $error_html;
                }
            }

            // Add HTML output on payment endpoint
            if ('yes' === $this->enabled && $order->needs_payment() === true && $order->has_status($this->default_status)) {
                ?>
                <section class="woo-lankaqr-section">
                    <div class="lankaqr-info">
                        <?php
                        if ($this->debug_mode && $response_data) {
                            echo '<pre>' . esc_html(json_encode($response_data)) . '</pre>';
                        }
                        ?>
                        <?php echo $html; // phpcs:ignore WordPress.XSS.EscapeOutput ?>
                        <?php if ($qr_response === true): ?>
                            <div id="js_qrcode" class="lankaqr-js-qrcode">

                                <?php if (apply_filters('lankaqrwc_show_order_total', true)): ?>
                                    <div id="lankaqr-order-total" class="lankaqr-order-total">
                                        <?php esc_html_e('Amount to be paid:', 'wc-lankaqr-payment-gateway'); ?>
                                        <span id="lankaqr-order-total-amount"><?php echo esc_html(wc_price($total)); // phpcs:ignore WordPress.XSS.EscapeOutput ?></span>
                                    </div>
                                <?php endif; ?>

                                <div id="lankaqr-description"
                                     class="lankaqr-description"><?php echo wptexturize($this->instructions); // phpcs:ignore WordPress.XSS.EscapeOutput ?></div>
                                <div class="lankaqr-counter-content">
                                    <strong><?php esc_html_e('Timeout in ', 'wc-lankaqr-payment-gateway'); ?></strong>
                                    <div class="lankaqr-counter" id="lankaqr-timeout">-- : --</div>
                                </div>
                                <div class="lankaqr-buttons">
                                    <button id="lankaqr-cancel-payment"
                                            class="btn button"><?php esc_html_e('Cancel', 'wc-lankaqr-payment-gateway'); ?></button>
                                </div>
                                <div class="lankaqr-clear-area"></div>
                                <div class="lankaqr-logo-footer">
                                    <img src="<?php echo esc_url(apply_filters('woocommerce_lankaqr_logo_footer', LANKAQR_DIR . 'assets/img/logo-footer.png?' . $this->ver)); ?>" />
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
                <?php
            }
        }

        /**
         * Process payment verification.
         *
         * @return void
         */
        public function capture_payment(): void
        {
            // Validate request method and API endpoint
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ! isset($_GET['wc-api']) || 'lankaqrwc-payment' !== sanitize_text_field($_GET['wc-api'])) {
                wp_safe_redirect(home_url());
                exit;
            }

            // Verify nonce for security
            if (! isset($_POST['_wpnonce']) || ! wp_verify_nonce(sanitize_text_field($_POST['_wpnonce']), 'lankaqrwc_capture_payment')) {
                wp_die(__('Security check failed.', 'wc-lankaqr-payment-gateway'), '', ['response' => 403]);
            }

            // Get order ID from order key
            $order_key = sanitize_text_field($_POST['wc_order_key'] ?? '');
            $order_id  = wc_get_order_id_by_order_key($order_key);
            $order     = wc_get_order($order_id);

            // Check if it's an order
            if ($order instanceof \WC_Order) {
                // Payment confirmation happens only through the
                // authenticated push notification (push_notification()).
                // A client-supplied wc_transaction_id is not proof of
                // payment, so do not change the order status here.
                wp_safe_redirect(apply_filters('lankaqrwc_payment_redirect_url', $this->get_return_url($order), $order));
                exit;
            } else {
                $title = __('Order can\'t be found against this Order ID. If the money debited from your account, please Contact the Site Administrator or your Bank for further action.', 'wc-lankaqr-payment-gateway');
                wp_die($title, get_bloginfo('name'));
                exit;
            }
        }

        /**
         * Customize the WC emails template subject.
         *
         * @param string  $formatted_subject Formatted subject.
         * @param \WC_Order $order           Order object.
         * @param object  $object            Email object.
         * @return string
         */
        public function email_subject_pending_order(string $formatted_subject, \WC_Order $order, $object): string
        {
            // We exit for 'order-accepted' custom order status
            if ($this->id === $order->get_payment_method() && 'yes' === $this->enabled && $order->has_status('pending')) {
                return $object->format_string($this->email_subject);
            }

            return $formatted_subject;
        }

        /**
         * Customize the WC emails template heading.
         *
         * @param string  $formatted_heading Formatted heading.
         * @param \WC_Order $order           Order object.
         * @param object  $object            Email object.
         * @return string
         */
        public function email_heading_pending_order(string $formatted_heading, \WC_Order $order, $object): string
        {
            // We exit for 'order-accepted' custom order status
            if ($this->id === $order->get_payment_method() && 'yes' === $this->enabled && $order->has_status('pending')) {
                return $object->format_string($this->email_heading);
            }

            return $formatted_heading;
        }

        /**
         * Customize the WC emails template additional content.
         *
         * @param string  $formatted_additional_content Formatted additional content.
         * @param \WC_Order $order                      Order object.
         * @param object  $object                       Email object.
         * @return string
         */
        public function email_additional_content_pending_order(string $formatted_additional_content, \WC_Order $order, $object): string
        {
            // We exit for 'order-accepted' custom order status
            if ($this->id === $order->get_payment_method() && 'yes' === $this->enabled && $order->has_status('pending')) {
                return $object->format_string(str_replace('{lanka_qr_pay_link}', $order->get_checkout_payment_url(true), $this->additional_content));
            }

            return $formatted_additional_content;
        }

        /**
         * Custom order received text.
         *
         * @param string  $text Default text.
         * @param \WC_Order $order Order data.
         * @return string
         */
        public function order_received_text(string $text, \WC_Order $order): string
        {
            if ($this->id === $order->get_payment_method() && ! empty($this->thank_you)) {
                return esc_html($this->thank_you);
            }

            return $text;
        }

        /**
         * Custom checkout URL.
         *
         * @param string  $url Default URL.
         * @param \WC_Order $order Order data.
         * @return string
         */
        public function custom_checkout_url(string $url, \WC_Order $order): string
        {
            if ($this->id === $order->get_payment_method()
                && (($order->has_status('on-hold') && $this->default_status === 'on-hold')
                    || ($order->has_status('pending') && apply_filters('lankaqrwc_custom_checkout_url', false)))
            ) {
                return esc_url(remove_query_arg('pay_for_order', $url));
            }

            return $url;
        }

        /**
         * Add content to the WC emails.
         *
         * @param \WC_Order $order      Order object.
         * @param bool      $sent_to_admin Sent to admin flag.
         * @param bool      $plain_text    Plain text flag.
         * @param object    $email         Email object.
         * @return void
         */
        public function email_instructions(\WC_Order $order, bool $sent_to_admin, bool $plain_text, $email): void
        {
            // Check LANKAQR gateway name
            if ('yes' === $this->enabled && 'yes' === $this->email_enabled && ! empty($this->additional_content) && ! $sent_to_admin && $this->id === $order->get_payment_method() && $order->has_status('on-hold')) {
                echo wpautop(wptexturize(str_replace('{lanka_qr_pay_link}', $order->get_checkout_payment_url(true), $this->additional_content))) . PHP_EOL; // phpcs:ignore WordPress.XSS.EscapeOutput
            }
        }

        /**
         * Allows payment for orders with on-hold status.
         *
         * @param array   $statuses Default statuses.
         * @param \WC_Order $order  Order data.
         * @return array
         */
        public function on_hold_payment(array $statuses, \WC_Order $order): array
        {
            if ($this->id === $order->get_payment_method()
                && $order->has_status('on-hold')
                && $order->get_meta('_lankaqrwc_order_paid', true) !== 'yes'
                && $this->default_status === 'on-hold'
            ) {
                $statuses[] = 'on-hold';
            }

            return $statuses;
        }

        /**
         * Receive Push Notification from bank.
         *
         * @return void
         */
        public function push_notification(): void
        {
            $merchantrefnum = $this->generate_random_string(20, false, 'lud');
            $return         = [
                'txnrrn'        => '',
                'txnstan'       => '',
                'merchantstatus'=> 'E',
                'merchantrefnum'=> $merchantrefnum,
            ];

            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ! isset($_GET['wc-api']) || 'wc_lankaqr' !== sanitize_text_field($_GET['wc-api'])) {
                wp_send_json($return);
                exit;
            }

            // Verify nonce for security
            if (! isset($_POST['_wpnonce']) || ! wp_verify_nonce(sanitize_text_field($_POST['_wpnonce']), 'lankaqrwc_push_notification')) {
                wp_send_json_error(['message' => 'Security check failed.'], 403);
                exit;
            }

            $return_body = file_get_contents('php://input');
            $return_data = json_decode($return_body, true);

            if ($this->debug_mode && is_array($return_data)) {
                $body   = '<pre>' . esc_html($return_body) . '</pre>';
                $to     = get_option('admin_email');
                $subject = 'Push Notification Debug Information - ' . sanitize_text_field($return_data['addtag1value'] ?? '');
                $body  .= $return_body;
                $headers = ['Content-Type: text/html; charset=UTF-8'];
                wp_mail($to, $subject, $body, $headers);
            }

            // Validate auth params
            $param1_ok = isset($return_data['param1']) && sanitize_text_field($return_data['param1']) === $this->param1;
            $param2_ok = isset($return_data['param2']) && sanitize_text_field($return_data['param2']) === $this->clean_value($this->param2);

            if (! ($param1_ok && $param2_ok)) {
                wp_send_json($return);
                exit;
            }

            if (! isset($return_data['addtag1value'])) {
                wp_send_json($return);
                exit;
            }

            $order = wc_get_order(sanitize_text_field($return_data['addtag1value']));

            if (! $order instanceof \WC_Order) {
                wp_send_json($return);
                exit;
            }

            $order_id = $order->get_id();

            // Check if already processed
            if (metadata_exists('post', $order_id, '_lankaqr_txnrrn')
                && metadata_exists('post', $order_id, '_lankaqr_txnstan')
                && metadata_exists('post', $order_id, '_lankaqr_txnamount')
            ) {
                $return['merchantstatus'] = 'F';
                wp_send_json($return);
                exit;
            }

            // Update order metadata securely
            if (isset($return_data['txnrrn'])) {
                $order->update_meta_data('_lankaqr_txnrrn', sanitize_text_field($return_data['txnrrn']));
            }
            if (isset($return_data['txnstan'])) {
                $order->update_meta_data('_lankaqr_txnstan', sanitize_text_field($return_data['txnstan']));
            }
            if (isset($return_data['txnamount'])) {
                $order->update_meta_data('_lankaqr_txnamount', sanitize_text_field($return_data['txnamount']));
            }
            if (isset($return_data['interchange'])) {
                $order->update_meta_data('_lankaqr_interchange', sanitize_text_field($return_data['interchange']));
            }
            $order->update_meta_data('_lankaqr_merchantrefnum', $merchantrefnum);

            if (isset($return_data['txnrrn'])) {
                $order->update_meta_data('_transaction_id', sanitize_text_field($return_data['txnrrn']));
            }

            if (isset($return_data['txnrrn'])) {
                $post = $return_data;
                unset($post['param1']);
                unset($post['param2']);
                $order->update_meta_data('_lankaqr_json', json_encode($post, JSON_UNESCAPED_UNICODE));
            }

            $order->update_meta_data('_lankaqrwc_order_paid', 'yes');
            $order->save();

            $order->add_order_note(__('Payment has been verified through the LANAKQR Push Notification service.', 'wc-lankaqr-payment-gateway'));
            $order->add_order_note(sprintf(
                __('Reference No : %s <br> Stan No : %s <br> Amount : %s', 'wc-lankaqr-payment-gateway'),
                sanitize_text_field($return_data['txnrrn'] ?? ''),
                sanitize_text_field($return_data['txnstan'] ?? ''),
                wc_price((float) sanitize_text_field($return_data['txnamount'] ?? '0'))
            ));
            $order->update_status(apply_filters('lankaqrwc_capture_payment_order_status', 'processing'));

            wc_reduce_stock_levels($order_id);

            $return = [
                'txnrrn'        => sanitize_text_field($return_data['txnrrn'] ?? ''),
                'txnstan'       => sanitize_text_field($return_data['txnstan'] ?? ''),
                'merchantstatus'=> 'S',
                'merchantrefnum'=> $merchantrefnum,
            ];

            wp_send_json($return);
            exit;
        }

        /**
         * Check order status via AJAX.
         *
         * @return void
         */
        public function check_order_status(): void
        {
            $return = ['status' => false];

            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ! isset($_GET['wc-api']) || 'check-order' !== sanitize_text_field($_GET['wc-api'])) {
                wp_send_json($return);
                exit;
            }

            // Verify nonce for security
            if (! isset($_POST['_wpnonce']) || ! wp_verify_nonce(sanitize_text_field($_POST['_wpnonce']), 'lankaqrwc_check_order_status')) {
                wp_send_json_error(['message' => 'Security check failed.'], 403);
                exit;
            }

            if (isset($_POST['order_id'])) {
                $order = wc_get_order(absint($_POST['order_id']));

                if ($order instanceof \WC_Order && metadata_exists('post', $order->get_id(), '_transaction_id')) {
                    $return = ['status' => true];
                }
            }

            wp_send_json($return);
            exit;
        }

        /**
         * Process a refund if supported.
         *
         * @param int    $order_id Order ID.
         * @param float  $amount   Refund amount.
         * @param string $reason   Refund reason.
         * @return bool|\WP_Error
         */
        public function process_refund(int $order_id, float $amount = null, string $reason = '')
        {
            $order = wc_get_order($order_id);

            if (! $order instanceof \WC_Order) {
                return new \WP_Error('error', __('Invalid order.', 'wc-lankaqr-payment-gateway'));
            }

            $str_array = [
                'merloginId' => $this->merlogin_id,
                'rrn'        => $order->get_meta('_lankaqr_txnrrn', true),
                'interchange'=> strtoupper($order->get_meta('_lankaqr_interchange', true)),
            ];
            $string = implode('|', $str_array);
            $sig    = hash_hmac('sha512', $string, $this->clean_value($this->check_value));
            $sig    = base64_encode(strtoupper($sig));

            $reqRefNo = $this->generate_random_string(12, false, 'd');

            $response = wp_remote_post($this->api_url_refund, [
                'method'      => 'POST',
                'timeout'     => 45,
                'redirection' => 5,
                'httpversion' => '1.1',
                'blocking'    => true,
                'headers'     => ['content-type' => 'application/json'],
                'body'        => wp_json_encode([
                    'institutionId' => $this->institution_id,
                    'channelUserId' => $this->channeluser_id,
                    'channelPass'   => $this->clean_value($this->channel_pass),
                    'reqRefNo'      => $reqRefNo,
                    'loginID'       => $this->merlogin_id,
                    'password'      => $this->clean_value($this->merlogin_pass),
                    'rrn'           => $order->get_meta('_lankaqr_txnrrn', true),
                    'refundAmount'  => $amount,
                    'interchange'   => strtoupper($order->get_meta('_lankaqr_interchange', true)),
                    'ipAddress'     => '',
                    'stan'          => $order->get_meta('_lankaqr_txnstan', true),
                    'checkSum'      => $sig,
                ]),
                'cookies'     => [],
                'data_format' => 'body',
            ]);

            if (is_wp_error($response)) {
                return new \WP_Error('error', __('API Server error', 'wc-lankaqr-payment-gateway'));
            }

            $return_body = $response['body'];
            $return_data = json_decode($return_body, true);

            if ($this->debug_mode && is_array($return_data)) {
                $body   = '<pre>' . esc_html($return_body) . '</pre>';
                $to     = get_option('admin_email');
                $subject = 'Refund Debug Information - ' . $order->get_id();
                $body  .= $return_body;
                $headers = ['Content-Type: text/html; charset=UTF-8'];
                wp_mail($to, $subject, $body, $headers);
            }

            if (is_array($return_data)
                && ($return_data['respCode'] ?? '') === 'EN00'
                && ($return_data['reqRefNo'] ?? '') === $reqRefNo
            ) {
                return true;
            }

            return new \WP_Error('error', $return_data['respDesc'] ?? __('Refund failed', 'wc-lankaqr-payment-gateway'));
        }

        /**
         * Check if the order can be refunded via LANKAQR.
         *
         * @param \WC_Order $order Order object.
         * @return bool
         */
        public function can_refund_order(\WC_Order $order): bool
        {
            return metadata_exists('post', $order->get_id(), '_transaction_id');
        }

        /**
         * Handle a custom query var to get orders with the 'lankaqr_ref_num' meta.
         *
         * @param array $query      Args for WP_Query.
         * @param array $query_vars Query vars from WC_Order_Query.
         * @return array Modified $query.
         */
        public function handle_lankaqr_ref_num_query_var(array $query, array $query_vars): array
        {
            if (! empty($query_vars['lankaqr_ref_num'])) {
                $query['meta_query'][] = [
                    'key'   => '_lankaqr_ref_num',
                    'value' => sanitize_text_field($query_vars['lankaqr_ref_num']),
                ];
            }

            return $query;
        }

        /**
         * Escape &amp; to & to keep WordPress from changing & into &amp;.
         *
         * @param string $value Value.
         * @return string
         */
        public function clean_value(string $value = ''): string
        {
            return str_replace('&amp;', '&', $value);
        }

        /**
         * Generates a strong random string of N length.
         *
         * @param int    $length         Length.
         * @param bool   $add_dashes     Add dashes.
         * @param string $available_sets Character sets to use (l=lower, u=upper, d=digit, s=special).
         * @return string
         */
        public function generate_random_string(int $length = 9, bool $add_dashes = false, string $available_sets = 'luds'): string
        {
            $sets = [];
            if (strpos($available_sets, 'l') !== false) {
                $sets[] = 'abcdefghijkmnopqrstuvwxyz';
            }
            if (strpos($available_sets, 'u') !== false) {
                $sets[] = 'ABCDEFGHIJKMNOPQRSTUVWXYZ';
            }
            if (strpos($available_sets, 'd') !== false) {
                $sets[] = '0123456789';
            }
            if (strpos($available_sets, 's') !== false) {
                $sets[] = '!@#$%&*?';
            }

            if (empty($sets)) {
                return wp_create_nonce();
            }

            $password = '';
            $all      = '';

            foreach ($sets as $set) {
                $password .= $set[random_int(0, strlen($set) - 1)];
                $all .= $set;
            }

            $all_chars = str_split($all);
            for ($i = 0; $i < $length - count($sets); $i++) {
                $password .= $all_chars[array_rand($all_chars)];
            }

            $password = str_shuffle($password);

            if (! $add_dashes) {
                return $password;
            }

            $dash_len = (int) floor(sqrt($length));
            $dash_str = '';
            while (strlen($password) > $dash_len) {
                $dash_str .= substr($password, 0, $dash_len) . '-';
                $password = substr($password, $dash_len);
            }
            $dash_str .= $password;

            return $dash_str;
        }
    }
}
