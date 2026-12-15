<?php

namespace App\Console\Commands;

use App\Models\PaymentIntent;
use App\PaymentIntentStatus;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('payments:reverify-pending {--hours=24 : Age in hours before a pending intent is considered stale}')]
#[Description('Report stale pending payment intents that still need gateway confirmation')]
class PaymentsReverifyPendingCommand extends Command
{
    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours);

        $stale = PaymentIntent::query()
            ->whereIn('status', [PaymentIntentStatus::Pending, PaymentIntentStatus::Processing])
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->get(['id', 'provider_reference', 'provider', 'purpose', 'amount', 'currency', 'created_at']);

        if ($stale->isEmpty()) {
            $this->info(__('No stale pending payment intents older than :hours hours.', ['hours' => $hours]));

            return self::SUCCESS;
        }

        $this->warn(__(':count stale pending payment intent(s) older than :hours hours.', [
            'count' => $stale->count(),
            'hours' => $hours,
        ]));

        foreach ($stale as $intent) {
            Log::warning('payment_intent.stale_pending', [
                'id' => $intent->id,
                'provider_reference' => $intent->provider_reference,
                'provider' => $intent->provider,
                'purpose' => $intent->purpose?->value,
                'amount' => $intent->amount,
                'currency' => $intent->currency,
                'created_at' => $intent->created_at?->toIso8601String(),
            ]);

            $this->line(sprintf(
                '%s %s %s %s %s',
                $intent->provider_reference,
                $intent->provider,
                $intent->purpose?->value ?? 'unknown',
                $intent->amount,
                $intent->created_at?->toDateTimeString() ?? '',
            ));
        }

        $this->comment(__('Manual/simulated providers cannot auto-confirm; follow up in admin or wait for a signed webhook.'));

        return self::SUCCESS;
    }
}
