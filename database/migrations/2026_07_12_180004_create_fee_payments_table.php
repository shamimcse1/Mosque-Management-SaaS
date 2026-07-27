<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('period', 7);              // YYYY-MM the fee is for
            $table->decimal('amount', 10, 2);
            $table->string('method')->default('cash');
            $table->date('paid_at');
            $table->timestamps();

            $table->unique(['student_id', 'period']); // one fee per student per month
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
    }
};
