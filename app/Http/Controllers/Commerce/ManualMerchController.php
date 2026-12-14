<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Commerce\ManualMerchCheckout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManualMerchController extends Controller
{
    public function quote(Request $request, string $code, ManualMerchCheckout $checkout): JsonResponse
    {
        return response()->json($checkout->quote($request, $code));
    }

    public function invalidate(Request $request, string $code, ManualMerchCheckout $checkout): JsonResponse
    {
        $checkout->invalidate($request, $code);

        return response()->json(['invalidated' => true]);
    }

    public function orders(): View
    {
        return view('admin.manual-merch', [
            'orders' => Order::whereHas('manualMerchCheckout')->with('manualMerchCheckout')->latest()->paginate(25),
        ]);
    }
}
