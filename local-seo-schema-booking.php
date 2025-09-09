<?php
/**
 * Plugin Name: Local SEO Schema + Booking (Lite)
 * Plugin URI: https://wordpress.org/plugins/local-seo-schema-booking/
 * Description: A WordPress plugin that adds valid LocalBusiness JSON-LD schema and a simple appointment booking flow in under 60 seconds, built for salons, clinics, trades, and other local services.
 * Version: 1.0.0
 * Author: Luis Preza
 * Author URI: https://luispreza.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: local-seo-schema-booking
 * Domain Path: /languages
 * Requires at least: 6.4
 * Tested up to: 6.6
 * Requires PHP: 7.4
 * Network: false
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('LSB_VERSION', '1.0.0');
define('LSB_PLUGIN_FILE', __FILE__);
define('LSB_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('LSB_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LSB_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('LSB_TEXT_DOMAIN', 'local-schema-booking');

/**
 * Main plugin class
 */
class LocalSchemaBooking {
    
    /**
     * Single instance of the plugin
     */
    private static $instance = null;
    
    /**
     * Get single instance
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
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        add_action('wp_head', array($this, 'add_resource_hints'), 1);
        add_action('wp_ajax_lsb_get_schema_preview', 'lsb_ajax_get_schema_preview');
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        // Core classes
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-database.php';
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-logger.php';
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-security.php';
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-admin.php';
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-schema.php';
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-services.php';
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-bookings.php';
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-availability.php';
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-email.php';
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-rest-api.php';
        
        // Admin pages
        require_once LSB_PLUGIN_DIR . 'admin/class-lsb-admin-setup.php';
        require_once LSB_PLUGIN_DIR . 'admin/class-lsb-admin-services.php';
        require_once LSB_PLUGIN_DIR . 'admin/class-lsb-admin-bookings.php';
        require_once LSB_PLUGIN_DIR . 'admin/class-lsb-admin-schedule.php';
        
        // Blocks and shortcodes
        require_once LSB_PLUGIN_DIR . 'includes/class-lsb-blocks.php';
        require_once LSB_PLUGIN_DIR . 'public/class-lsb-booking-widget.php';
        require_once LSB_PLUGIN_DIR . 'public/class-lsb-shortcodes.php';
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables
        LSB_Database::create_tables();
        
        // Set default options
        $this->set_default_options();
        
        // Create custom capabilities
        $this->add_custom_capabilities();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Set activation flag for setup wizard
        set_transient('lsb_show_setup_wizard', true, 30);
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clear scheduled events
        wp_clear_scheduled_hook('lsb_cleanup_old_bookings');
        wp_clear_scheduled_hook('lsb_cleanup_old_logs');
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        LSB_Logger::info(__('Plugin deactivated', LSB_TEXT_DOMAIN));
    }
    
    /**
     * Set up error handling
     */
    private function setup_error_handling() {
        // Set up scheduled log cleanup
        if (!wp_next_scheduled('lsb_cleanup_old_logs')) {
            wp_schedule_event(time(), 'daily', 'lsb_cleanup_old_logs');
        }
        
        add_action('lsb_cleanup_old_logs', array('LSB_Logger', 'cleanup_old_logs'));
        
        // Log plugin initialization
        LSB_Logger::info(__('Plugin initialized successfully', LSB_TEXT_DOMAIN));
    }
    
    /**
     * Set default plugin options
     */
    private function set_default_options() {
        $default_business = array(
            'type' => 'LocalBusiness',
            'name' => get_bloginfo('name'),
            'phone' => '',
            'email' => get_option('admin_email'),
            'url' => home_url(),
            'address' => array(
                'street' => '',
                'city' => '',
                'region' => '',
                'postal_code' => '',
                'country' => ''
            ),
            'hours' => array(
                'monday' => array('open' => '09:00', 'close' => '17:00', 'closed' => false),
                'tuesday' => array('open' => '09:00', 'close' => '17:00', 'closed' => false),
                'wednesday' => array('open' => '09:00', 'close' => '17:00', 'closed' => false),
                'thursday' => array('open' => '09:00', 'close' => '17:00', 'closed' => false),
                'friday' => array('open' => '09:00', 'close' => '17:00', 'closed' => false),
                'saturday' => array('open' => '09:00', 'close' => '17:00', 'closed' => true),
                'sunday' => array('open' => '09:00', 'close' => '17:00', 'closed' => true)
            ),
            'blackouts' => array(),
            'setup_completed' => false
        );
        
        add_option('lsb_business', $default_business);
        
        // Default email templates
        $default_templates = array(
            'owner' => array(
                'subject' => __('New booking request - {service} on {date}', LSB_TEXT_DOMAIN),
                'body' => __("You have a new booking request:\n\nService: {service}\nDate: {date}\nTime: {time}\nCustomer: {name}\nEmail: {email}\nPhone: {phone}\nNotes: {notes}\n\nPlease log in to your admin panel to manage this booking.", LSB_TEXT_DOMAIN)
            ),
            'customer' => array(
                'subject' => __('Booking confirmation - {service} on {date}', LSB_TEXT_DOMAIN),
                'body' => __("Thank you for your booking request!\n\nService: {service}\nDate: {date}\nTime: {time}\nBusiness: {business_name}\n\nWe will contact you shortly to confirm your appointment.\n\nBest regards,\n{business_name}", LSB_TEXT_DOMAIN)
            )
        );
        
        add_option('lsb_email_templates', $default_templates);
        
        // Plugin settings
        add_option('lsb_settings', array(
            'slot_duration' => 15, // minutes
            'booking_advance_days' => 30,
            'booking_advance_hours' => 2,
            'auto_confirm' => false,
            'enable_phone' => true,
            'enable_notes' => true,
            'rate_limit' => 3, // bookings per IP per 5 minutes
            'honeypot_enabled' => true
        ));
    }
    
    /**
     * Add custom capabilities
     */
    private function add_custom_capabilities() {
        $role = get_role('administrator');
        if ($role) {
            $role->add_cap('manage_lsb_bookings');
            $role->add_cap('edit_lsb_bookings');
            $role->add_cap('delete_lsb_bookings');
        }
    }
    
    /**
     * Load text domain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            LSB_TEXT_DOMAIN,
            false,
            dirname(LSB_PLUGIN_BASENAME) . '/languages'
        );
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Initialize classes
        LSB_Logger::get_instance();
        LSB_Security::get_instance();
        LSB_Schema::get_instance();
        LSB_Services::get_instance();
        LSB_Bookings::get_instance();
        LSB_Availability::get_instance();
        LSB_Email::get_instance();
        LSB_REST_API::get_instance();
        LSB_Blocks::get_instance();
        LSB_Booking_Widget::get_instance();
        LSB_Shortcodes::get_instance();
        
        // Set up error handling
        $this->setup_error_handling();
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Main menu page
        add_menu_page(
            __('Local Schema & Booking', LSB_TEXT_DOMAIN),
            __('Local Schema & Booking', LSB_TEXT_DOMAIN),
            'manage_options',
            'local-schema-booking',
            array('LSB_Admin_Setup', 'render_page'),
            'dashicons-calendar-alt',
            30
        );
        
        // Setup/Settings submenu
        add_submenu_page(
            'local-schema-booking',
            __('Setup', LSB_TEXT_DOMAIN),
            __('Setup', LSB_TEXT_DOMAIN),
            'manage_options',
            'local-schema-booking',
            array('LSB_Admin_Setup', 'render_page')
        );
        
        // Services submenu
        add_submenu_page(
            'local-schema-booking',
            __('Services', LSB_TEXT_DOMAIN),
            __('Services', LSB_TEXT_DOMAIN),
            'manage_options',
            'lsb-services',
            array('LSB_Admin_Services', 'render_page')
        );
        
        // Bookings submenu
        add_submenu_page(
            'local-schema-booking',
            __('Bookings', LSB_TEXT_DOMAIN),
            __('Bookings', LSB_TEXT_DOMAIN),
            'manage_lsb_bookings',
            'lsb-bookings',
            array('LSB_Admin_Bookings', 'render_page')
        );
        
        // Schedule submenu
        add_submenu_page(
            'local-schema-booking',
            __('Schedule', LSB_TEXT_DOMAIN),
            __('Schedule', LSB_TEXT_DOMAIN),
            'manage_lsb_bookings',
            'lsb-schedule',
            array('LSB_Admin_Schedule', 'render_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        // Only load on plugin pages
        if (strpos($hook, 'local-schema-booking') === false && strpos($hook, 'lsb-') === false) {
            return;
        }
        
        wp_enqueue_style(
            'lsb-admin-style',
            LSB_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            LSB_VERSION
        );
        
        wp_enqueue_script(
            'lsb-admin-script',
            LSB_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'wp-api'),
            LSB_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('lsb-admin-script', 'lsbAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => rest_url('lsb/v1/'),
            'nonce' => wp_create_nonce('wp_rest'),
            'strings' => array(
                'confirm_delete' => __('Are you sure you want to delete this item?', LSB_TEXT_DOMAIN),
                'loading' => __('Loading...', LSB_TEXT_DOMAIN),
                'error' => __('An error occurred. Please try again.', LSB_TEXT_DOMAIN)
            )
        ));
    }
    
    /**
     * Enqueue public scripts and styles
     */
    public function enqueue_public_scripts() {
        // Only enqueue on pages with booking widget
        if (!$this->has_booking_widget()) {
            return;
        }
        
        wp_enqueue_style(
            'lsb-public-style',
            LSB_PLUGIN_URL . 'assets/css/public.css',
            array(),
            LSB_VERSION
        );
        
        wp_enqueue_script(
            'lsb-public-script',
            LSB_PLUGIN_URL . 'assets/js/public.js',
            array('jquery'),
            LSB_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('lsb-public-script', 'lsbPublic', array(
            'rest_url' => rest_url('lsb/v1/'),
            'nonce' => wp_create_nonce('wp_rest'),
            'strings' => array(
                'select_date' => __('Please select a date', LSB_TEXT_DOMAIN),
                'select_time' => __('Please select a time', LSB_TEXT_DOMAIN),
                'loading_times' => __('Loading available times...', LSB_TEXT_DOMAIN),
                'no_times' => __('No times available for this date', LSB_TEXT_DOMAIN),
                'booking_success' => __('Your booking request has been submitted!', LSB_TEXT_DOMAIN),
                'booking_error' => __('There was an error submitting your booking. Please try again.', LSB_TEXT_DOMAIN)
            )
        ));
    }
    
    /**
     * Check if current page has booking widget
     */
    private function has_booking_widget() {
        global $post;
        
        if (!$post) {
            return false;
        }
        
        // Use caching to avoid repeated checks
        $cache_key = 'lsb_has_widget_' . $post->ID;
        $cached_result = wp_cache_get($cache_key, 'lsb_widget_check');
        
        if ($cached_result !== false) {
            return $cached_result;
        }
        
        $has_widget = false;
        
        // Check for shortcode
        if (has_shortcode($post->post_content, 'lsb_booking')) {
            $has_widget = true;
        }
        
        // Check for Gutenberg block
        if (!$has_widget && has_block('lsb/booking-widget', $post)) {
            $has_widget = true;
        }
        
        // Check if any widgets contain our shortcode
        if (!$has_widget && is_active_sidebar('sidebar-1')) {
            $sidebars_widgets = wp_get_sidebars_widgets();
            foreach ($sidebars_widgets as $sidebar_widgets) {
                if (is_array($sidebar_widgets)) {
                    foreach ($sidebar_widgets as $widget_id) {
                        if (strpos($widget_id, 'text') === 0) {
                            $widget_data = get_option('widget_text');
                            foreach ($widget_data as $widget) {
                                if (isset($widget['text']) && has_shortcode($widget['text'], 'lsb_booking')) {
                                    $has_widget = true;
                                    break 3;
                                }
                            }
                        }
                    }
                }
            }
        }
        
        // Cache the result for 1 hour
        wp_cache_set($cache_key, $has_widget, 'lsb_widget_check', HOUR_IN_SECONDS);
        
        return $has_widget;
    }
    
    /**
     * Performance optimization - preload critical resources
     */
    public function add_resource_hints() {
        if ($this->has_booking_widget()) {
            echo '<link rel="preload" href="' . LSB_PLUGIN_URL . 'assets/css/public.css" as="style">';
            echo '<link rel="preload" href="' . LSB_PLUGIN_URL . 'assets/js/public.js" as="script">';
            echo '<link rel="dns-prefetch" href="' . rest_url() . '">';
        }
    }
    
}

/**
 * Initialize the plugin
 */
function lsb_init() {
    return LocalSchemaBooking::get_instance();
}

// Start the plugin
lsb_init();

/**
 * Helper functions
 */

/**
 * Get business information
 */
function lsb_get_business() {
    return get_option('lsb_business', array());
}

/**
 * Get plugin settings
 */
function lsb_get_settings() {
    return get_option('lsb_settings', array());
}

/**
 * Format time for display
 */
function lsb_format_time($time, $format = null) {
    if (!$format) {
        $format = get_option('time_format', 'g:i A');
    }
    
    return date($format, strtotime($time));
}

/**
 * Get business hours for a specific day
 */
function lsb_get_business_hours($day = null) {
    if (!$day) {
        $day = strtolower(date('l'));
    }
    
    $business = lsb_get_business();
    return isset($business['hours'][$day]) ? $business['hours'][$day] : array();
}

/**
 * Check if business is open on a specific day
 */
function lsb_is_business_open($day = null) {
    $hours = lsb_get_business_hours($day);
    return !empty($hours) && !$hours['closed'];
}

/**
 * AJAX handler for schema preview
 */
function lsb_ajax_get_schema_preview() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'wp_rest')) {
        wp_die(__('Security check failed', LSB_TEXT_DOMAIN));
    }
    
    // Check capabilities
    if (!current_user_can('manage_options')) {
        wp_die(__('Insufficient permissions', LSB_TEXT_DOMAIN));
    }
    
    // Get business data and generate schema
    $business = get_option('lsb_business', array());
    $schema_generator = LSB_Schema::get_instance();
    $schema = $schema_generator->generate_schema($business);
    
    if (empty($schema)) {
        wp_send_json_error(__('No schema data available. Please complete the setup first.', LSB_TEXT_DOMAIN));
    }
    
    wp_send_json_success($schema);
}
