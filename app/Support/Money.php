<?php

namespace App\Support;

final class Money
{
    /** "R$ 1.250,50", "1250.5", "25" → centavos. Retorna null se inválido. */
    public static function parse(string $input): ?int
    {
        $clean = trim(str_replace(['R$', ' ', "\u{00A0}"], '', $input));
        if ($clean === '' || ! preg_match('/^\d[\d.,]*$/', $clean)) {
            return null;
        }

        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $clean)) {
            $clean = str_replace('.', '', $clean);
        }

        if (! is_numeric($clean) || substr_count($clean, '.') > 1) {
            return null;
        }

        return (int) round(((float) $clean) * 100);
    }

    public static function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }
}
