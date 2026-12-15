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
            $table->text('description')->nullable()->after('title');
            $table->timestamp('starts_at')->nullable()->after('event_date');
            $table->timestamp('ends_at')->nullable()->after('starts_at');
            $table->string('address')->nullable()->after('venue');
            $table->string('maps_url')->nullable()->after('address');
            $table->decimal('latitude', 10, 7)->nullable()->after('maps_url');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('cover_path')->nullable()->after('longitude');
            $table->timestamp('rsvp_deadline')->nullable()->after('cover_path');
            $table->boolean('allow_plus_ones')->default(true)->after('rsvp_deadline');
            $table->unsignedTinyInteger('max_plus_ones')->nullable()->after('allow_plus_ones');
            $table->unsignedInteger('max_attendance')->nullable()->after('max_plus_ones');
            $table->text('special_instructions')->nullable()->after('max_attendance');
            $table->boolean('meal_preferences_enabled')->default(false)->after('special_instructions');
            $table->string('gift_registry_url')->nullable()->after('meal_preferences_enabled');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->boolean('is_vip')->default(false)->after('table_name');
        });

        DB::table('events')
            ->whereNull('starts_at')
            ->orderBy('id')
            ->chunkById(100, function ($events): void {
                foreach ($events as $event) {
                    if ($event->event_date === null) {
                        continue;
                    }

                    DB::table('events')->where('id', $event->id)->update([
                        'starts_at' => $event->event_date,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn('is_vip');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'starts_at',
                'ends_at',
                'address',
                'maps_url',
                'latitude',
                'longitude',
                'cover_path',
                'rsvp_deadline',
                'allow_plus_ones',
                'max_plus_ones',
                'max_attendance',
                'special_instructions',
                'meal_preferences_enabled',
                'gift_registry_url',
            ]);
        });
    }
};
