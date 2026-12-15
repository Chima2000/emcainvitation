<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('payment_status')->default('unpaid')->after('status');
            $table->string('timezone')->default('Africa/Dar_es_Salaam')->after('ends_at');
            $table->index(['status', 'payment_status']);
        });

        DB::table('events')
            ->whereNotNull('package_purchased_at')
            ->update(['payment_status' => 'paid']);
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['status', 'payment_status']);
            $table->dropColumn(['payment_status', 'timezone']);
        });
    }
};
