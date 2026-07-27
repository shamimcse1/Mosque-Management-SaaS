<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('income_category_id')->nullable()
                ->constrained('income_categories')->nullOnDelete();
            $table->string('source')->nullable();       // who/what it came from
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('BDT');
            $table->string('method')->default('cash');   // cash | bank | online
            $table->string('reference')->nullable();
            $table->date('received_at');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};
