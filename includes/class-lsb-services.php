<?php
/**
 * Services management
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Services class
 */
class LSB_Services {
    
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
        // Constructor intentionally left minimal for now
    }
    
    /**
     * Get all active services
     */
    public function get_active_services() {
        global $wpdb;
        
        $table = LSB_Database::get_services_table();
        
        return $wpdb->get_results(
            "SELECT * FROM {$table} WHERE active = 1 ORDER BY sort_order ASC, name ASC"
        );
    }
    
    /**
     * Get service by ID
     */
    public function get_service($id) {
        global $wpdb;
        
        $table = LSB_Database::get_services_table();
        
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id)
        );
    }
}
