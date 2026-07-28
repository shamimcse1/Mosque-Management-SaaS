<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds scheduling + lifecycle to exams. Additive — the existing web results
 * flow (single overall mark in exam_results) is untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->string('session')->nullable()->after('name');   // academic year
            $table->date('starts_on')->nullable()->after('held_on');
            $table->date('ends_on')->nullable()->after('starts_on');
            $table->string('status')->default('draft')->after('total_marks'); // draft | scheduled | published
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['session', 'starts_on', 'ends_on', 'status']);
        });
    }
};
