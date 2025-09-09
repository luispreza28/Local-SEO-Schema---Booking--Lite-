# Project Structure for Local SEO Schema + Booking (Lite)

## Root Directory

```
local-seo-schema-booking/
├── local-seo-schema-booking.php          # Main plugin file
├── uninstall.php                         # Uninstall cleanup script
├── readme.txt                            # WordPress.org readme
├── LICENSE                               # GPLv2 license file
├── assets/                               # WordPress.org assets
│   ├── banner-1544x500.png              # Plugin directory banner
│   ├── banner-772x250.png               # Plugin directory banner (small)
│   ├── icon-128x128.png                 # Plugin icon
│   ├── icon-256x256.png                 # Plugin icon (retina)
│   └── screenshot-*.png                 # Plugin screenshots (1-6)
├── includes/                             # Core plugin functionality
│   ├── class-lsb-activator.php          # Plugin activation logic
│   ├── class-lsb-deactivator.php        # Plugin deactivation logic
│   ├── class-lsb-loader.php             # Hook loader class
│   ├── class-lsb-i18n.php               # Internationalization
│   └── class-local-seo-schema-booking.php # Main plugin class
├── admin/                                # Admin-specific functionality
│   ├── class-lsb-admin.php              # Admin class
│   ├── partials/                        # Admin HTML templates
│   │   ├── lsb-admin-display.php        # Main admin page
│   │   ├── lsb-setup-wizard.php         # Setup wizard template
│   │   ├── lsb-services-list.php        # Services management
│   │   ├── lsb-bookings-list.php        # Bookings management
│   │   └── lsb-schedule-view.php        # Schedule display
│   ├── css/                             # Admin stylesheets
│   │   ├── lsb-admin.css                # Main admin styles
│   │   └── lsb-print.css                # Print-specific styles
│   └── js/                              # Admin JavaScript
│       ├── lsb-admin.js                 # Main admin scripts
│       ├── lsb-setup-wizard.js          # Setup wizard functionality
│       └── lsb-schedule.js              # Schedule management
├── public/                               # Public-facing functionality
│   ├── class-lsb-public.php             # Public class
│   ├── partials/                        # Public HTML templates
│   │   └── lsb-booking-form.php         # Booking form template
│   ├── css/                             # Public stylesheets
│   │   └── lsb-public.css               # Public styles
│   └── js/                              # Public JavaScript
│       └── lsb-public.js                # Public scripts
├── blocks/                               # Gutenberg block development
│   ├── booking-form/                    # Booking form block
│   │   ├── src/                         # Source files
│   │   │   ├── index.js                 # Block registration
│   │   │   ├── edit.js                  # Block editor interface
│   │   │   ├── save.js                  # Block save function
│   │   │   └── style.scss               # Block styles
│   │   ├── build/                       # Compiled files (auto-generated)
│   │   └── block.json                   # Block metadata
├── api/                                  # REST API endpoints
│   ├── class-lsb-api.php                # API controller base
│   ├── class-lsb-availability-api.php   # Availability endpoint
│   ├── class-lsb-bookings-api.php       # Bookings endpoint
│   └── class-lsb-services-api.php       # Services endpoint
├── database/                             # Database-related files
│   ├── class-lsb-database.php           # Database manager
│   ├── migrations/                      # Database migrations
│   │   ├── create-services-table.php    # Services table creation
│   │   └── create-bookings-table.php    # Bookings table creation
│   └── seeders/                         # Sample data (development)
│       └── sample-services.php          # Sample services data
├── email/                                # Email functionality
│   ├── class-lsb-email.php              # Email manager
│   ├── templates/                       # Email templates
│   │   ├── booking-confirmation-customer.php # Customer email
│   │   └── booking-notification-owner.php    # Owner email
│   └── css/                             # Email styles
│       └── email-styles.css             # Inline email styles
├── schema/                               # JSON-LD schema functionality
│   ├── class-lsb-schema.php             # Schema generator
│   ├── types/                           # Business type definitions
│   │   ├── class-lsb-local-business.php # Base LocalBusiness
│   │   ├── class-lsb-hair-salon.php     # HairSalon subtype
│   │   ├── class-lsb-medical-clinic.php # MedicalClinic subtype
│   │   └── class-lsb-hvac-business.php  # Custom HVAC type
│   └── templates/                       # Schema templates
│       └── local-business.json          # JSON-LD template
├── security/                             # Security functionality
│   ├── class-lsb-security.php           # Security manager
│   ├── class-lsb-nonce.php              # Nonce handling
│   ├── class-lsb-sanitizer.php          # Data sanitization
│   └── class-lsb-rate-limiter.php       # Rate limiting
├── utils/                                # Utility classes
│   ├── class-lsb-datetime.php           # Date/time utilities
│   ├── class-lsb-validator.php          # Input validation
│   ├── class-lsb-formatter.php          # Data formatting
│   └── class-lsb-logger.php             # Logging functionality
├── languages/                            # Internationalization
│   ├── local-schema-booking.pot         # Translation template
│   └── local-schema-booking-es_ES.po    # Spanish translations (example)
├── tests/                                # Testing files
│   ├── phpunit.xml                      # PHPUnit configuration
│   ├── bootstrap.php                    # Test bootstrap
│   ├── unit/                            # Unit tests
│   │   ├── test-schema-generator.php    # Schema generation tests
│   │   ├── test-availability.php        # Availability logic tests
│   │   └── test-booking-creation.php    # Booking creation tests
│   ├── integration/                     # Integration tests
│   │   ├── test-api-endpoints.php       # API endpoint tests
│   │   └── test-email-sending.php       # Email functionality tests
│   └── fixtures/                        # Test data
│       ├── sample-business-data.php     # Sample business profiles
│       └── sample-bookings.php          # Sample booking data
├── docs/                                 # Additional documentation
│   ├── CHANGELOG.md                     # Version history
│   ├── CONTRIBUTING.md                  # Contribution guidelines
│   └── API.md                           # API documentation
├── build/                                # Build output (auto-generated)
│   ├── admin/                           # Compiled admin assets
│   ├── public/                          # Compiled public assets
│   └── blocks/                          # Compiled block assets
├── node_modules/                         # NPM dependencies (ignored)
├── vendor/                               # Composer dependencies (if used)
├── package.json                          # NPM configuration
├── webpack.config.js                     # Webpack configuration
├── .gitignore                           # Git ignore rules
├── .editorconfig                        # Editor configuration
├── .eslintrc.js                         # ESLint configuration
└── composer.json                        # Composer configuration (optional)
```

## Detailed Structure Explanation

### Root Level Files

- **`local-seo-schema-booking.php`**: Main plugin file containing plugin header, activation/deactivation hooks, and plugin initialization
- **`uninstall.php`**: Handles complete plugin data cleanup when uninstalled via WordPress admin
- **`readme.txt`**: WordPress.org plugin directory readme with description, installation, FAQ, changelog
- **`LICENSE`**: GPLv2 license file as required by WordPress.org

### Core Directories

#### `/includes/` - Core Plugin Architecture
Contains the main plugin classes following WordPress plugin boilerplate structure:
- Object-oriented design with proper class autoloading
- Hook management through loader class
- Internationalization setup
- Plugin lifecycle management

#### `/admin/` - WordPress Admin Interface
- **`class-lsb-admin.php`**: Handles admin menu registration, page rendering, and admin-specific hooks
- **`partials/`**: PHP templates for admin pages using WordPress admin UI standards
- **`css/`** and **`js/`**: Admin-specific assets with proper WordPress enqueuing

#### `/public/` - Front-end Functionality
- **`class-lsb-public.php`**: Manages public-facing hooks, shortcode registration, and front-end asset enqueuing
- **`partials/`**: HTML templates for public-facing components
- **`css/`** and **`js/`**: Public assets with conditional loading

#### `/blocks/` - Gutenberg Block Development
- Modern WordPress block development using `@wordpress/scripts`
- **`src/`**: Source files in JSX/SCSS for development
- **`build/`**: Compiled files generated by webpack
- **`block.json`**: Block metadata following WordPress block API v2

#### `/api/` - REST API Implementation
- Custom REST API endpoints extending `WP_REST_Controller`
- Separate controllers for different functionality areas
- Proper authentication and permission handling

#### `/database/` - Data Layer Management
- Database abstraction layer using WordPress `$wpdb`
- Migration system for schema updates
- Development seeders for testing data

#### `/email/` - Email System
- Template-based email system using WordPress `wp_mail()`
- HTML email templates with CSS inlining
- Customizable email content through WordPress options

#### `/schema/` - JSON-LD Schema Generation
- Modular schema generation system
- Support for different LocalBusiness subtypes
- Template-based approach for schema customization

#### `/security/` - Security Layer
- Comprehensive security implementation
- Nonce handling, data sanitization, rate limiting
- Following WordPress security best practices

#### `/utils/` - Utility Classes
- Reusable utility functions and classes
- Date/time handling with proper timezone support
- Input validation and data formatting

### Build and Development

#### Build System
- **`package.json`**: NPM scripts for development and production builds
- **`webpack.config.js`**: Custom webpack configuration extending `@wordpress/scripts`
- **`/build/`**: Compiled and optimized assets for production

#### Development Tools
- **`.eslintrc.js`**: JavaScript linting following WordPress coding standards
- **`.editorconfig`**: Consistent editor settings across team
- **`phpunit.xml`**: PHP unit testing configuration

### Testing Structure

#### `/tests/` Directory Organization
- **`unit/`**: Isolated unit tests for individual classes and functions
- **`integration/`**: Tests that verify component interactions
- **`fixtures/`**: Reusable test data and mock objects
- **`bootstrap.php`**: Test environment setup

### Asset Management Strategy

#### Development vs Production
- Source files in `/src/` directories within each component
- Compiled files in `/build/` directories
- Conditional asset loading based on page context
- Minification and concatenation for production

#### WordPress Standards Compliance
- Proper use of `wp_enqueue_script()` and `wp_enqueue_style()`
- Dependency management through WordPress dependency system
- Localization of JavaScript strings through `wp_localize_script()`

### Internationalization Structure

#### `/languages/` Directory
- **`.pot`** file: Translation template generated from source code
- **`.po/.mo`** files: Language-specific translations
- Text domain: `local-schema-booking` used consistently throughout

### Security Considerations

#### File Organization for Security
- Sensitive configuration outside web root when possible
- Proper file permissions and access controls
- No direct file access protection in all PHP files
- Nonce verification for all form submissions and AJAX requests

### Performance Optimization

#### Asset Loading Strategy
- Conditional enqueuing based on page requirements
- Minification and concatenation for production
- Critical CSS inlining for above-the-fold content
- Lazy loading for non-critical JavaScript

#### Database Optimization
- Proper indexing on custom tables
- Query optimization and caching strategies
- Minimal database queries on front-end

This structure follows WordPress plugin development best practices while maintaining scalability and maintainability for the Local SEO Schema + Booking plugin.
