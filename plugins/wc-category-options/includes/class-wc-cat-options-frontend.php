<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Cat_Options_Frontend
{
    public function __construct()
    {
        add_action('woocommerce_before_add_to_cart_button', array($this, 'render_options'), 90);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Get product options based on categories
     * Public method that can be called from REST API
     */
    public function get_product_options($product_id)
    {
        $product_cats = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'ids'));
        if (empty($product_cats) || is_wp_error($product_cats)) {
            return array();
        }

        $args = array(
            'post_type' => 'wc_cat_options',
            'posts_per_page' => -1,
            'post_status' => 'publish',
        );

        $option_groups = get_posts($args);
        $applicable_fields = array();

        foreach ($option_groups as $group) {
            $group_cats = get_post_meta($group->ID, '_wc_cat_options_categories', true);
            if (!is_array($group_cats))
                continue;

            $intersect = array_intersect($product_cats, $group_cats);
            if (!empty($intersect)) {
                $fields_json = get_post_meta($group->ID, '_wc_cat_options_fields', true);
                if ($fields_json) {
                    $fields = json_decode(trim($fields_json, '"'));
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $fields = json_decode(wp_unslash($fields_json), true);
                    } else {
                        // Some double escaping magic
                        $fields = json_decode(wp_unslash($fields_json), true);
                    }
                    if (is_array($fields)) {
                        $applicable_fields = array_merge($applicable_fields, $fields);
                    }
                }
            }
        }

        return $applicable_fields;
    }

    public function render_options()
    {
        global $product;
        if (!$product || !$product->is_purchasable()) {
            return;
        }

        static $rendered = array();
        $product_id = $product->get_id();

        if (isset($rendered[$product_id])) {
            return;
        }
        $rendered[$product_id] = true;

        $fields = $this->get_product_options($product->get_id());
        if (empty($fields)) {
            return;
        }

        echo '<div class="wcco-frontend-options" data-base-price="' . esc_attr(wc_get_price_to_display($product)) . '">';

        foreach ($fields as $f_index => $field) {
            $field_id = 'wcco_field_' . $f_index;
            $required = !empty($field['required']) ? 'required' : '';
            $req_mark = !empty($field['required']) ? ' <abbr class="required" title="Obrigatório">*</abbr>' : '';

            echo '<div class="wcco-field-group form-row wcco-type-' . esc_attr($field['type']) . '">';
            echo '<label>' . esc_html($field['title']) . $req_mark . '</label>';

            if (empty($field['options']))
                continue;

            if ('select' === $field['type']) {
                echo '<select name="wcco_options[' . esc_attr($f_index) . ']" class="wcco-select" ' . $required . ' data-field-title="' . esc_attr($field['title']) . '">';
                echo '<option value="">Escolha uma opção</option>';
                foreach ($field['options'] as $o_index => $opt) {
                    $price_lbl = !empty($opt['price']) && $opt['price'] > 0 ? ' (+' . wc_price($opt['price']) . ')' : '';
                    echo '<option value="' . esc_attr($opt['label']) . '" data-price="' . esc_attr($opt['price'] ?? 0) . '">' . esc_html($opt['label']) . wp_strip_all_tags($price_lbl) . '</option>';
                }
                echo '</select>';
            } elseif ('radio' === $field['type']) {
                echo '<div class="wcco-radio-group">';
                foreach ($field['options'] as $o_index => $opt) {
                    $price_lbl = !empty($opt['price']) && $opt['price'] > 0 ? ' (+' . wc_price($opt['price']) . ')' : '';
                    echo '<label class="wcco-radio-label">';
                    echo '<input type="radio" name="wcco_options[' . esc_attr($f_index) . ']" value="' . esc_attr($opt['label']) . '" data-price="' . esc_attr($opt['price'] ?? 0) . '" data-field-title="' . esc_attr($field['title']) . '" ' . $required . '> ';
                    echo esc_html($opt['label']) . wp_strip_all_tags($price_lbl);
                    echo '</label>';
                }
                echo '</div>';
            } elseif ('image_swatch' === $field['type']) {
                echo '<div class="wcco-swatches-group">';
                foreach ($field['options'] as $o_index => $opt) {
                    $price_lbl = !empty($opt['price']) && $opt['price'] > 0 ? ' (+' . wc_price($opt['price']) . ')' : '';
                    echo '<label class="wcco-swatch-label" title="' . esc_attr($opt['label']) . wp_strip_all_tags($price_lbl) . '">';
                    echo '<input type="radio" name="wcco_options[' . esc_attr($f_index) . ']" value="' . esc_attr($opt['label']) . '" data-price="' . esc_attr($opt['price'] ?? 0) . '" data-field-title="' . esc_attr($field['title']) . '" ' . $required . ' class="wcco-swatch-radio">';
                    if (!empty($opt['image'])) {
                        echo '<img src="' . esc_url($opt['image']) . '" alt="' . esc_attr($opt['label']) . '" class="wcco-swatch-image">';
                    } else {
                        echo '<span class="wcco-swatch-text">' . esc_html($opt['label']) . '</span>';
                    }
                    echo '</label>';
                }
                echo '</div>';
                echo '<div class="wcco-swatch-selected-name"></div>';
            }

            echo '</div>';
        }

        echo '<div class="wcco-total-price-wrapper" style="display:none; margin: 15px 0;">';
        echo '<strong>Preço Total: </strong> <span class="wcco-total-price-display"></span>';
        echo '</div>';

        echo '</div>'; // close frontend-options
    }

    public function enqueue_scripts()
    {
        if (is_product()) {
            wp_enqueue_style('wc-cat-options-front', WC_CAT_OPTIONS_URL . 'assets/css/front.css', array(), '1.0.0');
            wp_enqueue_script('wc-cat-options-front', WC_CAT_OPTIONS_URL . 'assets/js/front.js', array('jquery'), '1.0.0', true);

            wp_localize_script('wc-cat-options-front', 'wcco_params', array(
                'currency_symbol' => get_woocommerce_currency_symbol(),
                'thousand_sep' => wc_get_price_thousand_separator(),
                'decimal_sep' => wc_get_price_decimal_separator(),
                'num_decimals' => wc_get_price_decimals(),
                'currency_pos' => get_option('woocommerce_currency_pos')
            ));
        }
    }
}
