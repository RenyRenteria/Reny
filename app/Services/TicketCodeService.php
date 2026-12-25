<?php

namespace App\Services;

use App\Models\AccessEvent;
use App\Models\FanEvent;
use App\Models\Order;
use App\Models\PaypalRefundReview;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketCodeService
{
    private const DISPLAY_CODE_PREFIX = 'TKT';

    /**
     * @return array{ticket: Ticket, code: string}
     */
    public function issue(
        User $user,
        FanEvent $event,
        ?string $holderName = null,
        string $status = 'confirmed',
        string $rsvpStatus = 'confirmed',
        ?Order $order = null,
    ): array {
        do {
            $code = Str::random(40);
            $hash = $this->hash($code);
        } while (Ticket::query()->where('ticket_code_hash', $hash)->exists());

        $ticket = Ticket::create([
            'user_id' => $user->id,
            'event_id' => $event->id,
            'order_id' => $order?->id,
            'ticket_code_hash' => $hash,
            'holder_name' => $holderName ?: $user->name,
            'status' => $status,
            'rsvp_status' => $rsvpStatus,
            'purchased_at' => now(),
        ]);

        $displayCode = $this->displayCode($ticket);

        $ticket->forceFill([
            'ticket_code_preview' => substr($displayCode, -8),
        ])->save();

        if ($order) {
            AccessEvent::query()->firstOrCreate([
                'idempotency_key' => 'ticket-purchased:'.$ticket->id,
            ], [
                'event_name' => 'ticket_purchased',
                'schema_version' => 1,
                'occurred_at' => $ticket->purchased_at,
                'session_id' => (string) (data_get($order->metadata, 'checkout.session_token_hash')
                    ?: substr(hash('sha256', 'order-session:'.$order->provider_order_id), 0, 64)),
                'resource_type' => 'show',
                'resource_key' => (string) $event->id,
                'result' => 'succeeded',
                'metadata' => [
                    'item_type' => 'show',
                    'item_id' => (string) $event->id,
                    'result' => 'succeeded',
                ],
            ]);
        }

        return [
            'ticket' => $ticket->fresh(),
            'code' => $displayCode,
        ];
    }

    /**
     * @return array{status: 'checked_in'|'already_checked_in'|'refund_pending', ticket: Ticket}|null
     */
    public function checkIn(string $code, string $sessionId): ?array
    {
        $candidate = $this->findTicket($code);
        if (! $candidate) {
            return null;
        }

        return DB::transaction(function () use ($candidate, $sessionId) {
            // Follow the same lock order as a refund. Revalidate the code's binding under lock.
            $order = $candidate->order()->lockForUpdate()->first();
            $ticket = Ticket::whereKey($candidate->id)
                ->where('order_id', $candidate->order_id)
                ->where('ticket_code_hash', $candidate->ticket_code_hash)
                ->lockForUpdate()->first();

            if (! $ticket || $order?->status === 'refunded'
                || ! in_array($ticket->status, ['reserved', 'confirmed', 'checked_in'], true)) {
                return null;
            }
            if ($ticket->checked_in_at || $ticket->status === 'checked_in') {
                return ['status' => 'already_checked_in', 'ticket' => $ticket];
            }
            if ($order?->provider === 'paypal' && $order->provider_capture_id
                && PaypalRefundReview::where('provider_capture_id', $order->provider_capture_id)
                    ->whereNull('assigned_at')->lockForUpdate()->first()) {
                return ['status' => 'refund_pending', 'ticket' => $ticket];
            }

            $ticket->forceFill([
                'status' => 'checked_in',
                'checked_in_at' => now(),
            ])->save();
            $this->recordAdmission($ticket, $sessionId);

            return ['status' => 'checked_in', 'ticket' => $ticket];
        }, 3);
    }

    private function recordAdmission(Ticket $ticket, string $sessionId): void
    {
        AccessEvent::query()->firstOrCreate([
            'idempotency_key' => 'ticket-check-in:'.$ticket->id,
        ], [
            'event_name' => 'ticket_checked_in',
            'schema_version' => 1,
            'occurred_at' => $ticket->checked_in_at,
            'session_id' => substr(hash('sha256', 'staff-session:'.$sessionId), 0, 64),
            'resource_type' => 'show',
            'resource_key' => (string) $ticket->event_id,
            'result' => 'succeeded',
            'metadata' => [
                'item_type' => 'show',
                'item_id' => (string) $ticket->event_id,
                'result' => 'succeeded',
            ],
        ]);
    }

    public function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    public function displayCode(Ticket $ticket): string
    {
        return self::DISPLAY_CODE_PREFIX.'-'.$ticket->id.'-'.$this->signature($ticket);
    }

    private function findTicket(string $code): ?Ticket
    {
        $ticket = $this->findByDisplayCode($code);

        if ($ticket) {
            return $ticket;
        }

        return Ticket::query()
            ->where('ticket_code_hash', $this->hash($code))
            ->first();
    }

    private function findByDisplayCode(string $code): ?Ticket
    {
        if (! preg_match('/^'.self::DISPLAY_CODE_PREFIX.'-(\d+)-([A-F0-9]{24})$/', strtoupper($code), $matches)) {
            return null;
        }

        $ticket = Ticket::query()
            ->find((int) $matches[1]);

        if (! $ticket || ! hash_equals($this->signature($ticket), $matches[2])) {
            return null;
        }

        return $ticket;
    }

    private function signature(Ticket $ticket): string
    {
        return strtoupper(substr(hash_hmac(
            'sha256',
            implode(':', ['ticket', $ticket->id, $ticket->ticket_code_hash]),
            config('app.key')
        ), 0, 24));
    }
}
