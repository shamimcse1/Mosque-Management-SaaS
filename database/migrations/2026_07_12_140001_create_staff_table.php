<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('designation')->nullable();   // Imam, Muezzin, Caretaker…
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->decimal('monthly_salary', 12, 2)->default(0);
            $table->date('joined_at')->nullable();
            $table->string('status')->default('active');  // active | inactive
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
