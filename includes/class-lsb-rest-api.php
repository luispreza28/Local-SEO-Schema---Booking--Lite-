<?php
/**
 * REST API endpoints
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_REST_API class
 */
class LSB_REST_API {
    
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
        add_action('rest_api_init', array($this, 'register_routes'));
    }
    
    /**
     * Register REST API routes
     */
    public function register_routes() {
        // Availability endpoint
        register_rest_route('lsb/v1', '/availability', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_availability'),
            'permission_callback' => '__return_true',
            'args' => array(
                'service' => array(
                    'required' => true,
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param > 0;
                    },
                    'sanitize_callback' => 'absint'
                ),
                'date' => array(
                    'required' => true,
                    'validate_callback' => function($param) {
                        return (bool) strtotime($param) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $param);
                    },
                    'sanitize_callback' => 'sanitize_text_field'
                )
            )
        ));
        
        // Create booking endpoint
        register_rest_route('lsb/v1', '/bookings', array(
            'methods' => 'POST',
            'callback' => array($this, 'create_booking'),
            'permission_callback' => '__return_true',
            'args' => array(
                'service_id' => array(
                    'required' => true,
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param > 0;
                    },
                    'sanitize_callback' => 'absint'
                ),
                'customer_name' => array(
                    'required' => true,
                    'validate_callback' => function($param) {
                        return !empty(trim($param));
                    },
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'customer_email' => array(
                    'required' => true,
                    'validate_callback' => function($param) {
                        return is_email($param);
                    },
                    'sanitize_callback' => 'sanitize_email'
                ),
                'customer_phone' => array(
                    'required' => false,
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'start' => array(
                    'required' => true,
                    'validate_callback' => function($param) {
                        return (bool) strtotime($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'notes' => array(
                    'required' => false,
                    'sanitize_callback' => 'sanitize_textarea_field'
                )
            )
        ));
        
        // Get services endpoint
        register_rest_route('lsb/v1', '/services', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_services'),
            'permission_callback' => '__return_true'
        ));
        
        // Get bookings endpoint (admin only)
        register_rest_route('lsb/v1', '/bookings', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_bookings'),
            'permission_callback' => function() {
                return current_user_can('manage_lsb_bookings');
            },
            'args' => array(
                'status' => array(
                    'required' => false,
                    'validate_callback' => function($param) {
                        return in_array($param, array('pending', 'confirmed', 'cancelled'));
                    },
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'date_from' => array(
                    'required' => false,
                    'validate_callback' => function($param) {
                        return (bool) strtotime($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'date_to' => array(
                    'required' => false,
                    'validate_callback' => function($param) {
                        return (bool) strtotime($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field'
                )
            )
        ));
    }
    
    /**
     * Get availability for a service on a specific date
     */
    public function get_availability($request) {
        try {
            $service_id = $request->get_param('service');
            $date = $request->get_param('date');
            
            // Validate service exists and is active
            $service = LSB_Services::get_instance()->get_service($service_id);
            if (!$service || !$service->active) {
                return new WP_REST_Response(array(
                    'error' => __('Service not found or inactive', LSB_TEXT_DOMAIN),
                    'times' => array()
                ), 404);
            }
            
            // Get available slots
            $availability = LSB_Availability::get_instance();
            $slots = $availability->get_available_slots($service_id, $date);
            
            // Format response
            $formatted_slots = array();
            foreach ($slots as $slot) {
                $formatted_slots[] = array(
                    'time' => $slot,
                    'display' => lsb_format_time($slot)
                );
            }
            
            return new WP_REST_Response(array(
                'success' => true,
                'date' => $date,
                'service_id' => $service_id,
                'service_name' => $service->name,
                'times' => $slots,
                'formatted_times' => $formatted_slots,
                'count' => count($slots)
            ), 200);
            
        } catch (Exception $e) {
            return new WP_REST_Response(array(
                'error' => __('Error retrieving availability', LSB_TEXT_DOMAIN),
                'times' => array()
            ), 500);
        }
    }
    
    /**
     * Create a new booking
     */
    public function create_booking($request) {
        try {
            // Enhanced nonce verification
            if (!LSB_Security::verify_nonce($request->get_header('X-WP-Nonce'), 'wp_rest')) {
                return new WP_REST_Response(array(
                    'success' => false,
                    'error' => __('Security check failed', LSB_TEXT_DOMAIN)
                ), 403);
            }
            
            // Check for suspicious patterns in request data
            $request_data = $request->get_json_params();
            if ($request_data) {
                foreach ($request_data as $key => $value) {
                    if (is_string($value) && LSB_Security::detect_suspicious_patterns($value)) {
                        return new WP_REST_Response(array(
                            'success' => false,
                            'error' => __('Invalid request data detected', LSB_TEXT_DOMAIN)
                        ), 400);
                    }
                }
            }
            
            // Enhanced rate limiting check
            if (!LSB_Security::check_rate_limit('booking', 3, 300)) {
                return new WP_REST_Response(array(
                    'success' => false,
                    'error' => __('Too many booking requests. Please try again later.', LSB_TEXT_DOMAIN)
                ), 429);
            }
            
            // Get and validate parameters
            $service_id = $request->get_param('service_id');
            $customer_name = $request->get_param('customer_name');
            $customer_email = $request->get_param('customer_email');
            $customer_phone = $request->get_param('customer_phone');
            $start_datetime = $request->get_param('start');
            $notes = $request->get_param('notes');
            
            // Validate service
            $service = LSB_Services::get_instance()->get_service($service_id);
            if (!$service || !$service->active) {
                return new WP_REST_Response(array(
                    'success' => false,
                    'error' => __('Service not found or inactive', LSB_TEXT_DOMAIN)
                ), 404);
            }
            
            // Parse start datetime
            $start_local = new DateTime($start_datetime);
            $start_utc = clone $start_local;
            $start_utc->setTimezone(new DateTimeZone('UTC'));
            
            // Calculate end time
            $end_utc = clone $start_utc;
            $end_utc->add(new DateInterval("PT{$service->duration_minutes}M"));
            
            // Check if slot is still available
            $availability = LSB_Availability::get_instance();
            $date = $start_local->format('Y-m-d');
            $time = $start_local->format('H:i');
            
            if (!$availability->is_slot_available($service_id, $date, $time)) {
                return new WP_REST_Response(array(
                    'success' => false,
                    'error' => __('This time slot is no longer available', LSB_TEXT_DOMAIN)
                ), 409);
            }
            
            // Prepare booking data
            $booking_data = array(
                'service_id' => $service_id,
                'start_utc' => $start_utc->format('Y-m-d H:i:s'),
                'end_utc' => $end_utc->format('Y-m-d H:i:s'),
                'customer_name' => $customer_name,
                'customer_email' => $customer_email,
                'customer_phone' => $customer_phone,
                'notes' => $notes,
                'status' => 'pending'
            );
            
            // Sanitize booking data
            $sanitized_data = LSB_Database::sanitize_booking_data($booking_data);
            
            // Insert booking
            global $wpdb;
            $bookings_table = LSB_Database::get_bookings_table();
            
            $result = $wpdb->insert(
                $bookings_table,
                $sanitized_data,
                array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
            );
            
            if ($result === false) {
                return new WP_REST_Response(array(
                    'success' => false,
                    'error' => __('Failed to create booking. Please try again.', LSB_TEXT_DOMAIN)
                ), 500);
            }
            
            $booking_id = $wpdb->insert_id;
            
            // Send email notifications
            $email_sent = $this->send_booking_emails($booking_id, $sanitized_data, $service);
            
            return new WP_REST_Response(array(
                'success' => true,
                'booking_id' => $booking_id,
                'message' => __('Your booking request has been submitted successfully!', LSB_TEXT_DOMAIN),
                'booking_hash' => $sanitized_data['booking_hash'],
                'email_sent' => $email_sent
            ), 201);
            
        } catch (Exception $e) {
            error_log('LSB Booking Error: ' . $e->getMessage());
            return new WP_REST_Response(array(
                'success' => false,
                'error' => __('An error occurred while processing your booking', LSB_TEXT_DOMAIN)
            ), 500);
        }
    }
    
    /**
     * Get active services
     */
    public function get_services($request) {
        $services = LSB_Services::get_instance()->get_active_services();
        
        $formatted_services = array();
        foreach ($services as $service) {
            $formatted_services[] = array(
                'id' => $service->id,
                'name' => $service->name,
                'duration_minutes' => $service->duration_minutes,
                'buffer_minutes' => $service->buffer_minutes,
                'duration_display' => $this->format_duration($service->duration_minutes)
            );
        }
        
        return new WP_REST_Response(array(
            'success' => true,
            'services' => $formatted_services
        ), 200);
    }
    
    /**
     * Get bookings (admin only)
     */
    public function get_bookings($request) {
        global $wpdb;
        
        $bookings_table = LSB_Database::get_bookings_table();
        $services_table = LSB_Database::get_services_table();
        
        // Build query
        $where_conditions = array('1=1');
        $query_params = array();
        
        // Filter by status
        if ($request->get_param('status')) {
            $where_conditions[] = 'b.status = %s';
            $query_params[] = $request->get_param('status');
        }
        
        // Filter by date range
        if ($request->get_param('date_from')) {
            $where_conditions[] = 'DATE(b.start_utc) >= %s';
            $query_params[] = $request->get_param('date_from');
        }
        
        if ($request->get_param('date_to')) {
            $where_conditions[] = 'DATE(b.start_utc) <= %s';
            $query_params[] = $request->get_param('date_to');
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $query = "
            SELECT 
                b.*,
                s.name as service_name,
                s.duration_minutes
            FROM {$bookings_table} b
            LEFT JOIN {$services_table} s ON b.service_id = s.id
            WHERE {$where_clause}
            ORDER BY b.start_utc DESC
            LIMIT 100
        ";
        
        if (!empty($query_params)) {
            $bookings = $wpdb->get_results($wpdb->prepare($query, $query_params));
        } else {
            $bookings = $wpdb->get_results($query);
        }
        
        // Format bookings
        $formatted_bookings = array();
        foreach ($bookings as $booking) {
            $start_local = new DateTime($booking->start_utc);
            $start_local->setTimezone(wp_timezone());
            
            $formatted_bookings[] = array(
                'id' => $booking->id,
                'service_name' => $booking->service_name,
                'customer_name' => $booking->customer_name,
                'customer_email' => $booking->customer_email,
                'customer_phone' => $booking->customer_phone,
                'start_local' => $start_local->format('Y-m-d H:i'),
                'date' => $start_local->format('Y-m-d'),
                'time' => $start_local->format('H:i'),
                'status' => $booking->status,
                'notes' => $booking->notes,
                'created_at' => $booking->created_at,
                'booking_hash' => $booking->booking_hash
            );
        }
        
        return new WP_REST_Response(array(
            'success' => true,
            'bookings' => $formatted_bookings,
            'count' => count($formatted_bookings)
        ), 200);
    }
    
    /**
     * Check rate limiting
     */
    private function check_rate_limit() {
        $settings = get_option('lsb_settings', array());
        $rate_limit = $settings['rate_limit'] ?? 3; // 3 bookings per 5 minutes by default
        
        $client_ip = $this->get_client_ip();
        $transient_key = 'lsb_rate_limit_' . md5($client_ip);
        
        $attempts = get_transient($transient_key) ?: 0;
        
        if ($attempts >= $rate_limit) {
            return false;
        }
        
        set_transient($transient_key, $attempts + 1, 5 * MINUTE_IN_SECONDS);
        return true;
    }
    
    /**
     * Get client IP address
     */
    private function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        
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
     * Send booking email notifications
     */
    private function send_booking_emails($booking_id, $booking_data, $service) {
        try {
            $email_handler = LSB_Email::get_instance();
            return $email_handler->send_booking_notifications($booking_id, $booking_data, $service);
        } catch (Exception $e) {
            error_log('LSB Email Error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Format duration for display
     */
    private function format_duration($minutes) {
        if ($minutes < 60) {
            return $minutes . ' ' . __('min', LSB_TEXT_DOMAIN);
        }
        
        $hours = floor($minutes / 60);
        $remaining_minutes = $minutes % 60;
        
        if ($remaining_minutes === 0) {
            return $hours . ' ' . ($hours === 1 ? __('hour', LSB_TEXT_DOMAIN) : __('hours', LSB_TEXT_DOMAIN));
        }
        
        return $hours . 'h ' . $remaining_minutes . 'm';
    }
}
