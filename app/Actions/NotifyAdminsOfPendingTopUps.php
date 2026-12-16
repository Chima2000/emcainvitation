<?php

namespace App\Actions;

use App\Jobs\SendVerificationSms;
use App\Models\TopUpRequest;
use App\Models\User;
use App\Support\SmsGateway;
use App\TopUpStatus;
use App\UserRole;

/**
 * Texts every super admin when a top-up is waiting for confirmation.
 */
class NotifyAdminsOfPendingTopUps
{
    public function __construct(private SmsGateway $smsGateway) {}

    public function handle(?TopUpRequest $latest = null): void
    {
        if (! $this->smsGateway->isConfigured()) {
            return;
        }

        $pendingCount = TopUpRequest::query()
            ->where('status', TopUpStatus::Pending)
            ->count();

        if ($pendingCount < 1) {
            return;
        }

        $message = $this->message($pendingCount, $latest);

        User::query()
            ->where('role', UserRole::SuperAdmin)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->orderBy('id')
            ->each(function (User $admin) use ($message): void {
                SendVerificationSms::dispatch($admin->phone, $message);
            });
    }

    private function message(int $pendingCount, ?TopUpRequest $latest): string
    {
        $latest?->loadMissing('user:id,public_id,name');

        $base = trans_choice(
            ':app: :count top-up is waiting for confirmation.|:app: :count top-ups are waiting for confirmation.',
            $pendingCount,
            [
                'app' => config('app.product_name'),
                'count' => $pendingCount,
            ],
        );

        if ($latest instanceof TopUpRequest) {
            return $base.' '.__('Latest: :name, TZS :amount (:method).', [
                'name' => $latest->user?->name ?? __('a host'),
                'amount' => number_format($latest->amount),
                'method' => $latest->method->label(),
            ]);
        }

        return $base;
    }
}
