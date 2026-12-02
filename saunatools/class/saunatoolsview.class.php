<?php
/* Copyright (C) 2026 DIVELUX Inc. <https://diveluxsaunahat.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file       class/saunatoolsview.class.php
 * \ingroup    saunatools
 * \brief      HTML output of the heater calculator and the °F/°C converter (server side, GET forms, no JavaScript)
 */

require_once __DIR__.'/saunatoolsheater.class.php';
require_once __DIR__.'/saunatoolstemperature.class.php';

/**
 * Renders the Sauna Tools forms and results with the user's language.
 */
class SaunaToolsView
{
	/** Common sauna thermometer readings shown in the table, in °F. */
	const TABLE_F = array(140, 150, 160, 170, 175, 180, 185, 190, 195, 200, 210);

	/** @var Translate */
	private $langs;

	/** @var string */
	private $dec;

	/** @var string */
	private $thousands;

	/**
	 * @param Translate $langs Language object (the saunatools lang file must be loaded)
	 */
	public function __construct($langs)
	{
		$this->langs = $langs;
		$dec = $langs->transnoentitiesnoconv('SeparatorDecimal');
		$th = $langs->transnoentitiesnoconv('SeparatorThousand');
		$this->dec = ($dec === 'SeparatorDecimal' || $dec === '') ? '.' : $dec;
		$this->thousands = ($th === 'SeparatorThousand' || $th === 'None') ? '' : ($th === 'Space' ? ' ' : $th);
	}

	/**
	 * Translated text, HTML-escaped. Extra arguments replace %s in order.
	 *
	 * @param string $key Key in saunatools.lang
	 * @param string ...$args Already formatted values (escaped here)
	 * @return string
	 */
	public function t($key, ...$args)
	{
		return dol_escape_htmltag($this->raw($key, ...$args));
	}

	/**
	 * Translated text, not escaped.
	 *
	 * @param string $key Key
	 * @param string ...$args Values
	 * @return string
	 */
	public function raw($key, ...$args)
	{
		// Translate::transnoentitiesnoconv() runs sprintf() with up to 5 parameters (a literal % is written %% in the lang files)
		$a = array_pad(array_map('strval', array_slice($args, 0, 5)), 5, '');
		return $this->langs->transnoentitiesnoconv($key, $a[0], $a[1], $a[2], $a[3], $a[4]);
	}

	/**
	 * Number with the user's decimal and thousands separators.
	 *
	 * @param float $n Number
	 * @param int $d Decimals
	 * @param bool $trim Drop trailing zeros of the decimals
	 * @return string
	 */
	public function fmt($n, $d, $trim = false)
	{
		$s = number_format((float) $n, $d, $this->dec, $this->thousands);
		if ($trim && $d > 0) {
			$s = rtrim(rtrim($s, '0'), $this->dec);
		}
		if ($s === '-0') {
			$s = '0';
		}
		return $s;
	}

	/**
	 * Reads a GET parameter as a short plain string.
	 *
	 * @param string $name Parameter
	 * @return string
	 */
	private static function q($name)
	{
		$v = GETPOST($name, 'alphanohtml');
		return is_string($v) ? substr(trim($v), 0, 32) : '';
	}

	/**
	 * Heater size calculator: form and result.
	 *
	 * @param string $action URL of the page the form is sent to
	 * @param string $defUnit 'm' or 'ft'
	 * @param string $defHeater 'electric' or 'wood'
	 * @return string HTML
	 */
	public function heater($action, $defUnit = 'm', $defHeater = 'electric')
	{
		$sent = (self::q('st_go') !== '');
		$unit = $sent ? (self::q('st_u') === 'ft' ? 'ft' : 'm') : ($defUnit === 'ft' ? 'ft' : 'm');
		$heater = $sent ? (self::q('st_ht') === 'wood' ? 'wood' : 'electric') : ($defHeater === 'wood' ? 'wood' : 'electric');
		$ft = ($unit === 'ft');

		$val = array();
		if ($sent) {
			$state = array('heater' => $heater, 'log' => (self::q('st_log') !== ''));
			foreach (array('l' => 'length', 'w' => 'width', 'h' => 'height') as $k => $name) {
				if ($ft) {
					$a = self::q('st_'.$k.'f');
					$b = self::q('st_'.$k.'i');
					$state[$name] = ($a === '' && $b === '') ? NAN : SaunaToolsHeater::ftInToM($a, $b);
					$val[$k.'f'] = $a;
					$val[$k.'i'] = $b;
				} else {
					$a = self::q('st_'.$k.'m');
					$state[$name] = SaunaToolsHeater::num($a);
					$val[$k.'m'] = $a;
				}
			}
			foreach (array('g' => 'glass', 's' => 'masonry') as $k => $name) {
				$a = self::q('st_'.$k);
				$v = ($a === '') ? 0.0 : SaunaToolsHeater::num($a);
				$state[$name] = $ft ? SaunaToolsHeater::sqftToM2($v) : $v;
				$val[$k] = $a;
			}
		} else {
			$state = SaunaToolsHeater::DEFAULTS;
			$state['heater'] = $heater;
			foreach (array('l' => 'length', 'w' => 'width', 'h' => 'height') as $k => $name) {
				$fi = SaunaToolsHeater::mToFtIn($state[$name]);
				$val[$k.'f'] = $fi['ft'];
				$val[$k.'i'] = $fi['in'];
				$val[$k.'m'] = $this->fmt($state[$name], 2, true);
			}
			$val['g'] = $ft ? $this->fmt(SaunaToolsHeater::m2ToSqft($state['glass']), 1, true) : $this->fmt($state['glass'], 2, true);
			$val['s'] = '0';
		}
		$log = !empty($state['log']);
		$r = SaunaToolsHeater::calc($state);
		$errs = $r['ok'] ? array() : $r['errors'];

		$e = function ($v) {
			return dol_escape_htmltag((string) $v);
		};
		$field = function ($k, $label, $suffix, $errKey) use ($val, $errs, $e) {
			$bad = isset($errs[$errKey]);
			return '<label class="st-in"><span class="st-lab">'.$label.'</span><span class="st-row">'
				.'<input type="text" inputmode="decimal" class="flat maxwidth75" name="st_'.$k.'" value="'.$e(isset($val[$k]) ? $val[$k] : '').'"'
				.($bad ? ' aria-invalid="true"' : '').'> <span class="opacitymedium">'.$suffix.'</span></span></label>';
		};

		$out = '<div class="st st-heater" id="st-heater">';
		$out .= '<form method="GET" action="'.$e($action).'#st-heater" class="st-form">';
		$out .= '<input type="hidden" name="st_go" value="1">';

		// Units and heater type
		$out .= '<div class="st-group"><span class="st-lab">'.$this->t('STUnits').'</span> ';
		$out .= '<label><input type="radio" name="st_u" value="m"'.($ft ? '' : ' checked').'> '.$this->t('STUnitM').'</label> ';
		$out .= '<label><input type="radio" name="st_u" value="ft"'.($ft ? ' checked' : '').'> '.$this->t('STUnitFt').'</label>';
		$out .= ' &nbsp; <span class="st-lab">'.$this->t('STHeater').'</span> ';
		$out .= '<label><input type="radio" name="st_ht" value="electric"'.($heater === 'electric' ? ' checked' : '').'> '.$this->t('STHeaterElectric').'</label> ';
		$out .= '<label><input type="radio" name="st_ht" value="wood"'.($heater === 'wood' ? ' checked' : '').'> '.$this->t('STHeaterWood').'</label>';
		$out .= '<div class="opacitymedium small">'.$this->t('STUnitsHint').'</div></div>';

		// Room size
		$out .= '<fieldset class="st-group"><legend>'.$this->t('STRoom').'</legend><div class="st-grid">';
		foreach (array('l' => array('STLength', 'length'), 'w' => array('STWidth', 'width'), 'h' => array('STHeight', 'height')) as $k => $lk) {
			if ($ft) {
				$out .= '<label class="st-in"><span class="st-lab">'.$this->t($lk[0]).'</span><span class="st-row">'
					.'<input type="text" inputmode="numeric" class="flat width50" name="st_'.$k.'f" value="'.$e($val[$k.'f']).'"'.(isset($errs[$lk[1]]) ? ' aria-invalid="true"' : '').'> ft '
					.'<input type="text" inputmode="numeric" class="flat width50" name="st_'.$k.'i" value="'.$e($val[$k.'i']).'"> in</span></label>';
			} else {
				$out .= $field($k.'m', $this->t($lk[0]), 'm', $lk[1]);
			}
		}
		$out .= '</div></fieldset>';

		// Cold surfaces
		$area = $ft ? 'sq ft' : 'm²';
		$out .= '<fieldset class="st-group"><legend>'.$this->t('STSurfaces').'</legend><div class="st-grid">';
		$out .= $field('g', $this->t('STGlass'), $area, 'glass');
		$out .= $field('s', $this->t('STMasonry'), $area, 'masonry');
		$out .= '</div><div class="opacitymedium small">'.$this->t($ft ? 'STAreaHintFt' : 'STAreaHintM').'</div>';
		$out .= '<label class="st-check"><input type="checkbox" name="st_log" value="1"'.($log ? ' checked' : '').'> '.$this->t('STLog').'</label>';
		$out .= '</fieldset>';
		$out .= '<div class="st-group"><input type="submit" class="button" value="'.$this->t('STSubmit').'"></div>';
		$out .= '</form>';

		// Result
		$out .= '<div class="st-result" role="status">';
		if (!$r['ok']) {
			$out .= '<div class="error"><strong>'.$this->t('STCheckHead').'</strong><ul>';
			foreach ($errs as $f => $msg) {
				$out .= '<li>'.$this->t($this->errorKey($f, $msg)).'</li>';
			}
			$out .= '</ul></div>';
		} else {
			$vol = function ($m3, $cuft) use ($ft) {
				$a = $this->raw('STM3', $this->fmt($m3, 1));
				$b = $this->raw('STCuFt', $this->fmt($cuft, 0));
				return $ft ? $b.' ('.$a.')' : $a.' ('.$b.')';
			};
			$calcVol = $vol($r['calcVolumeM3'], $r['calcVolumeCuFt']);
			$cold = $r['surfaceM2'] > 0;
			if ($heater === 'electric') {
				$out .= '<div class="st-kicker opacitymedium">'.$this->t('STKickerElectric').'</div>';
				$out .= '<div class="st-headline">'.$this->t('STHeadlineKw', $this->fmt($r['kw']['low'], 1), $this->fmt($r['kw']['high'], 1)).'</div>';
				$sub = ($log && $cold) ? 'STSubElectricBoth' : ($log ? 'STSubElectricLog' : ($cold ? 'STSubElectricCold' : 'STSubElectricPlain'));
				$out .= '<p>'.$this->t($sub, $calcVol).'</p>';
			} else {
				$out .= '<div class="st-kicker opacitymedium">'.$this->t('STKickerWood').'</div>';
				$out .= '<div class="st-headline">'.$this->t('STHeadlineWood', $calcVol).'</div>';
				$out .= '<p>'.$this->t('STSubWood', $calcVol).'</p>';
			}

			// Figures
			$out .= '<table class="noborder st-stats"><tr class="liste_titre"><th>'.$this->t('STStatVolume').'</th><th>'.$this->t('STStatSurface').'</th><th>'.$this->t('STStatLog').'</th><th>'.$this->t('STStatCalc').'</th></tr>';
			$out .= '<tr class="oddeven"><td>'.dol_escape_htmltag($vol($r['volumeM3'], $r['volumeCuFt'])).'</td>';
			$out .= '<td>'.($cold ? $this->t('STStatSurfaceAdds', $vol($r['extraM3'], $r['extraCuFt'])) : $this->t('STStatSurfaceNone')).'</td>';
			$out .= '<td>'.($log ? '× 1.5' : $this->t('STNo')).'</td>';
			$out .= '<td><strong>'.dol_escape_htmltag($calcVol).'</strong></td></tr></table>';

			// Notes
			$notes = $this->notes($r, $ft);
			if ($notes) {
				$out .= '<ul class="st-notes">';
				foreach ($notes as $n) {
					$out .= '<li>'.dol_escape_htmltag($n).'</li>';
				}
				$out .= '</ul>';
			}

			// Each maker's rule
			$out .= '<h3>'.$this->t('STRulesHeading').'</h3>';
			$out .= '<table class="noborder st-rules"><tr class="liste_titre"><th>'.$this->t('STRulesColRule').'</th><th>'.$this->t('STRulesColSurface').'</th><th>'.$this->t('STRulesColVolume').'</th></tr>';
			$rules = array('harvia' => array('Harvia', 1.2), 'huum' => array('HUUM', 1.0), 'huumNA' => array($this->raw('STRuleHuumNA'), 1.5));
			foreach ($rules as $k => $rule) {
				$per = $ft ? $this->raw('STPerFt', $this->fmt($rule[1] * SaunaToolsHeater::CUFT_PER_M3 / SaunaToolsHeater::SQFT_PER_M2, 1)) : $this->raw('STPerM', $this->fmt($rule[1], 1));
				$v = $r['byRule'][$k];
				$cell = ($v === null) ? $this->raw('STRuleAsk') : $vol($v, $r['byRuleCuFt'][$k]);
				if ($v !== null && $heater === 'electric') {
					$cell = $this->raw('STRuleKw', $cell, $this->fmt($v, 1));
				}
				$out .= '<tr class="oddeven"><td>'.dol_escape_htmltag($rule[0]).($log && $k === 'harvia' ? ' '.$this->t('STRuleLogSuffix') : '').'</td><td>'.dol_escape_htmltag($per).'</td><td>'.dol_escape_htmltag($cell).'</td></tr>';
			}
			$out .= '</table>';
			$out .= '<p class="opacitymedium small">'.$this->t($log ? 'STRulesNoteLog' : ($cold ? 'STRulesNoteCold' : 'STRulesNoteNone')).'</p>';
			$out .= '<div class="warning">'.$this->t('STWarning').'</div>';
		}
		$out .= '</div>';

		// Method
		$out .= '<details class="st-method"><summary>'.$this->t('STMethodHeading').'</summary><ol>';
		for ($i = 1; $i <= 6; $i++) {
			$out .= '<li>'.$this->t('STMethod'.$i).'</li>';
		}
		$out .= '</ol><p class="opacitymedium small">'.$this->t('STSources').'</p></details>';
		$out .= '</div>';
		return $out;
	}

	/**
	 * Language key for an error message of SaunaToolsHeater::calc().
	 *
	 * @param string $field Field
	 * @param string $msg English message
	 * @return string
	 */
	public function errorKey($field, $msg)
	{
		if (strpos($msg, 'Glass plus stone') === 0) {
			return 'STErrFaces';
		}
		return 'STErr'.(strpos($msg, 'Enter') === 0 ? 'Missing' : 'Range').ucfirst($field);
	}

	/**
	 * Translated notes for a result, in the order of SaunaToolsHeater::calc().
	 *
	 * @param array<string,mixed> $r Result
	 * @param bool $ft Imperial units
	 * @return string[]
	 */
	public function notes($r, $ft)
	{
		$out = array();
		foreach ($r['notes'] as $n) {
			if (preg_match('/^Glass and stone make up (\d+)%/', $n, $m)) {
				$out[] = $this->raw('STNoteSurface', $m[1]);
			} elseif (strpos($n, 'Bare log walls') === 0) {
				$out[] = $this->raw('STNoteLog');
			} elseif (strpos($n, 'A tall ceiling') === 0) {
				$in = $r['input'];
				if ($ft) {
					$out[] = $this->raw('STNoteTallFt', $this->fmt(SaunaToolsHeater::round(SaunaToolsHeater::m3ToCuft($in['length'] * $in['width'] * SaunaToolsHeater::M_PER_FT), 0), 0));
				} else {
					$out[] = $this->raw('STNoteTallM', $this->fmt($in['length'] * $in['width'] * 0.1, 2));
				}
			} else {
				$out[] = $n;
			}
		}
		return $out;
	}

	/**
	 * °F/°C converter: form, result and the table of common readings.
	 *
	 * @param string $action URL of the page the form is sent to
	 * @param bool $table Show the table of common readings
	 * @return string HTML
	 */
	public function temperature($action, $table = true)
	{
		$v = self::q('st_t');
		$from = self::q('st_tf') === 'c' ? 'c' : 'f';
		$e = function ($x) {
			return dol_escape_htmltag((string) $x);
		};
		$out = '<div class="st st-temp" id="st-temp">';
		$out .= '<form method="GET" action="'.$e($action).'#st-temp" class="st-form">';
		$out .= '<input type="hidden" name="tool" value="temperature">';
		$out .= '<label class="st-in"><span class="st-lab">'.$this->t('STTValue').'</span> <input type="text" inputmode="decimal" class="flat maxwidth75" name="st_t" value="'.$e($v).'"></label> ';
		$out .= '<select name="st_tf" class="flat"><option value="f"'.($from === 'f' ? ' selected' : '').'>'.$this->t('STTFromF').'</option><option value="c"'.($from === 'c' ? ' selected' : '').'>'.$this->t('STTFromC').'</option></select> ';
		$out .= '<input type="submit" class="button smallpaddingimp" value="'.$this->t('STTSubmit').'">';
		$out .= '</form>';
		$out .= '<div class="st-result" role="status">';
		if ($v === '') {
			$out .= '<span class="opacitymedium">'.$this->t('STTEmpty').'</span>';
		} else {
			$c = SaunaToolsTemperature::convert($v, $from);
			if (!$c['ok']) {
				$out .= '<div class="error">'.$this->t($c['error'] === 'range' ? 'STTErrRange' : 'STTErrMissing').'</div>';
			} else {
				$a = $this->fmt($c['value'], 1, true).($from === 'f' ? ' °F' : ' °C');
				$b = $this->fmt($c['result'], 1).($from === 'f' ? ' °C' : ' °F');
				$out .= '<div class="st-headline">'.$this->t('STTResult', $a, $b).'</div>';
				$out .= '<div class="opacitymedium small">'.$this->t($from === 'f' ? 'STTFormulaF' : 'STTFormulaC').'</div>';
			}
		}
		$out .= '</div>';
		if ($table) {
			$out .= $this->temperatureTable();
		}
		$out .= '</div>';
		return $out;
	}

	/**
	 * Table of common sauna readings, °F and °C.
	 *
	 * @return string HTML
	 */
	public function temperatureTable()
	{
		$out = '<table class="noborder st-ttable"><caption class="opacitymedium small">'.$this->t('STTTableCaption').'</caption>';
		$out .= '<tr class="liste_titre"><th>°F</th><th>°C</th></tr>';
		foreach (self::TABLE_F as $f) {
			$out .= '<tr class="oddeven"><td>'.$this->fmt($f, 0).'</td><td>'.$this->fmt(SaunaToolsHeater::round(SaunaToolsTemperature::fToC($f), 1), 1).'</td></tr>';
		}
		$out .= '</table>';
		return $out;
	}
}
