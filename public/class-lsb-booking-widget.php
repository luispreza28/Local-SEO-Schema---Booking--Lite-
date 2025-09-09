<?php
/**
 * Booking widget functionality
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Booking_Widget class
 */
class LSB_Booking_Widget {
    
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
        // Constructor
    }
    
    /**
     * Render booking widget
     */
    public function render_widget($atts = array()) {
        // Check if setup is completed
        $business = get_option('lsb_business', array());
        if (empty($business['setup_completed'])) {
            return '<p>' . __('Booking system is not yet configured.', LSB_TEXT_DOMAIN) . '</p>';
        }
        
        // Get active services
        $services = LSB_Services::get_instance()->get_active_services();
        if (empty($services)) {
            return '<p>' . __('No services available for booking.', LSB_TEXT_DOMAIN) . '</p>';
        }
        
        // Parse attributes
        $atts = shortcode_atts(array(
            'service' => '',
            'title' => __('Book an Appointment', LSB_TEXT_DOMAIN),
            'button_text' => __('Book Appointment', LSB_TEXT_DOMAIN),
            'success_message' => __('Thank you! Your booking request has been submitted.', LSB_TEXT_DOMAIN)
        ), $atts);
        
        // Generate unique widget ID
        $widget_id = 'lsb-widget-' . uniqid();
        
        ob_start();
        ?>
        <div class="lsb-booking-widget" id="<?php echo esc_attr($widget_id); ?>">
            <h3><?php echo esc_html($atts['title']); ?></h3>
            
            <form class="lsb-booking-form" method="post">
                <?php wp_nonce_field('lsb_booking', 'lsb_booking_nonce'); ?>
                
                <div class="lsb-form-field">
                    <label for="<?php echo $widget_id; ?>_service"><?php _e('Service', LSB_TEXT_DOMAIN); ?> *</label>
                    <select id="<?php echo $widget_id; ?>_service" name="service_id" class="lsb-service-select" required>
                        <option value=""><?php _e('Select a service', LSB_TEXT_DOMAIN); ?></option>
                        <?php foreach ($services as $service): ?>
                            <option value="<?php echo esc_attr($service->id); ?>" 
                                    <?php selected($atts['service'], $service->id); ?>
                                    data-duration="<?php echo esc_attr($service->duration_minutes); ?>">
                                <?php echo esc_html($service->name); ?> (<?php echo esc_html($service->duration_minutes); ?> <?php _e('min', LSB_TEXT_DOMAIN); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="lsb-form-field">
                    <label for="<?php echo $widget_id; ?>_date"><?php _e('Date', LSB_TEXT_DOMAIN); ?> *</label>
                    <input type="date" id="<?php echo $widget_id; ?>_date" name="booking_date" class="lsb-date-input" required>
                </div>
                
                <div class="lsb-form-field">
                    <label><?php _e('Available Times', LSB_TEXT_DOMAIN); ?> *</label>
                    <div class="lsb-time-slots"></div>
                    <input type="hidden" name="selected_time" class="lsb-selected-time">
                </div>
                
                <div class="lsb-form-field">
                    <label for="<?php echo $widget_id; ?>_name"><?php _e('Your Name', LSB_TEXT_DOMAIN); ?> <span class="required" aria-label="<?php esc_attr_e('Required field', LSB_TEXT_DOMAIN); ?>">*</span></label>
                    <input type="text" id="<?php echo $widget_id; ?>_name" name="customer_name" required
                           aria-describedby="<?php echo $widget_id; ?>_name_help"
                           autocomplete="name"
                           placeholder="<?php esc_attr_e('Enter your full name', LSB_TEXT_DOMAIN); ?>">
                    <div id="<?php echo $widget_id; ?>_name_help" class="lsb-field-help" aria-live="polite"></div>
                </div>
                
                <div class="lsb-form-field">
                    <label for="<?php echo $widget_id; ?>_email"><?php _e('Email Address', LSB_TEXT_DOMAIN); ?> <span class="required" aria-label="<?php esc_attr_e('Required field', LSB_TEXT_DOMAIN); ?>">*</span></label>
                    <input type="email" id="<?php echo $widget_id; ?>_email" name="customer_email" required
                           aria-describedby="<?php echo $widget_id; ?>_email_help"
                           autocomplete="email"
                           placeholder="<?php esc_attr_e('Enter your email address', LSB_TEXT_DOMAIN); ?>">
                    <div id="<?php echo $widget_id; ?>_email_help" class="lsb-field-help" aria-live="polite"></div>
                </div>
                
                <?php
                $settings = get_option('lsb_settings', array());
                if (!empty($settings['enable_phone'])):
                ?>
                <div class="lsb-form-field">
                    <label for="<?php echo $widget_id; ?>_phone"><?php _e('Phone Number', LSB_TEXT_DOMAIN); ?></label>
                    <input type="tel" id="<?php echo $widget_id; ?>_phone" name="customer_phone"
                           aria-describedby="<?php echo $widget_id; ?>_phone_help"
                           autocomplete="tel"
                           placeholder="<?php esc_attr_e('Enter your phone number (optional)', LSB_TEXT_DOMAIN); ?>">
                    <div id="<?php echo $widget_id; ?>_phone_help" class="lsb-field-help"><?php _e('Optional: We may call to confirm your appointment', LSB_TEXT_DOMAIN); ?></div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($settings['enable_notes'])): ?>
                <div class="lsb-form-field">
                    <label for="<?php echo $widget_id; ?>_notes"><?php _e('Additional Notes', LSB_TEXT_DOMAIN); ?></label>
                    <textarea id="<?php echo $widget_id; ?>_notes" name="notes" rows="3"
                              aria-describedby="<?php echo $widget_id; ?>_notes_help"
                              placeholder="<?php esc_attr_e('Any special requests or notes for your appointment (optional)', LSB_TEXT_DOMAIN); ?>"></textarea>
                    <div id="<?php echo $widget_id; ?>_notes_help" class="lsb-field-help"><?php _e('Optional: Add any special requests or requirements', LSB_TEXT_DOMAIN); ?></div>
                </div>
                <?php endif; ?>
                
                <!-- Honeypot field -->
                <?php if (!empty($settings['honeypot_enabled'])): ?>
                <div class="lsb-honeypot" style="display: none;">
                    <label for="<?php echo $widget_id; ?>_website"><?php _e('Website', LSB_TEXT_DOMAIN); ?></label>
                    <input type="text" id="<?php echo $widget_id; ?>_website" name="website" tabindex="-1" autocomplete="off">
                </div>
                <?php endif; ?>
                
                <div class="lsb-messages"></div>
                
                <div class="lsb-form-field">
                    <button type="submit" class="lsb-submit-button">
                        <?php echo esc_html($atts['button_text']); ?>
                    </button>
                </div>
            </form>
        </div>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var widget = document.getElementById('<?php echo $widget_id; ?>');
            if (widget) {
                initBookingWidget(widget);
            }
        });
        
        function initBookingWidget(widget) {
            var serviceSelect = widget.querySelector('.lsb-service-select');
            var dateInput = widget.querySelector('.lsb-date-input');
            var timeSlotsContainer = widget.querySelector('.lsb-time-slots');
            var selectedTimeInput = widget.querySelector('.lsb-selected-time');
            var form = widget.querySelector('.lsb-booking-form');
            var messagesContainer = widget.querySelector('.lsb-messages');
            
            // Set minimum date to tomorrow
            var today = new Date();
            var tomorrow = new Date(today);
            tomorrow.setDate(tomorrow.getDate() + 1);
            dateInput.min = tomorrow.toISOString().split('T')[0];
            
            // Set maximum date (30 days from now by default)
            var maxDate = new Date(today);
            maxDate.setDate(maxDate.getDate() + 30);
            dateInput.max = maxDate.toISOString().split('T')[0];
            
            // Load times when service or date changes
            serviceSelect.addEventListener('change', loadAvailableTimes);
            dateInput.addEventListener('change', loadAvailableTimes);
            
            // Handle form submission
            form.addEventListener('submit', handleFormSubmit);
            
            function loadAvailableTimes() {
                var serviceId = serviceSelect.value;
                var date = dateInput.value;
                
                if (!serviceId || !date) {
                    timeSlotsContainer.innerHTML = '';
                    selectedTimeInput.value = '';
                    return;
                }
                
                timeSlotsContainer.innerHTML = '<div class="lsb-loading"><?php _e('Loading available times...', LSB_TEXT_DOMAIN); ?></div>';
                
                var url = '<?php echo rest_url('lsb/v1/availability'); ?>?service=' + encodeURIComponent(serviceId) + '&date=' + encodeURIComponent(date);
                
                fetch(url, {
                    method: 'GET',
                    headers: {
                        'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.times && data.times.length > 0) {
                        displayTimeSlots(data.times);
                    } else {
                        timeSlotsContainer.innerHTML = '<div class="lsb-no-times"><?php _e('No times available for this date', LSB_TEXT_DOMAIN); ?></div>';
                    }
                })
                .catch(error => {
                    console.error('Error loading times:', error);
                    timeSlotsContainer.innerHTML = '<div class="lsb-error"><?php _e('Error loading available times', LSB_TEXT_DOMAIN); ?></div>';
                });
            }
            
            function displayTimeSlots(times) {
                var slotsHtml = '';
                times.forEach(function(time) {
                    slotsHtml += '<button type="button" class="lsb-time-slot" data-time="' + time + '">' + formatTime(time) + '</button>';
                });
                timeSlotsContainer.innerHTML = slotsHtml;
                
                // Add click handlers
                timeSlotsContainer.querySelectorAll('.lsb-time-slot').forEach(function(slot) {
                    slot.addEventListener('click', function() {
                        // Remove selection from other slots
                        timeSlotsContainer.querySelectorAll('.lsb-time-slot').forEach(function(s) {
                            s.classList.remove('selected');
                        });
                        
                        // Select this slot
                        this.classList.add('selected');
                        selectedTimeInput.value = this.getAttribute('data-time');
                    });
                });
            }
            
            function formatTime(time24) {
                var parts = time24.split(':');
                var hours = parseInt(parts[0], 10);
                var minutes = parts[1];
                var ampm = hours >= 12 ? 'PM' : 'AM';
                
                hours = hours % 12;
                hours = hours ? hours : 12;
                
                return hours + ':' + minutes + ' ' + ampm;
            }
            
            function handleFormSubmit(e) {
                e.preventDefault();
                
                // Clear previous messages
                messagesContainer.innerHTML = '';
                
                // Validate required fields
                if (!serviceSelect.value) {
                    showError('<?php _e('Please select a service', LSB_TEXT_DOMAIN); ?>');
                    return;
                }
                
                if (!dateInput.value) {
                    showError('<?php _e('Please select a date', LSB_TEXT_DOMAIN); ?>');
                    return;
                }
                
                if (!selectedTimeInput.value) {
                    showError('<?php _e('Please select a time', LSB_TEXT_DOMAIN); ?>');
                    return;
                }
                
                // Prepare form data
                var formData = new FormData(form);
                var submitButton = form.querySelector('.lsb-submit-button');
                var originalText = submitButton.textContent;
                
                // Show loading state
                submitButton.disabled = true;
                submitButton.textContent = '<?php _e('Submitting...', LSB_TEXT_DOMAIN); ?>';
                
                // Create booking data
                var bookingData = {
                    service_id: formData.get('service_id'),
                    customer_name: formData.get('customer_name'),
                    customer_email: formData.get('customer_email'),
                    customer_phone: formData.get('customer_phone') || '',
                    start: formData.get('booking_date') + 'T' + formData.get('selected_time'),
                    notes: formData.get('notes') || ''
                };
                
                // Check honeypot
                if (formData.get('website')) {
                    showError('<?php _e('Spam detected', LSB_TEXT_DOMAIN); ?>');
                    submitButton.disabled = false;
                    submitButton.textContent = originalText;
                    return;
                }
                
                // Submit booking
                fetch('<?php echo rest_url('lsb/v1/bookings'); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
                    },
                    body: JSON.stringify(bookingData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess('<?php echo esc_js($atts['success_message']); ?>');
                        form.reset();
                        timeSlotsContainer.innerHTML = '';
                        selectedTimeInput.value = '';
                    } else {
                        showError(data.error || '<?php _e('An error occurred. Please try again.', LSB_TEXT_DOMAIN); ?>');
                    }
                })
                .catch(error => {
                    console.error('Booking error:', error);
                    showError('<?php _e('An error occurred. Please try again.', LSB_TEXT_DOMAIN); ?>');
                })
                .finally(() => {
                    submitButton.disabled = false;
                    submitButton.textContent = originalText;
                });
            }
            
            function showError(message) {
                messagesContainer.innerHTML = '<div class="lsb-error-message">' + message + '</div>';
            }
            
            function showSuccess(message) {
                messagesContainer.innerHTML = '<div class="lsb-success-message">' + message + '</div>';
            }
        }
        </script>
        <?php
        
        return ob_get_clean();
    }
}
