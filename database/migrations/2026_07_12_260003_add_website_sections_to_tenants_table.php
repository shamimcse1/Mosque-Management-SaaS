<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // Per-tenant on/off overrides for public website sections (keyed by
            // config/website.php). Null = use the config defaults. `donate` is not
            // stored here (it keeps its own donate_public_visible column).
            $table->json('website_sections')->nullable()->after('donate_public_visible');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('website_sections');
        });
    }
};
