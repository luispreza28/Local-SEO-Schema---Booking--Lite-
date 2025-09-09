<?php
/**
 * Gutenberg blocks functionality
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Blocks class
 */
class LSB_Blocks {
    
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
        add_action('init', array($this, 'register_blocks'));
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_editor_assets'));
        add_filter('block_categories_all', array($this, 'add_block_category'));
    }
    
    /**
     * Register blocks
     */
    public function register_blocks() {
        // Register booking widget block
        register_block_type(
            LSB_PLUGIN_DIR . 'blocks/booking-widget',
            array(
                'render_callback' => array($this, 'render_booking_widget_block')
            )
        );
    }
    
    /**
     * Render booking widget block
     */
    public function render_booking_widget_block($attributes, $content) {
        // Prepare attributes for the widget
        $widget_attributes = array(
            'service' => $attributes['service'] ?? '',
            'title' => $attributes['showTitle'] ?? true ? ($attributes['title'] ?? __('Book an Appointment', LSB_TEXT_DOMAIN)) : '',
            'button_text' => $attributes['buttonText'] ?? __('Book Appointment', LSB_TEXT_DOMAIN),
            'success_message' => $attributes['successMessage'] ?? __('Thank you! Your booking request has been submitted.', LSB_TEXT_DOMAIN)
        );
        
        // Get the widget HTML
        $widget = LSB_Booking_Widget::get_instance();
        $widget_html = $widget->render_widget($widget_attributes);
        
        // Prepare block wrapper attributes
        $wrapper_attributes = get_block_wrapper_attributes(array(
            'class' => 'lsb-booking-widget-block',
            'style' => $this->get_block_styles($attributes)
        ));
        
        return sprintf(
            '<div %s>%s</div>',
            $wrapper_attributes,
            $widget_html
        );
    }
    
    /**
     * Get block styles from attributes
     */
    private function get_block_styles($attributes) {
        $styles = array();
        
        if (!empty($attributes['backgroundColor'])) {
            $styles[] = 'background-color: ' . esc_attr($attributes['backgroundColor']);
        }
        
        if (!empty($attributes['textColor'])) {
            $styles[] = 'color: ' . esc_attr($attributes['textColor']);
        }
        
        return implode('; ', $styles);
    }
    
    /**
     * Enqueue block editor assets
     */
    public function enqueue_block_editor_assets() {
        // Enqueue block editor script
        wp_enqueue_script(
            'lsb-blocks-editor',
            LSB_PLUGIN_URL . 'assets/js/blocks.js',
            array(
                'wp-blocks',
                'wp-element',
                'wp-editor',
                'wp-components',
                'wp-i18n',
                'wp-api-fetch',
                'wp-data'
            ),
            LSB_VERSION,
            true
        );
        
        // Enqueue block editor styles
        wp_enqueue_style(
            'lsb-blocks-editor',
            LSB_PLUGIN_URL . 'assets/css/blocks-editor.css',
            array('wp-edit-blocks'),
            LSB_VERSION
        );
        
        // Localize script for block editor
        wp_localize_script('lsb-blocks-editor', 'lsbBlocks', array(
            'pluginUrl' => LSB_PLUGIN_URL,
            'restUrl' => rest_url('lsb/v1/'),
            'nonce' => wp_create_nonce('wp_rest'),
            'strings' => array(
                'blockTitle' => __('Booking Widget', LSB_TEXT_DOMAIN),
                'blockDescription' => __('Add a booking form for customers to request appointments', LSB_TEXT_DOMAIN),
                'loadingServices' => __('Loading services...', LSB_TEXT_DOMAIN),
                'noServices' => __('No services available. Please add services in the admin panel first.', LSB_TEXT_DOMAIN),
                'errorLoading' => __('Error loading services', LSB_TEXT_DOMAIN)
            )
        ));
    }
    
    /**
     * Add custom block category
     */
    public function add_block_category($categories) {
        return array_merge(
            array(
                array(
                    'slug'  => 'local-schema-booking',
                    'title' => __('Local Schema Booking', LSB_TEXT_DOMAIN),
                    'icon'  => 'calendar-alt'
                )
            ),
            $categories
        );
    }
    
    /**
     * Check if Gutenberg is active
     */
    public static function is_gutenberg_active() {
        return function_exists('register_block_type');
    }
}
