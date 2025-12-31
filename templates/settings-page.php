<?php
/**
 * Template for the Carerix Sync settings page
 *
 * @package CarerixSync
 * @var Pluck\CarerixSync\Admin\Settings $settings
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <form method="post" action="options.php">
        <?php
        settings_fields($settings->get_option_group());
        do_settings_sections($settings->get_page_slug());
        ?>
        
        <?php submit_button(); ?>
    </form>

    <hr>

    <h2><?php esc_html_e('Test Connection', 'carerix-sync'); ?></h2>
    <p><?php esc_html_e('Test your API credentials by clicking the button below.', 'carerix-sync'); ?></p>
    
    <p>
        <button type="button" id="carerix-sync-test-connection" class="button button-secondary">
            <?php esc_html_e('Test Connection', 'carerix-sync'); ?>
        </button>
        <span id="carerix-sync-test-status" style="margin-left: 10px;"></span>
    </p>

    <div id="carerix-sync-test-result" style="margin-top: 15px;"></div>
</div>

