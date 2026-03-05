<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Cat_Options_Cart
{
    public function __construct()
    {
        add_filter('woocommerce_add_cart_item_data', array($this, 'add_cart_item_data'), 10, 2);
        add_filter('woocommerce_get_item_data', array($this, 'get_item_data'), 10, 2);
        add_action('woocommerce_before_calculate_totals', array($this, 'calculate_totals'), 10, 1);
    }

    public function add_cart_item_data($cart_item_data, $product_id)
    {
        if (isset($_POST['wcco_options']) && is_array($_POST['wcco_options'])) {

            $frontend = new WC_Cat_Options_Frontend();
            $available_fields = $frontend->get_product_options($product_id);

            $selected_options = array();
            $total_extra_price = 0;

            foreach ($_POST['wcco_options'] as $f_index => $selected_value) {
                if (empty($selected_value))
                    continue;

                if (isset($available_fields[$f_index])) {
                    $field = $available_fields[$f_index];

                    $price = 0;
                    foreach ($field['options'] as $opt) {
                        if ($opt['label'] === wp_unslash($selected_value)) {
                            $price = floatval($opt['price'] ?? 0);
                            break;
                        }
                    }

                    $selected_options[] = array(
                        'name' => $field['title'],
                        'value' => wp_unslash($selected_value),
                        'price' => $price
                    );

                    $total_extra_price += $price;
                }
            }

            if (!empty($selected_options)) {
                $cart_item_data['wcco_options'] = $selected_options;
                $cart_item_data['wcco_extra_price'] = $total_extra_price;
                $cart_item_data['unique_key'] = md5(wp_json_encode($selected_options));
            }
        }
        return $cart_item_data;
    }

    public function get_item_data($item_data, $cart_item)
    {
        if (isset($cart_item['wcco_options'])) {
            foreach ($cart_item['wcco_options'] as $option) {
                $display_value = $option['value'];
                if ($option['price'] > 0) {
                    $display_value .= ' (+' . wc_price($option['price']) . ')';
                }

                $item_data[] = array(
                    'key' => $option['name'],
                    'value' => wp_strip_all_tags($display_value),
                    'display' => ''
                );
            }
        }
        return $item_data;
    }

    public function calculate_totals($cart)
    {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        foreach ($cart->get_cart() as $cart_item) {
            if (isset($cart_item['wcco_extra_price']) && $cart_item['wcco_extra_price'] > 0) {
                $cart_item['data']->set_price((float) $cart_item['data']->get_price() + (float) $cart_item['wcco_extra_price']);
            }
        }
    }
}
