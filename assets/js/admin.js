/**
 * Admin JavaScript for Local SEO Schema + Booking
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        
        // Setup wizard functionality
        if ($('.lsb-setup-wizard').length) {
            initSetupWizard();
        }
        
        // Copy shortcode functionality
        if ($('.lsb-copy-shortcode').length) {
            initCopyShortcode();
        }
        
        // Schema preview functionality
        if ($('#lsb-preview-schema').length) {
            initSchemaPreview();
        }
        
    });
    
    /**
     * Initialize setup wizard
     */
    function initSetupWizard() {
        
        // Preset card selection
        $('.lsb-preset-card').on('click', function() {
            $('.lsb-preset-card').removeClass('selected');
            $(this).addClass('selected');
            $(this).find('input[type="radio"]').prop('checked', true);
        });
        
        // Business hours checkbox handling
        $('input[type="checkbox"][name*="[closed]"]').on('change', function() {
            var $row = $(this).closest('.lsb-hours-grid');
            var $timeInputs = $row.find('input[type="time"]');
            
            if ($(this).is(':checked')) {
                $timeInputs.prop('disabled', true);
            } else {
                $timeInputs.prop('disabled', false);
            }
        });
        
        // Form validation
        $('form').on('submit', function(e) {
            if (!validateCurrentStep()) {
                e.preventDefault();
                return false;
            }
        });
        
    }
    
    /**
     * Initialize schema preview functionality
     */
    function initSchemaPreview() {
        $('#lsb-preview-schema').on('click', function() {
            var $button = $(this);
            var $preview = $('#lsb-schema-preview');
            var $code = $('#lsb-schema-code');
            
            if ($preview.is(':visible')) {
                $preview.slideUp();
                $button.text('Preview Schema');
                return;
            }
            
            // Show loading state
            $button.prop('disabled', true).text('Loading...');
            
            // Fetch schema data
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'lsb_get_schema_preview',
                    nonce: lsbAdmin.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        $code.text(JSON.stringify(response.data, null, 2));
                        $preview.slideDown();
                        $button.text('Hide Schema');
                    } else {
                        alert(response.data || 'Error loading schema preview');
                    }
                },
                error: function() {
                    alert('Error loading schema preview');
                },
                complete: function() {
                    $button.prop('disabled', false);
                }
            });
        });
    }
    
    /**
     * Initialize copy shortcode functionality
     */
    function initCopyShortcode() {
        $('.lsb-copy-shortcode').on('click', function() {
            var text = $(this).data('clipboard-text');
            
            // Create temporary textarea
            var $temp = $('<textarea>');
            $('body').append($temp);
            $temp.val(text).select();
            
            try {
                document.execCommand('copy');
                $(this).text('Copied!').addClass('copied');
                
                setTimeout(function() {
                    $('.lsb-copy-shortcode').text('Copy Shortcode').removeClass('copied');
                }, 2000);
            } catch (err) {
                console.log('Copy failed');
            }
            
            $temp.remove();
        });
    }
    
    /**
     * Validate current step
     */
    function validateCurrentStep() {
        var isValid = true;
        var $currentForm = $('form');
        
        // Clear previous errors
        $('.lsb-error').remove();
        
        // Check required fields
        $currentForm.find('input[required], select[required]').each(function() {
            if (!$(this).val().trim()) {
                showFieldError($(this), 'This field is required');
                isValid = false;
            }
        });
        
        // Email validation
        $currentForm.find('input[type="email"]').each(function() {
            if ($(this).val() && !isValidEmail($(this).val())) {
                showFieldError($(this), 'Please enter a valid email address');
                isValid = false;
            }
        });
        
        // Phone validation (basic)
        $currentForm.find('input[type="tel"]').each(function() {
            if ($(this).val() && !isValidPhone($(this).val())) {
                showFieldError($(this), 'Please enter a valid phone number');
                isValid = false;
            }
        });
        
        // URL validation
        $currentForm.find('input[type="url"]').each(function() {
            if ($(this).val() && !isValidUrl($(this).val())) {
                showFieldError($(this), 'Please enter a valid URL');
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    /**
     * Show field error
     */
    function showFieldError($field, message) {
        var $error = $('<div class="lsb-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;">' + message + '</div>');
        $field.closest('.lsb-form-field').append($error);
        $field.css('border-color', '#dc3232');
    }
    
    /**
     * Email validation
     */
    function isValidEmail(email) {
        var regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }
    
    /**
     * Phone validation
     */
    function isValidPhone(phone) {
        // Basic phone validation - allows various formats
        var regex = /^[\+]?[1-9][\d]{0,15}$/;
        var cleaned = phone.replace(/[\s\-\(\)\.]/g, '');
        return regex.test(cleaned) && cleaned.length >= 10;
    }
    
    /**
     * URL validation
     */
    function isValidUrl(url) {
        try {
            new URL(url);
            return true;
        } catch (e) {
            return false;
        }
    }
    
    /**
     * Show loading state
     */
    function showLoading($element) {
        $element.prop('disabled', true);
        if ($element.is('button')) {
            $element.data('original-text', $element.text());
            $element.text(lsbAdmin.strings.loading);
        }
    }
    
    /**
     * Hide loading state
     */
    function hideLoading($element) {
        $element.prop('disabled', false);
        if ($element.is('button') && $element.data('original-text')) {
            $element.text($element.data('original-text'));
        }
    }
    
    /**
     * Show admin notice
     */
    function showAdminNotice(message, type) {
        type = type || 'info';
        var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        
        $('.wrap').prepend($notice);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $notice.fadeOut();
        }, 5000);
    }
    
    /**
     * AJAX error handler
     */
    function handleAjaxError(xhr, status, error) {
        console.error('AJAX Error:', status, error);
        showAdminNotice(lsbAdmin.strings.error, 'error');
    }
    
    // Global AJAX error handler
    $(document).ajaxError(handleAjaxError);
    
})(jQuery);
