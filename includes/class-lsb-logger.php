<?php
/**
 * Logging and error handling class
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Logger class
 */
class LSB_Logger {
    
    /**
     * Log levels
     */
    const EMERGENCY = 'emergency';
    const ALERT = 'alert';
    const CRITICAL = 'critical';
    const ERROR = 'error';
    const WARNING = 'warning';
    const NOTICE = 'notice';
    const INFO = 'info';
    const DEBUG = 'debug';
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Log file path
     */
    private $log_file;
    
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
        $upload_dir = wp_upload_dir();
        $log_dir = $upload_dir['basedir'] . '/lsb-logs';
        
        // Create log directory if it doesn't exist
        if (!file_exists($log_dir)) {
            wp_mkdir_p($log_dir);
            
            // Add .htaccess to protect log files
            $htaccess_content = "Order deny,allow\nDeny from all\n";
            file_put_contents($log_dir . '/.htaccess', $htaccess_content);
        }
        
        $this->log_file = $log_dir . '/lsb-' . date('Y-m-d') . '.log';
        
        // Set up error handlers
        add_action('wp_ajax_lsb_clear_logs', array($this, 'clear_logs'));
        add_action('wp_ajax_lsb_download_logs', array($this, 'download_logs'));
    }
    
    /**
     * Log a message
     */
    public static function log($level, $message, $context = array()) {
        $instance = self::get_instance();
        
        // Don't log debug messages in production unless explicitly enabled
        if ($level === self::DEBUG && !defined('WP_DEBUG') || !WP_DEBUG) {
            return;
        }
        
        $timestamp = current_time('Y-m-d H:i:s');
        $ip = LSB_Security::get_client_ip();
        $user_id = get_current_user_id();
        
        $log_entry = array(
            'timestamp' => $timestamp,
            'level' => strtoupper($level),
            'message' => $message,
            'ip' => $ip,
            'user_id' => $user_id,
            'context' => $context
        );
        
        // Format log entry
        $formatted_entry = sprintf(
            "[%s] %s: %s (IP: %s, User: %d) %s\n",
            $log_entry['timestamp'],
            $log_entry['level'],
            $log_entry['message'],
            $log_entry['ip'],
            $log_entry['user_id'],
            !empty($context) ? json_encode($context) : ''
        );
        
        // Write to file
        $instance->write_to_file($formatted_entry);
        
        // Store critical errors in database for quick access
        if (in_array($level, array(self::EMERGENCY, self::ALERT, self::CRITICAL, self::ERROR))) {
            $instance->store_critical_error($log_entry);
        }
        
        // Send email for critical errors
        if (in_array($level, array(self::EMERGENCY, self::ALERT, self::CRITICAL))) {
            $instance->notify_admin($log_entry);
        }
    }
    
    /**
     * Write log entry to file
     */
    private function write_to_file($entry) {
        if (!is_writable(dirname($this->log_file))) {
            return false;
        }
        
        return file_put_contents($this->log_file, $entry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Store critical errors in database
     */
    private function store_critical_error($log_entry) {
        $critical_errors = get_option('lsb_critical_errors', array());
        
        // Add new error
        $critical_errors[] = $log_entry;
        
        // Keep only last 50 critical errors
        if (count($critical_errors) > 50) {
            $critical_errors = array_slice($critical_errors, -50);
        }
        
        update_option('lsb_critical_errors', $critical_errors);
    }
    
    /**
     * Notify admin of critical errors
     */
    private function notify_admin($log_entry) {
        // Rate limit notifications (max 1 per hour)
        $last_notification = get_transient('lsb_last_error_notification');
        if ($last_notification) {
            return;
        }
        
        $business_settings = get_option('lsb_business', array());
        $admin_email = $business_settings['email'] ?? get_option('admin_email');
        
        if (!$admin_email) {
            return;
        }
        
        $subject = sprintf(__('[%s] Critical Error Alert', LSB_TEXT_DOMAIN), get_bloginfo('name'));
        
        $message = sprintf(
            __("A critical error occurred on your website:\n\nTime: %s\nLevel: %s\nMessage: %s\nIP: %s\n\nPlease check your plugin logs for more details.", LSB_TEXT_DOMAIN),
            $log_entry['timestamp'],
            $log_entry['level'],
            $log_entry['message'],
            $log_entry['ip']
        );
        
        wp_mail($admin_email, $subject, $message);
        
        // Set rate limit
        set_transient('lsb_last_error_notification', time(), HOUR_IN_SECONDS);
    }
    
    /**
     * Get recent log entries
     */
    public static function get_recent_logs($lines = 100) {
        $instance = self::get_instance();
        
        if (!file_exists($instance->log_file)) {
            return array();
        }
        
        $content = file_get_contents($instance->log_file);
        $log_lines = explode("\n", $content);
        $log_lines = array_filter($log_lines); // Remove empty lines
        
        return array_slice($log_lines, -$lines);
    }
    
    /**
     * Get critical errors from database
     */
    public static function get_critical_errors($limit = 20) {
        $critical_errors = get_option('lsb_critical_errors', array());
        return array_slice($critical_errors, -$limit);
    }
    
    /**
     * Clear logs
     */
    public function clear_logs() {
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', LSB_TEXT_DOMAIN));
        }
        
        // Clear log file
        if (file_exists($this->log_file)) {
            unlink($this->log_file);
        }
        
        // Clear critical errors
        delete_option('lsb_critical_errors');
        
        wp_redirect(admin_url('admin.php?page=local-schema-booking&tab=logs&cleared=1'));
        exit;
    }
    
    /**
     * Download logs
     */
    public function download_logs() {
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', LSB_TEXT_DOMAIN));
        }
        
        if (!file_exists($this->log_file)) {
            wp_die(__('No log file found', LSB_TEXT_DOMAIN));
        }
        
        $filename = 'lsb-logs-' . date('Y-m-d') . '.log';
        
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($this->log_file));
        
        readfile($this->log_file);
        exit;
    }
    
    /**
     * Convenience methods for different log levels
     */
    public static function emergency($message, $context = array()) {
        self::log(self::EMERGENCY, $message, $context);
    }
    
    public static function alert($message, $context = array()) {
        self::log(self::ALERT, $message, $context);
    }
    
    public static function critical($message, $context = array()) {
        self::log(self::CRITICAL, $message, $context);
    }
    
    public static function error($message, $context = array()) {
        self::log(self::ERROR, $message, $context);
    }
    
    public static function warning($message, $context = array()) {
        self::log(self::WARNING, $message, $context);
    }
    
    public static function notice($message, $context = array()) {
        self::log(self::NOTICE, $message, $context);
    }
    
    public static function info($message, $context = array()) {
        self::log(self::INFO, $message, $context);
    }
    
    public static function debug($message, $context = array()) {
        self::log(self::DEBUG, $message, $context);
    }
    
    /**
     * Clean up old log files
     */
    public static function cleanup_old_logs($days = 30) {
        $upload_dir = wp_upload_dir();
        $log_dir = $upload_dir['basedir'] . '/lsb-logs';
        
        if (!is_dir($log_dir)) {
            return;
        }
        
        $files = glob($log_dir . '/lsb-*.log');
        $cutoff_time = time() - ($days * DAY_IN_SECONDS);
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoff_time) {
                unlink($file);
            }
        }
    }
    
    /**
     * Get log statistics
     */
    public static function get_log_stats() {
        $instance = self::get_instance();
        
        $stats = array(
            'file_exists' => file_exists($instance->log_file),
            'file_size' => file_exists($instance->log_file) ? filesize($instance->log_file) : 0,
            'critical_errors_count' => count(get_option('lsb_critical_errors', array())),
            'last_modified' => file_exists($instance->log_file) ? filemtime($instance->log_file) : 0
        );
        
        return $stats;
    }
}
