<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mosque_profiles', function (Blueprint $table) {
            $table->string('livestream_url')->nullable()->after('bank_info');
        });
    }

    public function down(): void
    {
        Schema::table('mosque_profiles', function (Blueprint $table) {
            $table->dropColumn('livestream_url');
        });
    }
};
