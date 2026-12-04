<?php

namespace App\Http\Controllers;

use App\Actions\VerifyPaymentIntent;
use App\Models\PaymentIntent;
use App\PaymentIntentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentIntentController extends Controller
{
    public function webhook(Request $request, VerifyPaymentIntent $verifyPaymentIntent): Response
    {
        $reference = (string) $request->input('provider_reference', $request->input('reference', ''));

        abort_if($reference === '', 422);

        $intent = PaymentIntent::query()->where('provider_reference', $reference)->firstOrFail();

        $verifyPaymentIntent->handle($intent, $request->all());

        return response('OK', 200);
    }

    public function simulate(Request $request, string $reference, VerifyPaymentIntent $verifyPaymentIntent): RedirectResponse
    {
        abort_unless(config('emca.payments.provider') === 'simulated', 404);

        $intent = PaymentIntent::query()->where('provider_reference', $reference)->firstOrFail();

        abort_unless((int) $intent->user_id === (int) $request->user()?->id, 404);

        if ($intent->status === PaymentIntentStatus::Paid) {
            return redirect()
                ->route('wallet.index')
                ->with('status', __('This payment was already verified.'));
        }

        $verifyPaymentIntent->handle($intent, [
            'status' => 'paid',
            'signature' => (string) config('emca.payments.webhook_secret'),
        ], force: true);

        return redirect()
            ->route('wallet.index')
            ->with('status', __('Payment verified. Your wallet or package is updated.'));
    }
}
