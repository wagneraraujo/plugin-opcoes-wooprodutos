<?php
/**
 * Plugin Name: WooCommerce Category Options
 * Description: Adiciona opções customizadas aos produtos WooCommerce com base em suas categorias.
 * Version: 1.0.0
 * Author: Antigravity
 * Text Domain: wc-category-options
 */

if (!defined('ABSPATH')) {
    exit;
}

// Check if WooCommerce is active
if (in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins', array())))) {

    // Define constants
    define('WC_CAT_OPTIONS_PATH', plugin_dir_path(__FILE__));
    define('WC_CAT_OPTIONS_URL', plugin_dir_url(__FILE__));

    // Include core files
    require_once WC_CAT_OPTIONS_PATH . 'includes/class-wc-cat-options-admin.php';
    require_once WC_CAT_OPTIONS_PATH . 'includes/class-wc-cat-options-frontend.php';
    require_once WC_CAT_OPTIONS_PATH . 'includes/class-wc-cat-options-cart.php';
    require_once WC_CAT_OPTIONS_PATH . 'includes/class-wc-cat-options-order.php';
    require_once WC_CAT_OPTIONS_PATH . 'includes/class-wc-cat-options-rest.php';

    // Initialize classes
    add_action('plugins_loaded', 'wc_category_options_init');
    function wc_category_options_init()
    {
        new WC_Cat_Options_Admin();
        new WC_Cat_Options_Frontend();
        new WC_Cat_Options_Cart();
        new WC_Cat_Options_Order();
        new WC_Cat_Options_REST();
    }

    // Flush rewrite rules on plugin activation
    register_activation_hook(__FILE__, 'wc_category_options_activate');
    function wc_category_options_activate()
    {
        // Initialize the REST API routes
        wc_category_options_init();
        
        // Flush rewrite rules to ensure REST endpoints are registered
        flush_rewrite_rules();
    }

    // Flush rewrite rules on plugin deactivation
    register_deactivation_hook(__FILE__, 'wc_category_options_deactivate');
    function wc_category_options_deactivate()
    {
        flush_rewrite_rules();
    }
}
