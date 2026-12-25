<?php

namespace App\Http\Controllers;

use App\Services\TicketCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketCheckInController extends Controller
{
    public function store(Request $request, TicketCodeService $tickets): JsonResponse
    {
        abort_unless($request->user()?->isStaff(), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
        ]);

        $result = $tickets->checkIn($validated['code'], $request->session()->getId());
        abort_unless($result, 404, 'Ticket not valid for check-in.');

        $ticket = $result['ticket'];
        $details = [
            'status' => $result['status'],
            'ticket_id' => $ticket->id,
            'event' => $ticket->event?->title,
            'checked_in_at' => $ticket->checked_in_at?->toIso8601String(),
        ];

        if ($result['status'] === 'checked_in') {
            return response()->json($details);
        }
        $details['message'] = match ($result['status']) {
            'already_checked_in' => 'Esta entrada ya se usó. No permitas otro ingreso.',
            'refund_pending' => 'Reembolso pendiente de asignación. Revisa Reportes antes de permitir el ingreso.',
        };

        return response()->json($details, 409);
    }
}
