<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\PaymentEvent;
use App\Services\Reconciler;
use App\Services\Statement\CsvParser;
use App\Services\Statement\Matcher;
use App\Services\Statement\MatchResult;
use App\Services\Statement\OfxParser;
use App\Services\Statement\StatementLine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StatementImportController extends Controller
{
    private const SESSION_KEY = 'statement_preview';

    private const MAX_BYTES = 2 * 1024 * 1024;

    private const MAX_LINES = 2000;

    public function form(): View
    {
        return view('reconciliation.import');
    }

    public function preview(Request $request, OfxParser $ofx, CsvParser $csv, Matcher $matcher): RedirectResponse
    {
        $request->validate([
            'statement' => ['required', 'file', 'max:2048'],
        ], [
            'statement.required' => 'Escolha um arquivo de extrato para importar.',
            'statement.file' => 'O envio do arquivo falhou. Tente de novo.',
            'statement.max' => 'O arquivo é grande demais. O limite é 2 MB.',
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('statement');
        $bytes = $file->get();
        if ($bytes === false || $bytes === '') {
            return back()->withInput()->withErrors(['statement' => 'O arquivo está vazio.']);
        }
        if (strlen($bytes) > self::MAX_BYTES) {
            return back()->withInput()->withErrors(['statement' => 'O arquivo é grande demais. O limite é 2 MB.']);
        }

        try {
            $parsed = $this->parse($file, $bytes, $ofx, $csv);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['statement' => $e->getMessage()]);
        } catch (\Throwable) {
            return back()->withInput()->withErrors(['statement' => 'Não foi possível ler o arquivo. Confira se é um extrato OFX ou CSV válido.']);
        }

        $total = count($parsed['lines']) + $parsed['debits_ignored'];
        if ($total > self::MAX_LINES) {
            return back()->withInput()->withErrors(['statement' => 'O extrato tem mais de 2.000 lançamentos. Reduza o período e tente de novo.']);
        }
        if ($parsed['lines'] === [] && $parsed['debits_ignored'] === 0) {
            return back()->withInput()->withErrors(['statement' => 'Nenhum lançamento foi encontrado no arquivo.']);
        }

        $user = $request->user();
        $openCharges = $user->charges()->withStatusNow('abertas')->get();

        $externalIds = array_values(array_filter(array_map(fn (StatementLine $l) => $l->externalId, $parsed['lines'])));
        $already = PaymentEvent::query()
            ->where('user_id', $user->id)
            ->whereIn('event_id', array_map(fn (string $id) => 'stmt:'.$id, $externalIds))
            ->pluck('event_id')
            ->all();
        $alreadyExternal = array_map(fn (string $id) => str_starts_with($id, 'stmt:') ? substr($id, 5) : $id, $already);

        $matches = $matcher->match($parsed['lines'], $openCharges, $alreadyExternal);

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

        $request->session()->put(self::SESSION_KEY, [
            'id' => (string) str()->uuid(),
            'filename' => $file->getClientOriginalName(),
            'lines' => $lines,
            'summary' => $summary,
        ]);

        return redirect()->route('statement.show');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        if (! is_array($preview) || empty($preview['lines'])) {
            return redirect()->route('statement.form')->with('toast', 'Envie um extrato para ver a prévia.');
        }

        return view('reconciliation.preview', [
            'preview' => $preview,
            'lines' => $preview['lines'],
            'summary' => $preview['summary'],
            'filename' => $preview['filename'] ?? 'extrato',
        ]);
    }

    public function apply(Request $request, Reconciler $reconciler): RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        if (! is_array($preview) || empty($preview['lines'])) {
            return redirect()->route('statement.form')->with('toast', 'A prévia expirou. Envie o extrato de novo.');
        }

        $selected = array_map('intval', (array) $request->input('lines', []));
        $choices = (array) $request->input('choice', []); // index => charge_id
        $selectedSet = array_fill_keys($selected, true);

        $applied = 0;
        $already = 0;
        $different = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($preview['lines'] as $row) {
            $index = (int) $row['index'];
            if (! isset($selectedSet[$index])) {
                continue;
            }
            if ($row['confidence'] === MatchResult::ALREADY_IMPORTED) {
                $already++;

                continue;
            }

            $chargeId = $this->resolveChargeId($row, $choices[$index] ?? $choices[(string) $index] ?? null);
            if ($chargeId === null) {
                $skipped++;

                continue;
            }

            $charge = Charge::query()->where('user_id', $request->user()->id)->find($chargeId);
            if ($charge === null) {
                $skipped++;

                continue;
            }

            // Só aplica se o valor/txid da cobrança escolhida ainda faz sentido com a linha.
            // Revalida propriedade (já feito) e pertencimento ao conjunto de candidatos/sugestão.
            if (! $this->chargeAllowedForRow($chargeId, $row)) {
                $errors++;

                continue;
            }

            $externalId = (string) ($row['external_id'] ?? '');
            if ($externalId === '') {
                $errors++;

                continue;
            }

            $result = $reconciler->apply($request->user(), [
                'event_id' => 'stmt:'.$externalId,
                'txid' => $charge->txid,
                'amount_cents' => (int) $row['amount_cents'],
                'payer_name' => $this->extractPayerName($row['memo'] ?? ''),
                'paid_at' => $row['date'],
            ], 'extrato');

            $eventResult = $result['event']->result;
            if ($result['replay'] && $eventResult !== PaymentEvent::DIFFERENT) {
                $already++;
            } elseif ($eventResult === PaymentEvent::MATCHED || $eventResult === PaymentEvent::ACCEPTED) {
                $applied++;
            } elseif ($eventResult === PaymentEvent::DIFFERENT) {
                $different++;
            } elseif ($eventResult === PaymentEvent::DUPLICATE) {
                $already++;
            } else {
                $skipped++;
            }
        }

        $request->session()->forget(self::SESSION_KEY);

        $parts = [];
        $parts[] = $applied.' '.($applied === 1 ? 'cobrança marcada como paga' : 'cobranças marcadas como pagas');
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

        return redirect()->route('reconciliation.index')->with('toast', 'Importação concluída: '.implode('; ', $parts).'.');
    }

    public function example(string $file): BinaryFileResponse
    {
        $allowed = [
            'exemplo.ofx' => 'exemplo.ofx',
            'exemplo.csv' => 'exemplo.csv',
        ];
        $name = $allowed[$file] ?? null;
        abort_unless($name !== null, 404);

        $path = database_path('fixtures/extratos/'.$name);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => str_ends_with($name, '.csv') ? 'text/csv; charset=UTF-8' : 'application/x-ofx',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    /**
     * @return array{lines: list<StatementLine>, debits_ignored: int}
     */
    private function parse(UploadedFile $file, string $bytes, OfxParser $ofx, CsvParser $csv): array
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $name = strtolower((string) $file->getClientOriginalName());

        $looksOfx = str_contains($bytes, '<OFX') || str_contains($bytes, '<ofx') || str_contains($bytes, 'OFXHEADER:');
        $looksCsv = in_array($ext, ['csv', 'txt'], true) || str_ends_with($name, '.csv');

        if (in_array($ext, ['ofx', 'qfx', 'ofc'], true) || $looksOfx) {
            return $ofx->parse($bytes);
        }

        if ($looksCsv) {
            return $csv->parse($bytes);
        }

        // última tentativa: se tem vírgula/ponto e vírgula em linhas, tenta CSV; senão OFX
        if (str_contains($bytes, ';') || substr_count($bytes, ',') > 3) {
            try {
                return $csv->parse($bytes);
            } catch (InvalidArgumentException) {
                // cai no erro abaixo
            }
        }

        throw new InvalidArgumentException('Formato de arquivo não reconhecido. Envie um extrato OFX ou CSV.');
    }

    /**
     * @param  array<string, mixed>  $row
     */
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

    /**
     * @param  array<string, mixed>  $row
     */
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
        if ($memo === '') {
            return null;
        }

        return mb_substr($memo, 0, 100);
    }
}
