<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->string('period', 7);                 // YYYY-MM the payment is for
            $table->decimal('amount', 12, 2);
            $table->string('method')->default('cash');   // cash | bank
            $table->date('paid_at');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['staff_id', 'period']);      // one payment per staff per month
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_salaries');
    }
};
