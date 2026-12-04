<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\PaymentEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Confere um aviso de pagamento contra as cobranças do usuário.
 * Idempotente por (user, event_id): reenviar o mesmo aviso não muda nada.
 */
class Reconciler
{
    /**
     * @param  array{event_id:string, txid:string, amount_cents:int, payer_name?:?string, paid_at?:?string}  $data
     * @return array{event: PaymentEvent, replay: bool}
     */
    public function apply(User $user, array $data, string $source): array
    {
        return DB::transaction(function () use ($user, $data, $source) {
            $existing = PaymentEvent::query()->where('user_id', $user->id)->where('event_id', $data['event_id'])->first();
            if ($existing !== null) {
                return ['event' => $existing, 'replay' => true];
            }

            $charge = Charge::query()->where('user_id', $user->id)->where('txid', $data['txid'])->lockForUpdate()->first();
            $at = ! empty($data['paid_at']) ? Carbon::parse($data['paid_at']) : now();

            if ($charge === null) {
                $result = PaymentEvent::UNKNOWN;
            } elseif ($charge->status === Charge::PAID) {
                $result = PaymentEvent::DUPLICATE;
            } elseif ($charge->amount_cents !== $data['amount_cents']) {
                $result = PaymentEvent::DIFFERENT;
            } else {
                $charge->markPaid($data['amount_cents'], $source, $at);
                $result = PaymentEvent::MATCHED;
            }

            $event = PaymentEvent::create([
                'user_id' => $user->id,
                'charge_id' => $charge?->id,
                'event_id' => $data['event_id'],
                'txid' => $data['txid'],
                'amount_cents' => $data['amount_cents'],
                'payer_name' => $data['payer_name'] ?? null,
                'received_at' => $at,
                'source' => $source,
                'result' => $result,
            ]);

            return ['event' => $event, 'replay' => false];
        });
    }

    /** O dono aceita o valor recebido, mesmo diferente do esperado. */
    public function acceptDifference(PaymentEvent $event): bool
    {
        return DB::transaction(function () use ($event) {
            $event->refresh();
            $charge = $event->charge;
            if ($event->result !== PaymentEvent::DIFFERENT || $charge === null || $charge->status === Charge::PAID) {
                return false;
            }
            $charge->markPaid($event->amount_cents, $event->source, $event->received_at);
            $event->forceFill(['result' => PaymentEvent::ACCEPTED])->save();

            return true;
        });
    }
}
