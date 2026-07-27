<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Prayer\Models\PrayerSetting;
use App\Modules\Prayer\Models\PrayerTimeOverride;
use App\Modules\Prayer\Services\PrayerSchedule;
use App\Modules\Prayer\Services\PrayerTimeCalculator;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PrayerModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    /** @return array{tenant: Tenant, admin: User} */
    protected function makeTenant(string $slug = 'peace'): array
    {
        $tenant = app(TenantProvisioner::class)->provision(
            tenantData: ['name' => 'Peace Mosque', 'slug' => $slug],
            adminData:  ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'password'],
            plan:       Plan::where('slug', 'professional')->first(),
        );

        return ['tenant' => $tenant, 'admin' => User::where('email', "admin@{$slug}.test")->first()];
    }

    public function test_calculator_returns_ordered_valid_times(): void
    {
        $times = app(PrayerTimeCalculator::class)->calculate(
            Carbon::parse('2026-07-12', 'Asia/Dhaka'),
            23.8103, 90.4125,
            config('prayer.methods.karachi'),
            1
        );

        foreach (['fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'] as $p) {
            $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', $times[$p]);
        }

        // Chronological order across the day.
        $this->assertTrue(
            $times['fajr'] < $times['sunrise'] &&
            $times['sunrise'] < $times['dhuhr'] &&
            $times['dhuhr'] < $times['asr'] &&
            $times['asr'] < $times['maghrib'] &&
            $times['maghrib'] < $times['isha']
        );
    }

    public function test_default_prayer_settings_are_seeded_via_event(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();

        app(TenantContext::class)->runAs($tenant, function () {
            $this->assertSame(1, PrayerSetting::count());
        });
    }

    public function test_schedule_includes_a_hijri_date(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();

        app(TenantContext::class)->runAs($tenant, function () {
            $schedule = app(PrayerSchedule::class)->forDate(PrayerSetting::first(), Carbon::parse('2026-07-12'));
            $this->assertStringContainsString('1448', $schedule['hijri']); // AH year
        });
    }

    public function test_manual_override_takes_precedence_and_drives_iqamah(): void
    {
        ['tenant' => $tenant] = $this->makeTenant();

        app(TenantContext::class)->runAs($tenant, function () {
            $setting = PrayerSetting::first();
            $setting->update(['iqamah_offsets' => ['fajr' => 15, 'dhuhr' => 10, 'asr' => 10, 'maghrib' => 5, 'isha' => 10]]);

            PrayerTimeOverride::create(['date' => '2026-07-12', 'fajr' => '05:00']);

            $schedule = app(PrayerSchedule::class)->forDate($setting, Carbon::parse('2026-07-12'));

            $this->assertSame('manual', $schedule['prayers']['fajr']['source']);
            $this->assertSame('05:00', $schedule['prayers']['fajr']['azan']->format('H:i'));
            $this->assertSame('05:15', $schedule['prayers']['fajr']['iqamah']->format('H:i')); // +15 offset
            $this->assertSame('auto', $schedule['prayers']['dhuhr']['source']);
        });
    }

    public function test_prayer_page_loads_for_admin(): void
    {
        ['admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->get('http://peace.localhost/prayer')
            ->assertOk()
            ->assertSee('Azan')       // prayer board rendered
            ->assertSee('fajr')       // prayer row (CSS-capitalized in the UI)
            ->assertSee('AH');        // Hijri date suffix rendered
    }

    public function test_settings_update_persists(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();

        $this->actingAs($admin)
            ->put('http://peace.localhost/prayer/settings', [
                'latitude' => 21.4225, 'longitude' => 39.8262, 'timezone' => 'Asia/Riyadh',
                'method' => 'makkah', 'asr_factor' => 2, 'jummah_time' => '13:30',
                'offsets' => ['fajr' => 25, 'dhuhr' => 15, 'asr' => 15, 'maghrib' => 5, 'isha' => 15],
            ])
            ->assertRedirect(route('prayer.settings'));

        $setting = app(TenantContext::class)->runAs($tenant, fn () => PrayerSetting::first());
        $this->assertSame('makkah', $setting->method);
        $this->assertSame(2, $setting->asr_factor);
        $this->assertSame(25, $setting->offsets()['fajr']);
    }

    public function test_revoked_prayer_feature_is_blocked(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->makeTenant();
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'module.prayer', 'enabled' => false]);

        $this->actingAs($admin)->get('http://peace.localhost/prayer')->assertForbidden();
    }
}
