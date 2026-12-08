<?php

namespace App\Support;

/**
 * Validação e normalização de chave Pix (CPF, CNPJ, e-mail, telefone ou chave aleatória UUID).
 */
final class PixKey
{
    /** Retorna a chave normalizada se for válida, ou null se inválida. */
    public static function normalize(?string $input): ?string
    {
        $raw = trim((string) $input);
        if ($raw === '') {
            return null;
        }

        // Chave aleatória (UUID v4)
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $raw)) {
            return strtolower($raw);
        }

        // E-mail
        if (str_contains($raw, '@')) {
            if (strlen($raw) <= 77 && filter_var($raw, FILTER_VALIDATE_EMAIL) !== false) {
                return strtolower($raw);
            }

            return null;
        }

        // Telefone (+55 com DDD e 8 ou 9 dígitos)
        if (str_starts_with($raw, '+')) {
            $digits = preg_replace('/\D/', '', $raw) ?? '';
            if (preg_match('/^55\d{10,11}$/', $digits)) {
                return '+'.$digits;
            }

            return null;
        }

        $digits = preg_replace('/\D/', '', $raw) ?? '';

        // CPF (11 dígitos válidos)
        if (strlen($digits) === 11 && self::validCpf($digits)) {
            return $digits;
        }

        // CNPJ (14 dígitos válidos)
        if (strlen($digits) === 14 && self::validCnpj($digits)) {
            return $digits;
        }

        // Telefone nacional sem +55 (ex.: (11) 99999-8888 ou 11 99999-8888; exige pontuação para não confundir com CPF inválido)
        if (preg_match('/^\(\d{2}\)\s?\d{4,5}-?\d{4}$|^\d{2}[\s-]\d{4,5}-?\d{4}$/', $raw) && in_array(strlen($digits), [10, 11], true)) {
            return '+55'.$digits;
        }

        return null;
    }

    public static function isValid(?string $input): bool
    {
        return self::normalize($input) !== null;
    }

    private static function validCpf(string $d): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $d)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += ((int) $d[$i]) * (($t + 1) - $i);
            }
            $check = ((10 * $sum) % 11) % 10;
            if ((int) $d[$t] !== $check) {
                return false;
            }
        }

        return true;
    }

    private static function validCnpj(string $d): bool
    {
        if (preg_match('/^(\d)\1{13}$/', $d)) {
            return false;
        }
        $w1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $w2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        foreach ([$w1, $w2] as $idx => $weights) {
            $sum = 0;
            foreach ($weights as $i => $w) {
                $sum += ((int) $d[$i]) * $w;
            }
            $rem = $sum % 11;
            $check = $rem < 2 ? 0 : 11 - $rem;
            if ((int) $d[12 + $idx] !== $check) {
                return false;
            }
        }

        return true;
    }
}
