# McAfee Mediation Booking Plugin

## Comprehensive Code Review Report

**Plugin Name:** McAfee Mediation Booking  
**Plugin Version:** 1.0.0  
**PHP Requirement:** 8.0+  
**WordPress Requirement:** 6.0+  
**Review Date:** June 2, 2026  
**Reviewer:** Senior WordPress Developer

---

## 1. Executive Summary

This plugin provides a multi-step mediation scheduling form with calendar picker and user details collection. The architecture follows WordPress best practices with separate classes for different concerns (CPT, AJAX, Shortcode, Admin).

### Overall Assessment

| Category | Rating |
|----------|--------|
| Security | ⚠️ Needs Improvement |
| Performance | ⚠️ Needs Improvement |
| Code Quality | ⚠️ Needs Improvement |
| Maintainability | ⚠️ Needs Improvement |
| Documentation | ✅ Good |

---

## 2. Plugin Architecture Overview

The plugin follows a modular WordPress architecture with separate classes for different concerns:

```
mcafee-booking-plugin/
├── mcafee-booking.php                     # Main entry point, constants, boot
├── readme.txt                             # WordPress.org plugin readme
│
├── includes/
│   ├── class-mcafee-booking-cpt.php       # Custom Post Type & DB setup
│   ├── class-mcafee-booking-ajax.php      # AJAX endpoints (3 actions)
│   ├── class-mcafee-booking-shortcode.php  # Shortcode registration
│   └── class-mcafee-booking-admin.php      # Admin menus (3 pages)
│
├── templates/
│   └── form.php                           # Booking form HTML (3 steps)
│
└── assets/
    ├── css/
    │   ├── booking.css                    # Frontend form styles
    │   └── admin.css                      # Admin styles
    └── js/
        └── booking.js                     # Frontend JavaScript
```

### File Responsibility Matrix

| File | Responsibility | Key Functions/Methods |
|------|----------------|---------------------|
| `mcafee-booking.php` | Main plugin file | Constants, autoload, activation hooks |
| `class-mcafee-booking-cpt.php` | CPT & DB | `register_post_type()`, `create_db_table()` |
| `class-mcafee-booking-ajax.php` | AJAX handlers | `get_neutrals()`, `get_availability()`, `submit_booking()` |
| `class-mcafee-booking-shortcode.php` | Shortcode | `render()`, `enqueue()` |
| `class-mcafee-booking-admin.php` | Admin interface | `register_menus()`, `page_bookings()`, `page_settings()` |
| `templates/form.php` | Form template | Multi-step HTML form |
| `assets/css/booking.css` | Frontend styles | All form styling |
| `assets/js/booking.js` | Frontend JS | Calendar, validation, AJAX |

---

## 3. Issues Identified

### 3.1 Security Issues (CRITICAL)

| Severity | File | Line | Issue | Recommendation |
|----------|------|------|-------|----------------|
| 🔴 HIGH | `class-mcafee-booking-ajax.php` | 168 | Hardcoded email `info@mcafeemediation.com` in From header | Add setting for configurable email |
| 🔴 HIGH | `class-mcafee-booking-ajax.php` | 328 | Same hardcoded email in contact link | Add setting for configurable email |
| 🟡 MEDIUM | `class-mcafee-booking-admin.php` | 79 | `wp_verify_nonce()` not explicitly checking for `false` | Change to `if ( false === wp_verify_nonce(...) )` |
| 🟡 MEDIUM | `class-mcafee-booking-ajax.php` | 57-59 | Missing `wp_unslash()` before sanitization | Add wp_unslash() to all $_POST handling |
| 🟡 MEDIUM | `class-mcafee-booking-admin.php` | 89 | Status filter not using whitelist | Use `in_array()` with allowed values |
| 🟢 LOW | `class-mcafee-booking-ajax.php` | 94 | No validation that `booking_date` is valid date format | Add `DateTime::createFromFormat()` validation |

### 3.2 Performance Issues

| Severity | File | Issue | Impact |
|----------|------|-------|--------|
| 🟡 MEDIUM | `class-mcafee-booking-ajax.php:37-44` | `get_posts()` called on every AJAX request without caching | High DB load |
| 🟡 MEDIUM | `class-mcafee-booking-shortcode.php:20` | `has_shortcode()` runs on every page load | Slowdown on large sites |
| 🟢 LOW | `class-mcafee-booking-ajax.php:74-80` | Dynamic SQL placeholders rebuilt each request | Minor |
| 🟢 LOW | `class-mcafee-booking-admin.php:91` | No pagination on bookings list table | Performance issues with many bookings |

### 3.3 Unnecessary / Dead Code

| Severity | File | Line | Issue |
|----------|------|------|-------|
| 🟡 MEDIUM | `class-mcafee-booking-shortcode.php` | 19-22 | Unreliable has_shortcode() check for Gutenberg/blocks |
| 🟢 LOW | `templates/form.php` | 32-34 | Skeleton loaders in PHP - should be JS-generated |
| 🟢 LOW | `assets/css/booking.css` | 184 | Unused skeleton animation classes |

### 3.4 Coding Standards Violations

| Severity | File | Issue |
|----------|------|-------|
| 🟡 MEDIUM | All PHP files | Missing `@package` DocBlock annotations |
| 🟡 MEDIUM | `class-mcafee-booking-ajax.php:198-337` | 150+ lines inline email templates - should be separate files |
| 🟡 MEDIUM | `class-mcafee-booking-admin.php` | HTML mixed with PHP in single methods |
| 🟢 LOW | All PHP files | Missing file-level DocBlock with copyright |
| 🟢 LOW | `class-mcafee-booking-ajax.php:166-169` | Email headers not RFC 2047 compliant |

### 3.5 Potential Bugs

| Severity | File | Line | Issue |
|----------|------|------|-------|
| 🟡 MEDIUM | `class-mcafee-booking-ajax.php` | 66-71 | When no neutrals selected, query returns ALL bookings in month |
| 🟢 LOW | `class-mcafee-booking-admin.php` | 84 | Missing `wp_die()` after status update - continues to load page |
| 🟢 LOW | `class-mcafee-booking-shortcode.php` | 40-52 | i18n arrays hardcoded in localize_script - not extensible |

---

## 4. Detailed Code Analysis by File

### 4.1 mcafee-booking.php

**Status:** ✅ GOOD

**Strengths:**
- Proper `ABSPATH` check at line 13
- Clean constant definitions
- Proper plugin boot with action hooks
- Version constant for cache busting

**Areas for Improvement:**
- Add version checks on activation (WordPress/PHP minimum)
- Consider using `plugin_basename()` for URL constant
- Add `register_uninstall_hook()` for cleanup

```php
// Recommended addition for activation check
register_activation_hook( __FILE__, function () {
    $plugin_data = get_plugin_data( __FILE__ );
    if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( 'This plugin requires PHP 8.0 or higher.' );
    }
});
```

---

### 4.2 includes/class-mcafee-booking-cpt.php

**Status:** ⚠️ NEEDS IMPROVEMENT

**Strengths:**
- Clean CPT registration
- Proper use of `dbDelta()` for table creation
- Appropriate menu icon and supports

**Issues Found:**

1. **No DB schema versioning** - Cannot track migrations
2. **Missing index** - No index on `created_at` for sorting
3. **No table existence check** - Could cause errors on reactivation

```php
// Recommended: Add version tracking
add_option( 'mcafee_booking_db_version', '1.0.0' );

// Recommended: Add missing index
KEY created_at (created_at)
```

---

### 4.3 includes/class-mcafee-booking-ajax.php

**Status:** ⚠️ NEEDS IMPROVEMENT

**Strengths:**
- Nonce verification implemented
- SQL queries use `$wpdb->prepare()` correctly
- Good email sending logic with both HTML and plain text

**Critical Issues:**

1. **Hardcoded email addresses** (Lines 168, 328, 358)
```php
// CURRENT (SECURITY ISSUE)
'From: ' . $site_name . ' <info@mcafeemediation.com>'

// RECOMMENDED - Add to settings
$from_email = get_option( 'mcafee_booking_from_email', 'info@mcafeemediation.com' );
'From: ' . $site_name . ' <' . $from_email . '>'
```

2. **No transient caching for neutrals**
```php
// RECOMMENDED - Add caching
$neutrals = get_transient( 'mcafee_neutrals_cache' );
if ( false === $neutrals ) {
    $neutrals = get_posts([...]);
    set_transient( 'mcafee_neutrals_cache', $neutrals, HOUR_IN_SECONDS );
}
```

3. **Missing wp_unslash()**
```php
// CURRENT
$neutral_ids = isset( $_POST['neutral_ids'] ) ? array_map( 'absint', (array) $_POST['neutral_ids'] ) : [];

// RECOMMENDED
$neutral_ids = isset( $_POST['neutral_ids'] ) ? array_map( 'absint', array_map( 'intval', (array) wp_unslash( $_POST['neutral_ids'] ) ) ) : [];
```

---

### 4.4 includes/class-mcafee-booking-shortcode.php

**Status:** ⚠️ NEEDS IMPROVEMENT

**Strengths:**
- Clean shortcode registration
- Proper asset enqueueing with versioning
- Good use of `wp_localize_script()`

**Issues:**

1. **Unreliable `has_shortcode()` check**
```php
// CURRENT - Fails in Gutenberg, cached pages, AJAX content
if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'mcafee_booking' ) ) {
    return;
}

// RECOMMENDED - Either always enqueue or use do_shortcode() wrapper
// Option 1: Always enqueue (simpler)
// Option 2: Check for shortcode in post content or in $_GET
```

---

### 4.5 includes/class-mcafee-booking-admin.php

**Status:** ⚠️ NEEDS IMPROVEMENT

**Strengths:**
- Clean menu registration structure
- Proper capability checks
- Good use of WP_List_Table styling

**Issues:**

1. **Nonce verification bug**
```php
// CURRENT - Incorrect
if ( wp_verify_nonce( $_POST['_wpnonce'], 'mcafee_booking_action' ) ) {

// RECOMMENDED - Check for false explicitly
if ( isset( $_POST['_wpnonce'] ) && wp_verify_nonce( $_POST['_wpnonce'], 'mcafee_booking_action' ) ) {
```

2. **Status filter not whitelisted**
```php
// CURRENT - Can accept any value
$filter_status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';

// RECOMMENDED - Whitelist approach
$allowed_statuses = [ 'pending', 'confirmed', 'cancelled' ];
$filter_status = isset( $_GET['status'] ) && in_array( $_GET['status'], $allowed_statuses, true ) ? $_GET['status'] : '';
```

3. **No pagination** - Will slow down with many bookings

---

### 4.6 templates/form.php

**Status:** ✅ GOOD

**Strengths:**
- Proper ABSPATH check
- Good use of ARIA labels for accessibility
- Clean multi-step structure
- Internationalization functions used properly

**Areas for Improvement:**
- Move skeleton loaders to JavaScript
- Add `formnovalidate` for better UX
- Consider adding CSRF field to form

---

### 4.7 assets/js/booking.js

**Status:** ✅ GOOD

**Strengths:**
- Clean jQuery usage
- Proper escaping with `escHtml()` helper
- Good state management
- Event handling is well structured

**Areas for Improvement:**
- Consider using `fetch()` instead of `$.post()`
- Add error boundary for unexpected JSON
- Consider adding request timeout handling

---

### 4.8 assets/css/booking.css

**Status:** ✅ GOOD

**Strengths:**
- Well-organized CSS custom properties
- Good responsive design
- Consistent naming conventions
- Accessible focus states

**Areas for Improvement:**
- Add `prefers-reduced-motion` media query
- Some skeleton classes may be unused

---

## 5. AJAX Endpoints Reference

| Action | Handler Method | Purpose | Public? |
|--------|---------------|---------|---------|
| `mcafee_get_neutrals` | `get_neutrals()` | Fetch all neutral mediators | Yes |
| `mcafee_get_availability` | `get_availability()` | Get booked dates for calendar | Yes |
| `mcafee_submit_booking` | `submit_booking()` | Save booking and send emails | Yes |

---

## 6. Admin Pages Reference

| Menu | Page Callback | Purpose |
|------|--------------|---------|
| McAfee Booking (main) | `page_bookings()` | List/manage all bookings |
| All Bookings | `page_bookings()` | Filtered booking list |
| Neutrals | (built-in CPT) | Manage mediator profiles |
| Settings | `page_settings()` | Configure time slots, booking window |

---

## 7. Database Schema

Table: `wp_mcafee_bookings` (prefix may vary based on WP config)

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT(20) | PRIMARY KEY, AUTO_INCREMENT | Unique booking ID |
| neutral_id | BIGINT(20) | DEFAULT 0 | FK to mcafee_neutral CPT |
| booking_date | DATE | NOT NULL | Scheduled date |
| booking_time | VARCHAR(10) | NOT NULL DEFAULT '' | Time slot (e.g., "9:00 AM") |
| first_name | VARCHAR(100) | NOT NULL DEFAULT '' | Client first name |
| last_name | VARCHAR(100) | NOT NULL DEFAULT '' | Client last name |
| email | VARCHAR(200) | NOT NULL DEFAULT '' | Client email |
| phone | VARCHAR(50) | NOT NULL DEFAULT '' | Client phone |
| case_type | VARCHAR(100) | NOT NULL DEFAULT '' | Type of case |
| case_number | VARCHAR(100) | NOT NULL DEFAULT '' | Case/file number |
| notes | TEXT | NOT NULL | Additional notes |
| status | VARCHAR(20) | NOT NULL DEFAULT 'pending' | pending/confirmed/cancelled |
| created_at | DATETIME | NOT NULL DEFAULT CURRENT_TIMESTAMP | Record creation time |

**Indexes:**
- `neutral_id` - For filtering by neutral
- `booking_date` - For date-based queries
- `status` - For status filtering

---

## 8. Recommendations Summary

### Priority 1 - Security Fixes (Critical)
1. ✅ Make email addresses configurable via settings
2. ✅ Add proper nonce verification with explicit false check
3. ✅ Add wp_unslash() to all $_POST handling
4. ✅ Use whitelist approach for status filter

### Priority 2 - Performance Improvements
1. ✅ Add transient caching for neutral data
2. ✅ Add pagination to bookings list
3. ✅ Add DB index on created_at

### Priority 3 - Code Quality
1. ✅ Extract email templates to separate files
2. ✅ Add DB schema versioning
3. ✅ Add proper PHPDoc comments
4. ✅ Improve shortcode detection logic

### Priority 4 - Future Enhancements
1. Add reCAPTCHA for spam protection
2. Add booking modification/cancellation
3. Add iCal export for calendars
4. Add email reminder functionality

---

## 9. WordPress Coding Standards Checklist

| Standard | Status | Files |
|----------|--------|-------|
| Naming conventions (classes, functions) | ✅ Pass | All |
| PHPDoc comments | ❌ Fail | All PHP files |
| Inline comments | ✅ Pass | Good |
| PSR-4 autoloading | ⚠️ Partial | Using require_once |
| Security (nonce, sanitization) | ⚠️ Partial | Some issues |
| i18n (text domain, strings) | ✅ Pass | Good |
| Accessibility (ARIA, labels) | ✅ Pass | Good |
| Database (prepare, dbDelta) | ✅ Pass | Good |

---

*Generated by Claude Code - Senior WordPress Developer Review*  
*Review Date: June 2, 2026*