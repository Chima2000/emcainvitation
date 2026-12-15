<?php

use App\Models\Event;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Drop frozen template copies so events follow live card edits again.
     *
     * Text positions and Canva design ids were snapshotted onto events when a card
     * was picked. That hid later host-card changes. Keep real event overrides
     * (colours, fonts, layout, pictures).
     */
    public function up(): void
    {
        Event::query()->whereNotNull('card_design')->orderBy('id')->each(function (Event $event): void {
            $custom = $event->card_design;

            if (! is_array($custom) || $custom === []) {
                return;
            }

            unset($custom['text_slots']);

            if (! filled($custom['background_path'] ?? null)) {
                unset($custom['canva_design_id']);
            }

            $event->update([
                'card_design' => $custom === [] ? null : $custom,
            ]);
        });
    }

    public function down(): void
    {
        //
    }
};
