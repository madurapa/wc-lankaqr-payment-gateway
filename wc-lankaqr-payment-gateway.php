<?php
/**
 * Plugin Name: Payment Gateway for LANKAQR on WooCommerce
 * Plugin URI: https://wordpress.org/plugins/wc-lankaqr-payment-gateway/
 * Description: Accept payments through LANKAQR system which enables Quick Response (QR) code-based payments.
 * Version: 1.2.14
 * Author: Maduka Jayalath
 * Text Domain: wc-lankaqr-payment-gateway
 * Domain Path: /languages
 * WC requires at least: 6.0
 * WC tested up to: 8.0
 * Requires PHP: 8.2
 *
 * @category WooCommerce
 * @package  Payment Gateway for LANKAQR on WooCommerce
 * @author   Maduka Jayalath <madu.rapa@gmail.com>
 * @license  http://www.gnu.org/licenses/gpl-3.0.html
 * @link     https://wordpress.org/plugins/wc-lankaqr-payment-gateway/
 * GitHub Plugin URI: https://github.com/madurapa/wc-lankaqr-payment-gateway/
 */

// Exit if accessed directly
if (! defined('ABSPATH')) {
    exit;
}

// Ensure minimum PHP version
if (version_compare(PHP_VERSION, '8.2', '<')) {
    add_action('admin_notices', function () {
        echo '<div class="error"><p>' . esc_html__('Payment Gateway for LANKAQR on WooCommerce requires PHP 8.2 or higher. Please contact your host to upgrade.', 'wc-lankaqr-payment-gateway') . '</p></div>';
    });
    return;
}

$consts = [
    'LANKAQR_VERSION'  => '1.2.14',
    'LANKAQR_BASENAME' => plugin_basename(__FILE__),
    'LANKAQR_DIR'      => plugin_dir_url(__FILE__),
];

foreach ($consts as $const => $value) {
    if (! defined($const)) {
        define($const, $value);
    }
}

// Internationalization
add_action('plugins_loaded', 'lankaqrwc_plugin_load_textdomain');

/**
 * Load plugin textdomain.
 *
 * @since 1.0.0
 */
function lankaqrwc_plugin_load_textdomain(): void
{
    load_plugin_textdomain('wc-lankaqr-payment-gateway', false, dirname(LANKAQR_BASENAME) . '/languages/');
}

// Register activation hook
register_activation_hook(__FILE__, 'lankaqrwc_plugin_activation');

function lankaqrwc_plugin_activation(): void
{
    if (! current_user_can('activate_plugins')) {
        return;
    }
    set_transient('lankaqrwc-admin-notice-on-activation', true, 5);
}

// Register deactivation hook
register_deactivation_hook(__FILE__, 'lankaqrwc_plugin_deactivation');

function lankaqrwc_plugin_deactivation(): void
{
    if (! current_user_can('activate_plugins')) {
        return;
    }
    delete_option('lankaqrwc_plugin_dismiss_rating_notice');
    delete_option('lankaqrwc_plugin_no_thanks_rating_notice');
    delete_option('lankaqrwc_plugin_installed_time');
}

// Plugin action links
add_filter('plugin_action_links_' . LANKAQR_BASENAME, 'lankaqrwc_add_action_links', 10, 1);

function lankaqrwc_add_action_links(array $links): array
{
    $lankaqrwclinks = [
        '<a href="' . esc_url(admin_url('admin.php?page=wc-settings&tab=checkout&section=wc-mj-lankaqr')) . '">' . esc_html__('Settings', 'wc-lankaqr-payment-gateway') . '</a>',
    ];

    return array_merge($lankaqrwclinks, $links);
}

// Plugin row elements
add_filter('plugin_row_meta', 'lankaqrwc_plugin_meta_links', 10, 2);

function lankaqrwc_plugin_meta_links(array $links, string $file): array
{
    $plugin = LANKAQR_BASENAME;
    if ($file === $plugin) { // only for this plugin
        return array_merge(
            $links,
            [
                '<a href="https://wordpress.org/support/plugin/wc-lankaqr-payment-gateway/" target="_blank" rel="noopener noreferrer">' . esc_html__('Support', 'wc-lankaqr-payment-gateway') . '</a>',
                '<a href="https://wordpress.org/plugins/wc-lankaqr-payment-gateway/#faq" target="_blank" rel="noopener noreferrer">' . esc_html__('FAQ', 'wc-lankaqr-payment-gateway') . '</a>',
            ]
        );
    }
    return $links;
}

// Add admin notices
add_action('admin_notices', 'lankaqrwc_new_plugin_install_notice');

function lankaqrwc_new_plugin_install_notice(): void
{
    // Check transient, if available display notice
    if (get_transient('lankaqrwc-admin-notice-on-activation')) {
        ?>
        <div class="notice notice-success">
            <p>
                <strong><?php printf(
                    // phpcs:ignore WordPress.XSS.EscapeOutput
                    __('Thanks for installing %1$s v%2$s plugin. Click <a href="%3$s">here</a> to configure plugin settings.', 'wc-lankaqr-payment-gateway'),
                    'Payment Gateway for LANKAQR on WooCommerce',
                    LANKAQR_VERSION,
                    esc_url(admin_url('admin.php?page=wc-settings&tab=checkout&section=wc-mj-lankaqr'))
                ); ?></strong>
            </p>
        </div>
        <?php
        delete_transient('lankaqrwc-admin-notice-on-activation');
    }
}

require_once plugin_dir_path(__FILE__) . 'includes/payment.php';
require_once plugin_dir_path(__FILE__) . 'includes/notice.php';
