<?php

namespace App\Services\Statement;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class CsvParser
{
    /**
     * @return array{lines: list<StatementLine>, debits_ignored: int}
     */
    public function parse(string $bytes): array
    {
        $text = $this->toUtf8($bytes);
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim($text);
        if ($text === '') {
            throw new InvalidArgumentException('O arquivo CSV está vazio.');
        }

        $rows = $this->readRows($text);
        if (count($rows) < 2) {
            throw new InvalidArgumentException('O CSV precisa ter um cabeçalho e ao menos uma linha.');
        }

        $header = array_map($this->normalizeHeader(...), $rows[0]);
        $map = $this->mapColumns($header);
        if ($map['date'] === null || ($map['amount'] === null && ($map['credit'] === null && $map['debit'] === null))) {
            throw new InvalidArgumentException('Não foi possível reconhecer as colunas do CSV. Use um arquivo com colunas de data e valor (ou crédito/débito).');
        }

        $lines = [];
        $debits = 0;
        $seen = [];

        foreach (array_slice($rows, 1) as $row) {
            if ($this->isEmptyRow($row)) {
                continue;
            }

            $dateRaw = $this->cell($row, $map['date']);
            $memo = $this->cell($row, $map['memo']);
            $memo = $this->cleanMemo($memo);

            [$cents, $isDebit] = $this->resolveAmount($row, $map);
            if ($cents === null) {
                // linha sem valor legível: ignora silenciosamente
                continue;
            }
            if ($isDebit || $cents <= 0) {
                if ($isDebit || $cents < 0) {
                    $debits++;
                }

                continue;
            }

            $date = $this->parseDate($dateRaw);
            $key = $date->format('Ymd').'|'.$cents.'|'.$memo;
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            $externalId = 'csv-'.substr(hash('sha256', $key.'|'.$seen[$key]), 0, 32);

            $lines[] = new StatementLine($date, $cents, $memo, $externalId);
        }

        if ($lines === [] && $debits === 0) {
            throw new InvalidArgumentException('Nenhum lançamento válido foi encontrado no CSV.');
        }

        return ['lines' => $lines, 'debits_ignored' => $debits];
    }

    /**
     * @return list<list<string>>
     */
    private function readRows(string $text): array
    {
        $delimiter = $this->detectDelimiter($text);
        $lines = explode("\n", $text);
        $rows = [];
        foreach ($lines as $line) {
            $line = rtrim($line, "\r");
            if ($line === '') {
                continue;
            }
            $rows[] = str_getcsv($line, $delimiter, '"', '');
        }

        return $rows;
    }

    private function detectDelimiter(string $text): string
    {
        $firstLines = array_slice(explode("\n", $text), 0, 5);
        $scores = [';' => 0, ',' => 0, "\t" => 0];
        foreach ($firstLines as $line) {
            foreach ($scores as $d => $_) {
                $scores[$d] += substr_count($line, $d);
            }
        }
        arsort($scores);
        $best = array_key_first($scores);

        return $scores[$best] > 0 ? $best : ';';
    }

    /**
     * @param  list<string>  $header
     * @return array{date: int|null, amount: int|null, credit: int|null, debit: int|null, memo: int|null}
     */
    private function mapColumns(array $header): array
    {
        $map = ['date' => null, 'amount' => null, 'credit' => null, 'debit' => null, 'memo' => null];
        foreach ($header as $i => $col) {
            if ($map['date'] === null && preg_match('/\b(data|dt|date|dia)\b/u', $col)) {
                $map['date'] = $i;
            } elseif ($map['credit'] === null && preg_match('/\b(credito|credit|entrada|entradas)\b/u', $col)) {
                $map['credit'] = $i;
            } elseif ($map['debit'] === null && preg_match('/\b(debito|debit|saida|saidas)\b/u', $col)) {
                $map['debit'] = $i;
            } elseif ($map['amount'] === null && preg_match('/\b(valor|amount|vlr|quantia)\b/u', $col)) {
                $map['amount'] = $i;
            } elseif ($map['memo'] === null && preg_match('/\b(historico|descricao|description|memo|lancamento|nome|documento|complemento|detalhe|detalhes)\b/u', $col)) {
                $map['memo'] = $i;
            }
        }

        // Heurística: se não achou "data" mas a primeira coluna parece data
        if ($map['date'] === null && isset($header[0]) && preg_match('/data/u', $header[0])) {
            $map['date'] = 0;
        }

        return $map;
    }

    /**
     * @param  list<string>  $row
     * @param  array{date: int|null, amount: int|null, credit: int|null, debit: int|null, memo: int|null}  $map
     * @return array{0: int|null, 1: bool}
     */
    private function resolveAmount(array $row, array $map): array
    {
        // Colunas separadas crédito/débito
        if ($map['credit'] !== null || $map['debit'] !== null) {
            $credit = $this->parseAmount($this->cell($row, $map['credit']));
            $debit = $this->parseAmount($this->cell($row, $map['debit']));
            if ($debit !== null && $debit > 0) {
                return [$debit, true];
            }
            if ($credit !== null && $credit > 0) {
                return [$credit, false];
            }
            // alguns bancos põem sinal na coluna de crédito
            if ($credit !== null && $credit < 0) {
                return [abs($credit), true];
            }

            return [null, false];
        }

        $value = $this->parseAmount($this->cell($row, $map['amount']));
        if ($value === null) {
            return [null, false];
        }
        if ($value < 0) {
            return [abs($value), true];
        }

        return [$value, false];
    }

    private function parseAmount(string $raw): ?int
    {
        $value = trim($raw);
        if ($value === '' || $value === '-') {
            return null;
        }
        $value = str_replace(['R$', ' ', "\u{00A0}"], '', $value);
        if ($value === '') {
            return null;
        }

        $negative = false;
        if (str_starts_with($value, '(') && str_ends_with($value, ')')) {
            $negative = true;
            $value = substr($value, 1, -1);
        }
        if (str_starts_with($value, '-')) {
            $negative = true;
            $value = substr($value, 1);
        }
        if (str_starts_with($value, '+')) {
            $value = substr($value, 1);
        }

        if (! preg_match('/^\d[\d.,]*$/', $value)) {
            return null;
        }

        $hasDot = str_contains($value, '.');
        $hasComma = str_contains($value, ',');
        if ($hasDot && $hasComma) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($hasComma) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif ($hasDot) {
            // pode ser milhar (1.234) ou decimal (1.23). Se for formato milhar exato, trata como milhar.
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $value)) {
                $value = str_replace('.', '', $value);
            }
            // senão mantém ponto como decimal
        }

        if (! is_numeric($value)) {
            return null;
        }

        $cents = (int) round(((float) $value) * 100);

        return $negative ? -$cents : $cents;
    }

    private function parseDate(string $raw): CarbonImmutable
    {
        $value = trim($raw);
        if ($value === '') {
            throw new InvalidArgumentException('Linha do CSV sem data.');
        }

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $value, $m)) {
            return CarbonImmutable::createSafe((int) $m[3], (int) $m[2], (int) $m[1], 12, 0, 0, $this->timezone())
                ?? throw new InvalidArgumentException('Data inválida no CSV: '.$raw);
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m)) {
            return CarbonImmutable::createSafe((int) $m[1], (int) $m[2], (int) $m[3], 12, 0, 0, $this->timezone())
                ?? throw new InvalidArgumentException('Data inválida no CSV: '.$raw);
        }

        throw new InvalidArgumentException('Formato de data não reconhecido no CSV: '.$raw);
    }

    /**
     * @param  list<string>  $row
     */
    private function cell(array $row, ?int $index): string
    {
        if ($index === null || ! array_key_exists($index, $row)) {
            return '';
        }

        return trim((string) $row[$index]);
    }

    private function normalizeHeader(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $value = is_string($ascii) ? $ascii : $value;
        $value = preg_replace('/[^a-z0-9 ]+/', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return trim($value);
    }

    private function cleanMemo(string $memo): string
    {
        $memo = preg_replace('/\s+/u', ' ', trim($memo)) ?? trim($memo);

        return mb_substr($memo, 0, 255);
    }

    /**
     * @param  list<string>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function timezone(): string
    {
        try {
            return (string) config('app.timezone', 'America/Sao_Paulo');
        } catch (\Throwable) {
            return 'America/Sao_Paulo';
        }
    }

    private function toUtf8(string $bytes): string
    {
        if (str_starts_with($bytes, "\xEF\xBB\xBF")) {
            $bytes = substr($bytes, 3);
        }
        if (mb_check_encoding($bytes, 'UTF-8')) {
            return $bytes;
        }
        $converted = @iconv('Windows-1252', 'UTF-8//IGNORE', $bytes);

        return is_string($converted) ? $converted : $bytes;
    }
}
