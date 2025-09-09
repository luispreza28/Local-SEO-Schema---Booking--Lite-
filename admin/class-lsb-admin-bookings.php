<?php
/**
 * Admin bookings page
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Admin_Bookings class
 */
class LSB_Admin_Bookings {
    
    /**
     * Render bookings page
     */
    public static function render_page() {
        echo '<div class="wrap">';
        echo '<h1>' . __('Bookings', LSB_TEXT_DOMAIN) . '</h1>';
        echo '<p>' . __('Bookings management will be implemented in Stage 2.', LSB_TEXT_DOMAIN) . '</p>';
        echo '</div>';
    }
}
