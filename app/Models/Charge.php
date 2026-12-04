<?php

namespace App\Models;

use App\Support\Money;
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
#[Fillable(['user_id', 'seq', 'amount_cents', 'description', 'payer_name', 'payer_contact', 'due_on', 'status', 'txid', 'public_token', 'payload'])]
class Charge extends Model
{
    use SoftDeletes;

    public const OPEN = 'aberta';

    public const PAID = 'paga';

    public const EXPIRED = 'expirada';

    /** Transições permitidas. "paga" é final; expirada ainda pode receber pagamento tardio. */
    private const TRANSITIONS = [
        self::OPEN => [self::PAID, self::EXPIRED],
        self::EXPIRED => [self::PAID],
        self::PAID => [],
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'paid_at' => 'datetime',
            'amount_cents' => 'integer',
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

    public function code(): string
    {
        return 'QT-'.str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT);
    }

    public function amount(): string
    {
        return Money::format($this->amount_cents);
    }

    /** Estado efetivo: aberta com vencimento anterior a hoje conta como expirada. */
    public function statusNow(?Carbon $today = null): string
    {
        $today ??= Carbon::today();

        return $this->status === self::OPEN && $this->due_on->lt($today) ? self::EXPIRED : $this->status;
    }

    public function statusLabel(): string
    {
        return match ($this->statusNow()) {
            self::PAID => 'Paga',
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
            'abertas' => $query->where('status', self::OPEN)->whereDate('due_on', '>=', $today),
            'pagas' => $query->where('status', self::PAID),
            'vencidas' => $query->where(fn (Builder $q) => $q->where('status', self::EXPIRED)
                ->orWhere(fn (Builder $q2) => $q2->where('status', self::OPEN)->whereDate('due_on', '<', $today))),
            default => $query,
        };
    }
}
