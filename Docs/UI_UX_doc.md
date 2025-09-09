# UI/UX Documentation for Local SEO Schema + Booking (Lite)

## Design System Overview

The Local SEO Schema + Booking plugin follows WordPress admin design patterns while providing a clean, professional interface for both administrators and end users. The design emphasizes simplicity, accessibility, and quick task completion.

### Design Principles

1. **Simplicity First**: Minimize cognitive load with clear, focused interfaces
2. **WordPress Native**: Leverage existing WordPress UI patterns and components
3. **Accessibility**: WCAG 2.1 AA compliance throughout
4. **Mobile Responsive**: Optimal experience across all device sizes
5. **Performance**: Lightweight assets with conditional loading

## Color Palette

### Primary Colors
- **WordPress Blue**: `#0073aa` - Primary actions, links, active states
- **WordPress Dark Blue**: `#005177` - Hover states, focused elements
- **WordPress Light Blue**: `#00a0d2` - Secondary actions, info states

### Status Colors
- **Success Green**: `#46b450` - Confirmations, completed bookings
- **Warning Orange**: `#ffb900` - Pending bookings, attention needed
- **Error Red**: `#dc3232` - Errors, cancelled bookings, validation issues
- **Info Blue**: `#00a0d2` - Informational messages, help text

### Neutral Colors
- **Text Primary**: `#23282d` - Main text, headings
- **Text Secondary**: `#555d66` - Secondary text, descriptions
- **Border Light**: `#e2e4e7` - Subtle borders, separators
- **Background Light**: `#f1f1f1` - Section backgrounds, alternating rows
- **Background White**: `#ffffff` - Main backgrounds, cards

## Typography

### Font Stack
```css
font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
```

### Type Scale
- **Heading 1**: `2rem` (32px) - Page titles
- **Heading 2**: `1.5rem` (24px) - Section headings
- **Heading 3**: `1.25rem` (20px) - Subsection headings
- **Body Text**: `1rem` (16px) - Regular content
- **Small Text**: `0.875rem` (14px) - Meta information, captions
- **Micro Text**: `0.75rem` (12px) - Timestamps, fine print

### Font Weights
- **Regular**: `400` - Body text
- **Medium**: `500` - Emphasis, labels
- **Semibold**: `600` - Headings, buttons

## Component Library

### Buttons

#### Primary Button
```css
.lsb-button-primary {
  background: #0073aa;
  color: #ffffff;
  border: 1px solid #0073aa;
  padding: 8px 16px;
  border-radius: 3px;
  font-weight: 500;
}
```

#### Secondary Button
```css
.lsb-button-secondary {
  background: #ffffff;
  color: #0073aa;
  border: 1px solid #0073aa;
  padding: 8px 16px;
  border-radius: 3px;
}
```

#### Danger Button
```css
.lsb-button-danger {
  background: #dc3232;
  color: #ffffff;
  border: 1px solid #dc3232;
  padding: 8px 16px;
  border-radius: 3px;
}
```

### Form Elements

#### Input Fields
- Standard WordPress admin input styling
- Clear focus states with blue outline
- Consistent padding: `8px 12px`
- Border radius: `3px`
- Error states with red border and icon

#### Select Dropdowns
- Native WordPress select styling
- Custom arrow icon for consistency
- Proper keyboard navigation support

#### Time Pickers
- 12/24 hour format based on WordPress settings
- Step increments of 15 minutes
- Clear AM/PM indicators

### Cards and Panels

#### Admin Cards
```css
.lsb-card {
  background: #ffffff;
  border: 1px solid #e2e4e7;
  border-radius: 4px;
  padding: 20px;
  margin-bottom: 20px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
```

#### Status Badges
```css
.lsb-status-pending { background: #ffb900; color: #ffffff; }
.lsb-status-confirmed { background: #46b450; color: #ffffff; }
.lsb-status-cancelled { background: #dc3232; color: #ffffff; }
```

## User Experience Flows

### 1. Setup Wizard Flow

#### Step 1: Business Type Selection
- **Layout**: Grid of preset cards with icons
- **Interaction**: Single selection with visual feedback
- **Accessibility**: Keyboard navigation, screen reader labels

#### Step 2: Business Information
- **Layout**: Two-column form layout
- **Required Fields**: Clear asterisk indicators
- **Validation**: Real-time validation with helpful error messages

#### Step 3: Business Hours
- **Layout**: Day-by-day time picker grid
- **Interaction**: Toggle for closed days
- **Convenience**: "Copy to all days" functionality

#### Step 4: First Service
- **Layout**: Simple form with duration helpers
- **Guidance**: Tooltips explaining duration vs buffer time
- **Preview**: Live preview of how service appears

#### Step 5: Completion
- **Layout**: Success message with next steps
- **Actions**: Copy shortcode, insert block buttons
- **Verification**: "Schema present ✓" confirmation

### 2. Customer Booking Flow

#### Date Selection
- **Component**: Calendar widget with available dates highlighted
- **Interaction**: Click/tap to select date
- **Feedback**: Disabled dates clearly marked
- **Mobile**: Touch-friendly date picker

#### Time Selection
- **Component**: Grid of available time slots
- **Loading**: Skeleton loading while fetching availability
- **Selection**: Clear visual selection state
- **Mobile**: Scrollable time slot list

#### Information Form
- **Layout**: Single column, progressive disclosure
- **Required Fields**: Name and email clearly marked
- **Optional Fields**: Phone and notes with clear labels
- **Validation**: Inline validation with helpful messages

#### Confirmation
- **Layout**: Summary card with booking details
- **Feedback**: Clear success message
- **Next Steps**: Information about what happens next

### 3. Admin Management Flows

#### Bookings List
- **Layout**: WordPress-standard list table
- **Filters**: Status filter tabs (All, Pending, Confirmed, Cancelled)
- **Actions**: Bulk actions for status changes
- **Search**: Search by customer name or email
- **Pagination**: Standard WordPress pagination

#### Schedule View
- **Layout**: Tab interface (Today/Tomorrow)
- **Display**: Timeline view with booking blocks
- **Actions**: Print and CSV export buttons
- **Mobile**: Responsive table with horizontal scroll

#### Services Management
- **Layout**: Standard WordPress CRUD interface
- **Inline Editing**: Quick edit functionality
- **Bulk Actions**: Enable/disable multiple services
- **Drag & Drop**: Reorder services (future enhancement)

## Responsive Design Requirements

### Breakpoints
- **Mobile**: `< 768px`
- **Tablet**: `768px - 1024px`
- **Desktop**: `> 1024px`

### Mobile Considerations
- **Touch Targets**: Minimum 44px touch targets
- **Navigation**: Collapsible admin menu
- **Forms**: Stacked form layouts
- **Tables**: Horizontal scroll with sticky columns
- **Time Selection**: Vertical list instead of grid

### Tablet Considerations
- **Forms**: Two-column layouts where appropriate
- **Navigation**: Condensed admin menu
- **Touch**: Larger touch targets than desktop

## Accessibility Standards

### WCAG 2.1 AA Compliance

#### Color and Contrast
- **Text Contrast**: Minimum 4.5:1 ratio for normal text
- **Large Text**: Minimum 3:1 ratio for text 18px+ or bold 14px+
- **UI Elements**: Minimum 3:1 ratio for interactive elements

#### Keyboard Navigation
- **Tab Order**: Logical tab sequence throughout interface
- **Focus Indicators**: Clear visual focus indicators
- **Keyboard Shortcuts**: Standard WordPress admin shortcuts
- **Skip Links**: Skip to main content links

#### Screen Reader Support
- **ARIA Labels**: Descriptive labels for all interactive elements
- **Headings**: Proper heading hierarchy (h1-h6)
- **Form Labels**: Explicit labels for all form controls
- **Status Messages**: Live regions for dynamic content updates

#### Form Accessibility
- **Required Fields**: Clear indication with aria-required
- **Error Messages**: Associated with form fields via aria-describedby
- **Field Groups**: Related fields grouped with fieldset/legend
- **Instructions**: Clear instructions and help text

### Accessibility Testing Checklist
- [ ] All interactive elements accessible via keyboard
- [ ] Screen reader testing with NVDA/JAWS
- [ ] Color contrast validation
- [ ] Focus indicator visibility
- [ ] Form label associations
- [ ] Error message clarity

## Component Specifications

### Booking Widget (Public)

#### Desktop Layout
```
┌─────────────────────────────────────┐
│ Select a Service                    │
│ [Service Dropdown ▼]                │
│                                     │
│ Choose Date                         │
│ [Calendar Widget]                   │
│                                     │
│ Available Times                     │
│ [09:00] [09:30] [10:00] [10:30]    │
│ [11:00] [11:30] [12:00] [12:30]    │
│                                     │
│ Your Information                    │
│ Name* [________________]            │
│ Email* [_______________]            │
│ Phone  [_______________]            │
│ Notes  [_______________]            │
│        [_______________]            │
│                                     │
│        [Book Appointment]           │
└─────────────────────────────────────┘
```

#### Mobile Layout
```
┌─────────────────────┐
│ Select Service      │
│ [Dropdown ▼]        │
│                     │
│ Choose Date         │
│ [Date Picker]       │
│                     │
│ Available Times     │
│ [09:00 AM]         │
│ [09:30 AM]         │
│ [10:00 AM]         │
│ [Show More...]     │
│                     │
│ Your Information    │
│ Name*              │
│ [____________]     │
│ Email*             │
│ [____________]     │
│ Phone              │
│ [____________]     │
│ Notes              │
│ [____________]     │
│                     │
│ [Book Appointment] │
└─────────────────────┘
```

### Admin Schedule View

#### Desktop Layout
```
┌─────────────────────────────────────────────────────────┐
│ [Today] [Tomorrow]                    [Print] [Export]  │
├─────────────────────────────────────────────────────────┤
│ Time    | Service      | Customer    | Contact          │
├─────────────────────────────────────────────────────────┤
│ 09:00   | Haircut      | John Doe    | john@email.com   │
│ 09:30   | Beard Trim   | Jane Smith  | jane@email.com   │
│ 10:00   | [Available]  |             |                  │
│ 10:30   | Color        | Bob Johnson | bob@email.com    │
└─────────────────────────────────────────────────────────┘
```

### Print Styles

#### Print-Optimized Schedule
- Remove colors, use high contrast
- Hide interactive elements (buttons, links)
- Add business name and date headers
- Optimize for 8.5x11" paper
- Include contact information footer

```css
@media print {
  .lsb-no-print { display: none; }
  .lsb-schedule { 
    font-size: 12pt; 
    color: #000; 
    background: #fff; 
  }
  .lsb-schedule-header {
    border-bottom: 2pt solid #000;
    margin-bottom: 20pt;
  }
}
```

## User Journey Maps

### New User Journey
1. **Discovery**: Plugin installation and activation
2. **Onboarding**: Setup wizard completion
3. **Implementation**: Adding booking widget to site
4. **First Booking**: Receiving and managing first appointment
5. **Daily Use**: Checking schedule and managing bookings

### Customer Journey
1. **Discovery**: Finding booking widget on business website
2. **Selection**: Choosing service and preferred time
3. **Booking**: Filling out contact information
4. **Confirmation**: Receiving booking confirmation email
5. **Appointment**: Attending scheduled appointment

## Design Tool Integration

### Figma Components
- Create component library in Figma
- Include all UI states (default, hover, focus, disabled)
- Maintain design tokens for colors, spacing, typography
- Regular sync between design and development

### WordPress Block Editor
- Custom block category: "Local SEO Booking"
- Block icon consistent with plugin branding
- Block controls follow Gutenberg patterns
- Preview mode shows realistic booking widget

## Performance Considerations

### Asset Loading Strategy
- **Critical CSS**: Inline critical styles for above-fold content
- **Progressive Enhancement**: Base functionality without JavaScript
- **Lazy Loading**: Load calendar widget on interaction
- **Caching**: Leverage browser caching for static assets

### Image Optimization
- **Icons**: SVG icons for scalability and performance
- **Backgrounds**: CSS gradients instead of images where possible
- **Responsive Images**: Serve appropriate sizes for different screens

This UI/UX documentation ensures a consistent, accessible, and user-friendly experience across all aspects of the Local SEO Schema + Booking plugin, while maintaining WordPress design standards and best practices.
