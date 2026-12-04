<?php

namespace App\Services\Statement;

use Carbon\CarbonImmutable;

/**
 * Linha de crédito lida de um extrato. Imutável.
 */
final readonly class StatementLine
{
    public function __construct(
        public CarbonImmutable $date,
        public int $amountCents,
        public string $memo,
        public ?string $externalId,
    ) {}
}
