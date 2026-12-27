<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Services\Commerce\PaypalRefundService;
use App\Services\PayPalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaypalWebhookController extends Controller
{
    public function refund(Request $request, PayPalService $payPal, PaypalRefundService $refunds): JsonResponse
    {
        abort_unless($payPal->verifyWebhook($request), 401);
        abort_unless($request->input('event_type') === 'PAYMENT.CAPTURE.REFUNDED', 422);

        abort_if(validator($request->all(), [
            'resource.id' => ['required', 'string', 'max:127'],
            'resource.amount.currency_code' => ['required', 'string', 'size:3'],
            'resource.amount.value' => ['required', 'string', 'regex:/^\\d{1,12}(?:\\.\\d{1,2})?$/D'],
            'resource.supplementary_data.related_ids.capture_id' => ['nullable', 'string', 'max:127'],
            'resource.supplementary_data.related_ids.order_id' => ['nullable', 'string', 'max:127'],
            'resource.custom_id' => ['nullable', 'string', 'max:255'],
        ])->fails(), 422);
        $capture = $request->input('resource.supplementary_data.related_ids.capture_id')
            ?: $this->captureIdFromLinks($request->input('resource.links', []));
        $custom = $request->input('resource.custom_id');
        $order = $request->input('resource.supplementary_data.related_ids.order_id') ?: $custom;
        abort_unless(filled($capture) || filled($order), 422);

        return response()->json($refunds->receive(
            $capture, $order, $custom, $request->input('resource.id'),
            PaypalRefundService::cents($request->input('resource.amount.value')),
            $request->input('resource.amount.currency_code')
        ));
    }

    /**
     * PayPal refund events reference the original capture through a link with
     * rel "up" pointing at /v2/payments/captures/{capture_id}.
     *
     * @param  mixed  $links
     */
    private function captureIdFromLinks($links): ?string
    {
        if (! is_array($links)) {
            return null;
        }

        foreach ($links as $link) {
            if (! is_array($link) || ($link['rel'] ?? null) !== 'up') {
                continue;
            }

            $href = (string) ($link['href'] ?? '');

            if (preg_match('#/captures/([^/?]+)#', $href, $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }
}
