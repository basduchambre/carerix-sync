<?php

namespace Pluck\CarerixSync\Admin;

class PostType {
    public function __construct() {
        add_action('init', [$this, 'register_post_type']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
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
            'supports'              => ['title', 'editor', 'custom-fields'],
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

    public function disable_gutenberg(bool $use_block_editor, string $post_type): bool {
        if ($post_type === 'vacancy') {
            return false;
        }
        return $use_block_editor;
    }
}

