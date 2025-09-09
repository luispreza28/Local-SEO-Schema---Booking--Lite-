<?php
/**
 * Bookings management
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Bookings class
 */
class LSB_Bookings {
    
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
        // Constructor placeholder
    }
}
