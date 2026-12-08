<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property int|null $charge_id
 * @property int|null $installment_id
 * @property int|null $charge_payment_id
 * @property string $result
 * @property string $source
 * @property int $amount_cents
 * @property Carbon $received_at
 * @property-read Charge|null $charge
 * @property-read Installment|null $installment
 * @property-read ChargePayment|null $chargePayment
 */
#[Fillable(['user_id', 'charge_id', 'installment_id', 'charge_payment_id', 'event_id', 'txid', 'amount_cents', 'payer_name', 'received_at', 'source', 'result'])]
class PaymentEvent extends Model
{
    public const MATCHED = 'casou';

    public const DIFFERENT = 'valor_diferente';

    public const UNKNOWN = 'sem_cobranca';

    public const ACCEPTED = 'aceito';

    public const DUPLICATE = 'ja_paga';

    protected function casts(): array
    {
        return ['received_at' => 'datetime', 'amount_cents' => 'integer'];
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

    /** @return BelongsTo<ChargePayment, $this> */
    public function chargePayment(): BelongsTo
    {
        return $this->belongsTo(ChargePayment::class);
    }

    public function resultLabel(): string
    {
        return match ($this->result) {
            self::MATCHED => 'Casou com a cobrança',
            self::DIFFERENT => 'Valor diferente do esperado',
            self::ACCEPTED => 'Diferença aceita',
            self::DUPLICATE => 'Cobrança já estava paga',
            default => 'Sem cobrança correspondente',
        };
    }
}
