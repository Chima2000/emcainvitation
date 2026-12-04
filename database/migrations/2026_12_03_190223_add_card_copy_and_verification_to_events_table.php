<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('invite_line')->nullable()->after('headline');
            $table->string('guest_title_line')->nullable()->after('invite_line');
            $table->string('closing_line')->nullable()->after('message');
            $table->string('contact_line')->nullable()->after('closing_line');
            $table->timestamp('admin_verified_at')->nullable()->after('is_public');
            $table->foreignId('admin_verified_by')->nullable()->after('admin_verified_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_verified_by');
            $table->dropColumn([
                'invite_line',
                'guest_title_line',
                'closing_line',
                'contact_line',
                'admin_verified_at',
            ]);
        });
    }
};
