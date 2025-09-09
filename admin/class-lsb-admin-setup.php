<?php
/**
 * Admin setup page and wizard
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Admin_Setup class
 */
class LSB_Admin_Setup {
    
    /**
     * Business type presets
     */
    private static $business_presets = array(
        'salon' => array(
            'name' => 'Hair Salon',
            'schema_type' => 'HairSalon',
            'default_services' => array('Haircut', 'Hair Wash', 'Hair Color'),
            'icon' => 'dashicons-scissors'
        ),
        'barber' => array(
            'name' => 'Barbershop',
            'schema_type' => 'HairSalon',
            'default_services' => array('Haircut', 'Beard Trim', 'Shave'),
            'icon' => 'dashicons-businessman'
        ),
        'nail' => array(
            'name' => 'Nail Salon',
            'schema_type' => 'NailSalon',
            'default_services' => array('Manicure', 'Pedicure', 'Nail Art'),
            'icon' => 'dashicons-palmtree'
        ),
        'clinic' => array(
            'name' => 'Medical Clinic',
            'schema_type' => 'MedicalClinic',
            'default_services' => array('Consultation', 'Treatment', 'Follow-up'),
            'icon' => 'dashicons-plus-alt'
        ),
        'hvac' => array(
            'name' => 'HVAC Service',
            'schema_type' => 'HVACBusiness',
            'default_services' => array('Inspection', 'Repair', 'Installation'),
            'icon' => 'dashicons-admin-tools'
        ),
        'mobile_detail' => array(
            'name' => 'Mobile Detailing',
            'schema_type' => 'AutoRepair',
            'default_services' => array('Car Wash', 'Interior Detail', 'Full Detail'),
            'icon' => 'dashicons-car'
        ),
        'generic' => array(
            'name' => 'Local Business',
            'schema_type' => 'LocalBusiness',
            'default_services' => array('Service'),
            'icon' => 'dashicons-store'
        )
    );
    
    /**
     * Render the setup page
     */
    public static function render_page() {
        $business = get_option('lsb_business', array());
        $setup_completed = !empty($business['setup_completed']);
        $current_step = isset($_GET['step']) ? absint($_GET['step']) : 1;
        
        // Handle form submissions
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::handle_form_submission();
            return;
        }
        
        echo '<div class="wrap lsb-setup-wrap">';
        
        if ($setup_completed && !isset($_GET['step'])) {
            self::render_settings_page();
        } else {
            self::render_setup_wizard($current_step);
        }
        
        echo '</div>';
    }
    
    /**
     * Render the setup wizard
     */
    private static function render_setup_wizard($step) {
        ?>
        <div class="lsb-setup-wizard">
            <div class="lsb-setup-header">
                <h1><?php _e('Local SEO Schema + Booking Setup', LSB_TEXT_DOMAIN); ?></h1>
                <div class="lsb-setup-progress">
                    <div class="lsb-progress-bar">
                        <div class="lsb-progress-fill" style="width: <?php echo ($step / 4) * 100; ?>%"></div>
                    </div>
                    <span class="lsb-progress-text"><?php printf(__('Step %d of 4', LSB_TEXT_DOMAIN), $step); ?></span>
                </div>
            </div>
            
            <div class="lsb-setup-content">
                <?php
                switch ($step) {
                    case 1:
                        self::render_step_business_type();
                        break;
                    case 2:
                        self::render_step_business_info();
                        break;
                    case 3:
                        self::render_step_business_hours();
                        break;
                    case 4:
                        self::render_step_first_service();
                        break;
                    default:
                        self::render_step_business_type();
                }
                ?>
            </div>
        </div>
        
        <style>
        .lsb-setup-wrap {
            max-width: 800px;
            margin: 20px auto;
        }
        
        .lsb-setup-wizard {
            background: #fff;
            border: 1px solid #e2e4e7;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .lsb-setup-header {
            padding: 30px;
            border-bottom: 1px solid #e2e4e7;
            text-align: center;
        }
        
        .lsb-setup-header h1 {
            margin: 0 0 20px 0;
            color: #23282d;
        }
        
        .lsb-progress-bar {
            width: 100%;
            height: 8px;
            background: #f1f1f1;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 10px;
        }
        
        .lsb-progress-fill {
            height: 100%;
            background: #0073aa;
            transition: width 0.3s ease;
        }
        
        .lsb-progress-text {
            color: #555d66;
            font-size: 14px;
        }
        
        .lsb-setup-content {
            padding: 30px;
        }
        
        .lsb-preset-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        
        .lsb-preset-card {
            border: 2px solid #e2e4e7;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .lsb-preset-card:hover {
            border-color: #0073aa;
            box-shadow: 0 2px 8px rgba(0,115,170,0.1);
        }
        
        .lsb-preset-card.selected {
            border-color: #0073aa;
            background: #f0f8ff;
        }
        
        .lsb-preset-card .dashicons {
            font-size: 48px;
            width: 48px;
            height: 48px;
            color: #0073aa;
            margin-bottom: 10px;
        }
        
        .lsb-preset-card h3 {
            margin: 0;
            font-size: 16px;
            color: #23282d;
        }
        
        .lsb-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 20px 0;
        }
        
        .lsb-form-grid .lsb-form-field:nth-child(odd):last-child {
            grid-column: 1 / -1;
        }
        
        .lsb-form-field {
            margin-bottom: 20px;
        }
        
        .lsb-form-field label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #23282d;
        }
        
        .lsb-form-field input,
        .lsb-form-field select,
        .lsb-form-field textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 14px;
        }
        
        .lsb-form-field input:focus,
        .lsb-form-field select:focus,
        .lsb-form-field textarea:focus {
            border-color: #0073aa;
            outline: none;
            box-shadow: 0 0 0 1px #0073aa;
        }
        
        .lsb-hours-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr;
            gap: 10px;
            align-items: center;
            margin-bottom: 15px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 4px;
        }
        
        .lsb-hours-grid label {
            font-weight: 500;
            margin: 0;
        }
        
        .lsb-hours-grid input[type="time"] {
            width: 100%;
            margin: 0;
        }
        
        .lsb-hours-grid input[type="checkbox"] {
            width: auto;
            margin: 0;
        }
        
        .lsb-wizard-actions {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e4e7;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .lsb-wizard-actions .button-primary {
            padding: 10px 20px;
            font-size: 14px;
        }
        </style>
        <?php
    }
    
    /**
     * Render step 1: Business type selection
     */
    private static function render_step_business_type() {
        $business = get_option('lsb_business', array());
        $selected_type = $business['preset'] ?? '';
        ?>
        <form method="post" action="">
            <?php wp_nonce_field('lsb_setup_step1', 'lsb_nonce'); ?>
            <input type="hidden" name="step" value="1">
            
            <h2><?php _e('What type of business are you?', LSB_TEXT_DOMAIN); ?></h2>
            <p><?php _e('Choose the option that best describes your business. This helps us set up the right schema markup and default services.', LSB_TEXT_DOMAIN); ?></p>
            
            <div class="lsb-preset-grid">
                <?php foreach (self::$business_presets as $key => $preset): ?>
                    <div class="lsb-preset-card <?php echo $selected_type === $key ? 'selected' : ''; ?>" data-preset="<?php echo esc_attr($key); ?>">
                        <span class="dashicons <?php echo esc_attr($preset['icon']); ?>"></span>
                        <h3><?php echo esc_html($preset['name']); ?></h3>
                        <input type="radio" name="business_preset" value="<?php echo esc_attr($key); ?>" <?php checked($selected_type, $key); ?> style="display: none;">
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="lsb-wizard-actions">
                <div></div>
                <button type="submit" class="button button-primary">
                    <?php _e('Continue', LSB_TEXT_DOMAIN); ?>
                    <span class="dashicons dashicons-arrow-right-alt2"></span>
                </button>
            </div>
        </form>
        
        <script>
        jQuery(document).ready(function($) {
            $('.lsb-preset-card').on('click', function() {
                $('.lsb-preset-card').removeClass('selected');
                $(this).addClass('selected');
                $(this).find('input[type="radio"]').prop('checked', true);
            });
        });
        </script>
        <?php
    }
    
    /**
     * Render step 2: Business information
     */
    private static function render_step_business_info() {
        $business = get_option('lsb_business', array());
        ?>
        <form method="post" action="">
            <?php wp_nonce_field('lsb_setup_step2', 'lsb_nonce'); ?>
            <input type="hidden" name="step" value="2">
            
            <h2><?php _e('Tell us about your business', LSB_TEXT_DOMAIN); ?></h2>
            <p><?php _e('This information will be used for your local SEO schema markup and booking confirmations.', LSB_TEXT_DOMAIN); ?></p>
            
            <div class="lsb-form-grid">
                <div class="lsb-form-field">
                    <label for="business_name"><?php _e('Business Name *', LSB_TEXT_DOMAIN); ?></label>
                    <input type="text" id="business_name" name="business_name" value="<?php echo esc_attr($business['name'] ?? get_bloginfo('name')); ?>" required>
                </div>
                
                <div class="lsb-form-field">
                    <label for="business_phone"><?php _e('Phone Number *', LSB_TEXT_DOMAIN); ?></label>
                    <input type="tel" id="business_phone" name="business_phone" value="<?php echo esc_attr($business['phone'] ?? ''); ?>" required>
                </div>
                
                <div class="lsb-form-field">
                    <label for="business_email"><?php _e('Email Address *', LSB_TEXT_DOMAIN); ?></label>
                    <input type="email" id="business_email" name="business_email" value="<?php echo esc_attr($business['email'] ?? get_option('admin_email')); ?>" required>
                </div>
                
                <div class="lsb-form-field">
                    <label for="business_url"><?php _e('Website URL', LSB_TEXT_DOMAIN); ?></label>
                    <input type="url" id="business_url" name="business_url" value="<?php echo esc_attr($business['url'] ?? home_url()); ?>">
                </div>
            </div>
            
            <h3><?php _e('Business Address', LSB_TEXT_DOMAIN); ?></h3>
            <div class="lsb-form-grid">
                <div class="lsb-form-field">
                    <label for="address_street"><?php _e('Street Address *', LSB_TEXT_DOMAIN); ?></label>
                    <input type="text" id="address_street" name="address_street" value="<?php echo esc_attr($business['address']['street'] ?? ''); ?>" required>
                </div>
                
                <div class="lsb-form-field">
                    <label for="address_city"><?php _e('City *', LSB_TEXT_DOMAIN); ?></label>
                    <input type="text" id="address_city" name="address_city" value="<?php echo esc_attr($business['address']['city'] ?? ''); ?>" required>
                </div>
                
                <div class="lsb-form-field">
                    <label for="address_region"><?php _e('State/Region *', LSB_TEXT_DOMAIN); ?></label>
                    <input type="text" id="address_region" name="address_region" value="<?php echo esc_attr($business['address']['region'] ?? ''); ?>" required>
                </div>
                
                <div class="lsb-form-field">
                    <label for="address_postal_code"><?php _e('Postal Code *', LSB_TEXT_DOMAIN); ?></label>
                    <input type="text" id="address_postal_code" name="address_postal_code" value="<?php echo esc_attr($business['address']['postal_code'] ?? ''); ?>" required>
                </div>
                
                <div class="lsb-form-field">
                    <label for="address_country"><?php _e('Country *', LSB_TEXT_DOMAIN); ?></label>
                    <select id="address_country" name="address_country" required>
                        <option value=""><?php _e('Select Country', LSB_TEXT_DOMAIN); ?></option>
                        <?php
                        $countries = array(
                            'US' => 'United States',
                            'CA' => 'Canada',
                            'GB' => 'United Kingdom',
                            'AU' => 'Australia',
                            'DE' => 'Germany',
                            'FR' => 'France',
                            'IT' => 'Italy',
                            'ES' => 'Spain',
                            'NL' => 'Netherlands',
                            'SE' => 'Sweden',
                            'NO' => 'Norway',
                            'DK' => 'Denmark',
                            'FI' => 'Finland'
                        );
                        $selected_country = $business['address']['country'] ?? 'US';
                        
                        foreach ($countries as $code => $name) {
                            echo '<option value="' . esc_attr($code) . '"' . selected($selected_country, $code, false) . '>' . esc_html($name) . '</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>
            
            <div class="lsb-wizard-actions">
                <a href="<?php echo admin_url('admin.php?page=local-schema-booking&step=1'); ?>" class="button">
                    <span class="dashicons dashicons-arrow-left-alt2"></span>
                    <?php _e('Back', LSB_TEXT_DOMAIN); ?>
                </a>
                <button type="submit" class="button button-primary">
                    <?php _e('Continue', LSB_TEXT_DOMAIN); ?>
                    <span class="dashicons dashicons-arrow-right-alt2"></span>
                </button>
            </div>
        </form>
        <?php
    }
    
    /**
     * Render step 3: Business hours
     */
    private static function render_step_business_hours() {
        $business = get_option('lsb_business', array());
        $hours = $business['hours'] ?? array();
        
        $days = array(
            'monday' => __('Monday', LSB_TEXT_DOMAIN),
            'tuesday' => __('Tuesday', LSB_TEXT_DOMAIN),
            'wednesday' => __('Wednesday', LSB_TEXT_DOMAIN),
            'thursday' => __('Thursday', LSB_TEXT_DOMAIN),
            'friday' => __('Friday', LSB_TEXT_DOMAIN),
            'saturday' => __('Saturday', LSB_TEXT_DOMAIN),
            'sunday' => __('Sunday', LSB_TEXT_DOMAIN)
        );
        ?>
        <form method="post" action="">
            <?php wp_nonce_field('lsb_setup_step3', 'lsb_nonce'); ?>
            <input type="hidden" name="step" value="3">
            
            <h2><?php _e('When are you open?', LSB_TEXT_DOMAIN); ?></h2>
            <p><?php _e('Set your business hours. This helps customers know when they can book appointments.', LSB_TEXT_DOMAIN); ?></p>
            
            <div class="lsb-hours-container">
                <?php foreach ($days as $day => $label): 
                    $day_hours = $hours[$day] ?? array('open' => '09:00', 'close' => '17:00', 'closed' => false);
                ?>
                    <div class="lsb-hours-grid">
                        <label><?php echo esc_html($label); ?></label>
                        <input type="time" name="hours[<?php echo $day; ?>][open]" value="<?php echo esc_attr($day_hours['open']); ?>" <?php echo $day_hours['closed'] ? 'disabled' : ''; ?>>
                        <input type="time" name="hours[<?php echo $day; ?>][close]" value="<?php echo esc_attr($day_hours['close']); ?>" <?php echo $day_hours['closed'] ? 'disabled' : ''; ?>>
                        <label>
                            <input type="checkbox" name="hours[<?php echo $day; ?>][closed]" value="1" <?php checked($day_hours['closed']); ?>>
                            <?php _e('Closed', LSB_TEXT_DOMAIN); ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="lsb-wizard-actions">
                <a href="<?php echo admin_url('admin.php?page=local-schema-booking&step=2'); ?>" class="button">
                    <span class="dashicons dashicons-arrow-left-alt2"></span>
                    <?php _e('Back', LSB_TEXT_DOMAIN); ?>
                </a>
                <button type="submit" class="button button-primary">
                    <?php _e('Continue', LSB_TEXT_DOMAIN); ?>
                    <span class="dashicons dashicons-arrow-right-alt2"></span>
                </button>
            </div>
        </form>
        
        <script>
        jQuery(document).ready(function($) {
            $('input[type="checkbox"]').on('change', function() {
                var $row = $(this).closest('.lsb-hours-grid');
                var $timeInputs = $row.find('input[type="time"]');
                
                if ($(this).is(':checked')) {
                    $timeInputs.prop('disabled', true);
                } else {
                    $timeInputs.prop('disabled', false);
                }
            });
        });
        </script>
        <?php
    }
    
    /**
     * Render step 4: First service
     */
    private static function render_step_first_service() {
        $business = get_option('lsb_business', array());
        $preset = $business['preset'] ?? 'generic';
        $preset_info = self::$business_presets[$preset] ?? self::$business_presets['generic'];
        ?>
        <form method="post" action="">
            <?php wp_nonce_field('lsb_setup_step4', 'lsb_nonce'); ?>
            <input type="hidden" name="step" value="4">
            
            <h2><?php _e('Create your first service', LSB_TEXT_DOMAIN); ?></h2>
            <p><?php _e('Add a service that customers can book. You can add more services later.', LSB_TEXT_DOMAIN); ?></p>
            
            <div class="lsb-form-grid">
                <div class="lsb-form-field">
                    <label for="service_name"><?php _e('Service Name *', LSB_TEXT_DOMAIN); ?></label>
                    <input type="text" id="service_name" name="service_name" value="<?php echo esc_attr($preset_info['default_services'][0] ?? ''); ?>" required>
                    <p class="description"><?php _e('e.g., Haircut, Consultation, Repair', LSB_TEXT_DOMAIN); ?></p>
                </div>
                
                <div class="lsb-form-field">
                    <label for="service_duration"><?php _e('Duration (minutes) *', LSB_TEXT_DOMAIN); ?></label>
                    <select id="service_duration" name="service_duration" required>
                        <option value="15">15 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                        <option value="30" selected>30 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                        <option value="45">45 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                        <option value="60">1 <?php _e('hour', LSB_TEXT_DOMAIN); ?></option>
                        <option value="90">1.5 <?php _e('hours', LSB_TEXT_DOMAIN); ?></option>
                        <option value="120">2 <?php _e('hours', LSB_TEXT_DOMAIN); ?></option>
                    </select>
                    <p class="description"><?php _e('How long does this service take?', LSB_TEXT_DOMAIN); ?></p>
                </div>
                
                <div class="lsb-form-field">
                    <label for="service_buffer"><?php _e('Buffer Time (minutes)', LSB_TEXT_DOMAIN); ?></label>
                    <select id="service_buffer" name="service_buffer">
                        <option value="0">0 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                        <option value="15" selected>15 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                        <option value="30">30 <?php _e('minutes', LSB_TEXT_DOMAIN); ?></option>
                    </select>
                    <p class="description"><?php _e('Time between appointments for cleanup/preparation', LSB_TEXT_DOMAIN); ?></p>
                </div>
            </div>
            
            <div class="lsb-wizard-actions">
                <a href="<?php echo admin_url('admin.php?page=local-schema-booking&step=3'); ?>" class="button">
                    <span class="dashicons dashicons-arrow-left-alt2"></span>
                    <?php _e('Back', LSB_TEXT_DOMAIN); ?>
                </a>
                <button type="submit" class="button button-primary">
                    <?php _e('Complete Setup', LSB_TEXT_DOMAIN); ?>
                    <span class="dashicons dashicons-yes"></span>
                </button>
            </div>
        </form>
        <?php
    }
    
    /**
     * Handle form submissions
     */
    private static function handle_form_submission() {
        $step = absint($_POST['step'] ?? 1);
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['lsb_nonce'] ?? '', "lsb_setup_step{$step}")) {
            wp_die(__('Security check failed', LSB_TEXT_DOMAIN));
        }
        
        $business = get_option('lsb_business', array());
        
        switch ($step) {
            case 1:
                // Validate business preset selection
                $preset = sanitize_text_field($_POST['business_preset'] ?? '');
                if (empty($preset) || !isset(self::$business_presets[$preset])) {
                    wp_die(__('Please select a valid business type', LSB_TEXT_DOMAIN));
                }
                
                $business['preset'] = $preset;
                $preset_info = self::$business_presets[$preset];
                $business['type'] = $preset_info['schema_type'];
                
                update_option('lsb_business', $business);
                wp_redirect(admin_url('admin.php?page=local-schema-booking&step=2'));
                break;
                
            case 2:
                // Validate required fields
                $required_fields = array('business_name', 'business_phone', 'business_email', 'address_street', 'address_city', 'address_region', 'address_postal_code', 'address_country');
                foreach ($required_fields as $field) {
                    if (empty($_POST[$field])) {
                        wp_die(sprintf(__('Field %s is required', LSB_TEXT_DOMAIN), $field));
                    }
                }
                
                // Validate email
                $email = sanitize_email($_POST['business_email']);
                if (!is_email($email)) {
                    wp_die(__('Please enter a valid email address', LSB_TEXT_DOMAIN));
                }
                
                $business['name'] = sanitize_text_field($_POST['business_name']);
                $business['phone'] = sanitize_text_field($_POST['business_phone']);
                $business['email'] = $email;
                $business['url'] = !empty($_POST['business_url']) ? esc_url_raw($_POST['business_url']) : home_url();
                $business['address'] = array(
                    'street' => sanitize_text_field($_POST['address_street']),
                    'city' => sanitize_text_field($_POST['address_city']),
                    'region' => sanitize_text_field($_POST['address_region']),
                    'postal_code' => sanitize_text_field($_POST['address_postal_code']),
                    'country' => sanitize_text_field($_POST['address_country'])
                );
                
                update_option('lsb_business', $business);
                wp_redirect(admin_url('admin.php?page=local-schema-booking&step=3'));
                break;
                
            case 3:
                $hours = array();
                $days = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');
                
                foreach ($days as $day) {
                    $is_closed = !empty($_POST['hours'][$day]['closed']);
                    $open_time = sanitize_text_field($_POST['hours'][$day]['open'] ?? '09:00');
                    $close_time = sanitize_text_field($_POST['hours'][$day]['close'] ?? '17:00');
                    
                    // Validate time format
                    if (!$is_closed) {
                        if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $open_time) || 
                            !preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $close_time)) {
                            wp_die(__('Please enter valid times in HH:MM format', LSB_TEXT_DOMAIN));
                        }
                        
                        // Validate that close time is after open time
                        if (strtotime($close_time) <= strtotime($open_time)) {
                            wp_die(__('Closing time must be after opening time', LSB_TEXT_DOMAIN));
                        }
                    }
                    
                    $hours[$day] = array(
                        'open' => $open_time,
                        'close' => $close_time,
                        'closed' => $is_closed
                    );
                }
                
                $business['hours'] = $hours;
                update_option('lsb_business', $business);
                wp_redirect(admin_url('admin.php?page=local-schema-booking&step=4'));
                break;
                
            case 4:
                // Validate service data
                $service_name = sanitize_text_field($_POST['service_name'] ?? '');
                $service_duration = absint($_POST['service_duration'] ?? 30);
                $service_buffer = absint($_POST['service_buffer'] ?? 0);
                
                if (empty($service_name)) {
                    wp_die(__('Service name is required', LSB_TEXT_DOMAIN));
                }
                
                if ($service_duration < 15 || $service_duration > 480) {
                    wp_die(__('Service duration must be between 15 minutes and 8 hours', LSB_TEXT_DOMAIN));
                }
                
                // Create the first service
                global $wpdb;
                $services_table = LSB_Database::get_services_table();
                
                $result = $wpdb->insert(
                    $services_table,
                    array(
                        'name' => $service_name,
                        'duration_minutes' => $service_duration,
                        'buffer_minutes' => $service_buffer,
                        'active' => 1,
                        'sort_order' => 1
                    ),
                    array('%s', '%d', '%d', '%d', '%d')
                );
                
                if ($result === false) {
                    wp_die(__('Error creating service. Please try again.', LSB_TEXT_DOMAIN));
                }
                
                // Mark setup as completed
                $business['setup_completed'] = true;
                $business['setup_date'] = current_time('mysql');
                update_option('lsb_business', $business);
                
                // Clear any setup-related transients
                delete_transient('lsb_show_setup_wizard');
                
                // Redirect to completion page
                wp_redirect(admin_url('admin.php?page=local-schema-booking&setup=complete'));
                break;
        }
        
        exit;
    }
    
    /**
     * Render settings page (after setup completion)
     */
    private static function render_settings_page() {
        $business = get_option('lsb_business', array());
        
        if (isset($_GET['setup']) && $_GET['setup'] === 'complete') {
            self::render_setup_complete();
            return;
        }
        ?>
        <h1><?php _e('Local Schema & Booking Settings', LSB_TEXT_DOMAIN); ?></h1>
        
        <div class="lsb-settings-grid">
            <div class="lsb-settings-main">
                <div class="lsb-card">
                    <h2><?php _e('Business Information', LSB_TEXT_DOMAIN); ?></h2>
                    <p><strong><?php _e('Name:', LSB_TEXT_DOMAIN); ?></strong> <?php echo esc_html($business['name']); ?></p>
                    <p><strong><?php _e('Phone:', LSB_TEXT_DOMAIN); ?></strong> <?php echo esc_html($business['phone']); ?></p>
                    <p><strong><?php _e('Email:', LSB_TEXT_DOMAIN); ?></strong> <?php echo esc_html($business['email']); ?></p>
                    <p><strong><?php _e('Address:', LSB_TEXT_DOMAIN); ?></strong> 
                        <?php 
                        $address = $business['address'];
                        echo esc_html($address['street'] . ', ' . $address['city'] . ', ' . $address['region'] . ' ' . $address['postal_code']);
                        ?>
                    </p>
                    <a href="<?php echo admin_url('admin.php?page=local-schema-booking&step=2'); ?>" class="button">
                        <?php _e('Edit Business Info', LSB_TEXT_DOMAIN); ?>
                    </a>
                </div>
                
                <div class="lsb-card">
                    <h2><?php _e('Schema Status', LSB_TEXT_DOMAIN); ?></h2>
                    <p class="lsb-status-success">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php _e('JSON-LD schema is active on your site', LSB_TEXT_DOMAIN); ?>
                    </p>
                    <p><?php _e('Your LocalBusiness schema markup is being automatically added to your website pages.', LSB_TEXT_DOMAIN); ?></p>
                    
                    <div class="lsb-schema-actions">
                        <button type="button" class="button" id="lsb-preview-schema">
                            <?php _e('Preview Schema', LSB_TEXT_DOMAIN); ?>
                        </button>
                        <a href="https://search.google.com/test/rich-results" target="_blank" class="button">
                            <?php _e('Test with Google', LSB_TEXT_DOMAIN); ?>
                            <span class="dashicons dashicons-external"></span>
                        </a>
                    </div>
                    
                    <div id="lsb-schema-preview" style="display: none;">
                        <h4><?php _e('Generated Schema Markup', LSB_TEXT_DOMAIN); ?></h4>
                        <pre id="lsb-schema-code" style="background: #f1f1f1; padding: 15px; border-radius: 4px; font-size: 12px; max-height: 400px; overflow-y: auto;"></pre>
                        <p class="description">
                            <?php _e('This is the JSON-LD schema markup that will be added to your website pages.', LSB_TEXT_DOMAIN); ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="lsb-settings-sidebar">
                <div class="lsb-card">
                    <h3><?php _e('Quick Actions', LSB_TEXT_DOMAIN); ?></h3>
                    <ul class="lsb-quick-actions">
                        <li><a href="<?php echo admin_url('admin.php?page=lsb-services'); ?>"><?php _e('Manage Services', LSB_TEXT_DOMAIN); ?></a></li>
                        <li><a href="<?php echo admin_url('admin.php?page=lsb-bookings'); ?>"><?php _e('View Bookings', LSB_TEXT_DOMAIN); ?></a></li>
                        <li><a href="<?php echo admin_url('admin.php?page=lsb-schedule'); ?>"><?php _e('Today\'s Schedule', LSB_TEXT_DOMAIN); ?></a></li>
                    </ul>
                </div>
                
                <div class="lsb-card">
                    <h3><?php _e('Add Booking Widget', LSB_TEXT_DOMAIN); ?></h3>
                    <p><?php _e('Use the Gutenberg block or shortcode:', LSB_TEXT_DOMAIN); ?></p>
                    <code>[lsb_booking]</code>
                    <button type="button" class="button button-small lsb-copy-shortcode" data-clipboard-text="[lsb_booking]">
                        <?php _e('Copy Shortcode', LSB_TEXT_DOMAIN); ?>
                    </button>
                </div>
            </div>
        </div>
        
        <style>
        .lsb-settings-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }
        
        .lsb-card {
            background: #fff;
            border: 1px solid #e2e4e7;
            border-radius: 4px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .lsb-card h2,
        .lsb-card h3 {
            margin-top: 0;
        }
        
        .lsb-status-success {
            color: #46b450;
            font-weight: 500;
        }
        
        .lsb-status-success .dashicons {
            margin-right: 5px;
        }
        
        .lsb-quick-actions {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .lsb-quick-actions li {
            margin-bottom: 10px;
        }
        
        .lsb-quick-actions a {
            text-decoration: none;
            color: #0073aa;
        }
        
        .lsb-quick-actions a:hover {
            text-decoration: underline;
        }
        </style>
        <?php
    }
    
    /**
     * Render setup completion page
     */
    private static function render_setup_complete() {
        ?>
        <div class="lsb-setup-complete">
            <div class="lsb-success-message">
                <span class="dashicons dashicons-yes-alt"></span>
                <h1><?php _e('Setup Complete!', LSB_TEXT_DOMAIN); ?></h1>
                <p><?php _e('Your Local SEO Schema + Booking plugin is now configured and ready to use.', LSB_TEXT_DOMAIN); ?></p>
            </div>
            
            <div class="lsb-next-steps">
                <h2><?php _e('What\'s Next?', LSB_TEXT_DOMAIN); ?></h2>
                
                <div class="lsb-steps-grid">
                    <div class="lsb-step-card">
                        <span class="dashicons dashicons-admin-page"></span>
                        <h3><?php _e('Add Booking Widget', LSB_TEXT_DOMAIN); ?></h3>
                        <p><?php _e('Add the booking form to your pages using the Gutenberg block or shortcode.', LSB_TEXT_DOMAIN); ?></p>
                        <code>[lsb_booking]</code>
                        <button type="button" class="button button-small lsb-copy-shortcode" data-clipboard-text="[lsb_booking]">
                            <?php _e('Copy Shortcode', LSB_TEXT_DOMAIN); ?>
                        </button>
                    </div>
                    
                    <div class="lsb-step-card">
                        <span class="dashicons dashicons-products"></span>
                        <h3><?php _e('Manage Services', LSB_TEXT_DOMAIN); ?></h3>
                        <p><?php _e('Add more services or edit existing ones.', LSB_TEXT_DOMAIN); ?></p>
                        <a href="<?php echo admin_url('admin.php?page=lsb-services'); ?>" class="button button-primary">
                            <?php _e('Manage Services', LSB_TEXT_DOMAIN); ?>
                        </a>
                    </div>
                    
                    <div class="lsb-step-card">
                        <span class="dashicons dashicons-calendar-alt"></span>
                        <h3><?php _e('View Schedule', LSB_TEXT_DOMAIN); ?></h3>
                        <p><?php _e('Check your daily schedule and manage bookings.', LSB_TEXT_DOMAIN); ?></p>
                        <a href="<?php echo admin_url('admin.php?page=lsb-schedule'); ?>" class="button button-primary">
                            <?php _e('View Schedule', LSB_TEXT_DOMAIN); ?>
                        </a>
                    </div>
                </div>
                
                <div class="lsb-schema-status">
                    <h3><?php _e('Schema Status', LSB_TEXT_DOMAIN); ?></h3>
                    <p class="lsb-status-success">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php _e('LocalBusiness JSON-LD schema is now active on your site', LSB_TEXT_DOMAIN); ?>
                    </p>
                    <p><?php _e('You can test your schema markup using Google\'s Rich Results Test tool.', LSB_TEXT_DOMAIN); ?></p>
                    <a href="https://search.google.com/test/rich-results" target="_blank" class="button">
                        <?php _e('Test Schema Markup', LSB_TEXT_DOMAIN); ?>
                        <span class="dashicons dashicons-external"></span>
                    </a>
                </div>
            </div>
        </div>
        
        <style>
        .lsb-setup-complete {
            max-width: 800px;
            margin: 20px auto;
        }
        
        .lsb-success-message {
            text-align: center;
            background: #fff;
            border: 1px solid #e2e4e7;
            border-radius: 8px;
            padding: 40px;
            margin-bottom: 30px;
        }
        
        .lsb-success-message .dashicons {
            font-size: 64px;
            width: 64px;
            height: 64px;
            color: #46b450;
            margin-bottom: 20px;
        }
        
        .lsb-success-message h1 {
            color: #46b450;
            margin-bottom: 10px;
        }
        
        .lsb-next-steps {
            background: #fff;
            border: 1px solid #e2e4e7;
            border-radius: 8px;
            padding: 30px;
        }
        
        .lsb-steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        
        .lsb-step-card {
            border: 1px solid #e2e4e7;
            border-radius: 4px;
            padding: 20px;
            text-align: center;
        }
        
        .lsb-step-card .dashicons {
            font-size: 48px;
            width: 48px;
            height: 48px;
            color: #0073aa;
            margin-bottom: 15px;
        }
        
        .lsb-step-card h3 {
            margin: 0 0 10px 0;
        }
        
        .lsb-step-card code {
            display: block;
            margin: 10px 0;
            padding: 5px;
            background: #f1f1f1;
            border-radius: 3px;
        }
        
        .lsb-schema-status {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e4e7;
        }
        
        .lsb-status-success {
            color: #46b450;
            font-weight: 500;
        }
        
        .lsb-status-success .dashicons {
            margin-right: 5px;
        }
        </style>
        <?php
    }
}
