<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prayer_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('latitude', 9, 6)->default(23.8103);   // Dhaka default
            $table->decimal('longitude', 9, 6)->default(90.4125);
            $table->string('timezone', 64)->default('Asia/Dhaka');
            $table->string('method', 32)->default('karachi');       // key in config/prayer.php
            $table->unsignedTinyInteger('asr_factor')->default(1);  // 1 = Shafi, 2 = Hanafi
            $table->json('iqamah_offsets')->nullable();             // {fajr:20, dhuhr:10, ...}
            $table->time('jummah_time')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prayer_settings');
    }
};
