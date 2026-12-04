<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('events')->where('type', 'muslim_wedding')->update(['type' => 'wedding']);
        DB::table('invitation_templates')->where('category', 'muslim_wedding')->update(['category' => 'wedding']);

        DB::table('event_categories')->where('slug', 'muslim_wedding')->update([
            'is_active' => false,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('event_categories')->where('slug', 'muslim_wedding')->update([
            'is_active' => true,
            'updated_at' => now(),
        ]);
    }
};
