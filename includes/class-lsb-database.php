<?php
/**
 * Database management class
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Database class
 */
class LSB_Database {
    
    /**
     * Current database version
     */
    const DB_VERSION = '1.0.0';
    
    /**
     * Create plugin tables
     */
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Services table
        $services_table = $wpdb->prefix . 'lsb_services';
        $services_sql = "CREATE TABLE $services_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(190) NOT NULL,
            duration_minutes smallint(5) unsigned NOT NULL DEFAULT 30,
            buffer_minutes smallint(5) unsigned NOT NULL DEFAULT 0,
            active tinyint(1) NOT NULL DEFAULT 1,
            sort_order int(11) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY active (active),
            KEY sort_order (sort_order)
        ) $charset_collate;";
        
        // Bookings table
        $bookings_table = $wpdb->prefix . 'lsb_bookings';
        $bookings_sql = "CREATE TABLE $bookings_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            service_id bigint(20) unsigned NOT NULL,
            start_utc datetime NOT NULL,
            end_utc datetime NOT NULL,
            customer_name varchar(190) NOT NULL,
            customer_email varchar(190) NOT NULL,
            customer_phone varchar(60) NULL,
            notes text NULL,
            status enum('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
            booking_hash varchar(32) NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY service_id (service_id),
            KEY start_utc (start_utc),
            KEY end_utc (end_utc),
            KEY status (status),
            KEY booking_hash (booking_hash),
            KEY customer_email (customer_email),
            KEY created_at (created_at),
            KEY service_start (service_id, start_utc),
            KEY status_created (status, created_at),
            KEY date_range (start_utc, end_utc),
            CONSTRAINT fk_lsb_bookings_service FOREIGN KEY (service_id) REFERENCES $services_table (id) ON DELETE CASCADE
        ) $charset_collate;";
        
        // Include WordPress upgrade functions
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Create tables
        dbDelta($services_sql);
        dbDelta($bookings_sql);
        
        // Update database version
        update_option('lsb_db_version', self::DB_VERSION);
        
        // Create default service if none exist
        self::create_default_service();
    }
    
    /**
     * Create default service
     */
    private static function create_default_service() {
        global $wpdb;
        
        $services_table = $wpdb->prefix . 'lsb_services';
        
        // Check if any services exist
        $service_count = $wpdb->get_var("SELECT COUNT(*) FROM $services_table");
        
        if ($service_count == 0) {
            // Insert default service
            $wpdb->insert(
                $services_table,
                array(
                    'name' => __('General Service', LSB_TEXT_DOMAIN),
                    'duration_minutes' => 60,
                    'buffer_minutes' => 15,
                    'active' => 1,
                    'sort_order' => 1
                ),
                array('%s', '%d', '%d', '%d', '%d')
            );
        }
    }
    
    /**
     * Check if database needs upgrade
     */
    public static function maybe_upgrade() {
        $current_version = get_option('lsb_db_version', '0');
        
        if (version_compare($current_version, self::DB_VERSION, '<')) {
            self::create_tables();
        }
    }
    
    /**
     * Get services table name
     */
    public static function get_services_table() {
        global $wpdb;
        return $wpdb->prefix . 'lsb_services';
    }
    
    /**
     * Get bookings table name
     */
    public static function get_bookings_table() {
        global $wpdb;
        return $wpdb->prefix . 'lsb_bookings';
    }
    
    /**
     * Drop plugin tables (for uninstall)
     */
    public static function drop_tables() {
        global $wpdb;
        
        $bookings_table = $wpdb->prefix . 'lsb_bookings';
        $services_table = $wpdb->prefix . 'lsb_services';
        
        // Drop tables in reverse order due to foreign key constraints
        $wpdb->query("DROP TABLE IF EXISTS $bookings_table");
        $wpdb->query("DROP TABLE IF EXISTS $services_table");
        
        // Remove database version option
        delete_option('lsb_db_version');
    }
    
    /**
     * Get table status for debugging
     */
    public static function get_table_status() {
        global $wpdb;
        
        $services_table = $wpdb->prefix . 'lsb_services';
        $bookings_table = $wpdb->prefix . 'lsb_bookings';
        
        $status = array();
        
        // Check if tables exist
        $status['services_table_exists'] = $wpdb->get_var("SHOW TABLES LIKE '$services_table'") === $services_table;
        $status['bookings_table_exists'] = $wpdb->get_var("SHOW TABLES LIKE '$bookings_table'") === $bookings_table;
        
        // Get row counts
        if ($status['services_table_exists']) {
            $status['services_count'] = $wpdb->get_var("SELECT COUNT(*) FROM $services_table");
        }
        
        if ($status['bookings_table_exists']) {
            $status['bookings_count'] = $wpdb->get_var("SELECT COUNT(*) FROM $bookings_table");
        }
        
        $status['db_version'] = get_option('lsb_db_version', 'Not set');
        
        return $status;
    }
    
    /**
     * Sanitize and validate booking data
     */
    public static function sanitize_booking_data($data) {
        $sanitized = array();
        
        // Required fields
        $sanitized['service_id'] = absint($data['service_id'] ?? 0);
        $sanitized['customer_name'] = sanitize_text_field($data['customer_name'] ?? '');
        $sanitized['customer_email'] = sanitize_email($data['customer_email'] ?? '');
        $sanitized['start_utc'] = sanitize_text_field($data['start_utc'] ?? '');
        $sanitized['end_utc'] = sanitize_text_field($data['end_utc'] ?? '');
        
        // Optional fields
        $sanitized['customer_phone'] = !empty($data['customer_phone']) ? sanitize_text_field($data['customer_phone']) : null;
        $sanitized['notes'] = !empty($data['notes']) ? sanitize_textarea_field($data['notes']) : null;
        $sanitized['status'] = in_array($data['status'] ?? 'pending', array('pending', 'confirmed', 'cancelled')) 
            ? $data['status'] 
            : 'pending';
        
        // Generate booking hash
        $sanitized['booking_hash'] = md5($sanitized['customer_email'] . $sanitized['start_utc'] . time());
        
        return $sanitized;
    }
    
    /**
     * Sanitize and validate service data
     */
    public static function sanitize_service_data($data) {
        $sanitized = array();
        
        $sanitized['name'] = sanitize_text_field($data['name'] ?? '');
        $sanitized['duration_minutes'] = max(15, absint($data['duration_minutes'] ?? 30));
        $sanitized['buffer_minutes'] = max(0, absint($data['buffer_minutes'] ?? 0));
        $sanitized['active'] = !empty($data['active']) ? 1 : 0;
        $sanitized['sort_order'] = absint($data['sort_order'] ?? 0);
        
        return $sanitized;
    }
    
    /**
     * Validate booking time format
     */
    public static function validate_datetime($datetime) {
        $d = DateTime::createFromFormat('Y-m-d H:i:s', $datetime);
        return $d && $d->format('Y-m-d H:i:s') === $datetime;
    }
    
    /**
     * Get booking statistics
     */
    public static function get_booking_stats($days = 30) {
        global $wpdb;
        
        $bookings_table = self::get_bookings_table();
        $date_limit = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        $stats = array();
        
        // Total bookings
        $stats['total'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $bookings_table WHERE created_at >= %s",
            $date_limit
        ));
        
        // Bookings by status
        $status_results = $wpdb->get_results($wpdb->prepare(
            "SELECT status, COUNT(*) as count FROM $bookings_table 
             WHERE created_at >= %s 
             GROUP BY status",
            $date_limit
        ));
        
        foreach ($status_results as $row) {
            $stats['by_status'][$row->status] = $row->count;
        }
        
        // Bookings by day
        $daily_results = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date, COUNT(*) as count 
             FROM $bookings_table 
             WHERE created_at >= %s 
             GROUP BY DATE(created_at) 
             ORDER BY date DESC",
            $date_limit
        ));
        
        foreach ($daily_results as $row) {
            $stats['by_day'][$row->date] = $row->count;
        }
        
        return $stats;
    }
}
