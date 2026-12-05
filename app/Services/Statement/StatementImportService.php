<?php

namespace App\Services\Statement;

use App\Models\Charge;
use App\Models\PaymentEvent;
use App\Models\User;
use App\Services\Reconciler;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

final class StatementImportService
{
    public const SESSION_KEY = 'statement_preview';

    private const MAX_BYTES = 2 * 1024 * 1024;

    private const MAX_LINES = 2000;

    public function __construct(
        private readonly OfxParser $ofx,
        private readonly CsvParser $csv,
        private readonly Matcher $matcher,
        private readonly Reconciler $reconciler,
    ) {}

    /**
     * @return array{id:string,filename:string,lines:list<array<string,mixed>>,summary:array<string,int>}
     */
    public function buildPreview(User $user, UploadedFile $file): array
    {
        $bytes = $file->get();
        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException('O arquivo está vazio.');
        }
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('O arquivo é grande demais. O limite é 2 MB.');
        }

        $parsed = $this->parse($file, $bytes);
        $total = count($parsed['lines']) + $parsed['debits_ignored'];
        if ($total > self::MAX_LINES) {
            throw new InvalidArgumentException('O extrato tem mais de 2.000 lançamentos. Reduza o período e tente de novo.');
        }
        if ($parsed['lines'] === [] && $parsed['debits_ignored'] === 0) {
            throw new InvalidArgumentException('Nenhum lançamento foi encontrado no arquivo.');
        }

        $openCharges = $user->charges()->withStatusNow('abertas')->get();
        $externalIds = array_values(array_filter(array_map(fn (StatementLine $l) => $l->externalId, $parsed['lines'])));
        $already = PaymentEvent::query()
            ->where('user_id', $user->id)
            ->whereIn('event_id', array_map(fn (string $id) => 'stmt:'.$id, $externalIds))
            ->pluck('event_id')->all();
        $alreadyExternal = array_map(fn (string $id) => str_starts_with($id, 'stmt:') ? substr($id, 5) : $id, $already);

        $matches = $this->matcher->match($parsed['lines'], $openCharges, $alreadyExternal);
        $lines = [];
        foreach ($matches as $index => $row) {
            /** @var StatementLine $line */
            $line = $row['line'];
            /** @var MatchResult $match */
            $match = $row['match'];
            $lines[] = [
                'index' => $index,
                'date' => $line->date->toDateString(),
                'amount_cents' => $line->amountCents,
                'memo' => $line->memo,
                'external_id' => $line->externalId,
                'confidence' => $match->confidence,
                'reason' => $match->reason,
                'charge' => $match->charge,
                'candidates' => $match->candidates,
                'preselected' => $match->preselected(),
            ];
        }

        $summary = [
            'credits' => count($parsed['lines']),
            'debits_ignored' => $parsed['debits_ignored'],
            'matchable' => count(array_filter($lines, fn (array $l) => in_array($l['confidence'], [MatchResult::STRONG, MatchResult::PROBABLE], true))),
            'ambiguous' => count(array_filter($lines, fn (array $l) => $l['confidence'] === MatchResult::AMBIGUOUS)),
            'already' => count(array_filter($lines, fn (array $l) => $l['confidence'] === MatchResult::ALREADY_IMPORTED)),
            'none' => count(array_filter($lines, fn (array $l) => $l['confidence'] === MatchResult::NONE)),
        ];

        return ['id' => (string) str()->uuid(), 'filename' => $file->getClientOriginalName(), 'lines' => $lines, 'summary' => $summary];
    }

    /**
     * @param  array<string,mixed>  $preview
     * @param  list<int>  $selected
     * @param  array<int|string,mixed>  $choices
     */
    public function apply(User $user, array $preview, array $selected, array $choices): string
    {
        $selectedSet = array_fill_keys(array_map('intval', $selected), true);
        $applied = $already = $different = $skipped = $errors = 0;

        foreach (($preview['lines'] ?? []) as $row) {
            $index = (int) ($row['index'] ?? -1);
            if (! isset($selectedSet[$index])) {
                continue;
            }
            if (($row['confidence'] ?? '') === MatchResult::ALREADY_IMPORTED) {
                $already++;

                continue;
            }
            $chargeId = $this->resolveChargeId($row, $choices[$index] ?? $choices[(string) $index] ?? null);
            if ($chargeId === null) {
                $skipped++;

                continue;
            }
            $charge = Charge::query()->where('user_id', $user->id)->find($chargeId);
            if ($charge === null || ! $this->chargeAllowedForRow($chargeId, $row)) {
                ($charge === null ? $skipped++ : $errors++);

                continue;
            }
            $externalId = (string) ($row['external_id'] ?? '');
            if ($externalId === '') {
                $errors++;

                continue;
            }

            $result = $this->reconciler->apply($user, [
                'event_id' => 'stmt:'.$externalId,
                'txid' => $charge->txid,
                'amount_cents' => (int) $row['amount_cents'],
                'payer_name' => $this->extractPayerName((string) ($row['memo'] ?? '')),
                'paid_at' => $row['date'],
            ], 'extrato');

            $eventResult = $result['event']->result;
            if ($result['replay'] && $eventResult !== PaymentEvent::DIFFERENT) {
                $already++;
            } elseif (in_array($eventResult, [PaymentEvent::MATCHED, PaymentEvent::ACCEPTED], true)) {
                $applied++;
            } elseif ($eventResult === PaymentEvent::DIFFERENT) {
                $different++;
            } elseif ($eventResult === PaymentEvent::DUPLICATE) {
                $already++;
            } else {
                $skipped++;
            }
        }

        $parts = [$applied.' '.($applied === 1 ? 'cobrança marcada como paga' : 'cobranças marcadas como pagas')];
        if ($different > 0) {
            $parts[] = $different.' com valor diferente (ficou para conferir)';
        }
        if ($already > 0) {
            $parts[] = $already.' '.($already === 1 ? 'já importada' : 'já importadas');
        }
        if ($skipped > 0) {
            $parts[] = $skipped.' '.($skipped === 1 ? 'linha ignorada' : 'linhas ignoradas');
        }
        if ($errors > 0) {
            $parts[] = $errors.' '.($errors === 1 ? 'linha não pôde ser aplicada' : 'linhas não puderam ser aplicadas');
        }

        return 'Importação concluída: '.implode('; ', $parts).'.';
    }

    /**
     * @return array{lines: list<StatementLine>, debits_ignored: int}
     */
    private function parse(UploadedFile $file, string $bytes): array
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $name = strtolower((string) $file->getClientOriginalName());
        $looksOfx = str_contains($bytes, '<OFX') || str_contains($bytes, '<ofx') || str_contains($bytes, 'OFXHEADER:');
        $looksCsv = in_array($ext, ['csv', 'txt'], true) || str_ends_with($name, '.csv');

        if (in_array($ext, ['ofx', 'qfx', 'ofc'], true) || $looksOfx) {
            return $this->ofx->parse($bytes);
        }
        if ($looksCsv) {
            return $this->csv->parse($bytes);
        }
        if (str_contains($bytes, ';') || substr_count($bytes, ',') > 3) {
            try {
                return $this->csv->parse($bytes);
            } catch (InvalidArgumentException) { /* cai no erro abaixo */
            }
        }

        throw new InvalidArgumentException('Formato de arquivo não reconhecido. Envie um extrato OFX ou CSV.');
    }

    /** @param array<string,mixed> $row */
    private function resolveChargeId(array $row, mixed $choice): ?int
    {
        $confidence = $row['confidence'] ?? '';
        if ($confidence === MatchResult::AMBIGUOUS) {
            return is_numeric($choice) ? (int) $choice : null;
        }
        if (in_array($confidence, [MatchResult::STRONG, MatchResult::PROBABLE], true)) {
            $charge = $row['charge'] ?? null;
            if (is_array($charge) && isset($charge['id'])) {
                return (int) $charge['id'];
            }
        }

        return null;
    }

    /** @param array<string,mixed> $row */
    private function chargeAllowedForRow(int $chargeId, array $row): bool
    {
        $confidence = $row['confidence'] ?? '';
        if (in_array($confidence, [MatchResult::STRONG, MatchResult::PROBABLE], true)) {
            $charge = $row['charge'] ?? null;

            return is_array($charge) && (int) ($charge['id'] ?? 0) === $chargeId;
        }
        if ($confidence === MatchResult::AMBIGUOUS) {
            foreach (($row['candidates'] ?? []) as $candidate) {
                if (is_array($candidate) && (int) ($candidate['id'] ?? 0) === $chargeId) {
                    return true;
                }
            }
        }

        return false;
    }

    private function extractPayerName(string $memo): ?string
    {
        $memo = trim(preg_replace('/\s+/', ' ', $memo) ?? $memo);

        return $memo === '' ? null : mb_substr($memo, 0, 100);
    }
}
