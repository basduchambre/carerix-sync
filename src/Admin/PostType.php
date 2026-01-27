<?php

namespace Pluck\CarerixSync\Admin;

class PostType {
    public function __construct() {
        add_action('init', [$this, 'register_post_type']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_vacancy_content']);
        add_filter('use_block_editor_for_post_type', [$this, 'disable_gutenberg'], 10, 2);
    }

    public function register_post_type(): void {
        $labels = [
            'name'                  => _x('Vacancies', 'Post Type General Name', 'carerix-sync'),
            'singular_name'         => _x('Vacancy', 'Post Type Singular Name', 'carerix-sync'),
            'menu_name'             => __('Vacancies', 'carerix-sync'),
            'name_admin_bar'        => __('Vacancy', 'carerix-sync'),
            'archives'              => __('Vacancy Archives', 'carerix-sync'),
            'attributes'            => __('Vacancy Attributes', 'carerix-sync'),
            'parent_item_colon'     => __('Parent Vacancy:', 'carerix-sync'),
            'all_items'             => __('All Vacancies', 'carerix-sync'),
            'add_new_item'          => __('Add New Vacancy', 'carerix-sync'),
            'add_new'               => __('Add New', 'carerix-sync'),
            'new_item'              => __('New Vacancy', 'carerix-sync'),
            'edit_item'             => __('Edit Vacancy', 'carerix-sync'),
            'update_item'           => __('Update Vacancy', 'carerix-sync'),
            'view_item'             => __('View Vacancy', 'carerix-sync'),
            'view_items'            => __('View Vacancies', 'carerix-sync'),
            'search_items'          => __('Search Vacancy', 'carerix-sync'),
            'not_found'             => __('Not found', 'carerix-sync'),
            'not_found_in_trash'    => __('Not found in Trash', 'carerix-sync'),
            'featured_image'        => __('Featured Image', 'carerix-sync'),
            'set_featured_image'    => __('Set featured image', 'carerix-sync'),
            'remove_featured_image' => __('Remove featured image', 'carerix-sync'),
            'use_featured_image'    => __('Use as featured image', 'carerix-sync'),
            'insert_into_item'      => __('Insert into vacancy', 'carerix-sync'),
            'uploaded_to_this_item' => __('Uploaded to this vacancy', 'carerix-sync'),
            'items_list'            => __('Vacancies list', 'carerix-sync'),
            'items_list_navigation' => __('Vacancies list navigation', 'carerix-sync'),
            'filter_items_list'     => __('Filter vacancies list', 'carerix-sync'),
        ];

        $args = [
            'label'                 => __('Vacancy', 'carerix-sync'),
            'description'           => __('Vacancies synced from Carerix', 'carerix-sync'),
            'labels'                => $labels,
            'supports'              => ['title', 'custom-fields'],
            'hierarchical'          => false,
            'public'                => true,
            'show_ui'               => true,
            'show_in_menu'          => false, // We'll add it as a submenu manually
            'menu_position'         => 5,
            'menu_icon'             => 'dashicons-portfolio',
            'show_in_admin_bar'     => true,
            'show_in_nav_menus'     => true,
            'can_export'            => true,
            'has_archive'           => true,
            'exclude_from_search'   => false,
            'publicly_queryable'    => true,
            'capability_type'       => 'post',
            'show_in_rest'          => false, // Disable Gutenberg/block editor
            'rewrite'               => [
                'slug'                  => 'vacature',
                'with_front'            => false,
                'pages'                 => true,
                'feeds'                 => true,
            ],
        ];

        register_post_type('vacancy', $args);
    }

    public function add_meta_boxes(): void {
        add_meta_box(
            'carerix_vacancy_details',
            __('Carerix data', 'carerix-sync'),
            [$this, 'render_vacancy_details_meta_box'],
            'vacancy',
            'normal',
            'high'
        );

        add_meta_box(
            'carerix_publication_details',
            __('Carerix Publication Details', 'carerix-sync'),
            [$this, 'render_publication_details_meta_box'],
            'vacancy',
            'side',
            'default'
        );

        add_meta_box(
            'carerix_contact_details',
            __('Contact Information', 'carerix-sync'),
            [$this, 'render_contact_details_meta_box'],
            'vacancy',
            'side',
            'default'
        );

        add_meta_box(
            'carerix_vacancy_content',
            __('Vacancy Content', 'carerix-sync'),
            [$this, 'render_vacancy_content_meta_box'],
            'vacancy',
            'normal',
            'high'
        );
    }

    public function render_vacancy_details_meta_box($post): void {
        wp_nonce_field('carerix_sync_meta_box', 'carerix_sync_meta_box_nonce');
        
        $fields = [
            '_carerix_vacancy_title' => __('Job Title', 'carerix-sync'),
            '_carerix_hours_per_week' => __('Hours per Week', 'carerix-sync'),
            '_carerix_fte' => __('FTE (Full Time Equivalent)', 'carerix-sync'),
            '_carerix_min_salary' => __('Min Salary', 'carerix-sync'),
            '_carerix_max_salary' => __('Max Salary', 'carerix-sync'),
        ];

        echo '<table class="form-table">';
        foreach ($fields as $meta_key => $label) {
            $value = get_post_meta($post->ID, $meta_key, true);
            echo '<tr>';
            echo '<th><label for="' . esc_attr($meta_key) . '">' . esc_html($label) . '</label></th>';
            echo '<td>';
            echo '<input type="text" id="' . esc_attr($meta_key) . '" name="' . esc_attr($meta_key) . '" value="' . esc_attr($value) . '" class="regular-text" readonly />';
            echo '<p class="description">' . esc_html__('This field is synced from Carerix and is read-only.', 'carerix-sync') . '</p>';
            echo '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }

    public function render_publication_details_meta_box($post): void {
        $fields = [
            '_carerix_publication_id' => __('Publication ID', 'carerix-sync'),
            '_carerix_publication_start' => __('Publication Start', 'carerix-sync'),
            '_carerix_publication_end' => __('Publication End', 'carerix-sync'),
            '_carerix_modification_date' => __('Last Modified', 'carerix-sync'),
            '_carerix_creation_date' => __('Created', 'carerix-sync'),
            '_carerix_company' => __('Company', 'carerix-sync'),
            '_carerix_work_location' => __('Work Location', 'carerix-sync'),
            '_carerix_employment' => __('Employment Type', 'carerix-sync'),
            '_carerix_region' => __('Region', 'carerix-sync'),
        ];

        echo '<table class="form-table">';
        foreach ($fields as $meta_key => $label) {
            $value = get_post_meta($post->ID, $meta_key, true);
            if (!empty($value)) {
                echo '<tr>';
                echo '<th><label>' . esc_html($label) . '</label></th>';
                echo '<td>' . esc_html($value) . '</td>';
                echo '</tr>';
            }
        }
        echo '</table>';
    }

    public function render_contact_details_meta_box($post): void {
        $fields = [
            '_carerix_contact_first_name' => __('First Name', 'carerix-sync'),
            '_carerix_contact_last_name' => __('Last Name', 'carerix-sync'),
            '_carerix_contact_email' => __('Email', 'carerix-sync'),
            '_carerix_contact_phone' => __('Phone', 'carerix-sync'),
        ];

        echo '<table class="form-table">';
        foreach ($fields as $meta_key => $label) {
            $value = get_post_meta($post->ID, $meta_key, true);
            if (!empty($value)) {
                echo '<tr>';
                echo '<th><label>' . esc_html($label) . '</label></th>';
                echo '<td>';
                if ($meta_key === '_carerix_contact_email') {
                    echo '<a href="mailto:' . esc_attr($value) . '">' . esc_html($value) . '</a>';
                } elseif ($meta_key === '_carerix_contact_phone') {
                    echo '<a href="tel:' . esc_attr($value) . '">' . esc_html($value) . '</a>';
                } else {
                    echo esc_html($value);
                }
                echo '</td>';
                echo '</tr>';
            }
        }
        echo '</table>';
    }

    public function render_vacancy_content_meta_box($post): void {
        wp_nonce_field('carerix_sync_vacancy_content', 'carerix_sync_vacancy_content_nonce');
        
        // Get current values
        $requirements = get_post_meta($post->ID, '_carerix_requirements', true);
        $intro_information = get_post_meta($post->ID, '_carerix_intro_information', true);
        $offer_information = get_post_meta($post->ID, '_carerix_offer_information', true);
        $company_information = get_post_meta($post->ID, '_carerix_company_information', true);

        // Settings for wp_editor
        $editor_settings = [
            'textarea_name' => '',
            'textarea_rows' => 10,
            'media_buttons' => true,
            'teeny' => false,
            'tinymce' => true,
            'quicktags' => true,
        ];

        echo '<div class="carerix-vacancy-content-editors">';
        
        // Requirements editor
        echo '<div class="carerix-editor-field" style="margin-bottom: 20px;">';
        echo '<label for="carerix_requirements" style="display: block; font-weight: 600; margin-bottom: 5px;">' . esc_html__('Requirements', 'carerix-sync') . '</label>';
        $editor_settings['textarea_name'] = '_carerix_requirements';
        wp_editor($requirements, 'carerix_requirements', $editor_settings);
        echo '</div>';

        // Intro Information editor
        echo '<div class="carerix-editor-field" style="margin-bottom: 20px;">';
        echo '<label for="carerix_intro_information" style="display: block; font-weight: 600; margin-bottom: 5px;">' . esc_html__('Intro Information', 'carerix-sync') . '</label>';
        $editor_settings['textarea_name'] = '_carerix_intro_information';
        wp_editor($intro_information, 'carerix_intro_information', $editor_settings);
        echo '</div>';

        // Offer Information editor
        echo '<div class="carerix-editor-field" style="margin-bottom: 20px;">';
        echo '<label for="carerix_offer_information" style="display: block; font-weight: 600; margin-bottom: 5px;">' . esc_html__('Offer Information', 'carerix-sync') . '</label>';
        $editor_settings['textarea_name'] = '_carerix_offer_information';
        wp_editor($offer_information, 'carerix_offer_information', $editor_settings);
        echo '</div>';

        // Company Information editor
        echo '<div class="carerix-editor-field" style="margin-bottom: 20px;">';
        echo '<label for="carerix_company_information" style="display: block; font-weight: 600; margin-bottom: 5px;">' . esc_html__('Company Information', 'carerix-sync') . '</label>';
        $editor_settings['textarea_name'] = '_carerix_company_information';
        wp_editor($company_information, 'carerix_company_information', $editor_settings);
        echo '</div>';

        echo '</div>';
    }

    public function save_vacancy_content(int $post_id): void {
        // Check if this is an autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check post type
        if (get_post_type($post_id) !== 'vacancy') {
            return;
        }

        // Check nonce
        if (!isset($_POST['carerix_sync_vacancy_content_nonce']) || 
            !wp_verify_nonce($_POST['carerix_sync_vacancy_content_nonce'], 'carerix_sync_vacancy_content')) {
            return;
        }

        // Check user permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Save the editor fields
        $fields = [
            '_carerix_requirements',
            '_carerix_intro_information',
            '_carerix_offer_information',
            '_carerix_company_information',
        ];

        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                // Sanitize the content (wp_kses_post allows safe HTML)
                $content = wp_kses_post($_POST[$field]);
                update_post_meta($post_id, $field, $content);
            } else {
                // If field is not set, clear it
                delete_post_meta($post_id, $field);
            }
        }
    }

    public function disable_gutenberg(bool $use_block_editor, string $post_type): bool {
        if ($post_type === 'vacancy') {
            return false;
        }
        return $use_block_editor;
    }
}

