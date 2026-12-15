<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('committee_id')->constrained()->cascadeOnDelete();
            $table->timestamp('held_at');
            $table->string('title', 160);
            $table->text('agenda')->nullable();
            $table->text('minutes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['event_id', 'held_at']);
        });

        Schema::create('committee_meeting_guest', function (Blueprint $table) {
            $table->foreignId('committee_meeting_id')->constrained('committee_meetings')->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->string('attendance', 20)->default('present');

            $table->primary(['committee_meeting_id', 'guest_id'], 'committee_meeting_guest_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_meeting_guest');
        Schema::dropIfExists('committee_meetings');
    }
};
