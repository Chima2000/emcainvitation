<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pledges', function (Blueprint $table) {
            $table->foreignId('pledge_tier_id')->nullable()->after('guest_id')->constrained('event_pledge_tiers')->nullOnDelete();
            $table->timestamp('guest_reported_paid_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('pledges', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pledge_tier_id');
            $table->dropColumn('guest_reported_paid_at');
        });
    }
};
