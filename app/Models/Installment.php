<?php

namespace App\Models;

use App\Support\Money;
use App\Support\PixBrCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $charge_id
 * @property int $number
 * @property int $amount_cents
 * @property int $paid_amount_cents
 * @property Carbon $due_on
 * @property string $status
 * @property string $txid
 * @property string $payload
 * @property Carbon|null $paid_at
 * @property string|null $paid_via
 * @property Carbon $created_at
 * @property-read Charge $charge
 */
#[Fillable(['charge_id', 'number', 'amount_cents', 'paid_amount_cents', 'due_on', 'status', 'txid', 'payload', 'paid_at', 'paid_via'])]
class Installment extends Model
{
    public const OPEN = 'aberta';

    public const PARTIAL = 'parcial';

    public const PAID = 'paga';

    public const EXPIRED = 'expirada';

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'amount_cents' => 'integer',
            'paid_amount_cents' => 'integer',
            'due_on' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Charge, $this> */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /** @return HasMany<ChargePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(ChargePayment::class);
    }

    public function amount(): string
    {
        return Money::format($this->amount_cents);
    }

    public function currentPayload(): string
    {
        if ($this->paid_amount_cents === 0 || $this->status === self::PAID) {
            return $this->payload;
        }

        $user = $this->charge->user;

        return PixBrCode::generate(
            $user->effectivePixKey(),
            (string) ($user->merchant_name ?: $user->name),
            (string) $user->merchant_city,
            $this->remainingCents(),
            $this->txid,
        );
    }

    public function remainingCents(): int
    {
        return max(0, $this->amount_cents - $this->paid_amount_cents);
    }

    public function statusNow(?Carbon $today = null): string
    {
        $today ??= Carbon::today();
        if ($this->status === self::PAID || $this->status === self::PARTIAL) {
            return $this->status;
        }

        return $this->status === self::OPEN && $this->due_on->lt($today) ? self::EXPIRED : $this->status;
    }

    public function statusLabel(): string
    {
        return match ($this->statusNow()) {
            self::PAID => 'Paga',
            self::PARTIAL => 'Parcialmente paga',
            self::EXPIRED => 'Vencida',
            default => 'Aguardando',
        };
    }

    /** Acumula um valor recebido nesta parcela e atualiza seu estado. */
    public function recordPayment(int $cents, string $via, ?Carbon $at = null): bool
    {
        if ($this->status === self::PAID || $cents <= 0) {
            return false;
        }

        $totalPaid = $this->paid_amount_cents + $cents;
        $isPaid = $totalPaid >= $this->amount_cents;

        $this->forceFill([
            'paid_amount_cents' => $totalPaid,
            'status' => $isPaid ? self::PAID : self::PARTIAL,
            'paid_at' => $at ?? now(),
            'paid_via' => $via,
        ])->save();

        return true;
    }

    public function expire(): bool
    {
        if ($this->status !== self::OPEN) {
            return false;
        }
        $this->forceFill(['status' => self::EXPIRED])->save();

        return true;
    }
}
