<?php

use App\Modules\Billing\Providers\BillingServiceProvider;
use App\Modules\Donation\Providers\DonationServiceProvider;
use App\Modules\Entitlement\Providers\EntitlementServiceProvider;
use App\Modules\Finance\Providers\FinanceServiceProvider;
use App\Modules\MosqueProfile\Providers\MosqueProfileServiceProvider;
use App\Modules\Notification\Providers\NotificationServiceProvider;
use App\Modules\Prayer\Providers\PrayerServiceProvider;
use App\Modules\Tenancy\Providers\TenancyServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    TenancyServiceProvider::class,
    EntitlementServiceProvider::class,
    DonationServiceProvider::class,
    FinanceServiceProvider::class,
    PrayerServiceProvider::class,
    BillingServiceProvider::class,
    NotificationServiceProvider::class,
    MosqueProfileServiceProvider::class,
];
