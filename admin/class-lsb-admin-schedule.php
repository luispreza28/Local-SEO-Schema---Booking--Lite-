<?php
/**
 * Admin schedule page
 *
 * @package LocalSchemaBooking
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * LSB_Admin_Schedule class
 */
class LSB_Admin_Schedule {
    
    /**
     * Render schedule page
     */
    public static function render_page() {
        // Handle actions
        $action = $_GET['action'] ?? 'view';
        
        switch ($action) {
            case 'export':
                self::handle_csv_export();
                break;
            case 'print':
                self::render_print_view();
                break;
            default:
                self::render_schedule_view();
        }
    }
    
    /**
     * Render main schedule view
     */
    private static function render_schedule_view() {
        $current_tab = $_GET['tab'] ?? 'today';
        $today = new DateTime();
        $tomorrow = new DateTime();
        $tomorrow->add(new DateInterval('P1D'));
        
        // Get bookings for today and tomorrow
        $today_bookings = self::get_bookings_for_date($today->format('Y-m-d'));
        $tomorrow_bookings = self::get_bookings_for_date($tomorrow->format('Y-m-d'));
        
        ?>
        <div class="wrap lsb-schedule-wrap">
            <h1 class="wp-heading-inline"><?php _e('Schedule', LSB_TEXT_DOMAIN); ?></h1>
            
            <div class="lsb-schedule-actions">
                <a href="<?php echo admin_url('admin.php?page=lsb-schedule&action=print&tab=' . $current_tab); ?>" 
                   class="button" target="_blank">
                    <span class="dashicons dashicons-printer"></span>
                    <?php _e('Print', LSB_TEXT_DOMAIN); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=lsb-schedule&action=export&tab=' . $current_tab); ?>" 
                   class="button">
                    <span class="dashicons dashicons-download"></span>
                    <?php _e('Export CSV', LSB_TEXT_DOMAIN); ?>
                </a>
            </div>
            
            <hr class="wp-header-end">
            
            <div class="lsb-schedule-tabs">
                <nav class="nav-tab-wrapper">
                    <a href="<?php echo admin_url('admin.php?page=lsb-schedule&tab=today'); ?>" 
                       class="nav-tab <?php echo $current_tab === 'today' ? 'nav-tab-active' : ''; ?>">
                        <?php _e('Today', LSB_TEXT_DOMAIN); ?>
                        <span class="lsb-tab-date"><?php echo $today->format('M j'); ?></span>
                        <span class="lsb-tab-count"><?php echo count($today_bookings); ?></span>
                    </a>
                    <a href="<?php echo admin_url('admin.php?page=lsb-schedule&tab=tomorrow'); ?>" 
                       class="nav-tab <?php echo $current_tab === 'tomorrow' ? 'nav-tab-active' : ''; ?>">
                        <?php _e('Tomorrow', LSB_TEXT_DOMAIN); ?>
                        <span class="lsb-tab-date"><?php echo $tomorrow->format('M j'); ?></span>
                        <span class="lsb-tab-count"><?php echo count($tomorrow_bookings); ?></span>
                    </a>
                </nav>
            </div>
            
            <div class="lsb-schedule-content">
                <?php
                if ($current_tab === 'today') {
                    self::render_schedule_table($today_bookings, $today);
                } else {
                    self::render_schedule_table($tomorrow_bookings, $tomorrow);
                }
                ?>
            </div>
        </div>
        
        <style>
        .lsb-schedule-wrap {
            position: relative;
        }
        
        .lsb-schedule-actions {
            float: right;
            margin-top: 10px;
        }
        
        .lsb-schedule-actions .button {
            margin-left: 10px;
        }
        
        .lsb-schedule-actions .dashicons {
            margin-right: 5px;
            vertical-align: middle;
        }
        
        .lsb-schedule-tabs {
            margin: 20px 0;
        }
        
        .lsb-tab-date {
            font-size: 12px;
            color: #666;
            margin-left: 5px;
        }
        
        .lsb-tab-count {
            background: #0073aa;
            color: #fff;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 11px;
            margin-left: 5px;
        }
        
        .nav-tab-active .lsb-tab-count {
            background: #fff;
            color: #0073aa;
        }
        
        .lsb-schedule-table {
            background: #fff;
            border: 1px solid #e2e4e7;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .lsb-schedule-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .lsb-schedule-table th,
        .lsb-schedule-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #f1f1f1;
        }
        
        .lsb-schedule-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #23282d;
        }
        
        .lsb-schedule-table tr:hover {
            background: #f8f9fa;
        }
        
        .lsb-time-slot {
            font-weight: 600;
            color: #0073aa;
            white-space: nowrap;
        }
        
        .lsb-status {
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .lsb-status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .lsb-status-confirmed {
            background: #d4edda;
            color: #155724;
        }
        
        .lsb-status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .lsb-empty-schedule {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .lsb-empty-schedule .dashicons {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .lsb-customer-info {
            font-size: 13px;
            color: #666;
        }
        
        .lsb-booking-actions {
            white-space: nowrap;
        }
        
        .lsb-booking-actions .button {
            margin-right: 5px;
            padding: 2px 8px;
            font-size: 11px;
            line-height: 1.4;
        }
        
        /* Print styles */
        @media print {
            .lsb-schedule-actions,
            .lsb-schedule-tabs,
            .wp-header-end,
            .lsb-booking-actions {
                display: none !important;
            }
            
            .lsb-schedule-wrap {
                box-shadow: none;
                border: none;
            }
            
            .lsb-schedule-table {
                border: 2px solid #000;
                box-shadow: none;
            }
            
            .lsb-schedule-table th {
                background: #000 !important;
                color: #fff !important;
                -webkit-print-color-adjust: exact;
            }
            
            .lsb-schedule-table td {
                border-bottom: 1px solid #000;
            }
        }
        </style>
        <?php
    }
    
    /**
     * Render schedule table
     */
    private static function render_schedule_table($bookings, $date) {
        if (empty($bookings)) {
            ?>
            <div class="lsb-empty-schedule">
                <div class="dashicons dashicons-calendar-alt"></div>
                <h3><?php _e('No appointments scheduled', LSB_TEXT_DOMAIN); ?></h3>
                <p><?php printf(__('No bookings for %s', LSB_TEXT_DOMAIN), $date->format('l, F j, Y')); ?></p>
            </div>
            <?php
            return;
        }
        
        ?>
        <div class="lsb-schedule-table">
            <table>
                <thead>
                    <tr>
                        <th><?php _e('Time', LSB_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Service', LSB_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Customer', LSB_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Contact', LSB_TEXT_DOMAIN); ?></th>
                        <th><?php _e('Status', LSB_TEXT_DOMAIN); ?></th>
                        <th class="lsb-no-print"><?php _e('Actions', LSB_TEXT_DOMAIN); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): 
                        $start_time = new DateTime($booking->start_utc);
                        $start_time->setTimezone(wp_timezone());
                        $end_time = new DateTime($booking->end_utc);
                        $end_time->setTimezone(wp_timezone());
                    ?>
                        <tr>
                            <td class="lsb-time-slot">
                                <?php echo $start_time->format('g:i A'); ?>
                                <br>
                                <small class="lsb-customer-info">
                                    <?php printf(__('until %s', LSB_TEXT_DOMAIN), $end_time->format('g:i A')); ?>
                                </small>
                            </td>
                            <td>
                                <strong><?php echo esc_html($booking->service_name); ?></strong>
                                <br>
                                <small class="lsb-customer-info">
                                    <?php printf(__('%d minutes', LSB_TEXT_DOMAIN), $booking->duration_minutes); ?>
                                </small>
                            </td>
                            <td>
                                <strong><?php echo esc_html($booking->customer_name); ?></strong>
                                <?php if (!empty($booking->notes)): ?>
                                    <br>
                                    <small class="lsb-customer-info">
                                        <?php echo esc_html(wp_trim_words($booking->notes, 10)); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="lsb-customer-info">
                                    <div><?php echo esc_html($booking->customer_email); ?></div>
                                    <?php if (!empty($booking->customer_phone)): ?>
                                        <div><?php echo esc_html($booking->customer_phone); ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="lsb-status lsb-status-<?php echo esc_attr($booking->status); ?>">
                                    <?php echo esc_html(ucfirst($booking->status)); ?>
                                </span>
                            </td>
                            <td class="lsb-booking-actions lsb-no-print">
                                <a href="<?php echo admin_url('admin.php?page=lsb-bookings&booking=' . $booking->id); ?>" 
                                   class="button button-small">
                                    <?php _e('View', LSB_TEXT_DOMAIN); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    /**
     * Get bookings for a specific date
     */
    private static function get_bookings_for_date($date) {
        global $wpdb;
        
        $bookings_table = LSB_Database::get_bookings_table();
        $services_table = LSB_Database::get_services_table();
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT 
                b.*, 
                s.name as service_name,
                s.duration_minutes
            FROM {$bookings_table} b
            LEFT JOIN {$services_table} s ON b.service_id = s.id
            WHERE DATE(b.start_utc) = %s
            ORDER BY b.start_utc ASC",
            $date
        ));
    }
    
    /**
     * Handle CSV export
     */
    private static function handle_csv_export() {
        $tab = $_GET['tab'] ?? 'today';
        $date = new DateTime();
        
        if ($tab === 'tomorrow') {
            $date->add(new DateInterval('P1D'));
        }
        
        $bookings = self::get_bookings_for_date($date->format('Y-m-d'));
        
        // Set headers for CSV download
        $filename = 'schedule-' . $date->format('Y-m-d') . '.csv';
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        // Create file handle
        $output = fopen('php://output', 'w');
        
        // Add UTF-8 BOM for Excel compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // CSV headers
        fputcsv($output, array(
            __('Date', LSB_TEXT_DOMAIN),
            __('Start Time (Local)', LSB_TEXT_DOMAIN),
            __('End Time (Local)', LSB_TEXT_DOMAIN),
            __('Start Time (UTC)', LSB_TEXT_DOMAIN),
            __('End Time (UTC)', LSB_TEXT_DOMAIN),
            __('Service', LSB_TEXT_DOMAIN),
            __('Duration (min)', LSB_TEXT_DOMAIN),
            __('Customer Name', LSB_TEXT_DOMAIN),
            __('Customer Email', LSB_TEXT_DOMAIN),
            __('Customer Phone', LSB_TEXT_DOMAIN),
            __('Status', LSB_TEXT_DOMAIN),
            __('Notes', LSB_TEXT_DOMAIN),
            __('Created At', LSB_TEXT_DOMAIN)
        ));
        
        // Add booking data
        foreach ($bookings as $booking) {
            $start_local = new DateTime($booking->start_utc);
            $start_local->setTimezone(wp_timezone());
            $end_local = new DateTime($booking->end_utc);
            $end_local->setTimezone(wp_timezone());
            
            fputcsv($output, array(
                $start_local->format('Y-m-d'),
                $start_local->format('H:i'),
                $end_local->format('H:i'),
                $booking->start_utc,
                $booking->end_utc,
                $booking->service_name,
                $booking->duration_minutes,
                $booking->customer_name,
                $booking->customer_email,
                $booking->customer_phone,
                $booking->status,
                $booking->notes,
                $booking->created_at
            ));
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Render print view
     */
    private static function render_print_view() {
        $tab = $_GET['tab'] ?? 'today';
        $date = new DateTime();
        
        if ($tab === 'tomorrow') {
            $date->add(new DateInterval('P1D'));
        }
        
        $bookings = self::get_bookings_for_date($date->format('Y-m-d'));
        $business = get_option('lsb_business', array());
        
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title><?php printf(__('Schedule for %s', LSB_TEXT_DOMAIN), $date->format('l, F j, Y')); ?></title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 20px; 
                    font-size: 12pt;
                    line-height: 1.4;
                }
                .header { 
                    text-align: center; 
                    border-bottom: 2px solid #000; 
                    padding-bottom: 10px; 
                    margin-bottom: 20px; 
                }
                .business-name { 
                    font-size: 18pt; 
                    font-weight: bold; 
                    margin-bottom: 5px; 
                }
                .schedule-date { 
                    font-size: 14pt; 
                    color: #666; 
                }
                table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    margin-bottom: 20px;
                }
                th, td { 
                    border: 1px solid #000; 
                    padding: 8px; 
                    text-align: left; 
                }
                th { 
                    background: #f0f0f0; 
                    font-weight: bold; 
                }
                .time-column { 
                    width: 80px; 
                    font-weight: bold; 
                }
                .service-column { 
                    width: 120px; 
                }
                .customer-column { 
                    width: 120px; 
                }
                .contact-column { 
                    width: 140px; 
                    font-size: 10pt; 
                }
                .status-column { 
                    width: 80px; 
                    text-align: center; 
                }
                .notes-column { 
                    font-size: 10pt; 
                }
                .footer { 
                    margin-top: 30px; 
                    text-align: center; 
                    font-size: 10pt; 
                    color: #666; 
                }
                .empty-schedule {
                    text-align: center;
                    padding: 40px;
                    color: #666;
                }
                @media print {
                    body { margin: 0; }
                    .header { page-break-after: avoid; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="business-name"><?php echo esc_html($business['name'] ?? get_bloginfo('name')); ?></div>
                <div class="schedule-date"><?php printf(__('Schedule for %s', LSB_TEXT_DOMAIN), $date->format('l, F j, Y')); ?></div>
            </div>
            
            <?php if (empty($bookings)): ?>
                <div class="empty-schedule">
                    <h3><?php _e('No appointments scheduled', LSB_TEXT_DOMAIN); ?></h3>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th class="time-column"><?php _e('Time', LSB_TEXT_DOMAIN); ?></th>
                            <th class="service-column"><?php _e('Service', LSB_TEXT_DOMAIN); ?></th>
                            <th class="customer-column"><?php _e('Customer', LSB_TEXT_DOMAIN); ?></th>
                            <th class="contact-column"><?php _e('Contact', LSB_TEXT_DOMAIN); ?></th>
                            <th class="status-column"><?php _e('Status', LSB_TEXT_DOMAIN); ?></th>
                            <th class="notes-column"><?php _e('Notes', LSB_TEXT_DOMAIN); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): 
                            $start_time = new DateTime($booking->start_utc);
                            $start_time->setTimezone(wp_timezone());
                            $end_time = new DateTime($booking->end_utc);
                            $end_time->setTimezone(wp_timezone());
                        ?>
                            <tr>
                                <td class="time-column">
                                    <?php echo $start_time->format('g:i A'); ?><br>
                                    <small><?php echo $end_time->format('g:i A'); ?></small>
                                </td>
                                <td class="service-column">
                                    <?php echo esc_html($booking->service_name); ?><br>
                                    <small><?php printf(__('%d min', LSB_TEXT_DOMAIN), $booking->duration_minutes); ?></small>
                                </td>
                                <td class="customer-column">
                                    <?php echo esc_html($booking->customer_name); ?>
                                </td>
                                <td class="contact-column">
                                    <?php echo esc_html($booking->customer_email); ?><br>
                                    <?php if (!empty($booking->customer_phone)): ?>
                                        <?php echo esc_html($booking->customer_phone); ?>
                                    <?php endif; ?>
                                </td>
                                <td class="status-column">
                                    <?php echo esc_html(ucfirst($booking->status)); ?>
                                </td>
                                <td class="notes-column">
                                    <?php echo esc_html($booking->notes); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            
            <div class="footer">
                <?php printf(__('Generated on %s at %s', LSB_TEXT_DOMAIN), date('F j, Y'), date('g:i A')); ?>
                <?php if (!empty($business['phone'])): ?>
                    <br><?php printf(__('Contact: %s', LSB_TEXT_DOMAIN), esc_html($business['phone'])); ?>
                <?php endif; ?>
            </div>
            
            <script>
                window.onload = function() {
                    window.print();
                };
            </script>
        </body>
        </html>
        <?php
        exit;
    }
}
