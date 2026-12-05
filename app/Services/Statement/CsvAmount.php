<?php

namespace App\Services\Statement;

/** Interpreta valores monetários de CSV brasileiro/internacional. */
final class CsvAmount
{
    /**
     * @param  list<string>  $row
     * @param  array{date: int|null, amount: int|null, credit: int|null, debit: int|null, memo: int|null}  $map
     * @return array{0: int|null, 1: bool} [centavos absolutos, é débito]
     */
    public static function resolve(array $row, array $map): array
    {
        if ($map['credit'] !== null || $map['debit'] !== null) {
            $credit = self::parse(self::cell($row, $map['credit']));
            $debit = self::parse(self::cell($row, $map['debit']));
            if ($debit !== null && $debit > 0) {
                return [$debit, true];
            }
            if ($credit !== null && $credit > 0) {
                return [$credit, false];
            }
            if ($credit !== null && $credit < 0) {
                return [abs($credit), true];
            }

            return [null, false];
        }

        $value = self::parse(self::cell($row, $map['amount']));
        if ($value === null) {
            return [null, false];
        }

        return $value < 0 ? [abs($value), true] : [$value, false];
    }

    public static function parse(string $raw): ?int
    {
        $value = trim(str_replace(['R$', ' ', "\u{00A0}"], '', trim($raw)));
        if ($value === '' || $value === '-') {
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
        } elseif (str_starts_with($value, '+')) {
            $value = substr($value, 1);
        }
        if (! preg_match('/^\d[\d.,]*$/', $value)) {
            return null;
        }

        $hasDot = str_contains($value, '.');
        $hasComma = str_contains($value, ',');
        if ($hasDot && $hasComma) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace(['.', ','], ['', '.'], $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($hasComma) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif ($hasDot && preg_match('/^\d{1,3}(\.\d{3})+$/', $value)) {
            $value = str_replace('.', '', $value);
        }

        if (! is_numeric($value)) {
            return null;
        }
        $cents = (int) round(((float) $value) * 100);

        return $negative ? -$cents : $cents;
    }

    /** @param list<string> $row */
    private static function cell(array $row, ?int $index): string
    {
        return ($index !== null && array_key_exists($index, $row)) ? trim((string) $row[$index]) : '';
    }
}
