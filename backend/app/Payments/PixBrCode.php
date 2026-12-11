<?php

namespace App\Payments;

use InvalidArgumentException;

final readonly class PixBrCode
{
    public function __construct(
        private string $pixKey,
        private string $merchantName,
        private string $merchantCity,
        private int $amountCents,
        private string $txid,
    ) {
        if ($amountCents <= 0) {
            throw new InvalidArgumentException('Pix amount must be positive.');
        }

        if (preg_match('/^[A-Za-z0-9]{1,25}$/', $txid) !== 1) {
            throw new InvalidArgumentException('Pix txid must be 1 to 25 alphanumeric characters.');
        }
    }

    public function payload(): string
    {
        $merchantAccount = self::field('00', 'br.gov.bcb.pix').self::field('01', $this->pixKey);

        $payload = self::field('00', '01')
            .self::field('26', $merchantAccount)
            .self::field('52', '0000')
            .self::field('53', '986')
            .self::field('54', number_format($this->amountCents / 100, 2, '.', ''))
            .self::field('58', 'BR')
            .self::field('59', self::normalize($this->merchantName, 25))
            .self::field('60', self::normalize($this->merchantCity, 15))
            .self::field('62', self::field('05', $this->txid))
            .'6304';

        return $payload.self::crc16($payload);
    }

    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;

        foreach (str_split($data) as $char) {
            $crc ^= ord($char) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) !== 0 ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return sprintf('%04X', $crc);
    }

    private static function field(string $id, string $value): string
    {
        $length = strlen($value);

        if ($length > 99) {
            throw new InvalidArgumentException("Pix field {$id} exceeds 99 bytes.");
        }

        return $id.sprintf('%02d', $length).$value;
    }

    private static function normalize(string $value, int $maxLength): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $clean = preg_replace('/[^A-Za-z0-9 ]/', '', $ascii === false ? '' : $ascii) ?? '';
        $collapsed = trim(preg_replace('/\s+/', ' ', $clean) ?? '');

        return strtoupper(rtrim(substr($collapsed, 0, $maxLength)));
    }
}
