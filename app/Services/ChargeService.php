<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\ChargePayment;
use App\Models\Installment;
use App\Models\User;
use App\Support\PixBrCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ChargeService
{
    /**
     * @param  array{amount_cents:int, description:string, payer_name:string, payer_contact?:?string, due_on:string, installments_count?:int}  $data
     */
    public function create(User $user, array $data): Charge
    {
        $installmentsCount = max(1, min(12, (int) ($data['installments_count'] ?? 1)));

        return DB::transaction(function () use ($user, $data, $installmentsCount) {
            $seq = ((int) Charge::withTrashed()->where('user_id', $user->id)->max('seq')) + 1;
            $txid = $this->newTxid();
            $dueOn = Carbon::parse($data['due_on'])->startOfDay();
            $pixKey = $user->effectivePixKey();
            $merchantName = (string) ($user->merchant_name ?: $user->name);
            $merchantCity = (string) $user->merchant_city;

            $charge = Charge::create([
                'user_id' => $user->id,
                'seq' => $seq,
                'amount_cents' => $data['amount_cents'],
                'installments_count' => $installmentsCount,
                'description' => trim($data['description']),
                'payer_name' => trim($data['payer_name']),
                'payer_contact' => ($data['payer_contact'] ?? null) ?: null,
                'due_on' => $dueOn->toDateString(),
                'status' => Charge::OPEN,
                'txid' => $txid,
                'public_token' => Str::random(32),
                'payload' => PixBrCode::generate($pixKey, $merchantName, $merchantCity, $data['amount_cents'], $txid),
            ]);

            if ($installmentsCount > 1) {
                $amounts = self::splitAmount($data['amount_cents'], $installmentsCount);
                foreach ($amounts as $index => $cents) {
                    $number = $index + 1;
                    $instTxid = $this->newTxid();
                    Installment::create([
                        'charge_id' => $charge->id,
                        'number' => $number,
                        'amount_cents' => $cents,
                        'paid_amount_cents' => 0,
                        'due_on' => $dueOn->copy()->addMonthsNoOverflow($index)->toDateString(),
                        'status' => Installment::OPEN,
                        'txid' => $instTxid,
                        'payload' => PixBrCode::generate($pixKey, $merchantName, $merchantCity, $cents, $instTxid),
                    ]);
                }
            }

            return $charge;
        });
    }

    /**
     * Gera um QR + txid próprio para pagamento parcial de uma cobrança ou parcela.
     */
    public function createPartialPayment(Charge $charge, int $amountCents, ?Installment $installment = null): ChargePayment
    {
        if ($installment !== null && $installment->charge_id !== $charge->id) {
            throw new InvalidArgumentException('Parcela não pertence a esta cobrança.');
        }

        $remaining = $installment !== null ? $installment->remainingCents() : $charge->remainingCents();
        if ($remaining <= 0) {
            throw new InvalidArgumentException('Este valor já está quitado.');
        }
        if ($amountCents < 100 || $amountCents > $remaining) {
            throw new InvalidArgumentException('Informe um valor entre R$ 1,00 e o saldo restante.');
        }

        $user = $charge->user;
        $txid = $this->newTxid();

        return ChargePayment::create([
            'charge_id' => $charge->id,
            'installment_id' => $installment?->id,
            'amount_cents' => $amountCents,
            'txid' => $txid,
            'payload' => PixBrCode::generate(
                $user->effectivePixKey(),
                (string) ($user->merchant_name ?: $user->name),
                (string) $user->merchant_city,
                $amountCents,
                $txid,
            ),
            'status' => ChargePayment::PENDING,
            'public_token' => Str::random(24),
        ]);
    }

    /**
     * Divide um valor em centavos em N parcelas; o resto de centavos vai na última parcela.
     *
     * @return list<int>
     */
    public static function splitAmount(int $totalCents, int $count): array
    {
        $base = intdiv($totalCents, $count);
        $rem = $totalCents % $count;
        $parts = array_fill(0, $count, $base);
        $parts[$count - 1] += $rem;

        return $parts;
    }

    /** Marca como vencidas as cobranças e parcelas abertas com vencimento anterior a hoje. */
    public function expireOverdue(): int
    {
        $count = 0;
        $today = Carbon::today();

        Charge::query()->where('status', Charge::OPEN)->whereDate('due_on', '<', $today)
            ->each(function (Charge $c) use (&$count) {
                $count += $c->expire() ? 1 : 0;
            });

        Installment::query()->where('status', Installment::OPEN)->whereDate('due_on', '<', $today)
            ->each(function (Installment $inst) {
                $inst->expire();
            });

        return $count;
    }

    private function newTxid(): string
    {
        return 'NULVA'.strtoupper(Str::random(20));
    }
}
