<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Entitlement\Models\Plan;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Services\TenantProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        // Platform Super Admin (no tenant).
        User::updateOrCreate(
            ['email' => 'superadmin@mosqueapp.test'],
            [
                'name' => 'Platform Owner',
                'password' => Hash::make('password'),
                'is_platform_admin' => true,
            ],
        );

        // Demo mosque on the Professional plan, provisioned end-to-end.
        if (! Tenant::where('slug', 'peace')->exists()) {
            $plan = Plan::where('slug', 'professional')->first();

            $tenant = app(TenantProvisioner::class)->provision(
                tenantData: [
                    'name' => 'Peace Central Mosque',
                    'slug' => 'peace',
                    'currency' => 'BDT',
                ],
                adminData: [
                    'name' => 'Mosque Admin',
                    'email' => 'admin@peace.test',
                    'password' => 'password',
                ],
                plan: $plan,
            );

            // A few sample members, created within the tenant context so the
            // BelongsToTenant trait stamps tenant_id automatically.
            app(\App\Modules\Tenancy\Support\TenantContext::class)->runAs($tenant, function () use ($tenant) {
                // Fill the public profile (created empty by the provisioning event).
                \App\Modules\MosqueProfile\Models\MosqueProfile::first()?->update([
                    'about'     => 'A community mosque serving the neighbourhood with daily prayers, education and charity.',
                    'address'   => '12 Peace Avenue, Dhaka',
                    'phone'     => '01711-000000',
                    'email'     => 'info@peace.test',
                    'bank_info' => "Bank: Islami Bank\nA/C: 2050-XXXXXXX\nName: Peace Central Mosque",
                ]);

                $samples = [
                    ['name' => 'Abdullah Rahman', 'phone' => '017111000001', 'membership_no' => 'M-0001'],
                    ['name' => 'Fatima Begum',    'phone' => '017111000002', 'membership_no' => 'M-0002'],
                    ['name' => 'Yusuf Islam',     'phone' => '017111000003', 'membership_no' => 'M-0003'],
                    ['name' => 'Ayesha Siddika',  'phone' => '017111000004', 'membership_no' => 'M-0004'],
                    ['name' => 'Bilal Hossain',   'phone' => '017111000005', 'membership_no' => 'M-0005'],
                ];

                foreach ($samples as $s) {
                    \App\Modules\Member\Models\Member::create($s + [
                        'status' => 'active',
                        'joined_at' => now()->subDays(random_int(10, 400)),
                    ]);
                }

                // Demo donations across the default categories (seeded via the
                // TenantProvisioned event), some linked to members.
                $categories = \App\Modules\Donation\Models\DonationCategory::all();
                $members = \App\Modules\Member\Models\Member::all();

                foreach (range(1, 8) as $i) {
                    $member = $i % 2 === 0 ? $members->random() : null;
                    $donation = \App\Modules\Donation\Models\Donation::create([
                        'donation_category_id' => $categories->random()->id,
                        'member_id'   => $member?->id,
                        'donor_name'  => $member ? null : "Guest Donor {$i}",
                        'amount'      => random_int(5, 200) * 100,
                        'currency'    => 'BDT',
                        'method'      => $i % 3 === 0 ? 'online' : 'cash',
                        'received_at' => now()->subDays(random_int(1, 90)),
                    ]);
                    $donation->update([
                        'receipt_no' => 'RCPT-'.$donation->received_at->format('Y').'-'.str_pad((string) $donation->id, 5, '0', STR_PAD_LEFT),
                    ]);
                }

                // Demo finance ledger (categories seeded via TenantProvisioned event).
                $incomeCats = \App\Modules\Finance\Models\IncomeCategory::all();
                $expenseCats = \App\Modules\Finance\Models\ExpenseCategory::all();

                foreach (range(1, 6) as $i) {
                    \App\Modules\Finance\Models\Income::create([
                        'income_category_id' => $incomeCats->random()->id,
                        'source'      => "Income source {$i}",
                        'amount'      => random_int(10, 100) * 100,
                        'currency'    => 'BDT',
                        'method'      => 'cash',
                        'received_at' => now()->subDays(random_int(1, 120)),
                    ]);
                }

                foreach (range(1, 8) as $i) {
                    \App\Modules\Finance\Models\Expense::create([
                        'expense_category_id' => $expenseCats->random()->id,
                        'payee'    => "Vendor {$i}",
                        'amount'   => random_int(5, 80) * 100,
                        'currency' => 'BDT',
                        'method'   => 'cash',
                        'spent_at' => now()->subDays(random_int(1, 120)),
                    ]);
                }

                // Demo staff with a salary payment + a leave record each.
                $roster = [
                    ['name' => 'Maulana Ibrahim', 'designation' => 'Imam',      'monthly_salary' => 35000],
                    ['name' => 'Hafiz Sulaiman',   'designation' => 'Muezzin',   'monthly_salary' => 22000],
                    ['name' => 'Karim Uddin',      'designation' => 'Caretaker', 'monthly_salary' => 15000],
                ];
                foreach ($roster as $r) {
                    $staff = \App\Modules\Staff\Models\Staff::create($r + [
                        'status' => 'active',
                        'joined_at' => now()->subMonths(random_int(6, 40)),
                    ]);
                    $staff->salaries()->create([
                        'period' => now()->subMonth()->format('Y-m'),
                        'amount' => $r['monthly_salary'],
                        'method' => 'cash',
                        'paid_at' => now()->subMonth()->endOfMonth(),
                    ]);
                    $staff->leaves()->create([
                        'type' => 'casual', 'status' => 'approved',
                        'start_date' => now()->subDays(20), 'end_date' => now()->subDays(19),
                        'reason' => 'Personal',
                    ]);
                }

                // Demo events with a few registrations.
                $members = \App\Modules\Member\Models\Member::all();
                $events = [
                    ['title' => 'Friday Tafsir Circle', 'type' => 'lecture',  'capacity' => 50,   'starts_at' => now()->addDays(3)->setTime(19, 30)],
                    ['title' => 'Youth Halaqa',         'type' => 'youth',    'capacity' => 30,   'starts_at' => now()->addDays(6)->setTime(17, 0)],
                    ['title' => 'Ramadan Iftar Program','type' => 'ramadan',  'capacity' => null, 'starts_at' => now()->addDays(30)->setTime(18, 0)],
                ];
                foreach ($events as $e) {
                    $event = \App\Modules\Event\Models\Event::create($e + ['status' => 'published', 'location' => 'Main Hall']);
                    foreach ($members->take(3) as $i => $member) {
                        $event->registrations()->create([
                            'member_id' => $member->id,
                            'name'      => $member->name,
                            'attended'  => $i === 0,
                        ]);
                    }
                }

                // Demo madrasah: teachers, classes, students, fees, exam + results.
                $teacher = \App\Modules\Education\Models\Teacher::create(['name' => 'Qari Abdul Karim', 'specialization' => "Qur'an", 'status' => 'active']);
                $class = \App\Modules\Education\Models\EducationClass::create([
                    'teacher_id' => $teacher->id, 'name' => 'Hifz-1', 'schedule' => 'Sat–Wed 5–7pm', 'monthly_fee' => 800, 'status' => 'active',
                ]);
                $exam = $class->exams()->create(['name' => 'Mid-term', 'held_on' => now()->subDays(15), 'total_marks' => 100]);

                foreach (['Ahmed', 'Bilal', 'Sami'] as $i => $sname) {
                    $student = \App\Modules\Education\Models\Student::create([
                        'education_class_id' => $class->id, 'name' => "{$sname} Hossain",
                        'guardian_name' => "Mr. {$sname}", 'status' => 'active',
                    ]);
                    $student->fees()->create([
                        'period' => now()->subMonth()->format('Y-m'), 'amount' => 800, 'method' => 'cash',
                        'paid_at' => now()->subMonth()->endOfMonth(),
                    ]);
                    $marks = [85, 72, 58][$i];
                    $exam->results()->create([
                        'student_id' => $student->id, 'marks_obtained' => $marks,
                        'grade' => \App\Modules\Education\Models\ExamResult::gradeFor($marks),
                    ]);
                }

                // Portal login accounts (Teacher / Student / Parent), linked to
                // their domain records so the mobile API + web portal (/app) can
                // be tried immediately. All use the password "password".
                app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

                $teacherUser = User::create([
                    'tenant_id' => $tenant->id, 'name' => $teacher->name,
                    'email' => 'teacher@peace.test', 'password' => Hash::make('password'),
                ]);
                $teacherUser->assignRole('Teacher');
                $teacher->update(['user_id' => $teacherUser->id]);

                $firstStudent = \App\Modules\Education\Models\Student::orderBy('id')->first();
                $studentUser = User::create([
                    'tenant_id' => $tenant->id, 'name' => $firstStudent->name,
                    'email' => 'student@peace.test', 'password' => Hash::make('password'),
                ]);
                $studentUser->assignRole('Student');
                $firstStudent->update(['user_id' => $studentUser->id]);

                $parentUser = User::create([
                    'tenant_id' => $tenant->id, 'name' => 'Abdullah Rahman',
                    'email' => 'parent@peace.test', 'password' => Hash::make('password'),
                ]);
                $parentUser->assignRole('Parent');
                $guardian = \App\Modules\Education\Models\Guardian::create([
                    'user_id' => $parentUser->id, 'name' => 'Abdullah Rahman',
                    'relationship' => 'father', 'phone' => '01799000000',
                ]);
                foreach (\App\Modules\Education\Models\Student::all() as $child) {
                    $guardian->students()->syncWithoutDetaching([
                        $child->id => ['tenant_id' => $tenant->id, 'is_primary' => true],
                    ]);
                }
            });

            // Demo assets with maintenance history.
            app(\App\Modules\Tenancy\Support\TenantContext::class)->runAs($tenant, function () {
                $ac = \App\Modules\Asset\Models\Asset::create([
                    'name' => 'Central Air Conditioner', 'category' => 'ac', 'serial_no' => 'AC-2023-01',
                    'purchase_date' => now()->subYears(2), 'purchase_cost' => 120000,
                    'warranty_until' => now()->addMonths(6), 'location' => 'Main Prayer Hall', 'status' => 'in_use',
                ]);
                $ac->maintenances()->create(['performed_on' => now()->subMonths(3), 'description' => 'Gas refill & servicing', 'cost' => 4500, 'performed_by' => 'CoolTech Ltd']);

                \App\Modules\Asset\Models\Asset::create([
                    'name' => 'Sound System (Amplifier)', 'category' => 'sound_system', 'serial_no' => 'SS-2022-07',
                    'purchase_date' => now()->subYears(3), 'purchase_cost' => 45000, 'location' => 'Mihrab', 'status' => 'in_use',
                ]);
                \App\Modules\Asset\Models\Asset::create([
                    'name' => 'Backup Generator', 'category' => 'generator', 'purchase_cost' => 250000,
                    'location' => 'Rear yard', 'status' => 'in_repair',
                ]);
            });

            // Demo janazah record.
            app(\App\Modules\Tenancy\Support\TenantContext::class)->runAs($tenant, function () {
                \App\Modules\Janazah\Models\JanazahRecord::create([
                    'deceased_name' => 'Late Abdur Rahman', 'gender' => 'male', 'age' => 78,
                    'date_of_death' => now()->subDays(1), 'janazah_at' => now()->setTime(16, 30),
                    'burial_location' => 'Central Graveyard', 'next_of_kin' => 'Habibur Rahman (son)',
                    'contact_phone' => '01712-000000', 'status' => 'scheduled',
                ]);
            });

            // Demo announcements.
            app(\App\Modules\Tenancy\Support\TenantContext::class)->runAs($tenant, function () {
                \App\Modules\Announcement\Models\Announcement::create([
                    'title' => 'Jummah time changes to 1:30 PM', 'type' => 'friday',
                    'body' => 'Starting this week, the Friday Jummah prayer will begin at 1:30 PM.',
                    'is_published' => true, 'published_at' => now()->subDays(2),
                ]);
                \App\Modules\Announcement\Models\Announcement::create([
                    'title' => 'Ramadan iftar volunteers needed', 'type' => 'general',
                    'body' => 'Please contact the office if you can help with iftar arrangements.',
                    'is_published' => false,
                ]);
            });

            // Demo nikah record with witnesses.
            app(\App\Modules\Tenancy\Support\TenantContext::class)->runAs($tenant, function () {
                $nikah = \App\Modules\Nikah\Models\NikahRecord::create([
                    'groom_name' => 'Omar Faruk', 'groom_father' => 'Abdul Malik',
                    'bride_name' => 'Khadija Akter', 'bride_father' => 'Nurul Islam',
                    'mahr' => 50000, 'registrar' => 'Maulana Ibrahim', 'location' => 'Main Hall',
                    'nikah_date' => now()->subDays(10), 'status' => 'registered',
                ]);
                $nikah->update(['certificate_no' => 'NIK-'.$nikah->nikah_date->format('Y').'-'.str_pad((string) $nikah->id, 5, '0', STR_PAD_LEFT)]);
                $nikah->witnesses()->create(['name' => 'Rafiq Ahmed', 'side' => 'groom']);
                $nikah->witnesses()->create(['name' => 'Jamal Uddin', 'side' => 'bride']);
            });

            // Billing demo: a platform coupon + a pending subscription invoice.
            \App\Modules\Billing\Models\Coupon::firstOrCreate(
                ['code' => 'WELCOME10'],
                ['type' => 'percent', 'value' => 10, 'is_active' => true],
            );

            app(\App\Modules\Billing\Services\InvoiceService::class)
                ->generateForSubscription($tenant->subscription);
        }
    }
}
