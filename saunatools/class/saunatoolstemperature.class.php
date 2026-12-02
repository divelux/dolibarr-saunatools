<?php

/**
 * Fahrenheit / Celsius conversion for the sauna converter fragment.
 *
 * °C = (°F − 32) × 5 / 9 and °F = °C × 9 / 5 + 32, shown to one decimal.
 *
 * @copyright (c) 2026 DIVELUX Inc. https://diveluxsaunahat.com
 * @license   GPL-3.0-or-later, see the COPYING file of the module
 */

class SaunaToolsTemperature
{
    /** Lowest and highest value the converter accepts, in the unit typed (covers ice baths to steam). */
    public const MIN = -60;
    public const MAX = 300;

    public static function fToC(float $f): float
    {
        return ($f - 32) * 5 / 9;
    }

    public static function cToF(float $c): float
    {
        return $c * 9 / 5 + 32;
    }

    /**
     * Converts a typed value. $from is 'f' or 'c'.
     *
     * @param mixed $value
     * @return array{ok: bool, error?: string, from?: string, to?: string, value?: float, result?: float}
     */
    public static function convert($value, string $from): array
    {
        $from = 'c' === $from ? 'c' : 'f';
        $v = SaunaToolsHeater::num($value);
        if (is_nan($v)) {
            return ['ok' => false, 'error' => 'missing'];
        }
        if ($v < self::MIN || $v > self::MAX) {
            return ['ok' => false, 'error' => 'range'];
        }
        $out = 'f' === $from ? self::fToC($v) : self::cToF($v);
        return [
            'ok' => true,
            'from' => $from,
            'to' => 'f' === $from ? 'c' : 'f',
            'value' => $v,
            'result' => SaunaToolsHeater::round($out, 1),
        ];
    }
}
