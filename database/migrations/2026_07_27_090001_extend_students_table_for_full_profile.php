<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enriches the lean student record into a full admission profile. Purely
 * additive — existing columns (name, guardian_name, phone, date_of_birth,
 * status, education_class_id) are untouched, so the web module keeps working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('tenant_id')->constrained()->nullOnDelete();
            $table->string('registration_no')->nullable()->after('name');
            $table->string('email')->nullable()->after('phone');
            $table->string('gender')->nullable()->after('date_of_birth');       // male | female | other
            $table->string('blood_group')->nullable()->after('gender');
            $table->string('nationality')->nullable()->after('blood_group');
            $table->text('address')->nullable()->after('nationality');
            $table->text('medical_info')->nullable()->after('address');
            $table->text('previous_education')->nullable()->after('medical_info');
            $table->date('admission_date')->nullable()->after('previous_education');
            $table->string('session')->nullable()->after('admission_date');      // academic year, e.g. "2026"
            $table->string('photo')->nullable()->after('session');

            $table->unique(['tenant_id', 'registration_no']);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'registration_no']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'registration_no', 'email', 'gender', 'blood_group', 'nationality',
                'address', 'medical_info', 'previous_education', 'admission_date',
                'session', 'photo',
            ]);
        });
    }
};
