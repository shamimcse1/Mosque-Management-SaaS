<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->foreignId('family_id')->nullable()->after('tenant_id')->constrained('families')->nullOnDelete();
            $table->boolean('is_volunteer')->default(false)->after('status');
            $table->string('volunteer_role')->nullable()->after('is_volunteer');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('family_id');
            $table->dropColumn(['is_volunteer', 'volunteer_role']);
        });
    }
};
