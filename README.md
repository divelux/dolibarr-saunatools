# Sauna Tools for Dolibarr

A small free module for sauna, spa and wellness businesses that run on Dolibarr ERP & CRM.

- **Sauna heater size calculator** (top menu "Sauna tools"): enter the inside length, width and ceiling height of a hot room, the glass and stone areas with no insulation behind them, and whether the walls are bare log. You get the room volume, the calculated volume and, for an electric heater, a power range in kW; for a wood-burning stove, the volume to shop by. The rules are the heater makers' own published sizing guidance (Harvia: 1 kW per m³, 1.2 m³ per m² of cold surface, log walls × 1.5; HUUM: 1.0 and 1.5 m³ per m²), shown side by side. Metric or feet and inches.
- **°F / °C converter** with a table of common sauna thermometer readings.
- **Dashboard widget** "Sauna tools": quick converter, common readings and a link to the calculator.
- Setup page: units and heater type the calculator opens with.
- Languages: English, French, German, Spanish, Italian. No database tables, no cookies, no external requests, no JavaScript needed.

The calculator gives a rule-of-thumb estimate. Always confirm with the heater manufacturer and a licensed electrician.

## Install

Home - Setup - Modules/Applications - Deploy/install external app/module, upload `module_saunatools-x.y.z.zip`, then enable "Sauna Tools". Tested with Dolibarr 20.0.4 (PHP 8.2) and 24.0.4 (PHP 8.5).

## About

Module number 493321 (range 493321-493330 reserved for DIVELUX on the Dolibarr wiki). Made by DIVELUX, a small family brand in Irvine, California that makes handmade wool sauna hats. The code was written with the help of an AI coding assistant; the calculation is a line-by-line port of our JavaScript calculator and a test compares the two on 72,726 cases.

More free sauna tools: https://diveluxsaunahat.com/pages/sauna-tools

License: GNU GPL v3 or later (see COPYING). Support: none promised; questions in English through the contact page of the website above.

## Repository layout

- `saunatools/` — the module (this folder is the root of the zip package)
- `_build/*.lang` — language sources; `python3 build.py` copies them into the module, adds COPYING and writes `dist/module_saunatools-<version>.zip`
- `tests/run.sh` — compares the PHP calculator with the JavaScript original (`tests/reference/heater.js`) on 72,726 cases
- `tests/e2e.sh [image tag] [screenshots dir]` — starts Dolibarr + MariaDB in docker, deploys the zip with the compliance check, and checks the calculator, converter, translations, setup page, widget and disabling (32 checks)
- `screenshots/` — Dolibarr 24.0.4
