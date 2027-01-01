<?php

return [

    /*
    | Business rules from the SRS, kept in one place so services, jobs and
    | tests read the same numbers.
    */

    // F20: platform cut taken from each sale / rental before crediting the wallet.
    'commission_rate' => (float) env('CAMPUSTRADE_COMMISSION_RATE', 0.05),

    // F7: minutes an item stays reserved while the buyer pays.
    'checkout_hold_minutes' => 15,

    // F1: max images per listing.
    'max_listing_images' => 5,

    // F4: listing lifetime and reminder.
    'listing_lifetime_days' => 30,
    'listing_expiry_reminder_days' => 3,

    // F3: wanted requests close after this many days.
    'wanted_request_lifetime_days' => 30,

    // F9: offers expire after this many hours.
    'offer_lifetime_hours' => 48,

    // F17: a chat alert is emailed only if the message is still unread this long after it was sent.
    'message_email_delay_minutes' => 15,

    // F10: how many days ahead a meetup can be planned.
    'meetup_max_days' => 14,

    // F10: wrong handover code attempts before confirmation locks.
    'handover_max_attempts' => 5,

    // F8: handed-over orders auto-complete after this many hours if the buyer doesn't confirm.
    'order_auto_complete_hours' => 24,

    // F11: the longest single rental booking, in days.
    'rental_max_days' => 30,

    // F13: no cancelling a service booking within this many hours of the slot.
    'service_cancel_cutoff_hours' => 2,

    // F13: how many weeks ahead a weekly slot can be booked.
    'service_booking_weeks' => 2,

    // F13: the video room opens this many minutes before the session starts.
    'service_join_early_minutes' => 10,

    // F13: the video server the session room is embedded from (any Jitsi Meet server that lets guests start a room; meet.jit.si does not).
    'service_video_url' => rtrim((string) env('CAMPUSTRADE_VIDEO_URL', 'https://jitsi.riot.im'), '/'),

    // F18: Bayesian trust score prior.
    'trust_score_prior_mean' => 3.5,
    'trust_score_prior_weight' => 5,

    // Registration: allowed university email domains, each mapped to a short campus code
    // ("domain=code", comma separated). "*.uiu.ac.bd" allows uiu.ac.bd and any subdomain.
    // A student's campus is worked out from their email; codes, never university names, are stored.
    'campus_domains' => array_reduce(
        explode(',', (string) env('CAMPUSTRADE_EMAIL_DOMAINS', implode(',', [
            'g.bracu.ac.bd=bracu', 'northsouth.edu=nsu', 'iub.edu.bd=iub', 'std.ewubd.edu=ewu',
            'student.aiub.edu=aiub', '*.uiu.ac.bd=uiu', 'diu.edu.bd=diu', 's.diu.edu.bd=diu',
            'aust.edu=aust', '*.du.ac.bd=du', '*.buet.ac.bd=buet', 'iut-dhaka.edu=iut',
            '*.mist.ac.bd=mist', '*.bup.edu.bd=bup', 'ulab.edu.bd=ulab',
        ]))),
        function (array $map, string $pair) {
            [$domain, $code] = array_map('trim', explode('=', $pair, 2)) + [1 => ''];

            return $domain !== '' && $code !== '' ? $map + [strtolower($domain) => $code] : $map;
        },
        [],
    ),

];
