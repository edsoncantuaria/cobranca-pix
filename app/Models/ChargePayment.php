<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $charge_id
 * @property int|null $installment_id
 * @property int $amount_cents
 * @property string $txid
 * @property string $payload
 * @property string $status
 * @property Carbon|null $paid_at
 * @property string|null $paid_via
 * @property string|null $payer_name
 * @property string $public_token
 * @property Carbon $created_at
 * @property-read Charge $charge
 * @property-read Installment|null $installment
 */
#[Fillable(['charge_id', 'installment_id', 'amount_cents', 'txid', 'payload', 'status', 'paid_at', 'paid_via', 'payer_name', 'public_token'])]
class ChargePayment extends Model
{
    public const PENDING = 'pendente';

    public const PAID = 'pago';

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Charge, $this> */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /** @return BelongsTo<Installment, $this> */
    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }

    public function amount(): string
    {
        return Money::format($this->amount_cents);
    }
}
