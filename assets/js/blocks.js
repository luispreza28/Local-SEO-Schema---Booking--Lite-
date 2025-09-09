/**
 * Compiled blocks JavaScript
 * This is a simplified version for development - in production, this would be built by @wordpress/scripts
 */

(function() {
    'use strict';
    
    // Check if wp object is available
    if (typeof wp === 'undefined' || !wp.blocks) {
        return;
    }
    
    const { registerBlockType } = wp.blocks;
    const { __ } = wp.i18n;
    const { 
        useBlockProps, 
        InspectorControls,
        RichText,
        PanelColorSettings
    } = wp.blockEditor;
    const { 
        PanelBody, 
        SelectControl, 
        TextControl, 
        ToggleControl,
        Placeholder,
        Spinner
    } = wp.components;
    const { useState, useEffect } = wp.element;
    const { useSelect } = wp.data;
    const { apiFetch } = wp;
    
    // Register the booking widget block
    registerBlockType('lsb/booking-widget', {
        apiVersion: 2,
        title: __('Booking Widget', 'local-schema-booking'),
        category: 'local-schema-booking',
        icon: {
            src: wp.element.createElement('svg', {
                width: 24,
                height: 24,
                viewBox: '0 0 24 24',
                fill: 'none'
            }, 
            wp.element.createElement('path', {
                d: 'M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z',
                fill: 'currentColor'
            })),
            foreground: '#0073aa'
        },
        description: __('Add a booking form for customers to request appointments', 'local-schema-booking'),
        supports: {
            html: false,
            align: ['wide', 'full'],
            color: {
                background: true,
                text: true
            },
            spacing: {
                padding: true,
                margin: true
            }
        },
        attributes: {
            service: {
                type: 'string',
                default: ''
            },
            title: {
                type: 'string',
                default: 'Book an Appointment'
            },
            buttonText: {
                type: 'string',
                default: 'Book Appointment'
            },
            successMessage: {
                type: 'string',
                default: 'Thank you! Your booking request has been submitted.'
            },
            showTitle: {
                type: 'boolean',
                default: true
            },
            backgroundColor: {
                type: 'string'
            },
            textColor: {
                type: 'string'
            }
        },
        
        edit: function(props) {
            const { attributes, setAttributes } = props;
            const { 
                service, 
                title, 
                buttonText, 
                successMessage, 
                showTitle,
                backgroundColor,
                textColor
            } = attributes;

            const [services, setServices] = useState([]);
            const [loading, setLoading] = useState(true);
            const [error, setError] = useState(null);

            const blockProps = useBlockProps({
                className: 'lsb-booking-widget-editor',
                style: {
                    backgroundColor: backgroundColor,
                    color: textColor
                }
            });

            // Fetch services on component mount
            useEffect(() => {
                wp.apiFetch({ 
                    path: '/lsb/v1/services' 
                })
                .then((response) => {
                    if (response.success && response.services) {
                        setServices(response.services);
                    } else {
                        setError(__('Failed to load services', 'local-schema-booking'));
                    }
                })
                .catch((err) => {
                    setError(__('Error loading services', 'local-schema-booking'));
                    console.error('Error fetching services:', err);
                })
                .finally(() => {
                    setLoading(false);
                });
            }, []);

            // Prepare service options for select control
            const serviceOptions = [
                { label: __('Any Service', 'local-schema-booking'), value: '' },
                ...services.map(service => ({
                    label: `${service.name} (${service.duration_display})`,
                    value: service.id.toString()
                }))
            ];

            if (loading) {
                return wp.element.createElement('div', blockProps,
                    wp.element.createElement(Placeholder, {
                        icon: 'calendar-alt',
                        label: __('Booking Widget', 'local-schema-booking')
                    },
                    wp.element.createElement(Spinner),
                    wp.element.createElement('p', null, __('Loading services...', 'local-schema-booking'))
                    )
                );
            }

            if (error || services.length === 0) {
                return wp.element.createElement('div', blockProps,
                    wp.element.createElement(Placeholder, {
                        icon: 'calendar-alt',
                        label: __('Booking Widget', 'local-schema-booking'),
                        instructions: error || __('No services available. Please add services in the admin panel first.', 'local-schema-booking')
                    })
                );
            }

            return wp.element.createElement(wp.element.Fragment, null,
                wp.element.createElement(InspectorControls, null,
                    wp.element.createElement(PanelBody, {
                        title: __('Booking Settings', 'local-schema-booking')
                    },
                    wp.element.createElement(SelectControl, {
                        label: __('Default Service', 'local-schema-booking'),
                        value: service,
                        options: serviceOptions,
                        onChange: (value) => setAttributes({ service: value }),
                        help: __('Pre-select a specific service or leave empty for customer choice', 'local-schema-booking')
                    }),
                    
                    wp.element.createElement(ToggleControl, {
                        label: __('Show Title', 'local-schema-booking'),
                        checked: showTitle,
                        onChange: (value) => setAttributes({ showTitle: value })
                    }),
                    
                    wp.element.createElement(TextControl, {
                        label: __('Button Text', 'local-schema-booking'),
                        value: buttonText,
                        onChange: (value) => setAttributes({ buttonText: value })
                    }),
                    
                    wp.element.createElement(TextControl, {
                        label: __('Success Message', 'local-schema-booking'),
                        value: successMessage,
                        onChange: (value) => setAttributes({ successMessage: value }),
                        help: __('Message shown after successful booking submission', 'local-schema-booking')
                    })
                    ),

                    wp.element.createElement(PanelColorSettings, {
                        title: __('Color Settings', 'local-schema-booking'),
                        colorSettings: [
                            {
                                value: backgroundColor,
                                onChange: (value) => setAttributes({ backgroundColor: value }),
                                label: __('Background Color', 'local-schema-booking')
                            },
                            {
                                value: textColor,
                                onChange: (value) => setAttributes({ textColor: value }),
                                label: __('Text Color', 'local-schema-booking')
                            }
                        ]
                    })
                ),

                wp.element.createElement('div', blockProps,
                    wp.element.createElement('div', { className: 'lsb-booking-widget-preview' },
                        showTitle && wp.element.createElement(RichText, {
                            tagName: 'h3',
                            className: 'lsb-widget-title',
                            value: title,
                            onChange: (value) => setAttributes({ title: value }),
                            placeholder: __('Enter widget title...', 'local-schema-booking')
                        }),
                        
                        wp.element.createElement('div', { className: 'lsb-form-preview' },
                            wp.element.createElement('div', { className: 'lsb-form-field' },
                                wp.element.createElement('label', null, __('Service', 'local-schema-booking') + ' *'),
                                wp.element.createElement('select', { disabled: true },
                                    wp.element.createElement('option', null,
                                        service ? 
                                            services.find(s => s.id.toString() === service)?.name || __('Select a service', 'local-schema-booking')
                                            : __('Select a service', 'local-schema-booking')
                                    )
                                )
                            ),
                            
                            wp.element.createElement('div', { className: 'lsb-form-field' },
                                wp.element.createElement('label', null, __('Date', 'local-schema-booking') + ' *'),
                                wp.element.createElement('input', { type: 'date', disabled: true })
                            ),
                            
                            wp.element.createElement('div', { className: 'lsb-form-field' },
                                wp.element.createElement('label', null, __('Available Times', 'local-schema-booking') + ' *'),
                                wp.element.createElement('div', { className: 'lsb-time-slots-preview' },
                                    wp.element.createElement('button', { type: 'button', className: 'lsb-time-slot', disabled: true }, '9:00 AM'),
                                    wp.element.createElement('button', { type: 'button', className: 'lsb-time-slot', disabled: true }, '9:30 AM'),
                                    wp.element.createElement('button', { type: 'button', className: 'lsb-time-slot', disabled: true }, '10:00 AM')
                                )
                            ),
                            
                            wp.element.createElement('div', { className: 'lsb-form-field' },
                                wp.element.createElement('label', null, __('Your Name', 'local-schema-booking') + ' *'),
                                wp.element.createElement('input', { 
                                    type: 'text', 
                                    disabled: true, 
                                    placeholder: __('Enter your name', 'local-schema-booking') 
                                })
                            ),
                            
                            wp.element.createElement('div', { className: 'lsb-form-field' },
                                wp.element.createElement('label', null, __('Email Address', 'local-schema-booking') + ' *'),
                                wp.element.createElement('input', { 
                                    type: 'email', 
                                    disabled: true, 
                                    placeholder: __('Enter your email', 'local-schema-booking') 
                                })
                            ),
                            
                            wp.element.createElement('div', { className: 'lsb-form-field' },
                                wp.element.createElement('button', { 
                                    type: 'button', 
                                    className: 'lsb-submit-button', 
                                    disabled: true 
                                }, buttonText)
                            )
                        ),
                        
                        wp.element.createElement('div', { className: 'lsb-editor-notice' },
                            wp.element.createElement('p', null, 
                                wp.element.createElement('strong', null, __('Preview Mode', 'local-schema-booking'))
                            ),
                            wp.element.createElement('p', null, 
                                __('This is how your booking widget will appear to visitors. The form will be fully functional on the frontend.', 'local-schema-booking')
                            )
                        )
                    )
                )
            );
        },
        
        save: function() {
            // This is a dynamic block, so we return null for server-side rendering
            return null;
        }
    });
    
})();
