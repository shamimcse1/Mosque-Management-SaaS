<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('janazah_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('deceased_name');
            $table->string('gender')->nullable();          // male | female
            $table->unsignedSmallInteger('age')->nullable();
            $table->date('date_of_death');
            $table->dateTime('janazah_at')->nullable();     // time of the Janazah prayer
            $table->string('burial_location')->nullable();
            $table->string('next_of_kin')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('status')->default('pending');   // pending | scheduled | completed
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'date_of_death']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('janazah_records');
    }
};
