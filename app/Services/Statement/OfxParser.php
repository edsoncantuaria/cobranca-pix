<?php

namespace App\Services\Statement;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class OfxParser
{
    /**
     * @return array{lines: list<StatementLine>, debits_ignored: int}
     */
    public function parse(string $bytes): array
    {
        $text = $this->toUtf8($bytes);
        if (! preg_match('/<STMTTRN[\s>]/i', $text)) {
            throw new InvalidArgumentException('Arquivo OFX sem lançamentos (STMTTRN).');
        }

        $blocks = preg_split('/<STMTTRN[\s>]/i', $text) ?: [];
        array_shift($blocks); // antes do primeiro STMTTRN

        $lines = [];
        $debits = 0;
        $seen = [];

        foreach ($blocks as $block) {
            $block = preg_split('/<\/STMTTRN>|<STMTTRN[\s>]|<\/BANKTRANLIST>|<\/CCSTMTRS>|<\/STMTRS>/i', $block, 2)[0] ?? $block;
            $type = strtoupper($this->field($block, 'TRNTYPE') ?? '');
            $dtposted = $this->field($block, 'DTPOSTED');
            $trnamt = $this->field($block, 'TRNAMT');
            $fitid = $this->field($block, 'FITID');
            $memo = $this->field($block, 'MEMO') ?? $this->field($block, 'NAME') ?? '';

            if ($dtposted === null || $trnamt === null) {
                continue;
            }

            $cents = $this->parseAmount($trnamt);
            if ($cents === null) {
                continue;
            }
            if ($cents <= 0 || $type === 'DEBIT') {
                if ($cents < 0 || $type === 'DEBIT') {
                    $debits++;
                }

                continue;
            }

            $date = $this->parseDate($dtposted);
            $memo = $this->cleanMemo($memo);
            $externalId = $fitid !== null && $fitid !== '' ? trim($fitid) : null;
            if ($externalId === null) {
                $key = $date->format('Ymd').'|'.$cents.'|'.$memo;
                $seen[$key] = ($seen[$key] ?? 0) + 1;
                $externalId = 'ofx-'.substr(hash('sha256', $key.'|'.$seen[$key]), 0, 32);
            }

            $lines[] = new StatementLine($date, $cents, $memo, $externalId);
        }

        if ($lines === [] && $debits === 0) {
            throw new InvalidArgumentException('Nenhum lançamento válido foi encontrado no OFX.');
        }

        return ['lines' => $lines, 'debits_ignored' => $debits];
    }

    private function field(string $block, string $tag): ?string
    {
        // SGML: <TAG>value  (até newline ou <)  | XML: <TAG>value</TAG>
        $pattern = '/<'.preg_quote($tag, '/').'\s*>([^<\r\n]*)/i';
        if (! preg_match($pattern, $block, $m)) {
            return null;
        }

        return trim($m[1]);
    }

    private function parseAmount(string $raw): ?int
    {
        $value = trim(str_replace([' ', "\t"], '', $raw));
        if ($value === '' || ! preg_match('/^[+-]?\d[\d.,]*$/', $value)) {
            return null;
        }
        // OFX usa ponto decimal; aceitar vírgula por tolerância.
        $hasDot = str_contains($value, '.');
        $hasComma = str_contains($value, ',');
        if ($hasDot && $hasComma) {
            // assume último separador como decimal
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($hasComma) {
            $value = str_replace(',', '.', $value);
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (int) round(((float) $value) * 100);
    }

    private function parseDate(string $raw): CarbonImmutable
    {
        $raw = trim($raw);
        // Formatos: YYYYMMDD, YYYYMMDDHHMMSS, YYYYMMDDHHMMSS.XXX[offset:tz]
        if (! preg_match('/^(\d{4})(\d{2})(\d{2})(?:(\d{2})(\d{2})(\d{2}))?/', $raw, $m)) {
            throw new InvalidArgumentException('Data inválida no extrato OFX: '.$raw);
        }
        $date = $m[1].'-'.$m[2].'-'.$m[3];
        $time = isset($m[4]) ? $m[4].':'.$m[5].':'.$m[6] : '12:00:00';

        return CarbonImmutable::parse($date.' '.$time, $this->timezone());
    }

    private function cleanMemo(string $memo): string
    {
        $memo = preg_replace('/\s+/u', ' ', trim($memo)) ?? trim($memo);

        return mb_substr($memo, 0, 255);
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
        // Remove BOM UTF-8
        if (str_starts_with($bytes, "\xEF\xBB\xBF")) {
            $bytes = substr($bytes, 3);
        }

        // Declaração XML com encoding
        if (preg_match('/<\?xml[^>]+encoding=["\']([^"\']+)["\']/i', $bytes, $m)) {
            $enc = strtoupper(trim($m[1]));
            if ($enc !== 'UTF-8' && $enc !== 'UTF8') {
                $converted = @iconv($enc, 'UTF-8//IGNORE', $bytes);
                if (is_string($converted)) {
                    return $converted;
                }
            }
        }

        // Header OFX 1.x: CHARSET:1252 / CHARSET:ISO-8859-1
        if (preg_match('/CHARSET\s*:\s*([A-Z0-9\-]+)/i', $bytes, $m)) {
            $charset = strtoupper(trim($m[1]));
            $map = ['1252' => 'Windows-1252', 'ISO-8859-1' => 'ISO-8859-1', 'LATIN1' => 'ISO-8859-1', 'NONE' => 'Windows-1252', 'USASCII' => 'US-ASCII'];
            $enc = $map[$charset] ?? $charset;
            if ($enc !== 'UTF-8' && $enc !== 'US-ASCII') {
                $converted = @iconv($enc, 'UTF-8//IGNORE', $bytes);
                if (is_string($converted)) {
                    return $converted;
                }
            }
        }

        if (mb_check_encoding($bytes, 'UTF-8')) {
            return $bytes;
        }

        $converted = @iconv('Windows-1252', 'UTF-8//IGNORE', $bytes);

        return is_string($converted) ? $converted : $bytes;
    }
}
