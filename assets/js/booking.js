/**
 * McAfee Mediation – Booking Form JS
 * Handles: neutral loading, calendar rendering, time slots,
 *          multi-step navigation, form validation, AJAX submit.
 */
( function ( $ ) {
    'use strict';

    /* ---- Config from wp_localize_script ----------------------------- */
    const cfg   = window.McAfeeBooking || {};
    const i18n  = cfg.i18n || {};
    const MONTHS = i18n.months || [ 'January','February','March','April','May','June','July','August','September','October','November','December' ];

    /* ---- State ------------------------------------------------------- */
    const state = {
        step:         1,
        neutrals:     [],        // [ { id, name, thumb, bio } ]
        selectedNeutral: null,   // id or null (null = any)
        calYear:      0,
        calMonth:     0,         // 0-based
        bookedDates:  [],        // [ 'YYYY-MM-DD', ... ]
        selectedDate: null,      // 'YYYY-MM-DD'
        selectedTime: null,      // '9:00 AM'
        details:      {},
        timeSlots:    [],        // populated from hidden input or fallback
    };

    /* ---- DOM refs ---------------------------------------------------- */
    const $wrap       = $( '#mcafee-booking-form' );
    const $steps      = $wrap.find( '.mcafee-step' );
    const $progress   = $wrap.find( '.mcafee-progress__step' );
    const $lines      = $wrap.find( '.mcafee-progress__line' );
    const $error      = $( '#mcafee-error-banner' );
    const $success    = $( '#mcafee-success' );

    // Step 1
    const $neutralList    = $( '#mcafee-neutrals-list' );
    const $checkboxWrap   = $( '#mcafee-neutral-checkboxes' );
    const $calLabel       = $( '#mcafee-cal-label' );
    const $calGrid        = $( '#mcafee-cal-grid' );
    const $calPrev        = $( '#mcafee-cal-prev' );
    const $calNext        = $( '#mcafee-cal-next' );
    const $timeslotsWrap  = $( '#mcafee-timeslots' );
    const $timeslotsGrid  = $( '#mcafee-timeslots-grid' );
    const $selSummary     = $( '#mcafee-selection-summary' );
    const $step1Next      = $( '#mcafee-step1-next' );

    // Step 2
    const $step2Back = $( '#mcafee-step2-back' );
    const $step2Next = $( '#mcafee-step2-next' );

    // Step 3
    const $step3Back    = $( '#mcafee-step3-back' );
    const $submitBtn    = $( '#mcafee-submit-btn' );
    const $confirmGrid  = $( '#mcafee-confirm-grid' );

    /* ================================================================
       INIT
    ================================================================ */
    function init() {
        const now      = new Date();
        state.calYear  = now.getFullYear();
        state.calMonth = now.getMonth();

        // Default time slots (overridden if backend provides them)
        state.timeSlots = [ '9:00 AM','10:00 AM','11:00 AM','1:00 PM','2:00 PM','3:00 PM','4:00 PM' ];

        loadNeutrals();
        bindEvents();
    }

    /* ================================================================
       AJAX: Load Neutrals
    ================================================================ */
    function loadNeutrals() {
        $.post( cfg.ajaxurl, { action: 'mcafee_get_neutrals', nonce: cfg.nonce } )
            .done( function ( res ) {
                if ( res.success && res.data.length ) {
                    state.neutrals = res.data;
                    renderNeutralCards();
                    renderNeutralCheckboxes();
                } else {
                    // No neutrals in CPT – show friendly placeholder
                    $neutralList.html( '<p style="font-size:12px;color:#888;font-family:sans-serif;">No neutrals configured yet.</p>' );
                }
                renderCalendar();
            } )
            .fail( function () {
                $neutralList.html( '<p style="font-size:12px;color:#888;font-family:sans-serif;">Could not load neutrals.</p>' );
                renderCalendar();
            } );
    }

    function renderNeutralCards() {
        $neutralList.empty();
        state.neutrals.forEach( function ( n ) {
            const initials = ( n.name.split( ' ' ).map( w => w[0] ).join( '' ) ).slice( 0, 2 ).toUpperCase();
            const avatar   = n.thumb
                ? `<img src="${ escHtml( n.thumb ) }" alt="${ escHtml( n.name ) }">`
                : `<div class="mcafee-neutral-card__avatar-placeholder">${ escHtml( initials ) }</div>`;

            const $card = $( `
                <div class="mcafee-neutral-card" data-id="${ n.id }" tabindex="0" role="button" aria-pressed="false">
                    ${ avatar }
                    <div class="mcafee-neutral-card__name">${ escHtml( n.name ) }</div>
                </div>
            ` );

            $card.on( 'click keypress', function ( e ) {
                if ( e.type === 'keypress' && e.which !== 13 ) return;
                toggleNeutral( n.id, $card );
            } );

            $neutralList.append( $card );
        } );
    }

    function toggleNeutral( id, $card ) {
        if ( state.selectedNeutral === id ) {
            state.selectedNeutral = null;
            $card.removeClass( 'selected' ).attr( 'aria-pressed', 'false' );
        } else {
            state.selectedNeutral = id;
            $neutralList.find( '.mcafee-neutral-card' ).removeClass( 'selected' ).attr( 'aria-pressed', 'false' );
            $card.addClass( 'selected' ).attr( 'aria-pressed', 'true' );
        }
        // Sync checkbox
        $checkboxWrap.find( `input[value="${ id }"]` ).prop( 'checked', state.selectedNeutral === id );
        fetchAvailability();
    }

    function renderNeutralCheckboxes() {
        $checkboxWrap.empty();
        state.neutrals.forEach( function ( n ) {
            const $label = $( `
                <label>
                    <input type="checkbox" name="neutral_filter" value="${ n.id }">
                    ${ escHtml( n.name ) }
                </label>
            ` );
            $label.find( 'input' ).on( 'change', function () {
                if ( $( this ).is( ':checked' ) ) {
                    state.selectedNeutral = n.id;
                    // Deselect others
                    $checkboxWrap.find( 'input' ).not( this ).prop( 'checked', false );
                    $neutralList.find( '.mcafee-neutral-card' ).removeClass( 'selected' );
                    $neutralList.find( `.mcafee-neutral-card[data-id="${ n.id }"]` ).addClass( 'selected' );
                } else {
                    state.selectedNeutral = null;
                    $neutralList.find( '.mcafee-neutral-card' ).removeClass( 'selected' );
                }
                fetchAvailability();
            } );
            $checkboxWrap.append( $label );
        } );
    }

    /* ================================================================
       AJAX: Fetch Availability
    ================================================================ */
    function fetchAvailability() {
        const neutralIds = state.selectedNeutral ? [ state.selectedNeutral ] : [];
        $.post( cfg.ajaxurl, {
            action:      'mcafee_get_availability',
            nonce:       cfg.nonce,
            neutral_ids: neutralIds,
            year:        state.calYear,
            month:       state.calMonth + 1,
        } ).done( function ( res ) {
            if ( res.success ) {
                state.bookedDates = res.data.booked_dates || [];
                renderCalendar();
            }
        } );
    }

    /* ================================================================
       Calendar Rendering
    ================================================================ */
    function renderCalendar() {
        const y = state.calYear;
        const m = state.calMonth;

        $calLabel.text( MONTHS[ m ] + ' ' + y );

        // Disable prev if at or before current month
        const now = new Date();
        const isCurrentMonth = ( y === now.getFullYear() && m === now.getMonth() );
        $calPrev.prop( 'disabled', isCurrentMonth );

        $calGrid.empty();

        const firstDay   = new Date( y, m, 1 ).getDay();  // 0=Sun
        const daysInMonth = new Date( y, m + 1, 0 ).getDate();
        const today       = new Date( now.getFullYear(), now.getMonth(), now.getDate() );
        const advanceDays = parseInt( cfg.advance_days || 1, 10 );

        // Empty cells before first day
        for ( let i = 0; i < firstDay; i++ ) {
            $calGrid.append( '<div class="mcafee-cal__cell empty"></div>' );
        }

        for ( let d = 1; d <= daysInMonth; d++ ) {
            const dateStr  = y + '-' + pad2( m + 1 ) + '-' + pad2( d );
            const cellDate = new Date( y, m, d );
            const isPast   = cellDate < new Date( today.getTime() + advanceDays * 86400000 );
            const isToday  = cellDate.getTime() === today.getTime();
            const isBooked = state.bookedDates.includes( dateStr );
            const isSelected = ( dateStr === state.selectedDate );

            let cls = 'mcafee-cal__cell';
            if ( isToday )    cls += ' today';
            if ( isPast )     cls += ' past';
            else if ( isBooked ) cls += ' booked';
            else               cls += ' available';
            if ( isSelected ) cls += ' selected';

            const $cell = $( `<div class="${ cls }" data-date="${ dateStr }" role="gridcell" aria-label="${ dateStr }">${ d }</div>` );

            if ( ! isPast && ! isBooked ) {
                $cell.on( 'click', function () {
                    selectDate( dateStr, $cell );
                } );
            }

            $calGrid.append( $cell );
        }
    }

    function selectDate( dateStr, $cell ) {
        state.selectedDate = dateStr;
        state.selectedTime = null;

        $calGrid.find( '.mcafee-cal__cell' ).removeClass( 'selected' );
        $cell.addClass( 'selected' );

        renderTimeSlots();
        updateSummary();
        updateStep1Next();
    }

    /* ================================================================
       Time Slots
    ================================================================ */
    function renderTimeSlots() {
        $timeslotsGrid.empty();
        state.timeSlots.forEach( function ( t ) {
            const $btn = $( `<button class="mcafee-timeslot-btn" type="button">${ escHtml( t ) }</button>` );
            if ( state.selectedTime === t ) $btn.addClass( 'selected' );
            $btn.on( 'click', function () {
                state.selectedTime = t;
                $timeslotsGrid.find( '.mcafee-timeslot-btn' ).removeClass( 'selected' );
                $btn.addClass( 'selected' );
                updateSummary();
                updateStep1Next();
            } );
            $timeslotsGrid.append( $btn );
        } );
        $timeslotsWrap.removeAttr( 'hidden' );
    }

    /* ================================================================
       Summary + Step 1 Next button
    ================================================================ */
    function updateSummary() {
        const parts = [];
        if ( state.selectedNeutral ) {
            const n = state.neutrals.find( x => x.id === state.selectedNeutral );
            if ( n ) parts.push( '<strong>' + escHtml( n.name ) + '</strong>' );
        }
        if ( state.selectedDate ) parts.push( '<strong>' + state.selectedDate + '</strong>' );
        if ( state.selectedTime ) parts.push( '<strong>' + escHtml( state.selectedTime ) + '</strong>' );
        $selSummary.html( parts.length ? 'Selected: ' + parts.join( ' &middot; ' ) : '' );
    }

    function updateStep1Next() {
        $step1Next.prop( 'disabled', ! ( state.selectedDate && state.selectedTime ) );
    }

    /* ================================================================
       Step Navigation
    ================================================================ */
    function goToStep( n ) {
        state.step = n;
        $steps.attr( 'hidden', true );
        $( `#mcafee-step-${ n }` ).removeAttr( 'hidden' );

        $progress.each( function () {
            const sn = parseInt( $( this ).data( 'step' ), 10 );
            $( this ).removeClass( 'active done' );
            if ( sn < n )      $( this ).addClass( 'done' );
            else if ( sn === n ) $( this ).addClass( 'active' );
        } );

        $lines.each( function ( idx ) {
            $( this ).toggleClass( 'done', idx < n - 1 );
        } );

        $error.attr( 'hidden', true );
        $( 'html, body' ).animate( { scrollTop: $wrap.offset().top - 40 }, 300 );
    }

    /* ================================================================
       Step 2 Validation
    ================================================================ */
    function validateStep2() {
        let ok = true;
        const fields = {
            'mcafee-first-name': $( '#mcafee-first-name' ),
            'mcafee-last-name':  $( '#mcafee-last-name' ),
            'mcafee-email':      $( '#mcafee-email' ),
        };

        $.each( fields, function ( id, $f ) {
            $f.removeClass( 'error' );
            if ( ! $f.val().trim() ) { $f.addClass( 'error' ); ok = false; }
        } );

        const email = $( '#mcafee-email' ).val().trim();
        if ( email && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email ) ) {
            $( '#mcafee-email' ).addClass( 'error' );
            ok = false;
        }

        return ok;
    }

    /* ================================================================
       Step 3: Render Confirm Summary
    ================================================================ */
    function renderConfirm() {
        const n = state.neutrals.find( x => x.id === state.selectedNeutral );
        const neutralName = n ? n.name : 'Any Available';

        $confirmGrid.html( `
            <div class="mcafee-confirm-block">
                <h4>Session Details</h4>
                <p><strong>Date:</strong> ${ escHtml( state.selectedDate ) }</p>
                <p><strong>Time:</strong> ${ escHtml( state.selectedTime ) }</p>
                <p><strong>Neutral:</strong> ${ escHtml( neutralName ) }</p>
            </div>
            <div class="mcafee-confirm-block">
                <h4>Your Information</h4>
                <p><strong>Name:</strong> ${ escHtml( state.details.first_name ) } ${ escHtml( state.details.last_name ) }</p>
                <p><strong>Email:</strong> ${ escHtml( state.details.email ) }</p>
                <p><strong>Phone:</strong> ${ escHtml( state.details.phone || '—' ) }</p>
            </div>
            <div class="mcafee-confirm-block">
                <h4>Case Information</h4>
                <p><strong>Type:</strong> ${ escHtml( state.details.case_type || '—' ) }</p>
                <p><strong>Case #:</strong> ${ escHtml( state.details.case_number || '—' ) }</p>
            </div>
            ${ state.details.notes ? `
            <div class="mcafee-confirm-block">
                <h4>Notes</h4>
                <p>${ escHtml( state.details.notes ) }</p>
            </div>` : '' }
        ` );
    }

    /* ================================================================
       AJAX: Submit Booking
    ================================================================ */
    function submitBooking() {
        $submitBtn.text( i18n.submitting || 'Submitting…' ).prop( 'disabled', true );
        $error.attr( 'hidden', true );

        $.post( cfg.ajaxurl, {
            action:       'mcafee_submit_booking',
            nonce:        cfg.nonce,
            neutral_id:   state.selectedNeutral || 0,
            booking_date: state.selectedDate,
            booking_time: state.selectedTime,
            first_name:   state.details.first_name,
            last_name:    state.details.last_name,
            email:        state.details.email,
            phone:        state.details.phone,
            case_type:    state.details.case_type,
            case_number:  state.details.case_number,
            notes:        state.details.notes,
        } )
        .done( function ( res ) {
            if ( res.success ) {
                $steps.attr( 'hidden', true );
                $success.removeAttr( 'hidden' );
                $( '#mcafee-success-message' ).text( res.data.message );
            } else {
                showError( res.data.message || 'An error occurred. Please try again.' );
                $submitBtn.text( 'Confirm Booking' ).prop( 'disabled', false );
            }
        } )
        .fail( function () {
            showError( 'Network error. Please try again.' );
            $submitBtn.text( 'Confirm Booking' ).prop( 'disabled', false );
        } );
    }

    /* ================================================================
       Events
    ================================================================ */
    function bindEvents() {
        // Calendar nav
        $calPrev.on( 'click', function () {
            if ( state.calMonth === 0 ) { state.calYear--; state.calMonth = 11; }
            else { state.calMonth--; }
            state.selectedDate = null;
            state.selectedTime = null;
            $timeslotsWrap.attr( 'hidden', true );
            updateSummary();
            updateStep1Next();
            fetchAvailability();
        } );

        $calNext.on( 'click', function () {
            if ( state.calMonth === 11 ) { state.calYear++; state.calMonth = 0; }
            else { state.calMonth++; }
            state.selectedDate = null;
            state.selectedTime = null;
            $timeslotsWrap.attr( 'hidden', true );
            updateSummary();
            updateStep1Next();
            fetchAvailability();
        } );

        // Step 1 → 2
        $step1Next.on( 'click', function () {
            if ( ! state.selectedDate ) { showError( i18n.select_date || 'Please select a date.' ); return; }
            if ( ! state.selectedTime ) { showError( i18n.select_time || 'Please select a time.' ); return; }
            goToStep( 2 );
        } );

        // Step 2 ← 1
        $step2Back.on( 'click', function () { goToStep( 1 ); } );

        // Step 2 → 3
        $step2Next.on( 'click', function () {
            if ( ! validateStep2() ) { showError( i18n.fill_details || 'Please fill in all required fields.' ); return; }
            state.details = {
                first_name:  $( '#mcafee-first-name' ).val().trim(),
                last_name:   $( '#mcafee-last-name' ).val().trim(),
                email:       $( '#mcafee-email' ).val().trim(),
                phone:       $( '#mcafee-phone' ).val().trim(),
                case_type:   $( '#mcafee-case-type' ).val(),
                case_number: $( '#mcafee-case-number' ).val().trim(),
                notes:       $( '#mcafee-notes' ).val().trim(),
            };
            renderConfirm();
            goToStep( 3 );
        } );

        // Step 3 ← 2
        $step3Back.on( 'click', function () { goToStep( 2 ); } );

        // Submit
        $submitBtn.on( 'click', submitBooking );
    }

    /* ================================================================
       Helpers
    ================================================================ */
    function showError( msg ) {
        $error.text( msg ).removeAttr( 'hidden' );
    }

    function pad2( n ) { return String( n ).padStart( 2, '0' ); }

    function escHtml( str ) {
        return String( str || '' )
            .replace( /&/g, '&amp;' )
            .replace( /</g, '&lt;' )
            .replace( />/g, '&gt;' )
            .replace( /"/g, '&quot;' );
    }

    /* ── Boot ─────────────────────────────────────────────────────── */
    $( document ).ready( init );

} )( jQuery );
