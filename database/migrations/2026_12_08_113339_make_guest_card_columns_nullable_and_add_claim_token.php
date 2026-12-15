<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->string('claim_token', 64)->nullable()->unique()->after('token');
            $table->timestamp('card_issued_at')->nullable()->after('claim_token');
        });

        // Existing guests already had live invitation cards.
        DB::table('guests')->whereNull('card_issued_at')->update([
            'card_issued_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropUnique(['claim_token']);
            $table->dropColumn(['claim_token', 'card_issued_at']);
        });
    }
};
