<?php
/**
 * Email notifications
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Email class
 */
class LSB_Email {
    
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
        add_filter('wp_mail_from', array($this, 'set_from_email'));
        add_filter('wp_mail_from_name', array($this, 'set_from_name'));
    }
    
    /**
     * Send booking notifications to both owner and customer
     */
    public function send_booking_notifications($booking_id, $booking_data, $service) {
        $owner_sent = $this->send_owner_notification($booking_id, $booking_data, $service);
        $customer_sent = $this->send_customer_notification($booking_id, $booking_data, $service);
        
        return $owner_sent && $customer_sent;
    }
    
    /**
     * Send notification to business owner
     */
    public function send_owner_notification($booking_id, $booking_data, $service) {
        $business = get_option('lsb_business', array());
        $templates = get_option('lsb_email_templates', array());
        
        $owner_email = $business['email'] ?? get_option('admin_email');
        
        if (empty($owner_email)) {
            return false;
        }
        
        // Prepare email data
        $start_local = new DateTime($booking_data['start_utc']);
        $start_local->setTimezone(wp_timezone());
        
        $tokens = array(
            '{service}' => $service->name,
            '{date}' => $start_local->format(get_option('date_format')),
            '{time}' => $start_local->format(get_option('time_format')),
            '{name}' => $booking_data['customer_name'],
            '{email}' => $booking_data['customer_email'],
            '{phone}' => $booking_data['customer_phone'] ?: __('Not provided', LSB_TEXT_DOMAIN),
            '{notes}' => $booking_data['notes'] ?: __('None', LSB_TEXT_DOMAIN),
            '{business_name}' => $business['name'] ?? get_bloginfo('name'),
            '{booking_id}' => $booking_id,
            '{booking_hash}' => $booking_data['booking_hash']
        );
        
        // Get template
        $template = $templates['owner'] ?? $this->get_default_owner_template();
        
        $subject = $this->replace_tokens($template['subject'], $tokens);
        $body = $this->replace_tokens($template['body'], $tokens);
        
        // Add admin links
        $admin_url = admin_url('admin.php?page=lsb-bookings&booking=' . $booking_id);
        $body .= "\n\n" . sprintf(__('View booking in admin: %s', LSB_TEXT_DOMAIN), $admin_url);
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'Reply-To: ' . $booking_data['customer_email']
        );
        
        return wp_mail($owner_email, $subject, $this->format_email_html($body, $subject), $headers);
    }
    
    /**
     * Send confirmation to customer
     */
    public function send_customer_notification($booking_id, $booking_data, $service) {
        $business = get_option('lsb_business', array());
        $templates = get_option('lsb_email_templates', array());
        
        // Prepare email data
        $start_local = new DateTime($booking_data['start_utc']);
        $start_local->setTimezone(wp_timezone());
        
        $tokens = array(
            '{service}' => $service->name,
            '{date}' => $start_local->format(get_option('date_format')),
            '{time}' => $start_local->format(get_option('time_format')),
            '{name}' => $booking_data['customer_name'],
            '{email}' => $booking_data['customer_email'],
            '{phone}' => $booking_data['customer_phone'] ?: __('Not provided', LSB_TEXT_DOMAIN),
            '{notes}' => $booking_data['notes'] ?: __('None', LSB_TEXT_DOMAIN),
            '{business_name}' => $business['name'] ?? get_bloginfo('name'),
            '{business_phone}' => $business['phone'] ?? '',
            '{business_email}' => $business['email'] ?? get_option('admin_email'),
            '{booking_id}' => $booking_id,
            '{booking_hash}' => $booking_data['booking_hash']
        );
        
        // Get template
        $template = $templates['customer'] ?? $this->get_default_customer_template();
        
        $subject = $this->replace_tokens($template['subject'], $tokens);
        $body = $this->replace_tokens($template['body'], $tokens);
        
        // Add business contact info
        if (!empty($business['phone'])) {
            $body .= "\n\n" . sprintf(__('Contact us: %s', LSB_TEXT_DOMAIN), $business['phone']);
        }
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8'
        );
        
        return wp_mail($booking_data['customer_email'], $subject, $this->format_email_html($body, $subject), $headers);
    }
    
    /**
     * Replace tokens in email content
     */
    private function replace_tokens($content, $tokens) {
        return str_replace(array_keys($tokens), array_values($tokens), $content);
    }
    
    /**
     * Format email as HTML
     */
    private function format_email_html($body, $subject) {
        $business = get_option('lsb_business', array());
        $business_name = $business['name'] ?? get_bloginfo('name');
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . esc_html($subject) . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: #0073aa;
            color: #fff;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            background: #fff;
            padding: 30px;
            border: 1px solid #ddd;
            border-radius: 0 0 5px 5px;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            padding: 20px;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #eee;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>' . esc_html($business_name) . '</h1>
    </div>
    <div class="content">
        ' . wpautop($body) . '
    </div>
    <div class="footer">
        <p>' . sprintf(__('This email was sent by %s', LSB_TEXT_DOMAIN), esc_html($business_name)) . '</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Get default owner email template
     */
    private function get_default_owner_template() {
        return array(
            'subject' => __('New booking request - {service} on {date}', LSB_TEXT_DOMAIN),
            'body' => __("You have a new booking request:\n\nService: {service}\nDate: {date}\nTime: {time}\nCustomer: {name}\nEmail: {email}\nPhone: {phone}\nNotes: {notes}\n\nPlease log in to your admin panel to manage this booking.", LSB_TEXT_DOMAIN)
        );
    }
    
    /**
     * Get default customer email template
     */
    private function get_default_customer_template() {
        return array(
            'subject' => __('Booking confirmation - {service} on {date}', LSB_TEXT_DOMAIN),
            'body' => __("Thank you for your booking request!\n\nService: {service}\nDate: {date}\nTime: {time}\nBusiness: {business_name}\n\nWe will contact you shortly to confirm your appointment.\n\nBest regards,\n{business_name}", LSB_TEXT_DOMAIN)
        );
    }
    
    /**
     * Set from email
     */
    public function set_from_email($email) {
        $business = get_option('lsb_business', array());
        return $business['email'] ?? $email;
    }
    
    /**
     * Set from name
     */
    public function set_from_name($name) {
        $business = get_option('lsb_business', array());
        return $business['name'] ?? $name;
    }
    
    /**
     * Send booking status update email
     */
    public function send_status_update($booking_id, $old_status, $new_status) {
        global $wpdb;
        
        $bookings_table = LSB_Database::get_bookings_table();
        $services_table = LSB_Database::get_services_table();
        
        $booking = $wpdb->get_row($wpdb->prepare("
            SELECT b.*, s.name as service_name
            FROM {$bookings_table} b
            LEFT JOIN {$services_table} s ON b.service_id = s.id
            WHERE b.id = %d
        ", $booking_id));
        
        if (!$booking) {
            return false;
        }
        
        $business = get_option('lsb_business', array());
        $business_name = $business['name'] ?? get_bloginfo('name');
        
        // Prepare email data
        $start_local = new DateTime($booking->start_utc);
        $start_local->setTimezone(wp_timezone());
        
        $status_messages = array(
            'confirmed' => __('Your booking has been confirmed!', LSB_TEXT_DOMAIN),
            'cancelled' => __('Your booking has been cancelled.', LSB_TEXT_DOMAIN)
        );
        
        $subject = sprintf(__('Booking %s - %s on %s', LSB_TEXT_DOMAIN), 
            $status_messages[$new_status] ?? ucfirst($new_status),
            $booking->service_name,
            $start_local->format(get_option('date_format'))
        );
        
        $body = sprintf(__("Hello %s,\n\n%s\n\nBooking Details:\nService: %s\nDate: %s\nTime: %s\n\nIf you have any questions, please contact us.\n\nBest regards,\n%s", LSB_TEXT_DOMAIN),
            $booking->customer_name,
            $status_messages[$new_status] ?? ucfirst($new_status),
            $booking->service_name,
            $start_local->format(get_option('date_format')),
            $start_local->format(get_option('time_format')),
            $business_name
        );
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8'
        );
        
        return wp_mail($booking->customer_email, $subject, $this->format_email_html($body, $subject), $headers);
    }
}
