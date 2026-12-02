<?php

/**
 * Compares the PHP port with the JavaScript original, case by case.
 *
 *   node tests/make_reference.js > /tmp/sauna_tools_reference.jsonl
 *   php tests/heater_test.php /tmp/sauna_tools_reference.jsonl
 *
 * Every field of every result must match: numbers exactly (same IEEE double), strings byte for byte,
 * keys in the same order, null/bool by type.
 */

declare(strict_types=1);

require __DIR__ . '/../saunatools/class/saunatoolsheater.class.php';
require __DIR__ . '/../saunatools/class/saunatoolstemperature.class.php';


$file = $argv[1] ?? '/tmp/sauna_tools_reference.jsonl';
$fh = fopen($file, 'r');
if (!$fh) {
    fwrite(STDERR, "no reference file: $file\n");
    exit(2);
}

/** JSON from JavaScript turns NaN/Infinity into strings in make_reference.js; do the same here. */
function enc($v)
{
    if (is_float($v) && (is_nan($v) || is_infinite($v))) {
        return is_nan($v) ? 'NaN' : ($v > 0 ? 'Infinity' : '-Infinity');
    }
    return $v;
}

/** Deep, order-aware comparison; int and float compare by value (JSON has one number type). */
function same($a, $b, string $path, ?string &$why): bool
{
    $num = static fn ($x) => is_int($x) || is_float($x);
    if ($num($a) && $num($b)) {
        if ((float) $a === (float) $b) {
            return true;
        }
        $why = "$path: " . var_export($a, true) . ' vs ' . var_export($b, true);
        return false;
    }
    if (is_array($a) && is_array($b)) {
        if (array_keys($a) !== array_keys($b)) {
            $why = "$path: keys " . implode(',', array_keys($a)) . ' vs ' . implode(',', array_keys($b));
            return false;
        }
        foreach ($a as $k => $v) {
            if (!same($v, $b[$k], "$path.$k", $why)) {
                return false;
            }
        }
        return true;
    }
    if ($a === $b) {
        return true;
    }
    $why = "$path: " . var_export($a, true) . ' vs ' . var_export($b, true);
    return false;
}

$n = 0;
$fail = 0;
$byFn = [];
while (($line = fgets($fh)) !== false) {
    $line = trim($line);
    if ('' === $line) {
        continue;
    }
    $c = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
    $args = $c['args'];
    switch ($c['fn']) {
        case 'calc':
            $got = SaunaToolsHeater::calc($args[0]);
            break;
        case 'num':
            $got = enc(SaunaToolsHeater::num($args[0]));
            break;
        case 'ftInToM':
            $got = SaunaToolsHeater::ftInToM($args[0], $args[1]);
            break;
        case 'mToFtIn':
            $got = SaunaToolsHeater::mToFtIn((float) $args[0]);
            break;
        case 'sqftToM2':
            $got = enc(SaunaToolsHeater::sqftToM2($args[0]));
            break;
        case 'fToC':
            $r = SaunaToolsTemperature::convert($args[0], 'f');
            $got = $r['result'];
            break;
        case 'cToF':
            $r = SaunaToolsTemperature::convert($args[0], 'c');
            $got = $r['result'];
            break;
        default:
            throw new RuntimeException('unknown fn ' . $c['fn']);
    }
    $n++;
    $byFn[$c['fn']] = ($byFn[$c['fn']] ?? 0) + 1;
    $why = null;
    if (!same($c['want'], $got, $c['fn'], $why)) {
        $fail++;
        if ($fail <= 10) {
            fwrite(STDERR, 'DIFF ' . json_encode($args) . "\n   $why\n");
        }
    }
}

/* A few fixed answers, independent of the reference file. */
$fixed = [
    [SaunaToolsHeater::calc(['length' => 2.5, 'width' => 2, 'height' => 1.7])['kw'] === ['low' => 6.0, 'high' => 8.5], 'Harvia 8.5 m³ → 6.0 to 8.5 kW'],
    [SaunaToolsHeater::calc(['length' => 2.5, 'width' => 2, 'height' => 2, 'glass' => 1.6])['calcVolumeM3'] === 11.9, 'Harvia L30 example 11.9 m³'],
    [SaunaToolsHeater::calc(['length' => 2, 'width' => 2.5, 'height' => 2.3, 'glass' => 1.89, 'heater' => 'wood'])['kw'] === null, 'wood stove has no kW'],
    [SaunaToolsTemperature::convert('194', 'f')['result'] === 90.0, '194 °F = 90 °C'],
    [SaunaToolsTemperature::convert('80', 'c')['result'] === 176.0, '80 °C = 176 °F'],
    [SaunaToolsTemperature::convert('', 'f')['ok'] === false, 'empty temperature is refused'],
    [SaunaToolsTemperature::convert('301', 'f')['error'] === 'range', 'out-of-range temperature is refused'],
];
foreach ($fixed as [$ok, $label]) {
    $n++;
    if (!$ok) {
        $fail++;
        fwrite(STDERR, "FAIL $label\n");
    }
}

ksort($byFn);
echo $n . ' cases compared with the JavaScript original (' . implode(', ', array_map(static fn ($k, $v) => "$k $v", array_keys($byFn), $byFn)) . ', fixed ' . count($fixed) . ")\n";
if ($fail) {
    echo $fail . " FAILED\n";
    exit(1);
}
echo "all passed\n";
