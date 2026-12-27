<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Services\Commerce\ManualMerchCheckout;
use App\Services\Commerce\MerchDispatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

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

    public function orders(Request $request): Response
    {
        $request->validate(['q' => ['nullable', 'string', 'max:255'], 'stage' => ['nullable', Rule::in(array_keys(MerchDispatch::STAGES))]]);
        $orders = MerchDispatch::orders()->with(['manualMerchCheckout', 'dispatchEvents.operator'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $pattern = '%'.$request->input('q').'%';
                $query->where(fn ($builder) => $builder->where('provider_order_id', 'like', $pattern)
                    ->orWhere('provider_capture_id', 'like', $pattern));
            })
            ->when($request->filled('stage'), fn ($query) => $query->where('stage', $request->input('stage')))
            ->latest()->orderByDesc('id')->paginate(25)->withQueryString();

        return response()->view('admin.manual-merch', ['orders' => $orders, 'stages' => MerchDispatch::STAGES])
            ->header('Cache-Control', 'private, no-store');
    }

    public function advance(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'from' => ['required', 'string', Rule::in(array_keys(MerchDispatch::STAGES))],
            'amount' => ['required_if:from,shipping', 'numeric', 'regex:/^\d{1,5}(\.\d{1,2})?$/D', 'min:0.01', 'max:10000'],
            'reference' => ['required_if:from,verify,preparing', 'string', 'min:3', 'max:120'],
            'verified' => ['accepted_if:from,verify'],
        ]);
        MerchDispatch::advance($order, $request->user(), $data);

        return redirect()->route('admin.manual-merch.orders', ['q' => $request->input('q')])->with('status', 'Despacho actualizado.');
    }
}
