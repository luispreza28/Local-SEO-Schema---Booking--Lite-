<?php
/**
 * Security functions
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Security class
 */
class LSB_Security {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Rate limiting data
     */
    private static $rate_limits = array();
    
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
        add_action('init', array($this, 'init_security_headers'));
        add_action('wp_login_failed', array($this, 'log_failed_login'));
    }
    
    /**
     * Initialize security headers
     */
    public function init_security_headers() {
        if (!headers_sent()) {
            // Add security headers for admin pages
            if (is_admin()) {
                header('X-Content-Type-Options: nosniff');
                header('X-Frame-Options: SAMEORIGIN');
                header('X-XSS-Protection: 1; mode=block');
                header('Referrer-Policy: strict-origin-when-cross-origin');
            }
        }
    }
    
    /**
     * Enhanced rate limiting check
     */
    public static function check_rate_limit($action = 'booking', $limit = 3, $window = 300) {
        $ip = self::get_client_ip();
        $key = $action . '_' . $ip;
        $current_time = time();
        
        // Get current attempts
        $attempts = get_transient('lsb_rate_limit_' . $key);
        if (!$attempts) {
            $attempts = array();
        }
        
        // Clean old attempts
        $attempts = array_filter($attempts, function($timestamp) use ($current_time, $window) {
            return ($current_time - $timestamp) < $window;
        });
        
        // Check if limit exceeded
        if (count($attempts) >= $limit) {
            // Log the rate limit violation
            self::log_security_event('rate_limit_exceeded', array(
                'ip' => $ip,
                'action' => $action,
                'attempts' => count($attempts)
            ));
            return false;
        }
        
        // Add current attempt
        $attempts[] = $current_time;
        set_transient('lsb_rate_limit_' . $key, $attempts, $window);
        
        return true;
    }
    
    /**
     * Get client IP address
     */
    public static function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Validate honeypot field
     */
    public static function validate_honeypot($honeypot_value) {
        return empty($honeypot_value);
    }
    
    /**
     * Enhanced nonce verification
     */
    public static function verify_nonce($nonce, $action = 'lsb_booking') {
        if (!wp_verify_nonce($nonce, $action)) {
            self::log_security_event('nonce_verification_failed', array(
                'ip' => self::get_client_ip(),
                'action' => $action,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ));
            return false;
        }
        return true;
    }
    
    /**
     * Sanitize and validate input data
     */
    public static function sanitize_input($data, $type = 'text') {
        switch ($type) {
            case 'email':
                return sanitize_email($data);
            case 'phone':
                return preg_replace('/[^0-9+\-\(\)\s]/', '', $data);
            case 'textarea':
                return sanitize_textarea_field($data);
            case 'url':
                return esc_url_raw($data);
            case 'int':
                return absint($data);
            case 'text':
            default:
                return sanitize_text_field($data);
        }
    }
    
    /**
     * Check for suspicious patterns
     */
    public static function detect_suspicious_patterns($data) {
        $suspicious_patterns = array(
            '/<script[^>]*>.*?<\/script>/is',
            '/javascript:/i',
            '/vbscript:/i',
            '/onload=/i',
            '/onerror=/i',
            '/onclick=/i',
            '/eval\(/i',
            '/expression\(/i',
            '/union.*select/i',
            '/drop.*table/i',
            '/delete.*from/i'
        );
        
        foreach ($suspicious_patterns as $pattern) {
            if (preg_match($pattern, $data)) {
                self::log_security_event('suspicious_pattern_detected', array(
                    'ip' => self::get_client_ip(),
                    'pattern' => $pattern,
                    'data_sample' => substr($data, 0, 100)
                ));
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Log security events
     */
    public static function log_security_event($event_type, $data = array()) {
        $log_entry = array(
            'timestamp' => current_time('mysql'),
            'event_type' => $event_type,
            'ip' => self::get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'data' => $data
        );
        
        // Store in WordPress options (rotate logs to prevent bloat)
        $security_log = get_option('lsb_security_log', array());
        $security_log[] = $log_entry;
        
        // Keep only last 100 entries
        if (count($security_log) > 100) {
            $security_log = array_slice($security_log, -100);
        }
        
        update_option('lsb_security_log', $security_log);
        
        // For critical events, also log to WordPress error log
        if (in_array($event_type, array('rate_limit_exceeded', 'suspicious_pattern_detected', 'nonce_verification_failed'))) {
            error_log("LSB Security Event: {$event_type} from IP {$log_entry['ip']}");
        }
    }
    
    /**
     * Log failed login attempts
     */
    public function log_failed_login($username) {
        self::log_security_event('login_failed', array(
            'username' => sanitize_user($username)
        ));
    }
    
    /**
     * Get security log entries
     */
    public static function get_security_log($limit = 50) {
        $security_log = get_option('lsb_security_log', array());
        return array_slice($security_log, -$limit);
    }
    
    /**
     * Clear security log
     */
    public static function clear_security_log() {
        delete_option('lsb_security_log');
    }
    
    /**
     * Generate secure random token
     */
    public static function generate_secure_token($length = 32) {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($length / 2));
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            return bin2hex(openssl_random_pseudo_bytes($length / 2));
        } else {
            // Fallback for older PHP versions
            return substr(str_shuffle(str_repeat('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/62))), 1, $length);
        }
    }
}
