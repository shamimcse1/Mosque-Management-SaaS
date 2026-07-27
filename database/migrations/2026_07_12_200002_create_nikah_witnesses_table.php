<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nikah_witnesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('nikah_record_id')->constrained('nikah_records')->cascadeOnDelete();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('side')->default('groom'); // groom | bride
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nikah_witnesses');
    }
};
