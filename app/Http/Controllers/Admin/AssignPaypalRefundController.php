<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaypalRefundReview;
use App\Services\Commerce\PaypalRefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AssignPaypalRefundController extends Controller
{
    public function __invoke(Request $request, PaypalRefundReview $review, PaypalRefundService $refunds): RedirectResponse
    {
        abort_unless($request->user()->canPublishContent(), 403);
        $data = $request->validate([
            'amounts' => ['required', 'array'],
            'amounts.*' => ['nullable', 'string', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/D'],
        ]);
        $refunds->assign($review, $request->user(), $data['amounts']);

        return back()->with('refund_status', 'Reembolso asignado.');
    }
}
