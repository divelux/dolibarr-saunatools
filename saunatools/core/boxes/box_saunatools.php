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
 * \file       core/boxes/box_saunatools.php
 * \ingroup    saunatools
 * \brief      Dashboard widget: sauna °F/°C converter, common readings and a link to the heater calculator
 */

include_once DOL_DOCUMENT_ROOT."/core/boxes/modules_boxes.php";
dol_include_once('/saunatools/class/saunatoolsview.class.php');


/**
 * Widget "Sauna tools"
 */
class box_saunatools extends ModeleBoxes
{
	/** @var string */
	public $boxcode = "saunatools";

	/** @var string */
	public $boximg = "fa-temperature-high";

	/** @var string */
	public $boxlabel = "SaunaToolsWidget";

	/** @var string */
	public $lang = "saunatools@saunatools";

	/** @var string[] */
	public $depends = array("saunatools");

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 * @param string $param More parameters
	 */
	public function __construct($db, $param = '')
	{
		global $user;

		$this->db = $db;
		$this->param = $param;
		$this->hidden = !$user->hasRight('saunatools', 'calculator', 'read');
	}

	/**
	 * Load data into info_box_contents array to show the widget.
	 *
	 * @param int $max Unused
	 * @return void
	 */
	public function loadBox($max = 5)
	{
		global $langs;

		$langs->loadLangs(array("saunatools@saunatools"));
		$view = new SaunaToolsView($langs);
		$url = dol_buildpath('/saunatools/calculator.php', 1);

		$this->info_box_head = array(
			'text' => $langs->trans("SaunaToolsWidget"),
			'sublink' => $url,
			'subpicto' => 'fa-calculator',
			'subtext' => $langs->trans("SaunaToolsHeaterCalculator"),
			'limit' => 0,
		);

		$form = '<form method="GET" action="'.dol_escape_htmltag($url).'#st-temp" class="st-box-form">'
			.'<input type="hidden" name="tool" value="temperature">'
			.'<input type="text" inputmode="decimal" class="flat width50" name="st_t" placeholder="180" aria-label="'.$view->t('STTValue').'"> '
			.'<select name="st_tf" class="flat"><option value="f">'.$view->t('STTFromF').'</option><option value="c">'.$view->t('STTFromC').'</option></select> '
			.'<input type="submit" class="button smallpaddingimp" value="'.$view->t('STTSubmit').'">'
			.'</form>';

		$line = 0;
		$this->info_box_contents[$line][0] = array('td' => 'colspan="4"', 'text' => $form, 'asis' => 1);
		$line++;

		// Common readings, two pairs per line
		$pairs = array();
		foreach (array(160, 175, 180, 190, 195, 200) as $f) {
			$pairs[] = array($view->fmt($f, 0).' °F', $view->fmt(SaunaToolsHeater::round(SaunaToolsTemperature::fToC($f), 1), 1).' °C');
		}
		for ($k = 0; $k < count($pairs); $k += 2) {
			$col = 0;
			foreach (array($pairs[$k], isset($pairs[$k + 1]) ? $pairs[$k + 1] : null) as $p) {
				if ($p === null) {
					continue;
				}
				$this->info_box_contents[$line][$col++] = array('td' => 'class="nowraponall"', 'text' => $p[0]);
				$this->info_box_contents[$line][$col++] = array('td' => 'class="nowraponall right"', 'text' => $p[1]);
			}
			$line++;
		}

		$this->info_box_contents[$line][0] = array(
			'td' => 'colspan="4" class="small"',
			'text' => '<a href="'.dol_escape_htmltag($url).'">'.$view->t('STBoxHeaterLink').'</a>',
			'asis' => 1,
		);
	}

	/**
	 * Show the widget
	 *
	 * @param array<array{text?:string,sublink?:string,subpicto:?string,nbcol?:int,limit?:int,subclass?:string,graph?:string}>|null $head Array with properties of box title
	 * @param array<array<array{tr?:string,td?:string,target?:string,text?:string,text2?:string,textnoformat?:string,tooltip?:string,logo?:string,url?:string,maxlength?:string}>>|null $contents Array with properties of box lines
	 * @param int<0,1> $nooutput No print, only return string
	 * @return string
	 */
	public function showBox($head = null, $contents = null, $nooutput = 0)
	{
		return parent::showBox($this->info_box_head, $this->info_box_contents, $nooutput);
	}
}
