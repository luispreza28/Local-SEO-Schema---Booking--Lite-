<?php
/**
 * Admin services page
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Admin_Services class
 */
class LSB_Admin_Services {
    
    /**
     * Render services page
     */
    public static function render_page() {
        // Handle form submissions
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::handle_form_submission();
            return;
        }
        
        // Handle actions
        $action = $_GET['action'] ?? 'list';
        $service_id = absint($_GET['id'] ?? 0);
        
        switch ($action) {
            case 'add':
                self::render_add_service();
                break;
            case 'edit':
                self::render_edit_service($service_id);
                break;
            case 'delete':
                self::handle_delete_service($service_id);
                break;
            default:
                self::render_services_list();
        }
    }
    
    /**
     * Render services list
     */
    private static function render_services_list() {
        global $wpdb;
        
        // Get all services
        $services_table = LSB_Database::get_services_table();
        $services = $wpdb->get_results("SELECT * FROM {$services_table} ORDER BY sort_order ASC, name ASC");
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Services', LSB_TEXT_DOMAIN); ?></h1>
            <a href="<?php echo admin_url('admin.php?page=lsb-services&action=add'); ?>" class="page-title-action">
                <?php _e('Add New Service', LSB_TEXT_DOMAIN); ?>
            </a>
            <hr class="wp-header-end">
            
            <?php
            // Show messages
            $message = $_GET['message'] ?? '';
            if ($message) {
                $messages = array(
                    'added' => __('Service added successfully.', LSB_TEXT_DOMAIN),
                    'updated' => __('Service updated successfully.', LSB_TEXT_DOMAIN),
                    'deleted' => __('Service deleted successfully.', LSB_TEXT_DOMAIN),
                    'deactivated' => __('Service deactivated (has existing bookings).', LSB_TEXT_DOMAIN)
                );
                
                if (isset($messages[$message])) {
                    echo '<div class="notice notice-success is-dismissible"><p>' . $messages[$message] . '</p></div>';
                }
            }
            ?>
            
            <?php if (empty($services)): ?>
                <div class="lsb-empty-state">
                    <h2><?php _e('No services found', LSB_TEXT_DOMAIN); ?></h2>
                    <p><?php _e('Create your first service to start accepting bookings.', LSB_TEXT_DOMAIN); ?></p>
                    <a href="<?php echo admin_url('admin.php?page=lsb-services&action=add'); ?>" class="button button-primary">
                        <?php _e('Add Your First Service', LSB_TEXT_DOMAIN); ?>
                    </a>
                </div>
            <?php else: ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th scope="col" class="manage-column column-name column-primary">
                                <?php _e('Service Name', LSB_TEXT_DOMAIN); ?>
                            </th>
                            <th scope="col" class="manage-column column-duration">
                                <?php _e('Duration', LSB_TEXT_DOMAIN); ?>
                            </th>
                            <th scope="col" class="manage-column column-buffer">
                                <?php _e('Buffer Time', LSB_TEXT_DOMAIN); ?>
                            </th>
                            <th scope="col" class="manage-column column-status">
                                <?php _e('Status', LSB_TEXT_DOMAIN); ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td class="column-name column-primary" data-colname="Service Name">
                                    <strong><?php echo esc_html($service->name); ?></strong>
                                    <div class="row-actions">
                                        <span class="edit">
                                            <a href="<?php echo admin_url('admin.php?page=lsb-services&action=edit&id=' . $service->id); ?>">
                                                <?php _e('Edit', LSB_TEXT_DOMAIN); ?>
                                            </a> |
                                        </span>
                                        <span class="delete">
                                            <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=lsb-services&action=delete&id=' . $service->id), 'delete_service_' . $service->id); ?>" 
                                               onclick="return confirm('<?php _e('Are you sure you want to delete this service?', LSB_TEXT_DOMAIN); ?>')">
                                                <?php _e('Delete', LSB_TEXT_DOMAIN); ?>
                                            </a>
                                        </span>
                                    </div>
                                </td>
                                <td class="column-duration" data-colname="Duration">
                                    <?php echo esc_html($service->duration_minutes); ?> <?php _e('min', LSB_TEXT_DOMAIN); ?>
                                </td>
                                <td class="column-buffer" data-colname="Buffer Time">
                                    <?php echo esc_html($service->buffer_minutes); ?> <?php _e('min', LSB_TEXT_DOMAIN); ?>
                                </td>
                                <td class="column-status" data-colname="Status">
                                    <?php if ($service->active): ?>
                                        <span class="lsb-status lsb-status-active"><?php _e('Active', LSB_TEXT_DOMAIN); ?></span>
                                    <?php else: ?>
                                        <span class="lsb-status lsb-status-inactive"><?php _e('Inactive', LSB_TEXT_DOMAIN); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <style>
        .lsb-empty-state {
            text-align: center;
            padding: 60px 20px;
            background: #fff;
            border: 1px solid #e2e4e7;
            border-radius: 4px;
            margin-top: 20px;
        }
        
        .lsb-status {
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .lsb-status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .lsb-status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        </style>
        <?php
    }
    
    /**
     * Render add service form
     */
    private static function render_add_service() {
        ?>
        <div class="wrap">
            <h1><?php _e('Add New Service', LSB_TEXT_DOMAIN); ?></h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('lsb_add_service', 'lsb_nonce'); ?>
                <input type="hidden" name="action" value="add_service">
                
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <label for="service_name"><?php _e('Service Name', LSB_TEXT_DOMAIN); ?> <span class="description">(required)</span></label>
                            </th>
                            <td>
                                <input type="text" id="service_name" name="service_name" class="regular-text" required>
                                <p class="description"><?php _e('Enter a descriptive name for your service', LSB_TEXT_DOMAIN); ?></p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="duration_minutes"><?php _e('Duration (minutes)', LSB_TEXT_DOMAIN); ?></label>
                            </th>
                            <td>
                                <select id="duration_minutes" name="duration_minutes" required>
                                    <option value="15">15 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="30" selected>30 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="45">45 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="60">1 <?php _e('hour', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="90">1.5 <?php _e('hours', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="120">2 <?php _e('hours', LSB_TEXT_DOMAIN); ?></option>
                                </select>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="buffer_minutes"><?php _e('Buffer Time (minutes)', LSB_TEXT_DOMAIN); ?></label>
                            </th>
                            <td>
                                <select id="buffer_minutes" name="buffer_minutes">
                                    <option value="0">0 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="15" selected>15 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="30">30 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                </select>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="active"><?php _e('Status', LSB_TEXT_DOMAIN); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" id="active" name="active" value="1" checked>
                                    <?php _e('Active (customers can book this service)', LSB_TEXT_DOMAIN); ?>
                                </label>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <p class="submit">
                    <input type="submit" name="submit" class="button-primary" value="<?php _e('Add Service', LSB_TEXT_DOMAIN); ?>">
                    <a href="<?php echo admin_url('admin.php?page=lsb-services'); ?>" class="button">
                        <?php _e('Cancel', LSB_TEXT_DOMAIN); ?>
                    </a>
                </p>
            </form>
        </div>
        <?php
    }
    
    /**
     * Render edit service form
     */
    private static function render_edit_service($service_id) {
        global $wpdb;
        
        if (!$service_id) {
            wp_die(__('Invalid service ID', LSB_TEXT_DOMAIN));
        }
        
        $services_table = LSB_Database::get_services_table();
        $service = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$services_table} WHERE id = %d", $service_id));
        
        if (!$service) {
            wp_die(__('Service not found', LSB_TEXT_DOMAIN));
        }
        
        ?>
        <div class="wrap">
            <h1><?php _e('Edit Service', LSB_TEXT_DOMAIN); ?></h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('lsb_edit_service', 'lsb_nonce'); ?>
                <input type="hidden" name="action" value="edit_service">
                <input type="hidden" name="service_id" value="<?php echo esc_attr($service->id); ?>">
                
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <label for="service_name"><?php _e('Service Name', LSB_TEXT_DOMAIN); ?></label>
                            </th>
                            <td>
                                <input type="text" id="service_name" name="service_name" class="regular-text" value="<?php echo esc_attr($service->name); ?>" required>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="duration_minutes"><?php _e('Duration (minutes)', LSB_TEXT_DOMAIN); ?></label>
                            </th>
                            <td>
                                <select id="duration_minutes" name="duration_minutes" required>
                                    <option value="15" <?php selected($service->duration_minutes, 15); ?>>15 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="30" <?php selected($service->duration_minutes, 30); ?>>30 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="45" <?php selected($service->duration_minutes, 45); ?>>45 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="60" <?php selected($service->duration_minutes, 60); ?>>1 <?php _e('hour', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="90" <?php selected($service->duration_minutes, 90); ?>>1.5 <?php _e('hours', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="120" <?php selected($service->duration_minutes, 120); ?>>2 <?php _e('hours', LSB_TEXT_DOMAIN); ?></option>
                                </select>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="buffer_minutes"><?php _e('Buffer Time (minutes)', LSB_TEXT_DOMAIN); ?></label>
                            </th>
                            <td>
                                <select id="buffer_minutes" name="buffer_minutes">
                                    <option value="0" <?php selected($service->buffer_minutes, 0); ?>>0 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="15" <?php selected($service->buffer_minutes, 15); ?>>15 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                    <option value="30" <?php selected($service->buffer_minutes, 30); ?>>30 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                                </select>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="active"><?php _e('Status', LSB_TEXT_DOMAIN); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" id="active" name="active" value="1" <?php checked($service->active, 1); ?>>
                                    <?php _e('Active (customers can book this service)', LSB_TEXT_DOMAIN); ?>
                                </label>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <p class="submit">
                    <input type="submit" name="submit" class="button-primary" value="<?php _e('Update Service', LSB_TEXT_DOMAIN); ?>">
                    <a href="<?php echo admin_url('admin.php?page=lsb-services'); ?>" class="button">
                        <?php _e('Cancel', LSB_TEXT_DOMAIN); ?>
                    </a>
                </p>
            </form>
        </div>
        <?php
    }
    
    /**
     * Handle form submissions
     */
    private static function handle_form_submission() {
        $action = sanitize_text_field($_POST['action'] ?? '');
        
        switch ($action) {
            case 'add_service':
                self::handle_add_service();
                break;
            case 'edit_service':
                self::handle_edit_service();
                break;
        }
    }
    
    /**
     * Handle add service
     */
    private static function handle_add_service() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['lsb_nonce'] ?? '', 'lsb_add_service')) {
            wp_die(__('Security check failed', LSB_TEXT_DOMAIN));
        }
        
        // Validate and sanitize data
        $service_data = LSB_Database::sanitize_service_data($_POST);
        
        if (empty($service_data['name'])) {
            wp_die(__('Service name is required', LSB_TEXT_DOMAIN));
        }
        
        // Insert service
        global $wpdb;
        $services_table = LSB_Database::get_services_table();
        
        $result = $wpdb->insert(
            $services_table,
            $service_data,
            array('%s', '%d', '%d', '%d', '%d')
        );
        
        if ($result === false) {
            wp_die(__('Error creating service. Please try again.', LSB_TEXT_DOMAIN));
        }
        
        // Redirect with success message
        wp_redirect(admin_url('admin.php?page=lsb-services&message=added'));
        exit;
    }
    
    /**
     * Handle edit service
     */
    private static function handle_edit_service() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['lsb_nonce'] ?? '', 'lsb_edit_service')) {
            wp_die(__('Security check failed', LSB_TEXT_DOMAIN));
        }
        
        $service_id = absint($_POST['service_id'] ?? 0);
        if (!$service_id) {
            wp_die(__('Invalid service ID', LSB_TEXT_DOMAIN));
        }
        
        // Validate and sanitize data
        $service_data = LSB_Database::sanitize_service_data($_POST);
        
        if (empty($service_data['name'])) {
            wp_die(__('Service name is required', LSB_TEXT_DOMAIN));
        }
        
        // Update service
        global $wpdb;
        $services_table = LSB_Database::get_services_table();
        
        $result = $wpdb->update(
            $services_table,
            $service_data,
            array('id' => $service_id),
            array('%s', '%d', '%d', '%d', '%d'),
            array('%d')
        );
        
        // Redirect with success message
        wp_redirect(admin_url('admin.php?page=lsb-services&message=updated'));
        exit;
    }
    
    /**
     * Handle delete service
     */
    private static function handle_delete_service($service_id) {
        if (!$service_id) {
            wp_die(__('Invalid service ID', LSB_TEXT_DOMAIN));
        }
        
        // Verify nonce
        if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'delete_service_' . $service_id)) {
            wp_die(__('Security check failed', LSB_TEXT_DOMAIN));
        }
        
        global $wpdb;
        $services_table = LSB_Database::get_services_table();
        
        // Check if service has bookings
        $bookings_table = LSB_Database::get_bookings_table();
        $booking_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$bookings_table} WHERE service_id = %d",
            $service_id
        ));
        
        if ($booking_count > 0) {
            // Don't delete, just deactivate
            $wpdb->update(
                $services_table,
                array('active' => 0),
                array('id' => $service_id),
                array('%d'),
                array('%d')
            );
            wp_redirect(admin_url('admin.php?page=lsb-services&message=deactivated'));
        } else {
            // Safe to delete
            $wpdb->delete(
                $services_table,
                array('id' => $service_id),
                array('%d')
            );
            wp_redirect(admin_url('admin.php?page=lsb-services&message=deleted'));
        }
        
        exit;
    }
}
