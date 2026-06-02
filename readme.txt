=== McAfee Mediation Booking ===
Contributors:      mcafeemediation
Tags:              mediation, booking, scheduling, calendar, multi-step form
Requires at least: 6.0
Tested up to:      6.7
Requires PHP:      8.0
Stable tag:        1.0.0
License:           GPLv2 or later

A multi-step mediation scheduling plugin for McAfee Mediation.

== Description ==

Adds a **[mcafee_booking]** shortcode that renders a polished, two-step
booking flow on any page or post:

**Step 1 – Select Date**
* Left sidebar lists all Neutral mediators (CPT: mcafee_neutral) with avatar/photo.
* Clicking a card (or checking the checkbox filter box) filters the calendar to
  that neutral's availability.
* An inline calendar highlights booked dates (red) and available dates.
* After picking a date the user selects an available time slot.

**Step 2 – Your Details**
* First / last name, email, phone.
* Case type (dropdown) and case/file number.
* Optional notes textarea.

**Step 3 – Review & Confirm**
* Summary card showing session details + user info.
* On submit, booking is saved to `wp_mcafee_bookings` and confirmation
  emails are sent to the client and site admin.

== Installation ==

1. Upload the `mcafee-booking` folder to `/wp-content/plugins/`.
2. Activate the plugin via **Plugins → Installed Plugins**.
3. Go to **McAfee Booking → Neutrals** and add your mediators (title + photo).
4. Go to **McAfee Booking → Settings** to configure time slots and booking window.
5. Add `[mcafee_booking]` to any page to display the form.

== Shortcode Attributes ==

  [mcafee_booking]
  [mcafee_booking title="Schedule Your Session" subtitle="Pick a time that works."]

== Admin ==

* **McAfee Booking → All Bookings** — view, confirm, or cancel bookings.
* **McAfee Booking → Neutrals** — manage mediator profiles (CPT).
* **McAfee Booking → Settings** — time slots (one per line), advance days, future months.

== Changelog ==

= 1.0.0 =
* Initial release.
