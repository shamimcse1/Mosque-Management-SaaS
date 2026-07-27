<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->string('quota_key');       // matches a key in config/features.php quotas
            $table->integer('limit')->default(0); // -1 = unlimited
            $table->timestamps();

            $table->unique(['plan_id', 'quota_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_quotas');
    }
};
