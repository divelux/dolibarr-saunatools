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
 * \file    admin/setup.php
 * \ingroup saunatools
 * \brief   Sauna Tools setup page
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

require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";
dol_include_once('/saunatools/lib/saunatools.lib.php');

$langs->loadLangs(array("admin", "saunatools@saunatools"));

if (!$user->admin) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');

if ($action == 'update') {
	$unit = GETPOST('SAUNATOOLS_DEFAULT_UNIT', 'aZ09') === 'ft' ? 'ft' : 'm';
	$heater = GETPOST('SAUNATOOLS_DEFAULT_HEATER', 'aZ09') === 'wood' ? 'wood' : 'electric';
	$r1 = dolibarr_set_const($db, 'SAUNATOOLS_DEFAULT_UNIT', $unit, 'chaine', 0, '', $conf->entity);
	$r2 = dolibarr_set_const($db, 'SAUNATOOLS_DEFAULT_HEATER', $heater, 'chaine', 0, '', $conf->entity);
	if ($r1 > 0 && $r2 > 0) {
		setEventMessages($langs->trans("SetupSaved"), null, 'mesgs');
	} else {
		setEventMessages($langs->trans("Error"), null, 'errors');
	}
	header("Location: ".$_SERVER["PHP_SELF"]);
	exit;
}

$title = "SaunaToolsSetup";
llxHeader('', $langs->trans($title), '', '', 0, 0, '', '', '', 'mod-saunatools page-admin');

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($langs->trans($title), $linkback, 'title_setup');

$head = saunatoolsAdminPrepareHead();
print dol_get_fiche_head($head, 'settings', $langs->trans($title), -1, 'fa-temperature-high');

$unit = getDolGlobalString('SAUNATOOLS_DEFAULT_UNIT', 'm');
$heater = getDolGlobalString('SAUNATOOLS_DEFAULT_HEATER', 'electric');

print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td>'.$langs->trans("Parameter").'</td><td>'.$langs->trans("Value").'</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("STSetupUnit").'</td><td><select class="flat" name="SAUNATOOLS_DEFAULT_UNIT">';
print '<option value="m"'.($unit === 'ft' ? '' : ' selected').'>'.$langs->trans("STUnitM").'</option>';
print '<option value="ft"'.($unit === 'ft' ? ' selected' : '').'>'.$langs->trans("STUnitFt").'</option>';
print '</select></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans("STSetupHeater").'</td><td><select class="flat" name="SAUNATOOLS_DEFAULT_HEATER">';
print '<option value="electric"'.($heater === 'wood' ? '' : ' selected').'>'.$langs->trans("STHeaterElectric").'</option>';
print '<option value="wood"'.($heater === 'wood' ? ' selected' : '').'>'.$langs->trans("STHeaterWood").'</option>';
print '</select></td></tr>';
print '</table>';
print '<div class="center"><input type="submit" class="button button-save" value="'.$langs->trans("Save").'"></div>';
print '</form>';

print '<br><div class="opacitymedium">'.$langs->trans("STSetupWidgetHint").'</div>';

print dol_get_fiche_end();

llxFooter();
$db->close();
