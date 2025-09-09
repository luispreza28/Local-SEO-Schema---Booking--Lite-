/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';
import { 
    useBlockProps, 
    InspectorControls,
    RichText,
    PanelColorSettings
} from '@wordpress/block-editor';
import { 
    PanelBody, 
    SelectControl, 
    TextControl, 
    ToggleControl,
    Placeholder,
    Spinner
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useState, useEffect } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

/**
 * Edit component
 */
export default function Edit({ attributes, setAttributes }) {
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
        apiFetch({ 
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
        return (
            <div {...blockProps}>
                <Placeholder
                    icon="calendar-alt"
                    label={__('Booking Widget', 'local-schema-booking')}
                >
                    <Spinner />
                    <p>{__('Loading services...', 'local-schema-booking')}</p>
                </Placeholder>
            </div>
        );
    }

    if (error || services.length === 0) {
        return (
            <div {...blockProps}>
                <Placeholder
                    icon="calendar-alt"
                    label={__('Booking Widget', 'local-schema-booking')}
                    instructions={
                        error || __('No services available. Please add services in the admin panel first.', 'local-schema-booking')
                    }
                />
            </div>
        );
    }

    return (
        <>
            <InspectorControls>
                <PanelBody title={__('Booking Settings', 'local-schema-booking')}>
                    <SelectControl
                        label={__('Default Service', 'local-schema-booking')}
                        value={service}
                        options={serviceOptions}
                        onChange={(value) => setAttributes({ service: value })}
                        help={__('Pre-select a specific service or leave empty for customer choice', 'local-schema-booking')}
                    />
                    
                    <ToggleControl
                        label={__('Show Title', 'local-schema-booking')}
                        checked={showTitle}
                        onChange={(value) => setAttributes({ showTitle: value })}
                    />
                    
                    <TextControl
                        label={__('Button Text', 'local-schema-booking')}
                        value={buttonText}
                        onChange={(value) => setAttributes({ buttonText: value })}
                    />
                    
                    <TextControl
                        label={__('Success Message', 'local-schema-booking')}
                        value={successMessage}
                        onChange={(value) => setAttributes({ successMessage: value })}
                        help={__('Message shown after successful booking submission', 'local-schema-booking')}
                    />
                </PanelBody>

                <PanelColorSettings
                    title={__('Color Settings', 'local-schema-booking')}
                    colorSettings={[
                        {
                            value: backgroundColor,
                            onChange: (value) => setAttributes({ backgroundColor: value }),
                            label: __('Background Color', 'local-schema-booking'),
                        },
                        {
                            value: textColor,
                            onChange: (value) => setAttributes({ textColor: value }),
                            label: __('Text Color', 'local-schema-booking'),
                        },
                    ]}
                />
            </InspectorControls>

            <div {...blockProps}>
                <div className="lsb-booking-widget-preview">
                    {showTitle && (
                        <RichText
                            tagName="h3"
                            className="lsb-widget-title"
                            value={title}
                            onChange={(value) => setAttributes({ title: value })}
                            placeholder={__('Enter widget title...', 'local-schema-booking')}
                        />
                    )}
                    
                    <div className="lsb-form-preview">
                        <div className="lsb-form-field">
                            <label>{__('Service', 'local-schema-booking')} *</label>
                            <select disabled>
                                <option>
                                    {service ? 
                                        services.find(s => s.id.toString() === service)?.name || __('Select a service', 'local-schema-booking')
                                        : __('Select a service', 'local-schema-booking')
                                    }
                                </option>
                            </select>
                        </div>
                        
                        <div className="lsb-form-field">
                            <label>{__('Date', 'local-schema-booking')} *</label>
                            <input type="date" disabled />
                        </div>
                        
                        <div className="lsb-form-field">
                            <label>{__('Available Times', 'local-schema-booking')} *</label>
                            <div className="lsb-time-slots-preview">
                                <button type="button" className="lsb-time-slot" disabled>9:00 AM</button>
                                <button type="button" className="lsb-time-slot" disabled>9:30 AM</button>
                                <button type="button" className="lsb-time-slot" disabled>10:00 AM</button>
                            </div>
                        </div>
                        
                        <div className="lsb-form-field">
                            <label>{__('Your Name', 'local-schema-booking')} *</label>
                            <input type="text" disabled placeholder={__('Enter your name', 'local-schema-booking')} />
                        </div>
                        
                        <div className="lsb-form-field">
                            <label>{__('Email Address', 'local-schema-booking')} *</label>
                            <input type="email" disabled placeholder={__('Enter your email', 'local-schema-booking')} />
                        </div>
                        
                        <div className="lsb-form-field">
                            <label>{__('Phone Number', 'local-schema-booking')}</label>
                            <input type="tel" disabled placeholder={__('Enter your phone', 'local-schema-booking')} />
                        </div>
                        
                        <div className="lsb-form-field">
                            <button type="button" className="lsb-submit-button" disabled>
                                {buttonText}
                            </button>
                        </div>
                    </div>
                    
                    <div className="lsb-editor-notice">
                        <p><strong>{__('Preview Mode', 'local-schema-booking')}</strong></p>
                        <p>{__('This is how your booking widget will appear to visitors. The form will be fully functional on the frontend.', 'local-schema-booking')}</p>
                    </div>
                </div>
            </div>
        </>
    );
}
