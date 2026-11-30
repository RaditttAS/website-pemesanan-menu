<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;
use InvalidArgumentException;

class Format
{
    public static function rupiah(int|float|string $amount): string
    {
        if (! is_numeric($amount)) {
            throw new InvalidArgumentException('Nilai rupiah harus berupa angka.');
        }

        return self::rupiahDariSen(self::desimalKeSen($amount));
    }

    public static function desimalKeSen(int|float|string $amount): int
    {
        if (! is_numeric($amount)) {
            throw new InvalidArgumentException('Nilai rupiah harus berupa angka.');
        }

        $value = (string) $amount;

        if (is_float($amount) || str_contains(strtolower($value), 'e')) {
            $value = number_format((float) $amount, 2, '.', '');
        }

        if (! preg_match('/\A([+-]?)(\d+)(?:\.(\d*))?\z/', $value, $matches)) {
            throw new InvalidArgumentException('Nilai rupiah tidak memiliki format desimal yang valid.');
        }

        $whole = ltrim($matches[2], '0');
        $whole = $whole === '' ? '0' : $whole;

        if (strlen($whole) > 16) {
            throw new InvalidArgumentException('Nilai rupiah berada di luar batas yang didukung.');
        }

        $fraction = $matches[3] ?? '';
        $sen = (int) str_pad(substr($fraction, 0, 2), 2, '0');
        $thirdDecimal = (int) ($fraction[2] ?? '0');
        $wholeAmount = (int) $whole;

        if ($thirdDecimal >= 5) {
            $sen++;

            if ($sen === 100) {
                $wholeAmount++;
                $sen = 0;
            }
        }

        $amountInSen = ($wholeAmount * 100) + $sen;

        return ($matches[1] ?? '') === '-' ? -$amountInSen : $amountInSen;
    }

    public static function rupiahDariSen(int $amountInSen): string
    {
        $negative = $amountInSen < 0;
        $amountInSen = abs($amountInSen);
        $rupiah = 'Rp '.number_format(intdiv($amountInSen, 100), 0, ',', '.');
        $sen = $amountInSen % 100;

        if ($sen > 0) {
            $rupiah .= ','.str_pad((string) $sen, 2, '0', STR_PAD_LEFT);
        }

        return $negative ? '-'.$rupiah : $rupiah;
    }

    public static function senKeDesimal(int $amountInSen): string
    {
        $negative = $amountInSen < 0;
        $amountInSen = abs($amountInSen);
        $decimal = intdiv($amountInSen, 100).'.'.str_pad(
            (string) ($amountInSen % 100),
            2,
            '0',
            STR_PAD_LEFT
        );

        return $negative ? '-'.$decimal : $decimal;
    }

    public static function tanggalWaktu(DateTimeInterface|string $dateTime): string
    {
        return Carbon::parse($dateTime)->format('d-m-Y H:i');
    }
}
