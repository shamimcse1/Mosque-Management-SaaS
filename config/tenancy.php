<?php

return [

    /*
     * Central (non-tenant) hostnames. Requests to these hosts serve the
     * marketing site, tenant self-signup, and the Super-Admin control plane.
     * Any subdomain of a central domain is treated as a tenant slug.
     */
    'central_domains' => array_filter(
        explode(',', (string) env('CENTRAL_DOMAINS', 'localhost,mosqueapp.test'))
    ),

    /*
     * Trial configuration (Resolved Decision #8).
     */
    'trial' => [
        'days'       => (int) env('TENANT_TRIAL_DAYS', 14),
        'grace_days' => (int) env('TENANT_GRACE_DAYS', 7),
    ],

];
