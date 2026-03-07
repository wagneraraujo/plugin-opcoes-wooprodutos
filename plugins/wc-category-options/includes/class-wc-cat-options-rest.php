<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Cat_Options_REST
{
    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
        add_filter('rest_pre_serve_request', array($this, 'add_cors_headers'), 10, 4);
    }

    /**
     * Add CORS headers for production environments
     */
    public function add_cors_headers($served, $result, $request, $server)
    {
        // Only add CORS headers for our endpoints
        if (strpos($request->get_route(), '/wcco/v1/') !== false) {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization');
            header('Access-Control-Allow-Credentials: true');
        }
        return $served;
    }

    public function register_routes()
    {
        // Endpoint para obter opções de um produto específico
        register_rest_route('wcco/v1', '/options/(?P<product_id>\d+)', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'get_product_options_endpoint'),
            'permission_callback' => array($this, 'get_items_permissions_check'),
            'args' => array(
                'product_id' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_numeric($param);
                    },
                    'sanitize_callback' => 'absint',
                ),
            ),
        ));

        // Endpoint para listar todos os grupos de opções (útil para debug)
        register_rest_route('wcco/v1', '/groups', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'get_option_groups'),
            'permission_callback' => array($this, 'get_items_permissions_check'),
        ));

        // Endpoint de health check
        register_rest_route('wcco/v1', '/health', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'health_check'),
            'permission_callback' => '__return_true',
        ));
    }

    /**
     * Check permissions for GET requests
     */
    public function get_items_permissions_check($request)
    {
        // Permite acesso público para leitura
        return true;
    }

    /**
     * Health check endpoint
     */
    public function health_check($request)
    {
        return rest_ensure_response(array(
            'status' => 'ok',
            'plugin' => 'WooCommerce Category Options',
            'version' => '1.0.0',
            'woocommerce_active' => class_exists('WooCommerce'),
            'timestamp' => current_time('mysql'),
        ));
    }

    /**
     * Get all option groups
     */
    public function get_option_groups($request)
    {
        $args = array(
            'post_type' => 'wc_cat_options',
            'posts_per_page' => -1,
            'post_status' => 'publish',
        );

        $groups = get_posts($args);
        $result = array();

        foreach ($groups as $group) {
            $categories = get_post_meta($group->ID, '_wc_cat_options_categories', true);
            $fields_json = get_post_meta($group->ID, '_wc_cat_options_fields', true);
            
            $result[] = array(
                'id' => $group->ID,
                'title' => $group->post_title,
                'categories' => is_array($categories) ? $categories : array(),
                'fields_count' => $fields_json ? count(json_decode($fields_json, true)) : 0,
            );
        }

        return rest_ensure_response($result);
    }

    /**
     * Get product options endpoint
     */
    public function get_product_options_endpoint($request)
    {
        $product_id = $request->get_param('product_id');
        
        // Validar se o produto existe
        $product = wc_get_product($product_id);
        if (!$product) {
            return new WP_Error(
                'no_product',
                'Produto não encontrado',
                array('status' => 404)
            );
        }

        // Obter opções do produto
        $fields = $this->get_product_options($product_id);

        // Retornar resposta estruturada
        return rest_ensure_response(array(
            'product_id' => $product_id,
            'product_name' => $product->get_name(),
            'product_price' => $product->get_price(),
            'options' => $fields,
            'has_options' => !empty($fields),
        ));
    }

    /**
     * Get product options (duplicated logic to avoid dependency issues)
     */
    private function get_product_options($product_id)
    {
        // Obter categorias do produto
        $product_cats = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'ids'));
        
        if (empty($product_cats) || is_wp_error($product_cats)) {
            return array();
        }

        // Buscar grupos de opções
        $args = array(
            'post_type' => 'wc_cat_options',
            'posts_per_page' => -1,
            'post_status' => 'publish',
        );

        $option_groups = get_posts($args);
        $applicable_fields = array();

        foreach ($option_groups as $group) {
            $group_cats = get_post_meta($group->ID, '_wc_cat_options_categories', true);
            
            if (!is_array($group_cats)) {
                continue;
            }

            // Verificar se há interseção entre categorias do produto e do grupo
            $intersect = array_intersect($product_cats, $group_cats);
            
            if (!empty($intersect)) {
                $fields_json = get_post_meta($group->ID, '_wc_cat_options_fields', true);
                
                if ($fields_json) {
                    // Tentar decodificar o JSON
                    $fields = json_decode($fields_json, true);
                    
                    // Se falhar, tentar com stripslashes
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $fields = json_decode(stripslashes($fields_json), true);
                    }
                    
                    if (is_array($fields)) {
                        $applicable_fields = array_merge($applicable_fields, $fields);
                    }
                }
            }
        }

        return $applicable_fields;
    }
}
