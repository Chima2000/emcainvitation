<?php

namespace App\Http\Controllers;

use App\Actions\VerifyPaymentIntent;
use App\Models\PaymentIntent;
use App\PaymentIntentStatus;
use App\Payments\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class PaymentIntentController extends Controller
{
    public function webhook(
        Request $request,
        PaymentGateway $gateway,
        VerifyPaymentIntent $verifyPaymentIntent,
    ): Response {
        abort_unless($gateway->authenticateWebhook($request), 403);

        $reference = (string) $request->input('provider_reference', $request->input('reference', ''));

        abort_if($reference === '', 422);

        $intent = PaymentIntent::query()->where('provider_reference', $reference)->firstOrFail();

        $result = $gateway->parseWebhook($request->all());

        try {
            $verifyPaymentIntent->handleVerified($intent, $result);
        } catch (ValidationException $exception) {
            return response($exception->getMessage(), 422);
        }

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
            'amount' => $intent->amount,
            'currency' => $intent->currency,
            'provider_reference' => $intent->provider_reference,
        ], force: true);

        return redirect()
            ->route('wallet.index')
            ->with('status', __('Payment verified. Your wallet or package is updated.'));
    }
}
