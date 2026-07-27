<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_feature_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('type');            // feature | quota
            $table->string('key');             // feature_key or quota_key
            $table->boolean('enabled')->nullable(); // for type=feature
            $table->integer('limit')->nullable();   // for type=quota
            $table->timestamps();

            $table->unique(['tenant_id', 'type', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_feature_overrides');
    }
};
