<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->string('public_id', 26)->nullable()->unique()->after('id');
            $table->string('registration_token', 40)->nullable()->unique()->after('public_id');
            $table->json('enabled_modules')->nullable()->after('is_public');
        });

        DB::table('events')->orderBy('id')->chunkById(100, function ($events): void {
            foreach ($events as $event) {
                DB::table('events')->where('id', $event->id)->update([
                    'public_id' => (string) Str::ulid(),
                    'registration_token' => Str::random(40),
                    'enabled_modules' => json_encode([
                        'check_in' => true,
                        'committees' => true,
                        'messages' => true,
                        'pledges' => true,
                        'budget' => true,
                        'tasks' => true,
                        'vendors' => true,
                    ]),
                ]);
            }
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->string('public_id', 26)->nullable(false)->change();
            $table->string('registration_token', 40)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['public_id', 'registration_token', 'enabled_modules']);
        });
    }
};
