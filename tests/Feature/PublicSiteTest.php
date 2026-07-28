<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Donation\Models\Campaign;
use App\Modules\Donation\Models\Donation;
use App\Modules\Donation\Models\DonationCategory;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\MosqueProfile\Models\MosqueProfile;
use App\Modules\PublicSite\Models\PrayerGuideStep;
use App\Modules\PublicSite\Models\PublicSubmission;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use App\Modules\Tenancy\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    protected function makeTenant(string $slug, string $plan = 'professional'): Tenant
    {
        return app(TenantProvisioner::class)->provision(
            tenantData: ['name' => ucfirst($slug).' Mosque', 'slug' => $slug],
            adminData:  ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'password'],
            plan:       Plan::where('slug', $plan)->first(),
        );
    }

    public function test_central_domain_shows_the_marketing_page(): void
    {
        $this->get('http://localhost/')->assertOk();
    }

    public function test_unknown_subdomain_falls_back_to_marketing(): void
    {
        $this->get('http://ghost.localhost/')->assertOk(); // not a 404
    }

    public function test_tenant_home_is_public_when_website_feature_is_on(): void
    {
        $this->makeTenant('peace'); // Professional includes website.public

        $this->get('http://peace.localhost/')
            ->assertOk()
            ->assertSee('Peace Mosque')
            ->assertSee('Upcoming Events'); // public home sections rendered
    }

    public function test_tenant_home_redirects_to_login_when_website_feature_is_off(): void
    {
        $this->makeTenant('starter', 'starter'); // Starter lacks website.public

        $this->get('http://starter.localhost/')->assertRedirect('/login');
    }

    public function test_public_prayer_times_page_renders(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/prayer-times')
            ->assertOk()
            ->assertSee('Prayer Times')
            ->assertSee('AH'); // Hijri date
    }

    public function test_public_pages_are_blocked_without_the_feature(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->featureOverrides()->create(['type' => 'feature', 'key' => 'website.public', 'enabled' => false]);

        $this->get('http://peace.localhost/prayer-times')->assertForbidden();
    }

    public function test_public_donate_page_shows_bank_details(): void
    {
        $tenant = $this->makeTenant('peace');
        app(TenantContext::class)->runAs($tenant, fn () => MosqueProfile::first()->update(['bank_info' => 'A/C 12345']));

        $this->get('http://peace.localhost/donate')
            ->assertOk()
            ->assertSee('A/C 12345');
    }

    public function test_donate_section_is_visible_by_default(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/')->assertOk()->assertSee('Donate');
        $this->get('http://peace.localhost/donate')->assertOk();
    }

    public function test_donate_section_can_be_hidden_per_tenant(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->update(['donate_public_visible' => false]);

        // Button + nav link gone from the public home.
        $this->get('http://peace.localhost/')->assertOk()->assertDontSee('Donate');

        // The donate page itself is no longer reachable by direct URL.
        $this->get('http://peace.localhost/donate')->assertNotFound();
    }

    public function test_profile_is_created_on_provision(): void
    {
        $tenant = $this->makeTenant('peace');

        app(TenantContext::class)->runAs($tenant, function () {
            $this->assertSame(1, MosqueProfile::count());
        });
    }

    public function test_admin_can_toggle_the_donate_section_from_the_profile(): void
    {
        $tenant = $this->makeTenant('peace');
        $admin = User::where('email', 'admin@peace.test')->first();

        // The section manager is shown on the profile editor (public site is on for Professional).
        $this->actingAs($admin)->get('http://peace.localhost/mosque-profile')
            ->assertOk()
            ->assertSee('Public website sections');

        // Unchecked → the hidden field submits "0" → section hidden.
        $this->actingAs($admin)
            ->put('http://peace.localhost/mosque-profile', ['sections_present' => '1', 'donate_public_visible' => '0'])
            ->assertRedirect(route('mosque-profile.edit'));
        $this->assertFalse($tenant->refresh()->donate_public_visible);

        // Checked → visible again.
        $this->actingAs($admin)
            ->put('http://peace.localhost/mosque-profile', ['sections_present' => '1', 'donate_public_visible' => '1']);
        $this->assertTrue($tenant->refresh()->donate_public_visible);
    }

    public function test_public_content_pages_render_by_default(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/whats-on')->assertOk()->assertSee('Upcoming Events');
        $this->get('http://peace.localhost/notices')->assertOk()->assertSee('News');
        $this->get('http://peace.localhost/janazah-notices')->assertOk()->assertSee('Janazah Notices');

        // Nav links present on the public home.
        $this->get('http://peace.localhost/')->assertOk()
            ->assertSee('/whats-on')
            ->assertSee('/notices')
            ->assertSee('/janazah-notices');
    }

    public function test_public_section_can_be_hidden_per_tenant(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->update(['website_sections' => ['events' => false]]);

        // Direct URL 404s and the nav link is gone.
        $this->get('http://peace.localhost/whats-on')->assertNotFound();
        $this->get('http://peace.localhost/')->assertOk()->assertDontSee('/whats-on');

        // Other sections still work.
        $this->get('http://peace.localhost/notices')->assertOk();
    }

    public function test_team_madrasah_and_zakat_pages_render(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/team')->assertOk()->assertSee('Our Imam');
        $this->get('http://peace.localhost/madrasah')->assertOk()->assertSee('Madrasah');
        $this->get('http://peace.localhost/zakat')->assertOk()->assertSee('Zakat Calculator');
    }

    public function test_team_section_can_be_hidden(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->update(['website_sections' => ['team' => false]]);

        $this->get('http://peace.localhost/team')->assertNotFound();
        $this->get('http://peace.localhost/')->assertOk()->assertDontSee('/team');
    }

    public function test_public_prayer_timetable_downloads_a_pdf(): void
    {
        $this->makeTenant('peace');

        $res = $this->get('http://peace.localhost/prayer-timetable');
        $res->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('content-type'));
    }

    public function test_contact_form_renders_and_stores_a_submission(): void
    {
        $tenant = $this->makeTenant('peace');

        $this->get('http://peace.localhost/contact')->assertOk()->assertSee('Ask the Imam');

        $this->post('http://peace.localhost/contact', [
            'name' => 'Aisha', 'email' => 'aisha@example.com', 'message' => 'What time is Fajr?',
        ])->assertRedirect();

        $sub = app(TenantContext::class)->runAs($tenant, fn () => PublicSubmission::first());
        $this->assertSame('contact', $sub->type);
        $this->assertSame('Aisha', $sub->name);
    }

    public function test_honeypot_blocks_spam(): void
    {
        $tenant = $this->makeTenant('peace');

        $this->post('http://peace.localhost/contact', [
            'name' => 'Bot', 'message' => 'spam', 'website' => 'http://spam.example',
        ])->assertRedirect();

        $count = app(TenantContext::class)->runAs($tenant, fn () => PublicSubmission::count());
        $this->assertSame(0, $count);
    }

    public function test_opt_in_form_sections_are_off_by_default(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/nikah-request')->assertNotFound();
        $this->get('http://peace.localhost/volunteer')->assertNotFound();
    }

    public function test_enabled_volunteer_form_stores_a_submission(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->update(['website_sections' => ['volunteer' => true]]);

        $this->get('http://peace.localhost/volunteer')->assertOk();
        $this->post('http://peace.localhost/volunteer', ['name' => 'Yusuf', 'area' => 'Events'])->assertRedirect();

        $sub = app(TenantContext::class)->runAs($tenant, fn () => PublicSubmission::where('type', 'volunteer')->first());
        $this->assertNotNull($sub);
        $this->assertSame('Events', $sub->data['area']);
    }

    public function test_newsletter_subscribe_dedupes(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->update(['website_sections' => ['newsletter' => true]]);

        $this->post('http://peace.localhost/subscribe', ['email' => 'a@b.com'])->assertRedirect();
        $this->post('http://peace.localhost/subscribe', ['email' => 'a@b.com'])->assertRedirect();

        $count = app(TenantContext::class)->runAs($tenant, fn () => PublicSubmission::where('type', 'newsletter')->count());
        $this->assertSame(1, $count);
    }

    public function test_admin_can_view_and_manage_the_enquiries_inbox(): void
    {
        $tenant = $this->makeTenant('peace');
        $admin = User::where('email', 'admin@peace.test')->first();

        app(TenantContext::class)->runAs($tenant, fn () => PublicSubmission::create([
            'type' => 'contact', 'name' => 'Aisha', 'message' => 'Salaam',
        ]));

        $this->actingAs($admin)->get('http://peace.localhost/website-messages')
            ->assertOk()->assertSee('Website Enquiries')->assertSee('Aisha');

        $sub = app(TenantContext::class)->runAs($tenant, fn () => PublicSubmission::first());

        $this->actingAs($admin)->post('http://peace.localhost/website-messages/'.$sub->id.'/read')->assertRedirect();
        $this->assertTrue($sub->refresh()->is_read);

        $this->actingAs($admin)->delete('http://peace.localhost/website-messages/'.$sub->id)->assertRedirect();
        $count = app(TenantContext::class)->runAs($tenant, fn () => PublicSubmission::count());
        $this->assertSame(0, $count);
    }

    // ---- Step 13–14: campaigns + utilities ----------------------------------

    public function test_admin_can_create_a_campaign_shown_publicly(): void
    {
        $tenant = $this->makeTenant('peace');
        $admin = User::where('email', 'admin@peace.test')->first();

        $this->actingAs($admin)->post('http://peace.localhost/campaigns', [
            'title' => 'Mosque Extension', 'goal_amount' => 100000, 'is_active' => '1',
        ])->assertRedirect(route('campaigns.index'));

        $this->get('http://peace.localhost/fundraising')->assertOk()->assertSee('Mosque Extension')->assertSee('funded');
    }

    public function test_campaign_raised_is_summed_from_its_category(): void
    {
        $tenant = $this->makeTenant('peace');

        app(TenantContext::class)->runAs($tenant, function () {
            $cat = DonationCategory::create(['name' => 'Extension', 'is_active' => true]);
            Donation::create([
                'donation_category_id' => $cat->id, 'amount' => 2500, 'currency' => 'BDT',
                'method' => 'cash', 'received_at' => now(),
            ]);
            $campaign = Campaign::create([
                'title' => 'Ext', 'goal_amount' => 10000, 'donation_category_id' => $cat->id, 'is_active' => true,
            ]);

            $this->assertEquals(2500.0, $campaign->raisedAmount());
            $this->assertSame(25, $campaign->progressPercent());
        });
    }

    public function test_prayer_guide_renders_bilingually(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/prayer-guide')->assertOk()
            ->assertSee('How to Pray')
            ->assertSee('Ruku')
            ->assertSee('রুকু', false)
            ->assertSee('Sujud');
    }

    public function test_prayer_guide_can_be_hidden(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->update(['website_sections' => ['guide' => false]]);

        $this->get('http://peace.localhost/prayer-guide')->assertNotFound();
    }

    public function test_admin_can_edit_the_prayer_guide_and_it_shows_publicly(): void
    {
        $tenant = $this->makeTenant('peace');
        $admin = User::where('email', 'admin@peace.test')->first();

        // Editor renders; no custom steps yet → public shows the standard fallback.
        $this->actingAs($admin)->get('http://peace.localhost/guide-editor')->assertOk()->assertSee('Prayer Guide');
        $this->get('http://peace.localhost/prayer-guide')->assertOk()->assertSee('Ruku'); // default

        // Load the standard steps, then add a custom one.
        $this->actingAs($admin)->post('http://peace.localhost/guide-editor/load-defaults')->assertRedirect();
        $this->actingAs($admin)->post('http://peace.localhost/guide-editor', [
            'figure' => 'qiyam', 'en_name' => 'Our Custom Step', 'bn_name' => 'কাস্টম', 'en_text' => 'Do this.', 'bn_text' => 'এটি করুন।',
        ])->assertRedirect();

        $count = app(TenantContext::class)->runAs($tenant, fn () => PrayerGuideStep::count());
        $this->assertGreaterThan(1, $count);

        // The public page now uses the mosque's own steps, including the custom one.
        $this->get('http://peace.localhost/prayer-guide')->assertOk()->assertSee('Our Custom Step');
    }

    public function test_public_janazah_guide_renders_and_can_be_hidden(): void
    {
        $tenant = $this->makeTenant('peace');

        $this->get('http://peace.localhost/funeral-guide')->assertOk()
            ->assertSee('Janazah Guide')
            ->assertSee('Ghusl')
            ->assertSee('গোসল', false);

        $tenant->update(['website_sections' => ['janazah_guide' => false]]);
        $this->get('http://peace.localhost/funeral-guide')->assertNotFound();
    }

    public function test_public_pages_have_seo_and_og_meta(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/')->assertOk()
            ->assertSee('name="description"', false)
            ->assertSee('property="og:site_name"', false)
            ->assertSee('property="og:url"', false)
            ->assertSee('Peace Mosque', false);
    }

    public function test_public_pages_emit_json_ld_structured_data(): void
    {
        $tenant = $this->makeTenant('peace');
        app(TenantContext::class)->runAs($tenant, fn () => MosqueProfile::first()->update([
            'phone' => '0170000123', 'address' => '12 Peace Ave',
        ]));

        $this->get('http://peace.localhost/')->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"@context":"https://schema.org"', false)  // must not be mangled by Blade's @context directive
            ->assertSee('"@type":"Mosque"', false)
            ->assertSee('0170000123', false);
    }

    public function test_robots_and_sitemap_for_a_public_mosque(): void
    {
        $this->makeTenant('peace');

        $robots = $this->get('http://peace.localhost/robots.txt');
        $robots->assertOk()->assertSee('Sitemap: http://peace.localhost/sitemap.xml', false);
        $this->assertStringContainsString('text/plain', $robots->headers->get('content-type'));

        $sitemap = $this->get('http://peace.localhost/sitemap.xml');
        $sitemap->assertOk()
            ->assertSee('http://peace.localhost/prayer-times', false)
            ->assertSee('http://peace.localhost/prayer-guide', false);
        $this->assertStringContainsString('xml', $sitemap->headers->get('content-type'));
    }

    public function test_sitemap_excludes_hidden_sections(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->update(['website_sections' => ['guide' => false]]);

        $this->get('http://peace.localhost/sitemap.xml')->assertOk()
            ->assertSee('/prayer-times', false)
            ->assertDontSee('/prayer-guide', false);
    }

    public function test_robots_disallows_a_non_public_tenant(): void
    {
        $this->makeTenant('starter', 'starter'); // Starter lacks website.public

        $this->get('http://starter.localhost/robots.txt')->assertOk()->assertSee('Disallow: /', false);
        $this->get('http://starter.localhost/sitemap.xml')->assertNotFound();
    }

    public function test_qibla_and_calendar_render(): void
    {
        $this->makeTenant('peace');

        $this->get('http://peace.localhost/qibla')->assertOk()->assertSee('Qibla');
        $this->get('http://peace.localhost/calendar')->assertOk()->assertSee('Hijri Calendar');
    }

    public function test_live_stream_embeds_when_configured(): void
    {
        $tenant = $this->makeTenant('peace');
        $tenant->update(['website_sections' => ['livestream' => true]]);
        app(TenantContext::class)->runAs($tenant, fn () => MosqueProfile::first()->update([
            'livestream_url' => 'https://www.youtube.com/watch?v=abc123',
        ]));

        $this->get('http://peace.localhost/live')->assertOk()->assertSee('youtube.com/embed/abc123');
    }

    public function test_livestream_section_off_by_default(): void
    {
        $this->makeTenant('peace');
        $this->get('http://peace.localhost/live')->assertNotFound();
    }

    public function test_ramadan_banner_shows_when_enabled(): void
    {
        $tenant = $this->makeTenant('peace');

        $this->get('http://peace.localhost/')->assertOk()->assertDontSee('Sehri ends');

        $tenant->update(['website_sections' => ['ramadan' => true]]);
        $this->get('http://peace.localhost/')->assertOk()->assertSee('Sehri ends');
    }

    public function test_admin_can_toggle_content_sections_from_the_profile(): void
    {
        $tenant = $this->makeTenant('peace');
        $admin = User::where('email', 'admin@peace.test')->first();

        // Submit the section manager with News unchecked (others checked).
        $this->actingAs($admin)->put('http://peace.localhost/mosque-profile', [
            'sections_present'      => '1',
            'donate_public_visible' => '1',
            'sections'              => ['events' => '1', 'news' => '0', 'janazah' => '1'],
        ])->assertRedirect(route('mosque-profile.edit'));

        $tenant->refresh();
        $this->assertTrue($tenant->showsSection('events'));
        $this->assertFalse($tenant->showsSection('news'));
        $this->assertTrue($tenant->showsSection('janazah'));
    }

    public function test_admin_can_update_the_mosque_profile(): void
    {
        $tenant = $this->makeTenant('peace');
        $admin = User::where('email', 'admin@peace.test')->first();

        $this->actingAs($admin)
            ->put('http://peace.localhost/mosque-profile', [
                'about' => 'Our mosque', 'phone' => '0170000', 'socials' => ['facebook' => 'fb/peace'],
            ])
            ->assertRedirect(route('mosque-profile.edit'));

        $profile = app(TenantContext::class)->runAs($tenant, fn () => MosqueProfile::first());
        $this->assertSame('Our mosque', $profile->about);
        $this->assertSame('fb/peace', $profile->socials['facebook']);
    }
}
