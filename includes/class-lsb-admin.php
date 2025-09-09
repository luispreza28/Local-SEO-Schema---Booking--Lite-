<?php
/**
 * Admin functionality
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Admin class
 */
class LSB_Admin {
    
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
        add_action('admin_init', array($this, 'admin_init'));
        add_action('admin_notices', array($this, 'admin_notices'));
    }
    
    /**
     * Initialize admin functionality
     */
    public function admin_init() {
        // Show setup wizard for new installations
        if (get_transient('lsb_show_setup_wizard')) {
            delete_transient('lsb_show_setup_wizard');
            wp_redirect(admin_url('admin.php?page=local-schema-booking'));
            exit;
        }
    }
    
    /**
     * Display admin notices
     */
    public function admin_notices() {
        $business = get_option('lsb_business', array());
        
        // Show setup notice if not completed
        if (empty($business['setup_completed'])) {
            ?>
            <div class="notice notice-info is-dismissible">
                <p>
                    <strong><?php _e('Local SEO Schema + Booking', LSB_TEXT_DOMAIN); ?></strong> - 
                    <?php _e('Complete the setup wizard to start accepting bookings.', LSB_TEXT_DOMAIN); ?>
                    <a href="<?php echo admin_url('admin.php?page=local-schema-booking'); ?>" class="button button-primary" style="margin-left: 10px;">
                        <?php _e('Complete Setup', LSB_TEXT_DOMAIN); ?>
                    </a>
                </p>
            </div>
            <?php
        }
    }
}
