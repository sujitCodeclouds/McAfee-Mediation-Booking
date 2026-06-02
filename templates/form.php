<?php defined( 'ABSPATH' ) || exit; ?>

<div class="mcafee-booking-wrap" id="mcafee-booking-form">

    <!-- ─── Progress Bar ─────────────────────────────────────────── -->
    <div class="mcafee-progress" aria-label="<?php esc_attr_e( 'Form progress', 'mcafee-booking' ); ?>">
        <div class="mcafee-progress__step active" data-step="1">
            <span class="mcafee-progress__num">1</span>
            <span class="mcafee-progress__label"><?php esc_html_e( 'Select Date', 'mcafee-booking' ); ?></span>
        </div>
        <div class="mcafee-progress__line"></div>
        <div class="mcafee-progress__step" data-step="2">
            <span class="mcafee-progress__num">2</span>
            <span class="mcafee-progress__label"><?php esc_html_e( 'Your Details', 'mcafee-booking' ); ?></span>
        </div>
        <div class="mcafee-progress__line"></div>
        <div class="mcafee-progress__step" data-step="3">
            <span class="mcafee-progress__num">3</span>
            <span class="mcafee-progress__label"><?php esc_html_e( 'Confirm', 'mcafee-booking' ); ?></span>
        </div>
    </div>

    <!-- ─── STEP 1 : Neutral + Calendar ─────────────────────────── -->
    <div class="mcafee-step" id="mcafee-step-1" data-step="1">
        <div class="mcafee-step__inner">

            <!-- Left: neutral cards -->
            <aside class="mcafee-neutrals-panel">
                <h3 class="mcafee-panel__heading"><?php esc_html_e( 'Select a Neutral', 'mcafee-booking' ); ?></h3>
                <div class="mcafee-neutrals__list" id="mcafee-neutrals-list">
                    <div class="mcafee-skeleton mcafee-skeleton--card"></div>
                    <div class="mcafee-skeleton mcafee-skeleton--card"></div>
                    <div class="mcafee-skeleton mcafee-skeleton--card"></div>
                </div>
            </aside>

            <!-- Right: calendar + time slots -->
            <div class="mcafee-calendar-panel">
                <div class="mcafee-neutral-filter-box">
                    <p class="mcafee-filter-hint"><?php esc_html_e( 'Select a neutral, or leave all unchecked to view all availability.', 'mcafee-booking' ); ?></p>
                    <div class="mcafee-neutral-checkboxes" id="mcafee-neutral-checkboxes"></div>
                </div>

                <!-- Calendar -->
                <div class="mcafee-calendar" id="mcafee-calendar" role="region" aria-label="<?php esc_attr_e( 'Booking calendar', 'mcafee-booking' ); ?>">
                    <div class="mcafee-cal__header">
                        <button class="mcafee-cal__nav" id="mcafee-cal-prev" aria-label="<?php esc_attr_e( 'Previous month', 'mcafee-booking' ); ?>">&#8592;</button>
                        <span class="mcafee-cal__month-label" id="mcafee-cal-label"></span>
                        <button class="mcafee-cal__nav" id="mcafee-cal-next" aria-label="<?php esc_attr_e( 'Next month', 'mcafee-booking' ); ?>">&#8594;</button>
                    </div>
                    <div class="mcafee-cal__days-header">
                        <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                    </div>
                    <div class="mcafee-cal__grid" id="mcafee-cal-grid" role="grid"></div>
                </div>

                <!-- Time slots (shown after date pick) -->
                <div class="mcafee-timeslots" id="mcafee-timeslots" hidden>
                    <h4><?php esc_html_e( 'Available Times', 'mcafee-booking' ); ?></h4>
                    <div class="mcafee-timeslots__grid" id="mcafee-timeslots-grid"></div>
                </div>
            </div>
        </div>

        <div class="mcafee-step__footer">
            <div class="mcafee-selection-summary" id="mcafee-selection-summary"></div>
            <button class="mcafee-btn mcafee-btn--primary" id="mcafee-step1-next" disabled>
                <?php esc_html_e( 'Continue to Your Details', 'mcafee-booking' ); ?> &rarr;
            </button>
        </div>
    </div><!-- /step 1 -->


    <!-- ─── STEP 2 : User Details ────────────────────────────────── -->
    <div class="mcafee-step" id="mcafee-step-2" data-step="2" hidden>
        <div class="mcafee-step__inner mcafee-step__inner--form">
            <h3 class="mcafee-panel__heading"><?php esc_html_e( 'Your Information', 'mcafee-booking' ); ?></h3>

            <div class="mcafee-form-row mcafee-form-row--half">
                <div class="mcafee-field">
                    <label for="mcafee-first-name"><?php esc_html_e( 'First Name', 'mcafee-booking' ); ?> <span class="req">*</span></label>
                    <input type="text" id="mcafee-first-name" name="first_name" autocomplete="given-name" required>
                </div>
                <div class="mcafee-field">
                    <label for="mcafee-last-name"><?php esc_html_e( 'Last Name', 'mcafee-booking' ); ?> <span class="req">*</span></label>
                    <input type="text" id="mcafee-last-name" name="last_name" autocomplete="family-name" required>
                </div>
            </div>

            <div class="mcafee-form-row mcafee-form-row--half">
                <div class="mcafee-field">
                    <label for="mcafee-email"><?php esc_html_e( 'Email Address', 'mcafee-booking' ); ?> <span class="req">*</span></label>
                    <input type="email" id="mcafee-email" name="email" autocomplete="email" required>
                </div>
                <div class="mcafee-field">
                    <label for="mcafee-phone"><?php esc_html_e( 'Phone Number', 'mcafee-booking' ); ?></label>
                    <input type="tel" id="mcafee-phone" name="phone" autocomplete="tel">
                </div>
            </div>

            <div class="mcafee-form-row mcafee-form-row--half">
                <div class="mcafee-field">
                    <label for="mcafee-case-type"><?php esc_html_e( 'Case Type', 'mcafee-booking' ); ?></label>
                    <select id="mcafee-case-type" name="case_type">
                        <option value=""><?php esc_html_e( '— Select —', 'mcafee-booking' ); ?></option>
                        <option value="civil"><?php esc_html_e( 'Civil Litigation', 'mcafee-booking' ); ?></option>
                        <option value="family"><?php esc_html_e( 'Family Law', 'mcafee-booking' ); ?></option>
                        <option value="employment"><?php esc_html_e( 'Employment', 'mcafee-booking' ); ?></option>
                        <option value="commercial"><?php esc_html_e( 'Commercial Dispute', 'mcafee-booking' ); ?></option>
                        <option value="real_estate"><?php esc_html_e( 'Real Estate', 'mcafee-booking' ); ?></option>
                        <option value="insurance"><?php esc_html_e( 'Insurance', 'mcafee-booking' ); ?></option>
                        <option value="other"><?php esc_html_e( 'Other', 'mcafee-booking' ); ?></option>
                    </select>
                </div>
                <div class="mcafee-field">
                    <label for="mcafee-case-number"><?php esc_html_e( 'Case / File Number', 'mcafee-booking' ); ?></label>
                    <input type="text" id="mcafee-case-number" name="case_number">
                </div>
            </div>

            <div class="mcafee-form-row">
                <div class="mcafee-field">
                    <label for="mcafee-notes"><?php esc_html_e( 'Additional Notes', 'mcafee-booking' ); ?></label>
                    <textarea id="mcafee-notes" name="notes" rows="4" placeholder="<?php esc_attr_e( 'Brief description of the matter or any special requirements…', 'mcafee-booking' ); ?>"></textarea>
                </div>
            </div>
        </div>

        <div class="mcafee-step__footer">
            <button class="mcafee-btn mcafee-btn--ghost" id="mcafee-step2-back">
                &larr; <?php esc_html_e( 'Back', 'mcafee-booking' ); ?>
            </button>
            <button class="mcafee-btn mcafee-btn--primary" id="mcafee-step2-next">
                <?php esc_html_e( 'Review & Confirm', 'mcafee-booking' ); ?> &rarr;
            </button>
        </div>
    </div><!-- /step 2 -->


    <!-- ─── STEP 3 : Confirm ─────────────────────────────────────── -->
    <div class="mcafee-step" id="mcafee-step-3" data-step="3" hidden>
        <div class="mcafee-step__inner">
            <h3 class="mcafee-panel__heading"><?php esc_html_e( 'Review Your Booking', 'mcafee-booking' ); ?></h3>

            <div class="mcafee-confirm-grid" id="mcafee-confirm-grid">
                <!-- Populated by JS -->
            </div>
        </div>

        <div class="mcafee-step__footer">
            <button class="mcafee-btn mcafee-btn--ghost" id="mcafee-step3-back">
                &larr; <?php esc_html_e( 'Edit Details', 'mcafee-booking' ); ?>
            </button>
            <button class="mcafee-btn mcafee-btn--primary mcafee-btn--submit" id="mcafee-submit-btn">
                <?php esc_html_e( 'Confirm Booking', 'mcafee-booking' ); ?>
            </button>
        </div>
    </div><!-- /step 3 -->


    <!-- ─── SUCCESS ──────────────────────────────────────────────── -->
    <div class="mcafee-success" id="mcafee-success" hidden>
        <div class="mcafee-success__icon">&#10003;</div>
        <h2><?php esc_html_e( 'Booking Confirmed!', 'mcafee-booking' ); ?></h2>
        <p id="mcafee-success-message"></p>
        <p><?php esc_html_e( 'A confirmation email has been sent to the address provided.', 'mcafee-booking' ); ?></p>
    </div>

    <!-- Error banner -->
    <div class="mcafee-error-banner" id="mcafee-error-banner" hidden role="alert"></div>

</div><!-- /.mcafee-booking-wrap -->
