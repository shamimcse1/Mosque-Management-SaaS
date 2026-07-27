<?php

namespace Database\Seeders;

use App\Modules\Entitlement\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter', 'slug' => 'starter',
                'price_monthly' => 0, 'price_yearly' => 0, 'sort_order' => 1,
                'features' => [
                    'module.prayer', 'module.members', 'module.staff',
                    'module.finance', 'module.donations', 'module.announcements',
                ],
                'quotas' => ['members' => 200, 'staff' => 10, 'branches' => 1, 'storage_mb' => 512],
            ],
            [
                'name' => 'Professional', 'slug' => 'professional',
                'price_monthly' => 1500, 'price_yearly' => 15000, 'sort_order' => 2,
                'features' => [
                    'module.prayer', 'module.members', 'module.staff', 'module.finance',
                    'module.donations', 'module.events', 'module.education', 'module.nikah',
                    'module.janazah', 'module.assets', 'module.announcements',
                    'donations.online', 'website.public',
                ],
                'quotas' => ['members' => 2000, 'staff' => 50, 'branches' => 1, 'storage_mb' => 5120],
            ],
            [
                'name' => 'Enterprise', 'slug' => 'enterprise',
                'price_monthly' => 4000, 'price_yearly' => 40000, 'sort_order' => 3,
                'features' => array_keys(config('features.features')), // everything
                'quotas' => ['members' => -1, 'staff' => -1, 'branches' => -1, 'storage_mb' => -1],
            ],
        ];

        foreach ($plans as $data) {
            $plan = Plan::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'price_monthly' => $data['price_monthly'],
                    'price_yearly' => $data['price_yearly'],
                    'is_active' => true,
                    'sort_order' => $data['sort_order'],
                ],
            );

            $plan->features()->delete();
            foreach ($data['features'] as $key) {
                $plan->features()->create(['feature_key' => $key, 'enabled' => true]);
            }

            $plan->quotas()->delete();
            foreach ($data['quotas'] as $key => $limit) {
                $plan->quotas()->create(['quota_key' => $key, 'limit' => $limit]);
            }
        }
    }
}
