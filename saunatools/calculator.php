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
 * \file       calculator.php
 * \ingroup    saunatools
 * \brief      Sauna heater size calculator and °F/°C converter
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
$tmp = empty($_SERVER["SCRIPT_FILENAME"]) ? "" : $_SERVER["SCRIPT_FILENAME"];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

dol_include_once('/saunatools/class/saunatoolsview.class.php');

$langs->loadLangs(array("saunatools@saunatools"));

if (!isModEnabled('saunatools') || !$user->hasRight('saunatools', 'calculator', 'read')) {
	accessforbidden();
}

$tool = GETPOST('tool', 'aZ09');
$view = new SaunaToolsView($langs);
$self = dol_buildpath('/saunatools/calculator.php', 1);

$title = $langs->trans('SaunaToolsHeaterCalculator');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-saunatools page-calculator');

print load_fiche_titre($title, '', 'fa-temperature-high');
print '<div class="fichecenter"><div class="fichetwothirdright">';
print '<div class="opacitymedium">'.$view->t('STIntro').'</div><br>';
print $view->heater($self, getDolGlobalString('SAUNATOOLS_DEFAULT_UNIT', 'm'), getDolGlobalString('SAUNATOOLS_DEFAULT_HEATER', 'electric'));
print '</div><div class="fichethirdleft">';
print load_fiche_titre($langs->trans('SaunaToolsConverter'), '', 'fa-exchange-alt');
print $view->temperature($self, true);
print '</div></div><div class="clearboth"></div>';
print '<br><div class="opacitymedium small">'.$view->t('STCredit').' <a href="https://diveluxsaunahat.com/pages/sauna-tools" target="_blank" rel="noopener">diveluxsaunahat.com/pages/sauna-tools</a></div>';

llxFooter();
$db->close();
