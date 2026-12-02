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
 * \defgroup   saunatools     Module Sauna Tools
 * \brief      Sauna heater size calculator and °F/°C converter, with a dashboard widget.
 * \file       core/modules/modSaunaTools.class.php
 * \ingroup    saunatools
 * \brief      Description and activation file for module Sauna Tools
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';


/**
 *  Description and activation class for module Sauna Tools
 */
class modSaunaTools extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $conf;

		$this->db = $db;

		// Id reserved on https://wiki.dolibarr.org/index.php?title=List_of_modules_id
		$this->numero = 493321;
		$this->rights_class = 'saunatools';
		$this->family = "other";
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = "SaunaToolsDescription";
		$this->descriptionlong = "SaunaToolsDescriptionLong";
		$this->editor_name = 'DIVELUX';
		$this->editor_url = 'https://diveluxsaunahat.com/pages/sauna-tools';
		$this->version = '1.0.0';
		$this->url_last_version = '';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'fa-temperature-high';

		$this->module_parts = array(
			'triggers' => 0,
			'login' => 0,
			'substitutions' => 0,
			'menus' => 0,
			'tpl' => 0,
			'barcode' => 0,
			'models' => 0,
			'printing' => 0,
			'theme' => 0,
			'css' => array('/saunatools/css/saunatools.css'),
			'js' => array(),
			'hooks' => array(),
			'moduleforexternal' => 0,
		);

		$this->dirs = array();
		$this->config_page_url = array("setup.php@saunatools");
		$this->hidden = false;
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array("saunatools@saunatools");
		$this->phpmin = array(7, 4);
		$this->need_dolibarr_version = array(20, 0);
		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();

		// Constants: name, type, value, description, visible, entity ('current' or 'allentities'), delete on unactive
		$this->const = array(
			1 => array('SAUNATOOLS_DEFAULT_UNIT', 'chaine', 'm', 'Units the calculator opens with (m or ft)', 0, 'current', 1),
			2 => array('SAUNATOOLS_DEFAULT_HEATER', 'chaine', 'electric', 'Heater the calculator opens with (electric or wood)', 0, 'current', 1),
		);

		if (!isModEnabled("saunatools")) {
			$conf->saunatools = new stdClass();
			$conf->saunatools->enabled = 0;
		}

		$this->tabs = array();
		$this->dictionaries = array();

		// Dashboard widget
		$this->boxes = array(
			0 => array(
				'file' => 'box_saunatools.php@saunatools',
				'note' => 'Sauna °F/°C converter and heater calculator link',
				'enabledbydefaulton' => 'Home',
			),
		);

		$this->cronjobs = array();

		// Permissions
		$this->rights = array();
		$this->rights[0][0] = $this->numero.'01';
		$this->rights[0][1] = 'Use the sauna heater calculator and temperature converter';
		$this->rights[0][2] = 'r';
		$this->rights[0][3] = 1; // given to all new users by default
		$this->rights[0][4] = 'calculator';
		$this->rights[0][5] = 'read';

		// Menus
		$this->menu = array();
		$r = 0;
		$this->menu[$r++] = array(
			'fk_menu' => '',
			'type' => 'top',
			'titre' => 'SaunaToolsMenu',
			'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth valignmiddle"'),
			'mainmenu' => 'saunatools',
			'leftmenu' => '',
			'url' => '/saunatools/calculator.php',
			'langs' => 'saunatools@saunatools',
			'position' => 1000 + $r,
			'enabled' => "isModEnabled('saunatools')",
			'perms' => '$user->hasRight("saunatools", "calculator", "read")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=saunatools',
			'type' => 'left',
			'titre' => 'SaunaToolsHeaterCalculator',
			'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth valignmiddle paddingright"'),
			'mainmenu' => 'saunatools',
			'leftmenu' => 'saunatools_heater',
			'url' => '/saunatools/calculator.php',
			'langs' => 'saunatools@saunatools',
			'position' => 1000 + $r,
			'enabled' => "isModEnabled('saunatools')",
			'perms' => '$user->hasRight("saunatools", "calculator", "read")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=saunatools',
			'type' => 'left',
			'titre' => 'SaunaToolsConverter',
			'prefix' => img_picto('', 'fa-exchange-alt', 'class="pictofixedwidth valignmiddle paddingright"'),
			'mainmenu' => 'saunatools',
			'leftmenu' => 'saunatools_converter',
			'url' => '/saunatools/calculator.php?tool=temperature',
			'langs' => 'saunatools@saunatools',
			'position' => 1000 + $r,
			'enabled' => "isModEnabled('saunatools')",
			'perms' => '$user->hasRight("saunatools", "calculator", "read")',
			'target' => '',
			'user' => 0,
		);
	}

	/**
	 * Function called when module is enabled.
	 *
	 * @param      string  $options    Options when enabling module ('', 'noboxes')
	 * @return     int<-1,1>           1 if OK, <=0 if KO
	 */
	public function init($options = '')
	{
		$this->remove($options);
		$sql = array();
		return $this->_init($sql, $options);
	}

	/**
	 * Function called when module is disabled.
	 *
	 * @param      string	$options    Options when disabling module ('', 'noboxes')
	 * @return     int<-1,1>            1 if OK, <=0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
