<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Institutional Portal Configuration
    |--------------------------------------------------------------------------
    |
    | Defines the branding, institutional metadata, and color appearance
    | dynamically injected into the login portal.
    |
    */

    'institution_name' => env('PORTAL_INSTITUTION_NAME', 'Njoro Technical Training Institute'),
    'motto' => env('PORTAL_MOTTO', 'Technology and Innovations at Best'),
    'logo_url' => env('PORTAL_LOGO_URL', 'assets/njoro-logo.png'),
    'established' => env('PORTAL_ESTABLISHED', 'EST. 2022 · NJOTTI'),
    'caption' => env('PORTAL_CAPTION', 'STUDENT & STAFF PORTAL'),
    'year' => env('PORTAL_YEAR', 2026),

    /*
    |--------------------------------------------------------------------------
    | Appearance Settings (Primary & Secondary Colors)
    |--------------------------------------------------------------------------
    |
    | Primary: Institutional Blue theme, cards, focus rings, gradients.
    | Secondary: Institutional Burgundy/Red accent for buttons, badges, stripes.
    |
    */
    'appearance' => [
        'primary_color' => env('PORTAL_PRIMARY_COLOR', '#174a91'),
        'secondary_color' => env('PORTAL_SECONDARY_COLOR', '#a70d27'),
        'navy_color' => env('PORTAL_NAVY_COLOR', '#061733'),
        'navy2_color' => env('PORTAL_NAVY2_COLOR', '#071f47'),
        'edge_color' => env('PORTAL_EDGE_COLOR', '#a9bfdf'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Portal Navigation Links
    |--------------------------------------------------------------------------
    */
    'links' => [
        'admissions' => '/public/check-status',
        'admissionLetter' => '/public/fee-clearance',
        'courses' => '/public/biometric-enrolment',
        'studentPortal' => '/public/entry-history',
        'support' => '/public/support-ticket',
        'signup' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Mode & Endpoints
    |--------------------------------------------------------------------------
    */
    'auth' => [
        'mode' => 'form-post',
        'login_url' => '/login',
        'reset_url' => '/forgot-password',
        'success_redirect' => '/dashboard',
        'antiforgery_field_name' => '_token',
    ],
];
