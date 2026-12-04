<?php

namespace App\Services\Statement;

/**
 * @phpstan-type Candidate array{id:int, code:string, payer_name:string, amount_cents:int, due_on:string, txid:string, name_score:int}
 */
final readonly class MatchResult
{
    public const STRONG = 'forte';

    public const PROBABLE = 'provavel';

    public const AMBIGUOUS = 'ambiguo';

    public const NONE = 'sem_cobranca';

    public const ALREADY_IMPORTED = 'ja_importado';

    /**
     * @param  Candidate|null  $charge
     * @param  list<Candidate>  $candidates
     */
    public function __construct(
        public string $confidence,
        public ?array $charge,
        public array $candidates = [],
        public ?string $reason = null,
    ) {}

    public function label(): string
    {
        return match ($this->confidence) {
            self::STRONG => 'Forte',
            self::PROBABLE => 'Provável',
            self::AMBIGUOUS => 'Ambíguo',
            self::ALREADY_IMPORTED => 'Já importado',
            default => 'Sem cobrança',
        };
    }

    public function preselected(): bool
    {
        return in_array($this->confidence, [self::STRONG, self::PROBABLE], true) && $this->charge !== null;
    }
}
