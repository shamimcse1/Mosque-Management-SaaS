<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();     // snapshot, survives user deletion
            $table->string('action');                     // created | updated | deleted | <custom>
            $table->string('subject_type')->nullable();   // model class basename
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable();   // human description of the record
            $table->json('properties')->nullable();        // changed attributes
            $table->string('ip')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
