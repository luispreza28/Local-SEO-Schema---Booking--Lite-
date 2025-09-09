# Product Requirements Document (PRD)

**Product:** Local SEO Schema + Booking (Lite)  
**Owner/Author:** Luis Preza & GPT-5 Thinking (PM/Eng assist)  
**Version:** v1.0 (MVP)  
**Date:** Sept 8, 2025  
**Target Release:** v1.0.0 (WordPress.org submission)

---

## 1) Overview
**One-liner:** A WordPress plugin that adds valid **LocalBusiness JSON-LD schema** and a **simple appointment booking** flow in under 60 seconds, built for salons, clinics, trades, and other local services.

**Why now:** WP powers ~43% of the web. Local services continuously seek quick SEO wins and simple booking without complex systems. Existing solutions are heavy or pricey. We win by shipping a **lightweight, zero-integration, print-friendly** solution.

**MVP theme:** *Fast setup → Clear value → Sticky workflows (PDF schedule).*  
**Monetization:** Free on WP.org; future Pro tiers for multi-staff, payments, SMS, calendar sync.

---

## 2) Goals & Non‑Goals
### Goals (MVP)
1. Generate valid **LocalBusiness** JSON‑LD from a 1‑page setup wizard.
2. Provide a **booking button/form** (Block + Shortcode) that creates appointments and emails confirmations.
3. Deliver an **Admin Schedule** (Today/Tomorrow), printable and exportable to CSV.
4. Ship a **stable, secure, fast** plugin that passes WP.org review and earns 5⭐ initial ratings.

### Non‑Goals (MVP)
- Payments (Stripe/PayPal), staff calendars, SMS, Google Calendar sync.  
- Complex availability logic (no overlapping resources, no multi-location).  
- Headless, SaaS backends, or multi-tenant dashboards.

---

## 3) Success Metrics (first 90 days)
- **Activation:** ≥70% users complete setup wizard within 5 minutes (instrumented).  
- **Value:** ≥50% sites place booking block/shortcode on at least one page.  
- **Reliability:** <1% booking create API errors over rolling 7 days.  
- **Listing:** 20+ star ratings averaging ≥4.7/5.  
- **Adoption:** 2,000+ active installs.

---

## 4) Target Users & Personas
- **Owner‑Operator Olivia (salon/barbershop):** Wants SEO basics + simple bookings; hates complex tools.  
- **Contractor Carlos (HVAC/plumber/mobile detail):** Needs quick lead capture with dates/times; prints daily schedule.  
- **Clinic Casey (chiro/physio):** Wants compliant contact details, business hours, and appointment requests.

Key constraints: minimal time, non‑technical, relies on WP admin UI and built‑in email.

---

## 5) Competitive Snapshot (brief)
- Heavy booking suites (Amelia, Bookly) = powerful but complex; paywalled features.  
- SEO plugins (Yoast/RankMath) = broad schema but not tuned to booking UX.  
**Our edge:** 60‑sec setup, booking + schedule that “just works,” excellent print/CSV, and a clean Pro upgrade story.

---

## 6) Scope (MVP)
### In‑Scope
- Setup wizard (preset → business details → hours → first service → embed guidance).  
- JSON‑LD generation (LocalBusiness + OpeningHoursSpecification).  
- Services CRUD (name, duration, buffer, active).  
- Booking widget (Gutenberg block + `[lsb_booking]` shortcode).  
- REST endpoints to fetch availability (simple), create booking.  
- Email notifications (owner + customer).  
- Admin: Bookings list + Today/Tomorrow schedule, Print CSS, CSV export.  
- Security basics (nonce, sanitize/escape, prepared SQL, capability checks).  
- i18n-ready strings, uninstall cleanup.

### Out‑of‑Scope (for Pro/future)
- Payments (deposit), multi‑staff, SMS reminders, Google/Outlook sync, multiple locations, advanced availability rules, custom form builder, multi‑language content (beyond i18n framework).

---

## 7) User Stories (MoSCoW)
**Must**
- As an owner, I can finish setup in <3 minutes and see schema live.
- As a site editor, I can add a booking button/form via block or shortcode.
- As a customer, I can request a time and receive an email confirmation.
- As an owner, I can view/print **today/tomorrow** schedule and export CSV.

**Should**
- As an owner, I can define business hours and blackout dates.
- As an owner, I can create services with durations/buffer.

**Could**
- As an owner, I can preview the exact JSON‑LD displayed on the page.
- As a customer, I get friendly validation/errors.

**Won’t (MVP)**
- Take payments or manage staff calendars.

---

## 8) Functional Requirements
### 8.1 Setup Wizard
- Preset selector: Barber, Nail, Clinic, HVAC, Mobile Detail, Generic.  
- Business profile: name, phone, email (notifications), address (street, city, region, zip, country), website URL (default home).  
- Hours: per day open/close (HH:MM).  
- Service quick create: name, duration (min), buffer (min).  
- Completion: show “Schema present ✓”, link to add block, copy shortcode.

### 8.2 Schema Engine
- Output **LocalBusiness** (or subtype mapping by preset) JSON‑LD in `<head>` on front‑end views.  
- Required fields: `@context`, `@type`, `name`, `telephone`, `address{...}`, `openingHoursSpecification[]`, `url`.  
- Option: preview schema JSON in admin.

### 8.3 Services
- Fields: name (req), duration_minutes (req), buffer_minutes (default 0), active (bool).  
- Simple grid list with add/edit/delete (soft delete acceptable in MVP).

### 8.4 Booking Widget (Block + Shortcode)
- Inputs: name, email (required), phone (optional), date, time slot, notes (optional).  
- Availability for a selected service is computed from business hours and blackout dates (no complex conflict logic).  
- Submission creates a `pending` booking and triggers emails (owner + customer).  
- Block attributes: choose service (dropdown), button label, success message string.  
- Shortcode: `[lsb_booking service="<id|slug>"]`.

### 8.5 Emails
- Owner email: booking details + Approve/Cancel links (non‑functional in MVP or links to Admin detail).  
- Customer email: polite confirmation with business details and booking request timestamp.  
- Templates stored in options; tokens available: `{service}`, `{date}`, `{time}`, `{name}`, `{phone}`, `{notes}`, `{business_name}`.

### 8.6 Admin: Bookings & Schedule
- Bookings list (reverse chronological), filter by status.  
- Schedule view: Today & Tomorrow tabs; print‑optimized stylesheet.  
- CSV export (UTC fields + site local time columns).

### 8.7 REST API (namespace `lsb/v1`)
- `GET /availability?service={id}&date=YYYY-MM-DD` → array of time slots.  
- `POST /bookings` → create booking (nonce required).  
- `GET /bookings` (auth, capability) → list/filter for export.

---

## 9) Non‑Functional Requirements
- **Performance:** Adds <20ms server time and <25KB assets on pages without the block; <60KB on pages with widget.  
- **Security:** Nonce on public POST, form honeypot, basic rate‑limit (IP/min window), sanitize/escape all inputs, prepared SQL, capability checks (`manage_options` for settings).  
- **Accessibility:** Form fields labeled; keyboard navigable; contrast AA; error summaries.  
- **Compatibility:** WP 6.4+, PHP 7.4–8.3, MySQL 5.7+/MariaDB 10.3+.  
- **Localization:** All strings via `__()/_e()`; text domain `local-schema-booking`.  
- **Privacy:** No PII sent to third parties; data stays in WP DB; optional telemetry is opt‑in only.  
- **Uninstall:** Remove custom tables and options if admin confirms (checkbox before uninstall action).

---

## 10) Data Model
### Options (serialized under `lsb_business`)
- `type` (LocalBusiness subtype by preset), `name`, `phone`, `email`, `url`, address fields, `hours` (Mon–Sun arrays), `blackouts` (date list), `email_templates` (owner, customer).

### Tables
**`wp_lsb_services`**  
- `id` BIGINT PK  
- `name` VARCHAR(190) NOT NULL  
- `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 30  
- `buffer_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 0  
- `active` TINYINT(1) NOT NULL DEFAULT 1  
- `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP

**`wp_lsb_bookings`**  
- `id` BIGINT PK  
- `service_id` BIGINT NOT NULL (FK services.id)  
- `start_utc` DATETIME NOT NULL  
- `end_utc` DATETIME NOT NULL  
- `customer_name` VARCHAR(190) NOT NULL  
- `customer_email` VARCHAR(190) NOT NULL  
- `customer_phone` VARCHAR(60) NULL  
- `notes` TEXT NULL  
- `status` ENUM('pending','confirmed','cancelled') DEFAULT 'pending'  
- `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP

Indexes: PKs + `KEY service_id` on bookings.

---

## 11) Availability Logic (MVP)
- Inputs: service duration + buffer, business hours for selected date, blackout dates.  
- Generate slots from business open→close minus buffer;  
- Slot granularity: 15 minutes (config constant).  
- No overlap checks beyond time math (MVP has single staff assumption).

---

## 12) UX Flows (summary)
### 12.1 First‑Run Setup
1. Admin installs & activates plugin.  
2. Settings page opens setup wizard.  
3. Choose preset → enter business info & hours → create first service → copy shortcode or insert block tip.  
4. See “Schema present ✓” banner.

### 12.2 Customer Booking
1. Visitor opens page with block/shortcode.  
2. Select date → widget loads available times.  
3. Fill name + email (required), phone optional, notes optional.  
4. Submit → success message shown; emails sent.

### 12.3 Owner Daily Schedule
1. Admin → Local Schema & Booking → Schedule.  
2. Tabs: Today | Tomorrow.  
3. Print or Export CSV.

---

## 13) Admin UI Map
- **Menu:** Local Schema & Booking  
  - Setup (Wizard + Settings)  
  - Services (list/add/edit)  
  - Bookings (list/detail)  
  - Schedule (today/tomorrow; print/csv)

---

## 14) API Spec (detail)
**`GET /wp-json/lsb/v1/availability`**  
Params: `service` (int, required), `date` (YYYY-MM-DD, site TZ).  
Returns: `["09:00","09:30", ...]` (local time strings).

**`POST /wp-json/lsb/v1/bookings`**  
Body: `_wpnonce`, `service_id`, `customer_name`, `customer_email`, `customer_phone?`, `start` (local `YYYY-MM-DDTHH:MM`), `end` (optional; server derives using duration).  
Returns: `{ ok: true, booking_id }` or error.

**`GET /wp-json/lsb/v1/bookings`** (auth)  
Query: `status?`, `date_from?`, `date_to?`.  
Returns: array of bookings with local & UTC timestamps.

---

## 15) Security & Privacy
- Nonce verification for public POST, honeypot field (hidden) must be empty.  
- Basic rate‑limit: max 3 submissions per IP per 5 minutes.  
- Data sanitization: `sanitize_text_field`, `sanitize_email`, prepared queries.  
- Capabilities: `manage_options` for settings; `edit_lsb_bookings` (custom cap) for schedule/export.  
- No third‑party data exfiltration; PII stored only in WP DB.  
- Uninstall routine deletes plugin tables and options.

---

## 16) Telemetry & Logging (optional, opt‑in)
- Toggle: “Help improve this plugin” (off by default).  
- If on, send anonymized events: setup completed, block placed, booking success/error counts.  
- No PII; per WP.org guidelines.

---

## 17) Performance Targets
- Front‑end block JS < 25KB minified; only enqueued on pages using block/shortcode.  
- Admin pages load in <200ms server time on typical shared hosting.  
- Availability computation O(n) over time slots; sub‑50ms per request.

---

## 18) Localization & Formatting
- All strings via `__()`, `esc_html__()`.  
- Dates/times follow site timezone and format; emails show local date/time.  
- Address supports international fields; default country = site setting or user choice.

---

## 19) Testing & QA Plan
- **Unit:** Schema builder returns required fields; availability math with buffers.  
- **Integration:** Booking create → DB row + two emails dispatched.  
- **Admin UI:** CRUD services; CSV export encoding.  
- **Browser:** Latest Chrome/Firefox/Safari/Edge; mobile Safari/Chrome.  
- **WP Matrix:** WP 6.4–6.6; PHP 7.4, 8.0, 8.1, 8.2, 8.3.  
- **Security:** Nonce failure returns 403; honeypot traps; SQL is prepared.

---

## 20) Release Checklist
- Readme.txt complete (short/long description, FAQs, tags).  
- Assets: icon-256, banner-1544×500, screenshots (6), 90‑sec demo.  
- Code: namespace prefix (`lsb_`), text domain, escaping, `dbDelta` tables on activation, uninstall hook.  
- Manual QA on fresh WP site end‑to‑end.

---

## 21) Pricing & Packaging (post‑MVP)
- **Free (WP.org):** Everything in MVP.  
- **Pro ($99/yr):** Multi‑staff, Stripe/PayPal, SMS reminders (usage billed), Google Calendar sync, custom fields, deposits/fees, multi‑location.  
- **Agency ($299/yr / 10 sites; $599 unlimited):** License manager + priority support.

---

## 22) Risks & Mitigations
- **Email deliverability:** Use WP mail; document SMTP plugin setup.  
- **Timezones/formatting issues:** Always store UTC; render site TZ.  
- **Directory visibility:** Optimize listing keywords; ship polished screenshots and video.  
- **Scope creep:** Keep MVP tight; fast follow with minor updates.

---

## 23) Roadmap (90 days)
- **v1.1:** Confirm/Cancel statuses in admin + email links; shortcode attributes for labels.  
- **v1.2:** Multi‑staff (Pro), staff availability, conflict checks.  
- **v1.3:** Stripe/PayPal (Pro), deposits, Google Calendar sync.  
- **v1.4:** SMS reminders (Pro) with usage billing, analytics panel.

---

## 24) Open Questions
1. Which LocalBusiness subtypes per preset (e.g., `HairSalon`, `MedicalClinic`, `HVACBusiness`)?  
2. Do we allow custom slot granularity in MVP (15 vs 30 min) or lock to 15?  
3. Should owner emails include ICS attachments in MVP? (likely no; v1.1)  
4. Should booking confirmation be auto‑confirm or stay `pending` by default?

---

## 25) Acceptance Criteria (MVP)
- Setup wizard completes and persists options; front‑end renders valid JSON‑LD (passes Google Rich Results test).  
- Users can place a booking form via block/shortcode; submitting creates a DB row with correct UTC timestamps and sends two emails.  
- Schedule page shows today/tomorrow entries with print CSS; CSV export downloads with expected columns.  
- All inputs sanitized; nonces verified; uninstall removes tables/options.  
- Plugin activates on WP 6.4+ / PHP 7.4–8.3 without notices or fatal errors.

