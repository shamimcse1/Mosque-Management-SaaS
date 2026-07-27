<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nikah_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('certificate_no')->nullable();
            $table->string('groom_name');
            $table->string('groom_father')->nullable();
            $table->string('bride_name');
            $table->string('bride_father')->nullable();
            $table->decimal('mahr', 12, 2)->nullable();     // dower amount
            $table->string('registrar')->nullable();         // officiating imam
            $table->string('location')->nullable();
            $table->date('nikah_date');
            $table->string('status')->default('registered'); // booked | registered
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'certificate_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nikah_records');
    }
};
