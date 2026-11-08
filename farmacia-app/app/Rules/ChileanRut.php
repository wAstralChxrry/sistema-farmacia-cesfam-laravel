<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ChileanRut implements ValidationRule
{
    public static function normalize(string $rut): string
    {
        $rut = strtoupper(trim($rut));
        if (! preg_match('/^(?:\d{7,8}|\d{1,2}\.\d{3}\.\d{3})-?[0-9K]$/', $rut)) {
            return $rut;
        }

        $cleanRut = str_replace(['.', '-'], '', $rut);

        if (strlen($cleanRut) < 2) {
            return $cleanRut;
        }

        return substr($cleanRut, 0, -1).'-'.substr($cleanRut, -1);
    }

    public static function isValid(string $rut): bool
    {
        $normalizedRut = self::normalize($rut);

        if (! preg_match('/^\d{7,8}-[0-9K]$/', $normalizedRut)) {
            return false;
        }

        [$body, $checkDigit] = explode('-', $normalizedRut);

        return $checkDigit === self::checkDigit($body);
    }

    /** Calcula el dígito verificador con el algoritmo módulo 11. */
    public static function checkDigit(string $body): string
    {
        $sum = 0;
        $factor = 2;

        for ($index = strlen($body) - 1; $index >= 0; $index--) {
            $sum += ((int) $body[$index]) * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $remainder = 11 - ($sum % 11);

        return match ($remainder) {
            11 => '0',
            10 => 'K',
            default => (string) $remainder,
        };
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('Ingresa un RUT válido.');
        }
    }
}
