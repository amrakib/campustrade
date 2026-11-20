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

    // F10: wrong handover code attempts before confirmation locks.
    'handover_max_attempts' => 5,

    // F8: handed-over orders auto-complete after this many hours if the buyer doesn't confirm.
    'order_auto_complete_hours' => 24,

    // F13: no cancelling a service booking within this many hours of the slot.
    'service_cancel_cutoff_hours' => 2,

    // F18: Bayesian trust score prior.
    'trust_score_prior_mean' => 3.5,
    'trust_score_prior_weight' => 5,

    // Registration: allowed university email domains (comma separated).
    // "*.uiu.ac.bd" allows uiu.ac.bd itself and any subdomain (e.g. bscse.uiu.ac.bd).
    'allowed_email_domains' => array_filter(array_map(
        'trim',
        explode(',', (string) env('CAMPUSTRADE_EMAIL_DOMAINS', implode(',', [
            'g.bracu.ac.bd', 'northsouth.edu', 'iub.edu.bd', 'std.ewubd.edu', 'student.aiub.edu',
            '*.uiu.ac.bd', 'diu.edu.bd', 's.diu.edu.bd', 'aust.edu', '*.du.ac.bd', '*.buet.ac.bd',
            'iut-dhaka.edu', '*.mist.ac.bd', '*.bup.edu.bd', 'ulab.edu.bd',
        ])))
    )),

];
