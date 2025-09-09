<?php
/**
 * Shortcode functionality
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Shortcodes class
 */
class LSB_Shortcodes {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        add_shortcode('lsb_booking', array($this, 'booking_shortcode'));
    }
    
    /**
     * Booking shortcode
     */
    public function booking_shortcode($atts) {
        $widget = LSB_Booking_Widget::get_instance();
        return $widget->render_widget($atts);
    }
}
