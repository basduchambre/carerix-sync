<?php
/**
 * Template for the main Carerix Sync admin page
 *
 * @package CarerixSync
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <p><?php esc_html_e('Welcome to Carerix Sync, a custom and lightweight plugin to sync data from Carerix to WordPress. Use the Settings page to configure your API credentials.', 'carerix-sync'); ?></p>
    
    <hr>

    <h2><?php esc_html_e('Sync Vacancies', 'carerix-sync'); ?></h2>
    <p><?php esc_html_e('Click the button below to fetch open vacancies from Carerix. You will be able to preview the data before creating WordPress posts.', 'carerix-sync'); ?></p>
    
    <p>
        <button type="button" id="carerix-sync-vacancies" class="button button-primary button-large">
            <?php esc_html_e('Sync Vacancies', 'carerix-sync'); ?>
        </button>
        <span id="carerix-sync-status" style="margin-left: 10px;"></span>
    </p>

    <div id="carerix-sync-result" style="margin-top: 20px;"></div>

    <div id="carerix-sync-preview" style="margin-top: 20px; display: none;">
        <h3><?php esc_html_e('Preview Vacancies', 'carerix-sync'); ?></h3>
        <div id="carerix-sync-preview-content"></div>
        <p>
            <button type="button" id="carerix-sync-confirm-create" class="button button-primary">
                <?php esc_html_e('Confirm & Create Posts', 'carerix-sync'); ?>
            </button>
            <button type="button" id="carerix-sync-cancel" class="button">
                <?php esc_html_e('Cancel', 'carerix-sync'); ?>
            </button>
        </p>
    </div>

    <div id="carerix-sync-debug" style="margin-top: 30px; display: none;">
        <h3><?php esc_html_e('Debug: Raw API Response', 'carerix-sync'); ?></h3>
        <details>
            <summary style="cursor: pointer; color: #0073aa;"><?php esc_html_e('Click to view raw response', 'carerix-sync'); ?></summary>
            <pre id="carerix-sync-debug-content" style="background: #f5f5f5; padding: 15px; border: 1px solid #ddd; overflow-x: auto; max-height: 500px; overflow-y: auto; margin-top: 10px;"></pre>
        </details>
    </div>

    <hr>

    <p><?php esc_html_e('This plugin is free and open source, and is developed by Bas van de Kamer. You can find the source code on GitHub: https://github.com/basduchambre/carerix-sync', 'carerix-sync'); ?></p>
    <p><?php esc_html_e('If you have any questions or feedback, please contact us at bas@alterio.nl.', 'carerix-sync'); ?></p>
    <p><?php esc_html_e('Thank you for using Carerix Sync!', 'carerix-sync'); ?></p>
</div>

