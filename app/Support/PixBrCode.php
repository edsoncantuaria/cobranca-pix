<?php

namespace App\Support;

use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * BR Code estático do Pix (EMV QRCPS-MPM). Em demonstração a chave é sempre fictícia.
 */
final class PixBrCode
{
    public static function generate(
        string $pixKey,
        string $merchantName,
        string $merchantCity,
        int $amountCents = 0,
        string $txid = '***',
    ): string {
        $name = self::sanitize($merchantName, 25) ?: 'RECEBEDOR';
        $city = self::sanitize($merchantCity, 15) ?: 'BRASIL';
        $cleanTxid = substr(preg_replace('/[^A-Za-z0-9]/', '', $txid) ?: '***', 0, 25);

        $merchantAccount = self::tlv('26', self::tlv('00', 'br.gov.bcb.pix').self::tlv('01', trim($pixKey)));

        $payload = self::tlv('00', '01')
            .$merchantAccount
            .self::tlv('52', '0000')
            .self::tlv('53', '986');

        if ($amountCents > 0) {
            $payload .= self::tlv('54', number_format($amountCents / 100, 2, '.', ''));
        }

        $payload .= self::tlv('58', 'BR')
            .self::tlv('59', $name)
            .self::tlv('60', $city)
            .self::tlv('62', self::tlv('05', $cleanTxid))
            .'6304';

        return $payload.self::crc16($payload);
    }

    public static function crc16(string $payload): string
    {
        $crc = 0xFFFF;
        for ($i = 0, $len = strlen($payload); $i < $len; $i++) {
            $crc ^= ord($payload[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) !== 0 ? (($crc << 1) ^ 0x1021) & 0xFFFF : ($crc << 1) & 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /** Confere o CRC16 final de um código copia-e-cola. */
    public static function isValid(string $payload): bool
    {
        return strlen($payload) > 8
            && substr($payload, -8, 4) === '6304'
            && self::crc16(substr($payload, 0, -4)) === substr($payload, -4);
    }

    public static function toSvg(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'svgPreserveAspectRatio' => 'xMidYMid meet',
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'drawLightModules' => false,
            'svgDefs' => '',
            'moduleValues' => [
                // módulos escuros em tinta marinho
                1536 => '#0A1628', 6 => '#0A1628', 10 => '#0A1628', 14 => '#0A1628', 18 => '#0A1628', 20 => '#0A1628',
                24 => '#0A1628', 28 => '#0A1628', 32 => '#0A1628', 128 => '#0A1628', 4 => '#0A1628', 5 => '#0A1628',
            ],
        ]);

        return (new QRCode($options))->render($payload);
    }

    private static function tlv(string $id, string $value): string
    {
        return $id.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    private static function sanitize(string $text, int $maxLength): string
    {
        $trans = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $clean = preg_replace('/[^A-Za-z0-9 ]/', '', $trans !== false ? $trans : $text) ?? '';

        return strtoupper(substr(trim($clean), 0, $maxLength));
    }
}
