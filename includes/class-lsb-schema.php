<?php
/**
 * JSON-LD Schema generation
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Schema class
 */
class LSB_Schema {
    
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
        add_action('wp_head', array($this, 'output_schema'), 1);
    }
    
    /**
     * Output JSON-LD schema in head
     */
    public function output_schema() {
        $business = get_option('lsb_business', array());
        
        // Only output if setup is complete
        if (empty($business['setup_completed'])) {
            return;
        }
        
        $schema = $this->generate_schema($business);
        
        if (!empty($schema)) {
            echo '<script type="application/ld+json">';
            echo wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            echo '</script>' . "\n";
        }
    }
    
    /**
     * Generate LocalBusiness schema
     */
    public function generate_schema($business) {
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => $business['type'] ?? 'LocalBusiness',
            'name' => $business['name'] ?? get_bloginfo('name'),
            'url' => $business['url'] ?? home_url(),
            'telephone' => $business['phone'] ?? '',
            'email' => $business['email'] ?? get_option('admin_email')
        );
        
        // Add address
        if (!empty($business['address'])) {
            $address = $business['address'];
            $schema['address'] = array(
                '@type' => 'PostalAddress',
                'streetAddress' => $address['street'] ?? '',
                'addressLocality' => $address['city'] ?? '',
                'addressRegion' => $address['region'] ?? '',
                'postalCode' => $address['postal_code'] ?? '',
                'addressCountry' => $address['country'] ?? ''
            );
        }
        
        // Add opening hours
        if (!empty($business['hours'])) {
            $schema['openingHoursSpecification'] = $this->generate_opening_hours($business['hours']);
        }
        
        return $schema;
    }
    
    /**
     * Generate opening hours specification
     */
    private function generate_opening_hours($hours) {
        $opening_hours = array();
        $day_mapping = array(
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday'
        );
        
        foreach ($hours as $day => $times) {
            if (empty($times['closed'])) {
                $opening_hours[] = array(
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => $day_mapping[$day],
                    'opens' => $times['open'],
                    'closes' => $times['close']
                );
            }
        }
        
        return $opening_hours;
    }
}
