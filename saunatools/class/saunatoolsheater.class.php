<?php

/**
 * Sauna heater size calculator: the sizing rules.
 *
 * A line-by-line PHP port of heater.js from the DIVELUX Sauna Heater Size
 * Calculator (https://diveluxsaunahat.com/pages/sauna-tools). The rules, the
 * limits, the rounding and the messages are the same; tests/heater_test.php
 * compares this class with the JavaScript original on a grid of ~70,000 rooms.
 *
 * WHERE THE NUMBERS COME FROM
 * Every figure is taken from a heater manufacturer's own published sizing
 * guidance. Nothing here is measured or invented by us.
 *
 * 1. Power per volume. "An average of 1 kW of heater power is required for
 *    each cubic meter of sauna volume (1 m³ = 1 kW)." Harvia support,
 *    "How do I select the correct heater power?". HUUM says the same.
 * 2. Uninsulated surfaces. Harvia: one square meter of stone, glass or a
 *    similar non-insulated surface counts like 1.2 m³ of extra room volume.
 *    HUUM uses 1 m³ per m². A North American "Sizing Your HUUM" sheet uses
 *    4.92 cu ft per sq ft, which is 1.5 m³ per m². We calculate with
 *    Harvia's 1.2 and show the other two next to it.
 * 3. Log walls. Harvia: "If the sauna room has log walls, multiply the
 *    sauna's volume by 1,5".
 * 4. The lower end of the power range. Harvia's own worked example sizes a
 *    calculated volume of about 8.5 m³ at "a minimum output of 6 kW"
 *    (0.71 kW per m³), the same ratio as the North American shortcut of
 *    1 kW per 50 cubic feet. So: low = volume / 1.416, high = volume x 1.
 * 5. Wood-burning stoves are sold by room volume, not kW, so for a wood stove
 *    only the volume is returned.
 *
 * A calculator cannot see your room. Always confirm the size with the heater
 * manufacturer and have a licensed electrician check the circuit.
 *
 * @copyright (c) 2026 DIVELUX Inc. https://diveluxsaunahat.com
 * @license   GPL-3.0-or-later, see the COPYING file of the module
 */

class SaunaToolsHeater
{
    public const M_PER_FT = 0.3048;
    public const CUFT_PER_M3 = 35.3147;
    public const SQFT_PER_M2 = 10.7639;

    public const KW_PER_M3 = 1;            // Harvia, HUUM: 1 m³ = 1 kW
    public const CUFT_PER_KW_LOOSE = 50;   // retail shortcut; equals Harvia's 8.5 m³ -> min 6 kW example
    public const LOG_FACTOR = 1.5;         // Harvia: log walls, multiply the volume by 1.5
    public const SURFACE_M3_PER_M2 = [     // extra volume per m² of uninsulated surface
        'harvia' => 1.2,
        'huum' => 1.0,
        'huumNA' => 1.5,
    ];

    /** Accepted input, in meters. Outside this the tool asks you to check the number. */
    public const LIMITS = [
        'side' => ['min' => 0.9, 'max' => 6],     // length and width: 3 ft to about 19 ft 8 in
        'height' => ['min' => 1.7, 'max' => 3],   // 5 ft 7 in to 9 ft 10 in
        'area' => ['min' => 0, 'max' => 40],      // m² of glass or masonry
    ];

    public const DEFAULTS = [
        'unit' => 'ft', 'length' => 1.8288, 'width' => 1.524, 'height' => 2.1336, // 6 ft x 5 ft x 7 ft
        'glass' => 1.1148,                                                          // 12 sq ft: a 2 ft x 6 ft glass door
        'masonry' => 0, 'log' => false, 'heater' => 'electric',
    ];

    /**
     * JavaScript's parseFloat() after replacing the first decimal comma, as in heater.js num().
     * Returns NAN for anything that is not a finite number.
     *
     * @param mixed $v
     */
    public static function num($v): float
    {
        if (\is_int($v) || \is_float($v)) {
            $f = (float) $v;
            return is_finite($f) ? $f : NAN;
        }
        if (null === $v) {
            $s = '';
        } elseif (\is_bool($v)) {
            $s = $v ? 'true' : 'false';
        } elseif (\is_scalar($v)) {
            $s = (string) $v;
        } else {
            return NAN;
        }
        $s = preg_replace('/,/', '.', $s, 1);
        $ok = preg_match(
            '/^[\s\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]*'
            . '([+-]?(?:Infinity|[0-9]+(?:\.[0-9]*)?(?:[eE][+-]?[0-9]+)?|\.[0-9]+(?:[eE][+-]?[0-9]+)?))/u',
            (string) $s,
            $m
        );
        if (1 !== $ok || false !== strpos($m[1], 'Infinity')) {
            return NAN;
        }
        $f = (float) $m[1];
        return is_finite($f) ? $f : NAN;
    }

    /** JavaScript Math.round(): nearest integer, halves go up (toward +infinity). */
    public static function jsRound(float $x): float
    {
        if (is_nan($x) || is_infinite($x)) {
            return $x;
        }
        $f = floor($x);
        return ($x - $f >= 0.5) ? $f + 1 : $f;
    }

    /** heater.js round(v, digits): Math.round(v * 10^digits) / 10^digits. */
    public static function round(float $v, int $digits = 0): float
    {
        $p = 10 ** $digits;
        return self::jsRound($v * $p) / $p;
    }

    /**
     * Feet and inches to meters. Empty or non-numeric parts count as 0, as in heater.js.
     *
     * @param mixed $ft
     * @param mixed $inches
     */
    public static function ftInToM($ft, $inches): float
    {
        return self::orZero(self::num($ft)) * self::M_PER_FT + self::orZero(self::num($inches)) * self::M_PER_FT / 12;
    }

    /** @return array{ft: int, in: int} */
    public static function mToFtIn(float $m): array
    {
        $total = (int) self::jsRound($m / self::M_PER_FT * 12); // whole inches
        return ['ft' => intdiv($total, 12), 'in' => $total % 12];
    }

    /** @param mixed $a */
    public static function sqftToM2($a): float
    {
        return self::num($a) / self::SQFT_PER_M2;
    }

    public static function m2ToSqft(float $a): float
    {
        return $a * self::SQFT_PER_M2;
    }

    public static function m3ToCuft(float $v): float
    {
        return $v * self::CUFT_PER_M3;
    }

    /**
     * input, all lengths in meters and areas in m²:
     *   ['length', 'width', 'height', 'glass', 'masonry', 'log' => bool, 'heater' => 'electric'|'wood']
     * Returns ['ok' => false, 'errors' => [field => message]] or the full result,
     * with the same keys, values and messages as heater.js calc().
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function calc(array $input = []): array
    {
        $errors = [];
        $L = self::num($input['length'] ?? null);
        $W = self::num($input['width'] ?? null);
        $H = self::num($input['height'] ?? null);
        $glass = self::emptyOrNull($input, 'glass') ? 0.0 : self::num($input['glass']);
        $masonry = self::emptyOrNull($input, 'masonry') ? 0.0 : self::num($input['masonry']);
        $log = self::truthy($input['log'] ?? null);
        $heater = 'wood' === ($input['heater'] ?? null) ? 'wood' : 'electric';

        $side = static function (float $v, string $key, string $label) use (&$errors): void {
            if (is_nan($v)) {
                $errors[$key] = 'Enter the ' . $label . '.';
            } elseif ($v < self::LIMITS['side']['min'] - 1e-9 || $v > self::LIMITS['side']['max'] + 1e-9) {
                $errors[$key] = 'Check the ' . $label . ': this tool covers rooms from 3 ft to 19 ft 8 in (0.9 to 6 m) a side.';
            }
        };
        $side($L, 'length', 'length');
        $side($W, 'width', 'width');
        if (is_nan($H)) {
            $errors['height'] = 'Enter the height.';
        } elseif ($H < self::LIMITS['height']['min'] - 1e-9 || $H > self::LIMITS['height']['max'] + 1e-9) {
            $errors['height'] = 'Check the height: this tool covers ceilings from 5 ft 7 in to 9 ft 10 in (1.7 to 3 m).';
        }
        if (is_nan($glass) || $glass < 0 || $glass > self::LIMITS['area']['max']) {
            $errors['glass'] = 'Check the glass area.';
        }
        if (is_nan($masonry) || $masonry < 0 || $masonry > self::LIMITS['area']['max']) {
            $errors['masonry'] = 'Check the stone, tile or brick area.';
        }

        if (!isset($errors['length']) && !isset($errors['width']) && !isset($errors['height']) && !isset($errors['glass']) && !isset($errors['masonry'])) {
            // All six faces of the room: nothing can be more uninsulated than that.
            $faces = 2 * ($L * $W + $L * $H + $W * $H);
            if ($glass + $masonry > $faces + 1e-9) {
                $errors['glass'] = 'Glass plus stone is more than the whole surface of this room. Check the areas.';
            }
        }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        $volume = $L * $W * $H;
        $surface = $glass + $masonry;
        $base = $volume * ($log ? self::LOG_FACTOR : 1);
        $calcVolume = $base + $surface * self::SURFACE_M3_PER_M2['harvia'];

        $byRule = [
            'harvia' => $calcVolume,
            // HUUM counts log walls as uninsulated surface by area, not with a factor,
            // so we do not guess a HUUM figure for a log room.
            'huum' => $log ? null : $volume + $surface * self::SURFACE_M3_PER_M2['huum'],
            'huumNA' => $log ? null : $volume + $surface * self::SURFACE_M3_PER_M2['huumNA'],
        ];

        $kwHigh = $calcVolume * self::KW_PER_M3;
        $kwLow = self::m3ToCuft($calcVolume) / self::CUFT_PER_KW_LOOSE;

        $notes = [];
        if ($surface > 0 && $surface * self::SURFACE_M3_PER_M2['harvia'] / $calcVolume >= 0.3) {
            $notes[] = 'Glass and stone make up ' . self::jsString(self::jsRound($surface * self::SURFACE_M3_PER_M2['harvia'] / $calcVolume * 100))
                . '% of the calculated volume. With this much uninsulated surface, ask the manufacturer before you buy.';
        }
        if ($log) {
            $notes[] = 'Bare log walls soak up heat, so the room volume is multiplied by 1.5 (Harvia).';
        }
        if ($H > 2.3 + 1e-9) {
            $notes[] = 'A tall ceiling adds air to heat. Every extra foot of height adds '
                . self::jsString(self::round(self::m3ToCuft($L * $W * self::M_PER_FT), 0)) . ' cu ft to this room.';
        }

        $r = static function (?float $v, int $d): ?float {
            return null === $v ? null : self::round($v, $d);
        };

        return [
            'ok' => true,
            'input' => ['length' => $L, 'width' => $W, 'height' => $H, 'glass' => $glass, 'masonry' => $masonry, 'log' => $log, 'heater' => $heater],
            'volumeM3' => self::round($volume, 2),
            'volumeCuFt' => self::round(self::m3ToCuft($volume), 0),
            'surfaceM2' => self::round($surface, 2),
            'surfaceSqFt' => self::round(self::m2ToSqft($surface), 1),
            'logFactor' => $log ? self::LOG_FACTOR : 1,
            'extraM3' => self::round($surface * self::SURFACE_M3_PER_M2['harvia'], 1),
            'extraCuFt' => self::round(self::m3ToCuft($surface * self::SURFACE_M3_PER_M2['harvia']), 0),
            'calcVolumeM3' => self::round($calcVolume, 1),
            'calcVolumeCuFt' => self::round(self::m3ToCuft($calcVolume), 0),
            'byRule' => [
                'harvia' => self::round($byRule['harvia'], 1),
                'huum' => $r($byRule['huum'], 1),
                'huumNA' => $r($byRule['huumNA'], 1),
            ],
            'byRuleCuFt' => [
                'harvia' => self::round(self::m3ToCuft($byRule['harvia']), 0),
                'huum' => null === $byRule['huum'] ? null : self::round(self::m3ToCuft($byRule['huum']), 0),
                'huumNA' => null === $byRule['huumNA'] ? null : self::round(self::m3ToCuft($byRule['huumNA']), 0),
            ],
            // Power is only meaningful for electric heaters; wood stoves are chosen by volume.
            'kw' => 'electric' === $heater ? ['low' => self::round($kwLow, 1), 'high' => self::round($kwHigh, 1)] : null,
            'notes' => $notes,
        ];
    }

    private static function orZero(float $v): float
    {
        // JavaScript (x || 0): NaN and 0 both become 0.
        return (is_nan($v) || 0.0 === $v) ? 0.0 : $v;
    }

    /** @param array<string, mixed> $input */
    private static function emptyOrNull(array $input, string $key): bool
    {
        return !\array_key_exists($key, $input) || null === $input[$key] || '' === $input[$key];
    }

    /** JavaScript truthiness (!!value). @param mixed $v */
    private static function truthy($v): bool
    {
        if (\is_string($v)) {
            return '' !== $v;
        }
        if (\is_float($v)) {
            return !is_nan($v) && 0.0 !== $v;
        }
        return (bool) $v;
    }

    /** String(n) for the whole numbers that heater.js puts into its notes. */
    private static function jsString(float $n): string
    {
        if (floor($n) === $n && abs($n) < 1e15) {
            return (string) (int) $n;
        }
        return (string) $n;
    }
}
