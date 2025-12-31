<?php

namespace Pluck\CarerixSync\Admin;

class Settings {
    private string $option_group = 'carerix_sync_settings';
    private string $option_name = 'carerix_sync_settings';
    private string $page_slug = 'carerix-sync-settings';

    public function __construct() {
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_notices', [$this, 'display_admin_notices']);
    }

    public function register_settings(): void {
        register_setting(
            $this->option_group,
            $this->option_name,
            [
                'type' => 'array',
                'sanitize_callback' => [$this, 'sanitize_settings'],
                'default' => []
            ]
        );

        add_settings_section(
            'carerix_sync_api_section',
            __('API Configuration', 'carerix-sync'),
            [$this, 'render_section_callback'],
            $this->page_slug
        );

        add_settings_field(
            'token_url',
            __('Token URL', 'carerix-sync'),
            [$this, 'render_token_url_field'],
            $this->page_slug,
            'carerix_sync_api_section'
        );

        add_settings_field(
            'client_id',
            __('Client ID', 'carerix-sync'),
            [$this, 'render_client_id_field'],
            $this->page_slug,
            'carerix_sync_api_section'
        );

        add_settings_field(
            'client_secret',
            __('Client Secret', 'carerix-sync'),
            [$this, 'render_client_secret_field'],
            $this->page_slug,
            'carerix_sync_api_section'
        );

        add_settings_field(
            'scope',
            __('Scope', 'carerix-sync'),
            [$this, 'render_scope_field'],
            $this->page_slug,
            'carerix_sync_api_section'
        );
    }

    public function sanitize_settings(array $input): array {
        $sanitized = [];
        
        if (isset($input['token_url'])) {
            $sanitized['token_url'] = esc_url_raw($input['token_url']);
        }
        
        if (isset($input['client_id'])) {
            $sanitized['client_id'] = sanitize_text_field($input['client_id']);
        }
        
        if (isset($input['client_secret'])) {
            $sanitized['client_secret'] = sanitize_text_field($input['client_secret']);
        }
        
        if (isset($input['scope'])) {
            $sanitized['scope'] = sanitize_text_field($input['scope']);
        }
        
        return $sanitized;
    }

    public function render_section_callback(): void {
        echo '<p>' . esc_html__('Configure your Carerix API credentials.', 'carerix-sync') . '</p>';
    }

    public function render_token_url_field(): void {
        $settings = $this->get_settings();
        $value = $settings['token_url'] ?? '';
        $field_name = $this->option_name . '[token_url]';
        $this->render_text_field($field_name, $value);
    }

    public function render_client_id_field(): void {
        $settings = $this->get_settings();
        $value = $settings['client_id'] ?? '';
        $field_name = $this->option_name . '[client_id]';
        $this->render_text_field($field_name, $value);
    }

    public function render_client_secret_field(): void {
        $settings = $this->get_settings();
        $value = $settings['client_secret'] ?? '';
        $field_name = $this->option_name . '[client_secret]';
        $this->render_password_field($field_name, $value);
    }

    public function render_scope_field(): void {
        $settings = $this->get_settings();
        $value = $settings['scope'] ?? 'urn:cx/cx5Wrapper:data:manage';
        $field_name = $this->option_name . '[scope]';
        $this->render_text_field($field_name, $value);
        echo '<p class="description">' . esc_html__('Default scope for Carerix GraphQL API access.', 'carerix-sync') . '</p>';
    }

    private function render_text_field(string $field_name, string $value): void {
        $template_path = __DIR__ . '/../../templates/fields/text-field.php';
        
        if (file_exists($template_path)) {
            include $template_path;
        } else {
            printf(
                '<input type="text" name="%s" id="%s" value="%s" class="regular-text" />',
                esc_attr($field_name),
                esc_attr($field_name),
                esc_attr($value)
            );
        }
    }

    private function render_password_field(string $field_name, string $value): void {
        printf(
            '<input type="password" name="%s" id="%s" value="%s" class="regular-text" />',
            esc_attr($field_name),
            esc_attr($field_name),
            esc_attr($value)
        );
    }

    public function render_page(): void {
        $template_path = __DIR__ . '/../../templates/settings-page.php';
        if (file_exists($template_path)) {
            $settings = $this;
            include $template_path;
        }
    }

    public function get_settings(): array {
        return get_option($this->option_name, []);
    }

    public function get_option_name(): string {
        return $this->option_name;
    }

    public function get_option_group(): string {
        return $this->option_group;
    }

    public function get_page_slug(): string {
        return $this->page_slug;
    }

    public function display_admin_notices(): void {
        // Only show on our settings page
        if (!isset($_GET['page']) || $_GET['page'] !== $this->page_slug) {
            return;
        }

        // Check if settings were just updated
        if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
            $template_path = __DIR__ . '/../../templates/notices/settings-saved.php';
            if (file_exists($template_path)) {
                include $template_path;
            } else {
                printf(
                    '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                    esc_html__('Settings saved successfully.', 'carerix-sync')
                );
            }
        }
    }
}

