<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('committees', function (Blueprint $table) {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('event_id')
                ->constrained('committees')
                ->nullOnDelete();
            $table->index(['event_id', 'parent_id']);
        });

        Schema::table('committee_guest', function (Blueprint $table) {
            $table->string('role', 20)->default('member')->after('guest_id');
        });

        $this->backfillHierarchyAndRoles();
    }

    public function down(): void
    {
        Schema::table('committee_guest', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        Schema::table('committees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }

    private function backfillHierarchyAndRoles(): void
    {
        $eventIds = DB::table('committees')->distinct()->pluck('event_id');

        foreach ($eventIds as $eventId) {
            $alreadyNested = DB::table('committees')
                ->where('event_id', $eventId)
                ->whereNotNull('parent_id')
                ->exists();

            if ($alreadyNested) {
                continue;
            }

            $existingNames = DB::table('committees')
                ->where('event_id', $eventId)
                ->pluck('name')
                ->all();

            $rootName = in_array('Kamati kuu', $existingNames, true)
                ? 'Kamati kuu (main)'
                : 'Kamati kuu';

            $rootId = DB::table('committees')->insertGetId([
                'event_id' => $eventId,
                'parent_id' => null,
                'name' => $rootName,
                'leader_guest_id' => null,
                'is_door' => false,
                'door_guest_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('committees')
                ->where('event_id', $eventId)
                ->where('id', '!=', $rootId)
                ->update(['parent_id' => $rootId]);
        }

        $pivots = DB::table('committee_guest')
            ->join('committees', 'committees.id', '=', 'committee_guest.committee_id')
            ->select([
                'committee_guest.committee_id',
                'committee_guest.guest_id',
                'committees.leader_guest_id',
            ])
            ->get();

        foreach ($pivots as $pivot) {
            $role = (int) $pivot->guest_id === (int) $pivot->leader_guest_id
                ? 'chair'
                : 'member';

            DB::table('committee_guest')
                ->where('committee_id', $pivot->committee_id)
                ->where('guest_id', $pivot->guest_id)
                ->update(['role' => $role]);
        }
    }
};
