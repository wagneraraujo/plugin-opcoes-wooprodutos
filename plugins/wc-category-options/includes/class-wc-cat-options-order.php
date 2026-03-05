<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Cat_Options_Order
{
    public function __construct()
    {
        add_action('woocommerce_checkout_create_order_line_item', array($this, 'add_order_item_meta'), 10, 4);
    }

    public function add_order_item_meta($item, $cart_item_key, $values, $order)
    {
        if (isset($values['wcco_options'])) {
            foreach ($values['wcco_options'] as $option) {
                $meta_value = $option['value'];

                if ($option['price'] > 0) {
                    $meta_value .= ' (+ ' . strip_tags(wc_price($option['price'], array('currency' => $order->get_currency()))) . ')';
                }

                $item->add_meta_data($option['name'], wp_strip_all_tags($meta_value));
            }
        }
    }
}
