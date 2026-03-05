<?php
if (!defined('ABSPATH')) {
    exit;
}

class WC_Cat_Options_Admin
{
    public function __construct()
    {
        add_action('init', array($this, 'register_post_type'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'), 10, 2);
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    public function register_post_type()
    {
        $labels = array(
            'name' => 'Opções Produto',
            'singular_name' => 'Opção Produto',
            'menu_name' => 'Opções Produto',
            'name_admin_bar' => 'Opção Produto',
            'add_new' => 'Adicionar Novo',
            'add_new_item' => 'Adicionar Novo Grupo de Opções',
            'new_item' => 'Novo Grupo de Opções',
            'edit_item' => 'Editar Grupo de Opções',
            'view_item' => 'Ver Grupo de Opções',
            'all_items' => 'Todos os Grupos',
            'search_items' => 'Pesquisar Grupos',
            'not_found' => 'Nenhum grupo encontrado.',
            'not_found_in_trash' => 'Nenhum grupo encontrado na lixeira.',
        );

        $args = array(
            'labels' => $labels,
            'public' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'show_in_menu' => 'edit.php?post_type=product', // Adds it under WooCommerce Products menu
            'query_var' => false,
            'rewrite' => false,
            'capability_type' => 'post',
            'has_archive' => false,
            'hierarchical' => false,
            'menu_position' => null,
            'supports' => array('title'),
        );

        register_post_type('wc_cat_options', $args);
    }

    public function add_meta_boxes()
    {
        add_meta_box(
            'wc_cat_options_categories',
            'Categorias Associadas',
            array($this, 'render_categories_meta_box'),
            'wc_cat_options',
            'side',
            'default'
        );

        add_meta_box(
            'wc_cat_options_fields',
            'Configuração de Campos',
            array($this, 'render_fields_meta_box'),
            'wc_cat_options',
            'normal',
            'high'
        );
    }

    public function render_categories_meta_box($post)
    {
        wp_nonce_field('wc_cat_options_save_data', 'wc_cat_options_meta_nonce');

        $selected_cats = get_post_meta($post->ID, '_wc_cat_options_categories', true);
        if (!is_array($selected_cats)) {
            $selected_cats = array();
        }

        $all_categories = get_terms(array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
        ));

        if (!empty($all_categories) && !is_wp_error($all_categories)) {
            echo '<div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: #fff;">';
            foreach ($all_categories as $category) {
                $checked = in_array($category->term_id, $selected_cats) ? 'checked="checked"' : '';
                echo '<label style="display: block; margin-bottom: 5px;">';
                echo '<input type="checkbox" name="wc_cat_options_cats[]" value="' . esc_attr($category->term_id) . '" ' . $checked . '> ';
                echo esc_html($category->name);
                echo '</label>';
            }
            echo '</div>';
            echo '<p class="description">Selecione as categorias de produtos que terão estas opções.</p>';
        } else {
            echo '<p>Nenhuma categoria de produto encontrada.</p>';
        }
    }

    public function render_fields_meta_box($post)
    {
        $fields_data = get_post_meta($post->ID, '_wc_cat_options_fields', true);
        ?>
        <div id="wc-cat-options-builder">
            <textarea name="wc_cat_options_fields_json" id="wc_cat_options_fields_json"
                style="display:none;"><?php echo esc_textarea($fields_data ? wp_unslash($fields_data) : '[]'); ?></textarea>

            <div id="wcco-fields-container"></div>

            <button type="button" class="button button-primary" id="wcco-add-field" style="margin-top: 15px;">+ Adicionar
                Campo</button>
        </div>
        <?php
    }

    public function save_meta_boxes($post_id, $post)
    {
        if (!isset($_POST['wc_cat_options_meta_nonce']) || !wp_verify_nonce($_POST['wc_cat_options_meta_nonce'], 'wc_cat_options_save_data')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if ('wc_cat_options' !== $post->post_type) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Save categories
        if (isset($_POST['wc_cat_options_cats'])) {
            $cats = array_map('intval', $_POST['wc_cat_options_cats']);
            update_post_meta($post_id, '_wc_cat_options_categories', $cats);
        } else {
            delete_post_meta($post_id, '_wc_cat_options_categories');
        }

        // Save fields JSON
        if (isset($_POST['wc_cat_options_fields_json'])) {
            $json_string = stripslashes($_POST['wc_cat_options_fields_json']);
            $decoded = json_decode($json_string, true);

            // Validate basic structure
            if (is_array($decoded)) {
                update_post_meta($post_id, '_wc_cat_options_fields', wp_json_encode($decoded, JSON_UNESCAPED_UNICODE));
            }
        }
    }

    public function enqueue_scripts($hook)
    {
        if ('post.php' !== $hook && 'post-new.php' !== $hook) {
            return;
        }

        global $post;
        if ('wc_cat_options' !== $post->post_type) {
            return;
        }

        wp_enqueue_script('wc-cat-options-admin', WC_CAT_OPTIONS_URL . 'assets/js/admin.js', array('jquery'), '1.0.0', true);
        wp_enqueue_style('wc-cat-options-admin', WC_CAT_OPTIONS_URL . 'assets/css/admin.css', array(), '1.0.0');

        // Enqueue media uploader
        wp_enqueue_media();
    }
}
