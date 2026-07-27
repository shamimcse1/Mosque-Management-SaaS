<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status')->default('trial'); // trial | active | suspended
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->string('currency', 3)->default('BDT'); // one base currency per tenant
            $table->string('locale', 8)->default('en');
            $table->string('timezone', 64)->default('Asia/Dhaka');
            $table->timestamps();
            $table->softDeletes(); // Resolved Decision #7: soft delete + retention
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
