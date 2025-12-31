<?php

namespace Pluck\CarerixSync\Admin;

use Pluck\CarerixSync\Api\Client;
use Pluck\CarerixSync\Sync\SyncService;

class Admin {
    private Settings $settings;
    private PostType $post_type;

    public function __construct() {
        $this->settings = new Settings();
        $this->post_type = new PostType();
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('admin_head', [$this, 'add_menu_icon_styles']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }

    public function add_admin_menu(): void {
        $plugin_url = plugin_dir_url(dirname(__DIR__, 2) . '/carerix-sync.php');
        $icon_url = $plugin_url . 'assets/img/carerix.svg';
        
        add_menu_page(
            __('Carerix', 'carerix-sync'),
            __('Carerix', 'carerix-sync'),
            'manage_options',
            'carerix-sync',
            [$this, 'render_admin_page'],
            $icon_url,
            30
        );

        add_submenu_page(
            'carerix-sync',
            __('Vacancies', 'carerix-sync'),
            __('Vacancies', 'carerix-sync'),
            'edit_posts',
            'edit.php?post_type=vacancy'
        );

        add_submenu_page(
            'carerix-sync',
            __('Settings', 'carerix-sync'),
            __('Settings', 'carerix-sync'),
            'manage_options',
            'carerix-sync-settings',
            [$this, 'render_settings_page']
        );
    }

    public function render_admin_page(): void {
        $template_path = __DIR__ . '/../../templates/admin-page.php';
        if (file_exists($template_path)) {
            include $template_path;
        }
    }

    public function render_settings_page(): void {
        $this->settings->render_page();
    }

    public function add_menu_icon_styles(): void {
        ?>
        <style>
            #toplevel_page_carerix-sync .wp-menu-image {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            #toplevel_page_carerix-sync .wp-menu-image img {
                width: 20px;
                height: 20px;
                padding: 0;
                display: block;
            }
        </style>
        <?php
    }

    public function enqueue_scripts(string $hook): void {
        // Only load scripts in admin context
        if (!is_admin()) {
            return;
        }
        
        // Load on our admin pages
        if ($hook !== 'carerix-sync_page_carerix-sync-settings' && $hook !== 'toplevel_page_carerix-sync') {
            return;
        }

        $plugin_url = plugin_dir_url(dirname(__DIR__, 2) . '/carerix-sync.php');
        wp_enqueue_script(
            'carerix-sync-admin',
            $plugin_url . 'assets/js/admin.js',
            ['jquery'],
            '1.0.0',
            true
        );

        wp_localize_script(
            'carerix-sync-admin',
            'carerixSync',
            [
                'restUrl' => rest_url('carerix-sync/v1/'),
                'nonce' => wp_create_nonce('wp_rest'),
                'strings' => [
                    'testing' => __('Testing connection...', 'carerix-sync'),
                    'success' => __('Connection successful!', 'carerix-sync'),
                    'error' => __('Connection failed.', 'carerix-sync'),
                    'syncing' => __('Syncing vacancies...', 'carerix-sync'),
                    'fetching' => __('Fetching vacancies from Carerix...', 'carerix-sync'),
                    'creating' => __('Creating posts...', 'carerix-sync'),
                    'confirmCreate' => __('Confirm & Create Posts', 'carerix-sync'),
                    'postsCreated' => __('Posts created successfully!', 'carerix-sync'),
                ],
            ]
        );
    }

    public function register_rest_routes(): void {
        register_rest_route('carerix-sync/v1', '/test-connection', [
            'methods' => 'POST',
            'callback' => [$this, 'rest_test_connection'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        register_rest_route('carerix-sync/v1', '/fetch-vacancies', [
            'methods' => 'POST',
            'callback' => [$this, 'rest_fetch_vacancies'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);

        register_rest_route('carerix-sync/v1', '/create-posts', [
            'methods' => 'POST',
            'callback' => [$this, 'rest_create_posts'],
            'permission_callback' => [$this, 'check_permissions'],
        ]);
    }

    public function check_permissions(): bool {
        return current_user_can('manage_options');
    }

    public function rest_test_connection(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $client = new Client($this->settings);
            $result = $client->testConnection();

            if ($result['success']) {
                return new \WP_REST_Response($result, 200);
            } else {
                return new \WP_REST_Response($result, 400);
            }
        } catch (\Exception $e) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function rest_fetch_vacancies(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $syncService = new SyncService($this->settings);
            
            // Fetch active vacancies only (publicationEnd in the future)
            $result = $syncService->fetchActiveVacancies(100);

            if ($result['success']) {
                return new \WP_REST_Response($result, 200);
            } else {
                return new \WP_REST_Response($result, 400);
            }
        } catch (\Exception $e) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function rest_create_posts(\WP_REST_Request $request): \WP_REST_Response {
        try {
            $params = $request->get_json_params();
            
            if (!isset($params['vacancies']) || !is_array($params['vacancies'])) {
                return new \WP_REST_Response([
                    'success' => false,
                    'message' => __('No vacancies data provided.', 'carerix-sync'),
                ], 400);
            }

            $syncService = new SyncService($this->settings);
            $result = $syncService->createPosts($params['vacancies']);

            return new \WP_REST_Response($result, 200);
        } catch (\Exception $e) {
            return new \WP_REST_Response([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

}

