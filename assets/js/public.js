/**
 * Public JavaScript for Local SEO Schema + Booking
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        
        // Initialize booking widgets
        if ($('.lsb-booking-widget').length) {
            initBookingWidgets();
        }
        
    });
    
    /**
     * Initialize booking widgets
     */
    function initBookingWidgets() {
        $('.lsb-booking-widget').each(function() {
            var $widget = $(this);
            var widgetId = $widget.attr('id') || 'lsb-widget-' + Math.random().toString(36).substr(2, 9);
            $widget.attr('id', widgetId);
            
            initSingleWidget($widget);
        });
    }
    
    /**
     * Initialize single booking widget
     */
    function initSingleWidget($widget) {
        var $serviceSelect = $widget.find('.lsb-service-select');
        var $dateInput = $widget.find('.lsb-date-input');
        var $timeSlots = $widget.find('.lsb-time-slots');
        var $form = $widget.find('.lsb-booking-form');
        
        // Service selection change
        $serviceSelect.on('change', function() {
            if ($(this).val() && $dateInput.val()) {
                loadAvailableTimes($widget, $(this).val(), $dateInput.val());
            } else {
                $timeSlots.empty();
            }
        });
        
        // Date input change
        $dateInput.on('change', function() {
            if ($(this).val() && $serviceSelect.val()) {
                loadAvailableTimes($widget, $serviceSelect.val(), $(this).val());
            } else {
                $timeSlots.empty();
            }
        });
        
        // Time slot selection
        $timeSlots.on('click', '.lsb-time-slot:not(.disabled)', function() {
            $timeSlots.find('.lsb-time-slot').removeClass('selected');
            $(this).addClass('selected');
            $widget.find('input[name="selected_time"]').val($(this).data('time'));
        });
        
        // Form submission
        $form.on('submit', function(e) {
            e.preventDefault();
            submitBooking($widget);
        });
        
        // Set minimum date to today
        var today = new Date().toISOString().split('T')[0];
        $dateInput.attr('min', today);
    }
    
    /**
     * Load available times for a service and date
     */
    function loadAvailableTimes($widget, serviceId, date) {
        var $timeSlots = $widget.find('.lsb-time-slots');
        
        // Show loading
        $timeSlots.html('<div class="lsb-loading">' + lsbPublic.strings.loading_times + '</div>');
        
        $.ajax({
            url: lsbPublic.rest_url + 'availability',
            method: 'GET',
            data: {
                service: serviceId,
                date: date
            },
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', lsbPublic.nonce);
            },
            success: function(response) {
                displayAvailableTimes($timeSlots, response.times || []);
            },
            error: function(xhr, status, error) {
                console.error('Error loading times:', error);
                $timeSlots.html('<div class="lsb-error">' + lsbPublic.strings.error + '</div>');
            }
        });
    }
    
    /**
     * Display available time slots
     */
    function displayAvailableTimes($container, times) {
        $container.empty();
        
        if (times.length === 0) {
            $container.html('<div class="lsb-no-times">' + lsbPublic.strings.no_times + '</div>');
            return;
        }
        
        times.forEach(function(time) {
            var $slot = $('<div class="lsb-time-slot" data-time="' + time + '">' + formatTime(time) + '</div>');
            $container.append($slot);
        });
    }
    
    /**
     * Submit booking form
     */
    function submitBooking($widget) {
        var $form = $widget.find('.lsb-booking-form');
        var $submitButton = $form.find('.lsb-submit-button');
        var $messages = $widget.find('.lsb-messages');
        
        // Clear previous messages
        $messages.empty();
        
        // Validate form
        if (!validateBookingForm($widget)) {
            return;
        }
        
        // Get form data
        var formData = {
            service_id: $widget.find('.lsb-service-select').val(),
            customer_name: $widget.find('input[name="customer_name"]').val(),
            customer_email: $widget.find('input[name="customer_email"]').val(),
            customer_phone: $widget.find('input[name="customer_phone"]').val(),
            start: $widget.find('.lsb-date-input').val() + 'T' + $widget.find('input[name="selected_time"]').val(),
            notes: $widget.find('textarea[name="notes"]').val()
        };
        
        // Show loading
        showLoading($submitButton);
        
        $.ajax({
            url: lsbPublic.rest_url + 'bookings',
            method: 'POST',
            data: formData,
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', lsbPublic.nonce);
            },
            success: function(response) {
                if (response.ok) {
                    showSuccessMessage($messages, lsbPublic.strings.booking_success);
                    resetBookingForm($widget);
                } else {
                    showErrorMessage($messages, response.message || lsbPublic.strings.booking_error);
                }
            },
            error: function(xhr, status, error) {
                console.error('Booking error:', error);
                showErrorMessage($messages, lsbPublic.strings.booking_error);
            },
            complete: function() {
                hideLoading($submitButton);
            }
        });
    }
    
    /**
     * Validate booking form
     */
    function validateBookingForm($widget) {
        var isValid = true;
        
        // Clear previous errors
        $widget.find('.lsb-field-error').remove();
        $widget.find('.error').removeClass('error');
        
        // Required fields
        var requiredFields = [
            { selector: '.lsb-service-select', message: 'Please select a service' },
            { selector: '.lsb-date-input', message: lsbPublic.strings.select_date },
            { selector: 'input[name="selected_time"]', message: lsbPublic.strings.select_time },
            { selector: 'input[name="customer_name"]', message: 'Please enter your name' },
            { selector: 'input[name="customer_email"]', message: 'Please enter your email' }
        ];
        
        requiredFields.forEach(function(field) {
            var $field = $widget.find(field.selector);
            if (!$field.val() || !$field.val().trim()) {
                showFieldError($field, field.message);
                isValid = false;
            }
        });
        
        // Email validation
        var $email = $widget.find('input[name="customer_email"]');
        if ($email.val() && !isValidEmail($email.val())) {
            showFieldError($email, 'Please enter a valid email address');
            isValid = false;
        }
        
        return isValid;
    }
    
    /**
     * Show field error
     */
    function showFieldError($field, message) {
        $field.addClass('error');
        var $error = $('<div class="lsb-field-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;">' + message + '</div>');
        $field.closest('.lsb-form-field').append($error);
    }
    
    /**
     * Show success message
     */
    function showSuccessMessage($container, message) {
        var $message = $('<div class="lsb-success-message">' + message + '</div>');
        $container.append($message);
    }
    
    /**
     * Show error message
     */
    function showErrorMessage($container, message) {
        var $message = $('<div class="lsb-error-message">' + message + '</div>');
        $container.append($message);
    }
    
    /**
     * Reset booking form
     */
    function resetBookingForm($widget) {
        var $form = $widget.find('.lsb-booking-form');
        $form[0].reset();
        $widget.find('.lsb-time-slots').empty();
        $widget.find('input[name="selected_time"]').val('');
    }
    
    /**
     * Show loading state
     */
    function showLoading($button) {
        $button.prop('disabled', true);
        $button.data('original-text', $button.text());
        $button.text(lsbPublic.strings.loading);
    }
    
    /**
     * Hide loading state
     */
    function hideLoading($button) {
        $button.prop('disabled', false);
        if ($button.data('original-text')) {
            $button.text($button.data('original-text'));
        }
    }
    
    /**
     * Format time for display
     */
    function formatTime(time24) {
        var parts = time24.split(':');
        var hours = parseInt(parts[0], 10);
        var minutes = parts[1];
        var ampm = hours >= 12 ? 'PM' : 'AM';
        
        hours = hours % 12;
        hours = hours ? hours : 12; // 0 should be 12
        
        return hours + ':' + minutes + ' ' + ampm;
    }
    
    /**
     * Email validation
     */
    function isValidEmail(email) {
        var regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }
    
})(jQuery);
