<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('canva_access_token')->nullable()->after('remember_token');
            $table->text('canva_refresh_token')->nullable()->after('canva_access_token');
            $table->timestamp('canva_token_expires_at')->nullable()->after('canva_refresh_token');
            $table->string('canva_user_id')->nullable()->after('canva_token_expires_at');
            $table->string('canva_team_id')->nullable()->after('canva_user_id');
            $table->string('canva_background_path')->nullable()->after('canva_team_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'canva_access_token',
                'canva_refresh_token',
                'canva_token_expires_at',
                'canva_user_id',
                'canva_team_id',
                'canva_background_path',
            ]);
        });
    }
};
