<?php
/**
 * Availability calculation
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Availability class
 */
class LSB_Availability {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Slot duration in minutes
     */
    const SLOT_DURATION = 15;
    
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
        // Constructor
    }
    
    /**
     * Get available time slots for a service on a specific date
     */
    public function get_available_slots($service_id, $date) {
        // Use caching for performance optimization
        $cache_key = 'lsb_slots_' . $service_id . '_' . $date;
        $cached_slots = wp_cache_get($cache_key, 'lsb_availability');
        
        if ($cached_slots !== false) {
            return $cached_slots;
        }
        
        // Get service details
        $service = LSB_Services::get_instance()->get_service($service_id);
        if (!$service || !$service->active) {
            return array();
        }
        
        // Get business hours for the day
        $day_of_week = strtolower(date('l', strtotime($date)));
        $business_hours = $this->get_business_hours_for_day($day_of_week);
        
        if (!$business_hours || $business_hours['closed']) {
            return array();
        }
        
        // Check if date is in the past
        $selected_date = new DateTime($date);
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        
        if ($selected_date < $today) {
            return array();
        }
        
        // Check if date is too far in advance
        $settings = get_option('lsb_settings', array());
        $advance_days = $settings['booking_advance_days'] ?? 30;
        $max_date = new DateTime();
        $max_date->add(new DateInterval("P{$advance_days}D"));
        
        if ($selected_date > $max_date) {
            return array();
        }
        
        // Generate all possible slots
        $all_slots = $this->generate_time_slots(
            $business_hours['open'],
            $business_hours['close'],
            $service->duration_minutes,
            $service->buffer_minutes
        );
        
        // Filter out booked slots
        $available_slots = $this->filter_booked_slots($all_slots, $service_id, $date);
        
        // Filter out slots that are too soon (if today)
        if ($selected_date->format('Y-m-d') === $today->format('Y-m-d')) {
            $available_slots = $this->filter_past_slots($available_slots);
        }
        
        // Cache the result for 5 minutes to improve performance
        wp_cache_set($cache_key, $available_slots, 'lsb_availability', 300);
        
        return $available_slots;
    }
    
    /**
     * Get business hours for a specific day
     */
    private function get_business_hours_for_day($day) {
        $business = get_option('lsb_business', array());
        return $business['hours'][$day] ?? null;
    }
    
    /**
     * Generate time slots between open and close times
     */
    private function generate_time_slots($open_time, $close_time, $duration_minutes, $buffer_minutes) {
        $slots = array();
        
        $current = new DateTime($open_time);
        $close = new DateTime($close_time);
        
        // Total time needed per appointment (duration + buffer)
        $total_minutes = $duration_minutes + $buffer_minutes;
        
        while ($current < $close) {
            // Check if there's enough time for the full service before closing
            $slot_end = clone $current;
            $slot_end->add(new DateInterval("PT{$duration_minutes}M"));
            
            if ($slot_end <= $close) {
                $slots[] = $current->format('H:i');
            }
            
            // Move to next slot (based on slot duration, not service duration)
            $current->add(new DateInterval("PT" . self::SLOT_DURATION . "M"));
        }
        
        return $slots;
    }
    
    /**
     * Filter out slots that are already booked
     */
    private function filter_booked_slots($slots, $service_id, $date) {
        global $wpdb;
        
        $bookings_table = LSB_Database::get_bookings_table();
        
        // Get all bookings for this date
        $bookings = $wpdb->get_results($wpdb->prepare(
            "SELECT start_utc, end_utc FROM {$bookings_table} 
             WHERE service_id = %d 
             AND DATE(start_utc) = %s 
             AND status IN ('pending', 'confirmed')",
            $service_id,
            $date
        ));
        
        if (empty($bookings)) {
            return $slots;
        }
        
        // Get service details for duration
        $service = LSB_Services::get_instance()->get_service($service_id);
        $duration_minutes = $service->duration_minutes;
        
        $available_slots = array();
        
        foreach ($slots as $slot_time) {
            $slot_start = new DateTime($date . ' ' . $slot_time);
            $slot_end = clone $slot_start;
            $slot_end->add(new DateInterval("PT{$duration_minutes}M"));
            
            $is_available = true;
            
            foreach ($bookings as $booking) {
                $booking_start = new DateTime($booking->start_utc);
                $booking_end = new DateTime($booking->end_utc);
                
                // Convert to local timezone for comparison
                $booking_start->setTimezone(wp_timezone());
                $booking_end->setTimezone(wp_timezone());
                
                // Check if slot overlaps with existing booking
                if ($this->times_overlap($slot_start, $slot_end, $booking_start, $booking_end)) {
                    $is_available = false;
                    break;
                }
            }
            
            if ($is_available) {
                $available_slots[] = $slot_time;
            }
        }
        
        return $available_slots;
    }
    
    /**
     * Check if two time ranges overlap
     */
    private function times_overlap($start1, $end1, $start2, $end2) {
        return $start1 < $end2 && $end1 > $start2;
    }
    
    /**
     * Filter out slots that are in the past (for today only)
     */
    private function filter_past_slots($slots) {
        $settings = get_option('lsb_settings', array());
        $advance_hours = $settings['booking_advance_hours'] ?? 2;
        
        $now = new DateTime();
        $min_time = clone $now;
        $min_time->add(new DateInterval("PT{$advance_hours}H"));
        
        $available_slots = array();
        
        foreach ($slots as $slot_time) {
            $slot_datetime = new DateTime(date('Y-m-d') . ' ' . $slot_time);
            
            if ($slot_datetime >= $min_time) {
                $available_slots[] = $slot_time;
            }
        }
        
        return $available_slots;
    }
    
    /**
     * Check if a specific time slot is available
     */
    public function is_slot_available($service_id, $date, $time) {
        $available_slots = $this->get_available_slots($service_id, $date);
        return in_array($time, $available_slots);
    }
    
    /**
     * Get next available slot for a service
     */
    public function get_next_available_slot($service_id, $from_date = null) {
        if (!$from_date) {
            $from_date = date('Y-m-d');
        }
        
        $settings = get_option('lsb_settings', array());
        $advance_days = $settings['booking_advance_days'] ?? 30;
        
        $current_date = new DateTime($from_date);
        $max_date = new DateTime($from_date);
        $max_date->add(new DateInterval("P{$advance_days}D"));
        
        while ($current_date <= $max_date) {
            $slots = $this->get_available_slots($service_id, $current_date->format('Y-m-d'));
            
            if (!empty($slots)) {
                return array(
                    'date' => $current_date->format('Y-m-d'),
                    'time' => $slots[0]
                );
            }
            
            $current_date->add(new DateInterval('P1D'));
        }
        
        return null;
    }
    
    /**
     * Get availability summary for a date range
     */
    public function get_availability_summary($service_id, $start_date, $end_date) {
        $summary = array();
        
        $current_date = new DateTime($start_date);
        $end = new DateTime($end_date);
        
        while ($current_date <= $end) {
            $date_str = $current_date->format('Y-m-d');
            $slots = $this->get_available_slots($service_id, $date_str);
            
            $summary[$date_str] = array(
                'available_count' => count($slots),
                'has_availability' => !empty($slots),
                'first_slot' => !empty($slots) ? $slots[0] : null,
                'last_slot' => !empty($slots) ? end($slots) : null
            );
            
            $current_date->add(new DateInterval('P1D'));
        }
        
        return $summary;
    }
    
    /**
     * Calculate duration including buffer time
     */
    public function calculate_total_duration($service_id) {
        $service = LSB_Services::get_instance()->get_service($service_id);
        if (!$service) {
            return 0;
        }
        
        return $service->duration_minutes + $service->buffer_minutes;
    }
    
    /**
     * Get blackout dates
     */
    public function get_blackout_dates() {
        $business = get_option('lsb_business', array());
        return $business['blackouts'] ?? array();
    }
    
    /**
     * Check if a date is blacked out
     */
    public function is_blackout_date($date) {
        $blackouts = $this->get_blackout_dates();
        return in_array($date, $blackouts);
    }
    
    /**
     * Add blackout date
     */
    public function add_blackout_date($date) {
        $business = get_option('lsb_business', array());
        $blackouts = $business['blackouts'] ?? array();
        
        if (!in_array($date, $blackouts)) {
            $blackouts[] = $date;
            $business['blackouts'] = $blackouts;
            update_option('lsb_business', $business);
        }
        
        return true;
    }
    
    /**
     * Remove blackout date
     */
    public function remove_blackout_date($date) {
        $business = get_option('lsb_business', array());
        $blackouts = $business['blackouts'] ?? array();
        
        $key = array_search($date, $blackouts);
        if ($key !== false) {
            unset($blackouts[$key]);
            $business['blackouts'] = array_values($blackouts);
            update_option('lsb_business', $business);
        }
        
        return true;
    }
}
