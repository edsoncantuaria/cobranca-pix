<?php

namespace App\Models;

use App\Support\Money;
use App\Support\PixBrCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property int $user_id
 * @property int $seq
 * @property int $amount_cents
 * @property int $installments_count
 * @property string $description
 * @property string $payer_name
 * @property Carbon $due_on
 * @property string $status
 * @property string $txid
 * @property string $public_token
 * @property string $payload
 * @property Carbon|null $paid_at
 * @property int|null $paid_amount_cents
 * @property string|null $paid_via
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'seq', 'amount_cents', 'installments_count', 'description', 'payer_name', 'payer_contact', 'due_on', 'status', 'txid', 'public_token', 'payload'])]
class Charge extends Model
{
    use SoftDeletes;

    public const OPEN = 'aberta';

    public const PARTIAL = 'parcial';

    public const PAID = 'paga';

    public const EXPIRED = 'expirada';

    /** Transições permitidas. "paga" é final; expirada ou parcial ainda podem receber pagamento. */
    private const TRANSITIONS = [
        self::OPEN => [self::PARTIAL, self::PAID, self::EXPIRED],
        self::PARTIAL => [self::PARTIAL, self::PAID],
        self::EXPIRED => [self::PARTIAL, self::PAID],
        self::PAID => [],
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'paid_at' => 'datetime',
            'amount_cents' => 'integer',
            'installments_count' => 'integer',
            'paid_amount_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PaymentEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class);
    }

    /** @return HasMany<Installment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('number');
    }

    /** @return HasMany<ChargePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(ChargePayment::class);
    }

    public function isInstallment(): bool
    {
        return $this->installments_count > 1;
    }

    public function paidCents(): int
    {
        return (int) ($this->paid_amount_cents ?? 0);
    }

    public function remainingCents(): int
    {
        return max(0, $this->amount_cents - $this->paidCents());
    }

    public function progressPercent(): int
    {
        if ($this->amount_cents <= 0) {
            return 0;
        }

        return min(100, (int) round(($this->paidCents() * 100) / $this->amount_cents));
    }

    public function code(): string
    {
        return 'QT-'.str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT);
    }

    public function amount(): string
    {
        return Money::format($this->amount_cents);
    }

    public function currentPayload(): string
    {
        if ($this->paidCents() === 0 || $this->status === self::PAID) {
            return $this->payload;
        }

        return PixBrCode::generate(
            $this->user->effectivePixKey(),
            (string) ($this->user->merchant_name ?: $this->user->name),
            (string) $this->user->merchant_city,
            $this->remainingCents(),
            $this->txid,
        );
    }

    /** Estado efetivo: aberta com vencimento anterior a hoje conta como expirada. */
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

    public function canTransitionTo(string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Marca como paga. Idempotente: se já está paga, não muda nada e devolve false.
     */
    public function markPaid(int $paidCents, string $via, ?Carbon $at = null): bool
    {
        if ($this->status === self::PAID) {
            return false;
        }
        if (! $this->canTransitionTo(self::PAID)) {
            throw new LogicException("Transição inválida: {$this->status} → paga");
        }

        $this->forceFill([
            'status' => self::PAID,
            'paid_at' => $at ?? now(),
            'paid_amount_cents' => $paidCents,
            'paid_via' => $via,
        ])->save();

        return true;
    }

    /** Acumula um pagamento parcial ou final. Só marca como paga quando atinge o valor total. */
    public function recordPayment(int $cents, string $via, ?Carbon $at = null): bool
    {
        if ($this->status === self::PAID || $cents <= 0) {
            return false;
        }

        $totalPaid = $this->paidCents() + $cents;
        $nextStatus = $totalPaid >= $this->amount_cents ? self::PAID : self::PARTIAL;
        if (! $this->canTransitionTo($nextStatus)) {
            throw new LogicException("Transição inválida: {$this->status} → {$nextStatus}");
        }

        $this->forceFill([
            'status' => $nextStatus,
            'paid_at' => $at ?? now(),
            'paid_amount_cents' => $totalPaid,
            'paid_via' => $via,
        ])->save();

        return true;
    }

    /** Recalcula o acumulado e o estado da cobrança a partir de suas parcelas. */
    public function syncFromInstallments(string $via, ?Carbon $at = null): void
    {
        $installments = $this->installments()->get();
        if ($installments->isEmpty()) {
            return;
        }

        $totalPaid = (int) $installments->sum('paid_amount_cents');
        $allPaid = $installments->every(fn (Installment $inst) => $inst->status === Installment::PAID);
        $nextStatus = $allPaid ? self::PAID : ($totalPaid > 0 ? self::PARTIAL : $this->status);

        $this->forceFill([
            'status' => $nextStatus,
            'paid_amount_cents' => $totalPaid > 0 ? $totalPaid : null,
            'paid_at' => $totalPaid > 0 ? ($at ?? now()) : null,
            'paid_via' => $totalPaid > 0 ? $via : null,
        ])->save();
    }

    public function expire(): bool
    {
        if ($this->status !== self::OPEN) {
            return false;
        }
        $this->forceFill(['status' => self::EXPIRED])->save();

        return true;
    }

    /**
     * @param  Builder<Charge>  $query
     * @return Builder<Charge>
     */
    public function scopeWithStatusNow(Builder $query, string $filter): Builder
    {
        $today = Carbon::today()->toDateString();

        return match ($filter) {
            'abertas' => $query->where(fn (Builder $q) => $q->where('status', self::PARTIAL)
                ->orWhere(fn (Builder $q2) => $q2->where('status', self::OPEN)->whereDate('due_on', '>=', $today))),
            'pagas' => $query->where('status', self::PAID),
            'vencidas' => $query->where(fn (Builder $q) => $q->where('status', self::EXPIRED)
                ->orWhere(fn (Builder $q2) => $q2->where('status', self::OPEN)->whereDate('due_on', '<', $today))),
            default => $query,
        };
    }
}
