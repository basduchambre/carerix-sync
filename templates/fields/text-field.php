<?php
/**
 * Template for text input fields
 *
 * @package CarerixSync
 * @var string $field_name The name attribute for the field
 * @var string $value The current value
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!isset($field_name) || !isset($value)) {
    return;
}
?>

<input type="text" name="<?php echo esc_attr($field_name); ?>" id="<?php echo esc_attr($field_name); ?>" value="<?php echo esc_attr($value); ?>" class="regular-text" />

