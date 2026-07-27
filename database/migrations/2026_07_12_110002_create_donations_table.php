<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donation_category_id')->nullable()
                ->constrained('donation_categories')->nullOnDelete();
            $table->foreignId('member_id')->nullable()
                ->constrained('members')->nullOnDelete();
            $table->string('donor_name')->nullable();   // for non-member donors
            $table->string('donor_phone')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('BDT');
            $table->string('method')->default('cash');  // cash | online
            $table->string('reference')->nullable();     // gateway / txn ref
            $table->string('receipt_no')->nullable();
            $table->date('received_at');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'receipt_no']);
            $table->index(['tenant_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
