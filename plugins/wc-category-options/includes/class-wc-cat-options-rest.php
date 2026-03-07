<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Cat_Options_REST
{
    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes()
    {
        register_rest_route('wcco/v1', '/options/(?P<product_id>\d+)', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'get_product_options_endpoint'),
            'permission_callback' => '__return_true', // Publicly readable
            'args' => array(
                'product_id' => array(
                    'validate_callback' => function($param, $request, $key) {
                        return is_numeric($param);
                    }
                ),
            ),
        ));
    }

    public function get_product_options_endpoint($request)
    {
        $product_id = $request->get_param('product_id');
        $product = wc_get_product($product_id);

        if (!$product) {
            return new WP_Error('no_product', 'Produto não encontrado', array('status' => 404));
        }

        // We can reuse the logic from the frontend class or duplicate it safely here
        $frontend = new WC_Cat_Options_Frontend();
        
        // Suppress output or hooks just to get fields
        $fields = $frontend->get_product_options($product_id);
        
        if (empty($fields)) {
            return rest_ensure_response(array());
        }

        // Return fields as JSON response
        return rest_ensure_response($fields);
    }
}
