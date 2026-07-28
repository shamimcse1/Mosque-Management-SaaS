<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grows classes into full grade records and teachers into full profiles.
 * Additive only — existing columns and the web module are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('education_classes', function (Blueprint $table) {
            $table->string('academic_year')->nullable()->after('name'); // e.g. "2026"
            $table->unsignedInteger('capacity')->nullable()->after('academic_year');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('tenant_id')->constrained()->nullOnDelete();
            $table->string('qualification')->nullable()->after('specialization');
            $table->string('photo')->nullable()->after('email');
            $table->text('bio')->nullable()->after('photo');
        });
    }

    public function down(): void
    {
        Schema::table('education_classes', function (Blueprint $table) {
            $table->dropColumn(['academic_year', 'capacity']);
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['qualification', 'photo', 'bio']);
        });
    }
};
