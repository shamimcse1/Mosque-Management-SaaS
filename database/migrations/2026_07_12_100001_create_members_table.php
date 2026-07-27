<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('membership_no')->nullable();
            $table->text('address')->nullable();
            $table->string('status')->default('active'); // active | inactive
            $table->date('joined_at')->nullable();
            $table->timestamps();

            // membership_no unique within a tenant (not globally).
            $table->unique(['tenant_id', 'membership_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
