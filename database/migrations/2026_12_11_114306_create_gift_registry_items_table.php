<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_registry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('description', 500)->nullable();
            $table->string('url', 500)->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['event_id', 'sort_order']);
        });

        Schema::create('gift_registry_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_registry_item_id')->constrained('gift_registry_items')->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['gift_registry_item_id', 'guest_id']);
            $table->index(['guest_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_registry_claims');
        Schema::dropIfExists('gift_registry_items');
    }
};
