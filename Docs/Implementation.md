# Implementation Plan for Local SEO Schema + Booking (Lite)

## Feature Analysis

### Identified Features:

1. **Setup Wizard** - One-page configuration with preset selector, business details, hours, and first service
2. **JSON-LD Schema Engine** - Generates valid LocalBusiness schema markup in page head
3. **Services Management** - CRUD operations for services with duration, buffer, and active status
4. **Booking Widget** - Gutenberg block and shortcode for appointment requests
5. **Availability Engine** - Computes available time slots based on business hours and blackouts
6. **Email Notifications** - Automated emails to owner and customer on booking creation
7. **Admin Dashboard** - Bookings list, schedule views (today/tomorrow), print and CSV export
8. **REST API** - Endpoints for availability, booking creation, and booking management
9. **Security Framework** - Nonce verification, sanitization, rate limiting, capability checks
10. **Internationalization** - i18n-ready strings and localization support
11. **Uninstall Cleanup** - Complete removal of plugin data on uninstall

### Feature Categorization:

- **Must-Have Features:** Setup Wizard, JSON-LD Schema Engine, Services Management, Booking Widget, Availability Engine, Email Notifications, Admin Dashboard, REST API, Security Framework
- **Should-Have Features:** Print/CSV Export, Internationalization, Uninstall Cleanup, Blackout Dates
- **Nice-to-Have Features:** Schema Preview, Advanced Validation, Telemetry (opt-in)

## Recommended Tech Stack

### Backend Framework:
- **Technology:** WordPress Plugin Architecture (PHP 7.4-8.3) - Native WordPress development using hooks, actions, and filters
- **Documentation:** https://developer.wordpress.org/plugins/

### Frontend Framework:
- **Technology:** WordPress Gutenberg Block Development (React/JSX) - For the booking block interface
- **Documentation:** https://developer.wordpress.org/block-editor/

### Database:
- **Technology:** WordPress Database API with Custom Tables - Leverages WordPress $wpdb for custom booking tables
- **Documentation:** https://developer.wordpress.org/apis/handbook/database/

### REST API:
- **Technology:** WordPress REST API Framework - Custom endpoints using WP_REST_Server
- **Documentation:** https://developer.wordpress.org/rest-api/

### Email System:
- **Technology:** WordPress Mail Functions (wp_mail) - Built-in WordPress email system
- **Documentation:** https://developer.wordpress.org/reference/functions/wp_mail/

### Asset Management:
- **Technology:** WordPress Enqueue System - wp_enqueue_script/style for proper asset loading
- **Documentation:** https://developer.wordpress.org/themes/basics/including-css-javascript/

### Security:
- **Technology:** WordPress Security APIs - Nonces, sanitization, validation functions
- **Documentation:** https://developer.wordpress.org/plugins/security/

### Additional Tools:
- **Build Tool:** WordPress Scripts (@wordpress/scripts) - Official build tool for modern WordPress development
- **Documentation:** https://developer.wordpress.org/block-editor/reference-guides/packages/packages-scripts/
- **Testing:** PHPUnit for WordPress - Unit testing framework
- **Documentation:** https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/
- **Code Standards:** WordPress Coding Standards (WPCS) - Official coding standards
- **Documentation:** https://developer.wordpress.org/coding-standards/

## Implementation Stages

### Stage 1: Foundation & Setup

**Duration:** 2-3 weeks

**Dependencies:** None

#### Sub-steps:

- [ ] Set up WordPress development environment with Local by Flywheel or similar
- [ ] Initialize plugin structure with main plugin file, activation/deactivation hooks
- [ ] Configure build tools using @wordpress/scripts for modern JS/CSS compilation
- [ ] Create database schema with wp_lsb_services and wp_lsb_bookings tables
- [ ] Implement plugin activation hook with dbDelta for table creation
- [ ] Set up basic admin menu structure and capability management
- [ ] Create uninstall.php for complete data cleanup
- [ ] Establish coding standards and linting with WPCS

### Stage 2: Core Features

**Duration:** 4-5 weeks

**Dependencies:** Stage 1 completion

#### Sub-steps:

- [ ] Implement setup wizard with preset selector and business profile forms
- [ ] Create business hours configuration interface with time pickers
- [ ] Build JSON-LD schema generator for LocalBusiness with subtype mapping
- [ ] Develop services CRUD interface in WordPress admin
- [ ] Create availability calculation engine with business hours logic
- [ ] Implement basic booking form with name, email, phone, date, time inputs
- [ ] Set up WordPress REST API endpoints for availability and booking creation
- [ ] Build email notification system with customizable templates
- [ ] Create admin bookings list with status filtering

### Stage 3: Advanced Features

**Duration:** 3-4 weeks

**Dependencies:** Stage 2 completion

#### Sub-steps:

- [ ] Develop Gutenberg booking block with React components
- [ ] Implement shortcode system for booking widget embedding
- [ ] Create schedule view with today/tomorrow tabs and print styling
- [ ] Add CSV export functionality with UTC and local time columns
- [ ] Implement blackout dates management interface
- [ ] Build comprehensive security layer with nonces, sanitization, rate limiting
- [ ] Add form validation and user-friendly error messaging
- [ ] Integrate honeypot anti-spam protection
- [ ] Create schema preview functionality in admin

### Stage 4: Polish & Optimization

**Duration:** 2-3 weeks

**Dependencies:** Stage 3 completion

#### Sub-steps:

- [ ] Conduct comprehensive security testing and penetration testing
- [ ] Optimize database queries and implement proper indexing
- [ ] Add internationalization support with translatable strings
- [ ] Implement comprehensive error handling and logging
- [ ] Create responsive design for booking widget and admin interfaces
- [ ] Add accessibility features (ARIA labels, keyboard navigation, screen reader support)
- [ ] Optimize asset loading and implement conditional enqueuing
- [ ] Prepare WordPress.org submission package with readme.txt and assets
- [ ] Conduct cross-browser testing and mobile responsiveness validation
- [ ] Performance optimization to meet <20ms server time target

## Resource Links

- [WordPress Plugin Developer Handbook](https://developer.wordpress.org/plugins/)
- [WordPress REST API Handbook](https://developer.wordpress.org/rest-api/)
- [WordPress Block Editor Handbook](https://developer.wordpress.org/block-editor/)
- [WordPress Database API](https://developer.wordpress.org/apis/handbook/database/)
- [WordPress Security Best Practices](https://developer.wordpress.org/plugins/security/)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- [WordPress Plugin Review Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/)
- [WordPress Internationalization](https://developer.wordpress.org/plugins/internationalization/)
- [WordPress Testing Handbook](https://make.wordpress.org/core/handbook/testing/)
- [JSON-LD Schema.org Documentation](https://schema.org/LocalBusiness)

## Timeline and Dependencies

### Critical Path:
1. Foundation setup → Core booking functionality → Advanced features → Polish and optimization
2. Database schema must be completed before any booking operations
3. REST API endpoints required before Gutenberg block development
4. Security implementation should be integrated throughout, not added at the end
5. Testing and optimization should be continuous, with formal testing phase in Stage 4

### Risk Mitigation:
- **Email Deliverability:** Document SMTP plugin setup and test with multiple email providers
- **WordPress.org Review:** Follow all guidelines strictly and prepare comprehensive documentation
- **Performance:** Implement caching strategies and optimize database queries from the start
- **Security:** Regular security audits and penetration testing throughout development
- **Compatibility:** Test across WordPress versions 6.4-6.6 and PHP 7.4-8.3

### Success Metrics Tracking:
- Setup wizard completion rate (target: ≥70% within 5 minutes)
- Block/shortcode placement rate (target: ≥50% of sites)
- API error rate (target: <1% over 7 days)
- Performance benchmarks (target: <20ms server time, <60KB assets)
- User satisfaction (target: ≥4.7/5 stars, 2,000+ active installs)
