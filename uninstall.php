<?php
/**
 * Uninstall script for Local SEO Schema + Booking plugin
 *
 * This file is executed when the plugin is deleted from the WordPress admin.
 * It removes all plugin data from the database.
 *
 * @package LocalSchemaBooking
 */

// If uninstall not called from WordPress, then exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Load plugin constants and database class
define('LSB_PLUGIN_DIR', plugin_dir_path(__FILE__));
require_once LSB_PLUGIN_DIR . 'includes/class-lsb-database.php';

/**
 * Remove all plugin data
 */
function lsb_uninstall_cleanup() {
    global $wpdb;
    
    // Remove custom capabilities
    lsb_remove_custom_capabilities();
    
    // Drop custom tables
    LSB_Database::drop_tables();
    
    // Remove plugin options
    lsb_remove_plugin_options();
    
    // Remove user meta
    lsb_remove_user_meta();
    
    // Clear any scheduled hooks
    wp_clear_scheduled_hook('lsb_cleanup_old_bookings');
    wp_clear_scheduled_hook('lsb_send_reminder_emails');
    
    // Clear transients
    lsb_clear_transients();
    
    // Remove uploaded files (if any)
    lsb_remove_uploaded_files();
}

/**
 * Remove custom capabilities from all roles
 */
function lsb_remove_custom_capabilities() {
    global $wp_roles;
    
    if (!isset($wp_roles)) {
        $wp_roles = new WP_Roles();
    }
    
    $custom_caps = array(
        'manage_lsb_bookings',
        'edit_lsb_bookings',
        'delete_lsb_bookings'
    );
    
    foreach ($wp_roles->roles as $role_name => $role_info) {
        $role = get_role($role_name);
        if ($role) {
            foreach ($custom_caps as $cap) {
                $role->remove_cap($cap);
            }
        }
    }
}

/**
 * Remove all plugin options
 */
function lsb_remove_plugin_options() {
    $options = array(
        'lsb_business',
        'lsb_email_templates',
        'lsb_settings',
        'lsb_db_version',
        'lsb_plugin_version',
        'lsb_activation_date',
        'lsb_setup_completed',
        'lsb_schema_cache',
        'lsb_availability_cache',
        'lsb_stats_cache'
    );
    
    foreach ($options as $option) {
        delete_option($option);
        delete_site_option($option); // For multisite
    }
}

/**
 * Remove plugin-related user meta
 */
function lsb_remove_user_meta() {
    global $wpdb;
    
    $meta_keys = array(
        'lsb_last_booking_date',
        'lsb_booking_preferences',
        'lsb_notification_settings'
    );
    
    foreach ($meta_keys as $meta_key) {
        $wpdb->delete(
            $wpdb->usermeta,
            array('meta_key' => $meta_key),
            array('%s')
        );
    }
}

/**
 * Clear all plugin transients
 */
function lsb_clear_transients() {
    global $wpdb;
    
    // Delete all transients that start with 'lsb_'
    $wpdb->query("
        DELETE FROM {$wpdb->options} 
        WHERE option_name LIKE '_transient_lsb_%' 
        OR option_name LIKE '_transient_timeout_lsb_%'
    ");
    
    // For multisite
    if (is_multisite()) {
        $wpdb->query("
            DELETE FROM {$wpdb->sitemeta} 
            WHERE meta_key LIKE '_site_transient_lsb_%' 
            OR meta_key LIKE '_site_transient_timeout_lsb_%'
        ");
    }
}

/**
 * Remove uploaded files (if any)
 */
function lsb_remove_uploaded_files() {
    $upload_dir = wp_upload_dir();
    $plugin_upload_dir = $upload_dir['basedir'] . '/local-schema-booking/';
    
    if (is_dir($plugin_upload_dir)) {
        lsb_remove_directory($plugin_upload_dir);
    }
}

/**
 * Recursively remove directory and its contents
 */
function lsb_remove_directory($dir) {
    if (!is_dir($dir)) {
        return false;
    }
    
    $files = array_diff(scandir($dir), array('.', '..'));
    
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        
        if (is_dir($path)) {
            lsb_remove_directory($path);
        } else {
            unlink($path);
        }
    }
    
    return rmdir($dir);
}

/**
 * Log uninstall activity (optional, for debugging)
 */
function lsb_log_uninstall() {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Local SEO Schema + Booking plugin uninstalled and all data removed.');
    }
}

// Only proceed with uninstall if user has confirmed
if (isset($_POST['confirm_uninstall']) || defined('LSB_FORCE_UNINSTALL')) {
    // Run the cleanup
    lsb_uninstall_cleanup();
    
    // Log the uninstall
    lsb_log_uninstall();
    
    // Clear object cache
    if (function_exists('wp_cache_flush')) {
        wp_cache_flush();
    }
} else {
    // For safety, we require explicit confirmation
    // This prevents accidental data loss
    if (is_admin() && current_user_can('activate_plugins')) {
        // Show confirmation dialog
        add_action('admin_notices', function() {
            ?>
            <div class="notice notice-warning">
                <p>
                    <strong><?php _e('Local SEO Schema + Booking Data Removal', 'local-schema-booking'); ?></strong>
                </p>
                <p>
                    <?php _e('Uninstalling this plugin will permanently remove all booking data, services, business information, and settings. This action cannot be undone.', 'local-schema-booking'); ?>
                </p>
                <p>
                    <?php _e('If you want to keep your data for future use, consider deactivating the plugin instead of deleting it.', 'local-schema-booking'); ?>
                </p>
                <form method="post" style="display: inline;">
                    <input type="hidden" name="confirm_uninstall" value="1">
                    <?php wp_nonce_field('lsb_confirm_uninstall', 'lsb_uninstall_nonce'); ?>
                    <button type="submit" class="button button-primary" 
                            onclick="return confirm('<?php _e('Are you absolutely sure you want to delete all plugin data? This cannot be undone.', 'local-schema-booking'); ?>')">
                        <?php _e('Yes, Delete All Data', 'local-schema-booking'); ?>
                    </button>
                </form>
                <a href="<?php echo admin_url('plugins.php'); ?>" class="button">
                    <?php _e('Cancel', 'local-schema-booking'); ?>
                </a>
            </div>
            <?php
        });
        
        return; // Don't proceed with uninstall yet
    }
}

/**
 * Additional cleanup for specific hosting environments
 */
function lsb_environment_specific_cleanup() {
    // Clear Redis cache if available
    if (class_exists('Redis')) {
        try {
            $redis = new Redis();
            if ($redis->connect('127.0.0.1', 6379)) {
                $keys = $redis->keys('*lsb_*');
                if (!empty($keys)) {
                    $redis->del($keys);
                }
                $redis->close();
            }
        } catch (Exception $e) {
            // Redis not available or connection failed
        }
    }
    
    // Clear Memcached if available
    if (class_exists('Memcached')) {
        try {
            $memcached = new Memcached();
            $memcached->addServer('127.0.0.1', 11211);
            $memcached->flush();
        } catch (Exception $e) {
            // Memcached not available
        }
    }
    
    // Clear any CDN cache (if integrated)
    if (function_exists('cloudflare_purge_cache')) {
        cloudflare_purge_cache();
    }
}

// Run environment-specific cleanup
lsb_environment_specific_cleanup();

// Final message
if (defined('WP_DEBUG') && WP_DEBUG) {
    error_log('Local SEO Schema + Booking: Uninstall completed successfully.');
}
