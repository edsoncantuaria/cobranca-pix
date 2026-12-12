<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\ChargePayment;
use App\Models\Installment;
use App\Models\PaymentEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Confere um aviso de pagamento contra as cobranças, parcelas e parciais do usuário.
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
            $existing = PaymentEvent::query()
                ->where('user_id', $user->id)
                ->where('event_id', $data['event_id'])
                ->first();
            if ($existing !== null) {
                return ['event' => $existing, 'replay' => true];
            }

            $at = ! empty($data['paid_at']) ? Carbon::parse($data['paid_at']) : now();
            $payerName = $data['payer_name'] ?? null;

            $partial = ChargePayment::query()
                ->where('txid', $data['txid'])
                ->where('status', ChargePayment::PENDING)
                ->whereHas('charge', fn ($q) => $q->where('user_id', $user->id))
                ->lockForUpdate()
                ->first();
            if ($partial !== null) {
                return $this->applyPartial($user, $partial, $data, $source, $at, $payerName);
            }

            $installment = Installment::query()
                ->where('txid', $data['txid'])
                ->whereHas('charge', fn ($q) => $q->where('user_id', $user->id))
                ->lockForUpdate()
                ->first();
            if ($installment !== null) {
                return $this->applyInstallment($user, $installment, $data, $source, $at, $payerName);
            }

            $charge = Charge::query()
                ->where('user_id', $user->id)
                ->where('txid', $data['txid'])
                ->lockForUpdate()
                ->first();
            if ($charge !== null) {
                return $this->applyCharge($user, $charge, $data, $source, $at, $payerName);
            }

            $paidPartial = ChargePayment::query()
                ->where('txid', $data['txid'])
                ->where('status', ChargePayment::PAID)
                ->whereHas('charge', fn ($q) => $q->where('user_id', $user->id))
                ->lockForUpdate()
                ->first();
            if ($paidPartial !== null) {
                return $this->applyPartial($user, $paidPartial, $data, $source, $at, $payerName);
            }

            return $this->applyCharge($user, null, $data, $source, $at, $payerName);
        });
    }

    /**
     * O dono aceita um pagamento de valor diferente.
     * Valor menor que o restante vira baixa parcial (nunca quitação).
     */
    public function acceptDifference(PaymentEvent $event): bool
    {
        return DB::transaction(function () use ($event) {
            $event->refresh();
            $charge = $event->charge;
            if ($event->result !== PaymentEvent::DIFFERENT || $charge === null || $charge->status === Charge::PAID) {
                return false;
            }

            $installment = $event->installment;
            if ($installment !== null) {
                if ($installment->status === Installment::PAID) {
                    return false;
                }
                $installment->recordPayment($event->amount_cents, $event->source, $event->received_at);
                $charge->syncFromInstallments($event->source, $event->received_at);
            } else {
                $charge->recordPayment($event->amount_cents, $event->source, $event->received_at);
            }

            $payment = $this->recordConfirmedPayment($charge, $installment, $event->amount_cents, $event->txid, $event->source, $event->received_at, $event->payer_name);
            $event->forceFill([
                'result' => PaymentEvent::ACCEPTED,
                'charge_payment_id' => $payment->id,
            ])->save();

            return true;
        });
    }

    /**
     * @param  array{event_id:string, txid:string, amount_cents:int}  $data
     * @return array{event: PaymentEvent, replay: bool}
     */
    private function applyPartial(User $user, ChargePayment $partial, array $data, string $source, Carbon $at, ?string $payerName): array
    {
        $charge = Charge::query()->whereKey($partial->charge_id)->lockForUpdate()->firstOrFail();
        $installment = $partial->installment_id !== null
            ? Installment::query()->whereKey($partial->installment_id)->lockForUpdate()->first()
            : null;
        $targetPaid = $installment !== null ? $installment->status === Installment::PAID : $charge->status === Charge::PAID;
        $remaining = $installment !== null ? $installment->remainingCents() : $charge->remainingCents();

        if ($partial->status === ChargePayment::PAID || $targetPaid) {
            $result = PaymentEvent::DUPLICATE;
        } elseif ($data['amount_cents'] !== $partial->amount_cents || $data['amount_cents'] > $remaining) {
            $result = PaymentEvent::DIFFERENT;
        } else {
            $partial->forceFill([
                'status' => ChargePayment::PAID,
                'paid_at' => $at,
                'paid_via' => $source,
                'payer_name' => $payerName ?: $charge->payer_name,
            ])->save();

            if ($installment !== null) {
                $installment->recordPayment($data['amount_cents'], $source, $at);
                $charge->syncFromInstallments($source, $at);
            } else {
                $charge->recordPayment($data['amount_cents'], $source, $at);
            }
            $result = PaymentEvent::MATCHED;
        }

        $event = PaymentEvent::create([
            'user_id' => $user->id,
            'charge_id' => $charge->id,
            'installment_id' => $installment?->id,
            'charge_payment_id' => $partial->id,
            'event_id' => $data['event_id'],
            'txid' => $data['txid'],
            'amount_cents' => $data['amount_cents'],
            'payer_name' => $payerName,
            'received_at' => $at,
            'source' => $source,
            'result' => $result,
        ]);

        return ['event' => $event, 'replay' => false];
    }

    /**
     * @param  array{event_id:string, txid:string, amount_cents:int}  $data
     * @return array{event: PaymentEvent, replay: bool}
     */
    private function applyInstallment(User $user, Installment $installment, array $data, string $source, Carbon $at, ?string $payerName): array
    {
        $charge = Charge::query()->whereKey($installment->charge_id)->lockForUpdate()->firstOrFail();
        $paymentId = null;

        if ($installment->status === Installment::PAID) {
            $result = PaymentEvent::DUPLICATE;
        } elseif ($data['amount_cents'] !== $installment->remainingCents()) {
            $result = PaymentEvent::DIFFERENT;
        } else {
            $installment->recordPayment($data['amount_cents'], $source, $at);
            $charge->syncFromInstallments($source, $at);
            $payment = $this->recordConfirmedPayment($charge, $installment, $data['amount_cents'], $installment->txid, $source, $at, $payerName);
            $paymentId = $payment->id;
            $result = PaymentEvent::MATCHED;
        }

        $event = PaymentEvent::create([
            'user_id' => $user->id,
            'charge_id' => $charge->id,
            'installment_id' => $installment->id,
            'charge_payment_id' => $paymentId,
            'event_id' => $data['event_id'],
            'txid' => $data['txid'],
            'amount_cents' => $data['amount_cents'],
            'payer_name' => $payerName,
            'received_at' => $at,
            'source' => $source,
            'result' => $result,
        ]);

        return ['event' => $event, 'replay' => false];
    }

    /**
     * @param  array{event_id:string, txid:string, amount_cents:int}  $data
     * @return array{event: PaymentEvent, replay: bool}
     */
    private function applyCharge(User $user, ?Charge $charge, array $data, string $source, Carbon $at, ?string $payerName): array
    {
        $paymentId = null;

        if ($charge === null) {
            $result = PaymentEvent::UNKNOWN;
        } elseif ($charge->status === Charge::PAID) {
            $result = PaymentEvent::DUPLICATE;
        } elseif ($data['amount_cents'] !== $charge->remainingCents()) {
            $result = PaymentEvent::DIFFERENT;
        } else {
            if ($charge->isInstallment()) {
                $charge->installments()->where('status', '!=', Installment::PAID)->get()
                    ->each(fn (Installment $inst) => $inst->recordPayment($inst->remainingCents(), $source, $at));
                $charge->syncFromInstallments($source, $at);
            } else {
                $charge->recordPayment($data['amount_cents'], $source, $at);
            }
            $payment = $this->recordConfirmedPayment($charge, null, $data['amount_cents'], $charge->txid, $source, $at, $payerName);
            $paymentId = $payment->id;
            $result = PaymentEvent::MATCHED;
        }

        $event = PaymentEvent::create([
            'user_id' => $user->id,
            'charge_id' => $charge?->id,
            'charge_payment_id' => $paymentId,
            'event_id' => $data['event_id'],
            'txid' => $data['txid'],
            'amount_cents' => $data['amount_cents'],
            'payer_name' => $payerName,
            'received_at' => $at,
            'source' => $source,
            'result' => $result,
        ]);

        return ['event' => $event, 'replay' => false];
    }

    private function recordConfirmedPayment(
        Charge $charge,
        ?Installment $installment,
        int $amountCents,
        string $sourceTxid,
        string $via,
        Carbon $at,
        ?string $payerName,
    ): ChargePayment {
        $txid = ChargePayment::query()->where('txid', $sourceTxid)->exists()
            ? 'NULVA'.strtoupper(Str::random(20))
            : $sourceTxid;

        return ChargePayment::create([
            'charge_id' => $charge->id,
            'installment_id' => $installment?->id,
            'amount_cents' => $amountCents,
            'txid' => $txid,
            'payload' => $installment !== null ? $installment->payload : $charge->payload,
            'status' => ChargePayment::PAID,
            'paid_at' => $at,
            'paid_via' => $via,
            'payer_name' => $payerName ?: $charge->payer_name,
            'public_token' => Str::random(24),
        ]);
    }
}
