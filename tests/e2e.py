#!/usr/bin/env python3
"""End-to-end check of module_saunatools in a running Dolibarr (see tests/e2e.sh).

  python3 tests/e2e.py <base url> <admin login> <admin password> <zip> [screenshots dir]

Deploys the zip with "Deploy/install external app/module" (compliance check on), enables the module and
checks the calculator, the converter, translations, the setup page, the home widget, escaping, and disabling.
"""
import re, sys, os, html
import requests

B, LOGIN, PW, ZIP = sys.argv[1:5]
SHOTS = sys.argv[5] if len(sys.argv) > 5 else ''
S = requests.Session()
ok = 0
fail = 0


def check(cond, what):
    global ok, fail
    if cond:
        ok += 1
        print('  ok  ', what)
    else:
        fail += 1
        print('  FAIL', what)


def token(text):
    m = re.search(r'name="token" value="([^"]+)"', text)
    return m.group(1) if m else ''


def text(h):
    h = re.sub(r'<script.*?</script>|<style.*?</style>', '', h, flags=re.S)
    return html.unescape(re.sub(r'\s+', ' ', re.sub('<[^>]+>', ' ', h)))


r = S.get(B + '/index.php')
r = S.post(B + '/index.php?mainmenu=home', data={'token': token(r.text), 'actionlogin': 'login', 'loginfunction': 'loginfunction', 'username': LOGIN, 'password': PW})
check('logout' in r.text.lower(), 'admin login')

# 1. Deploy with the compliance check
r = S.get(B + '/admin/modules.php?mode=deploy')
with open(ZIP, 'rb') as f:
    r = S.post(B + '/admin/modules.php', data={'token': token(r.text), 'action': 'install', 'mode': 'deploy', 'checkforcompliance': 'on', 'send': 'Upload'},
               files={'fileinstall': (os.path.basename(ZIP), f, 'application/zip')})
m = re.search(r'Module deployment is finished[^"]*|"[^"]*(?:Error|error)[^"]*", "error"', r.text)
print('   deploy message:', m.group(0)[:200] if m else '-')
check(m is not None and m.group(0).startswith('Module deployment is finished'), 'deploy through "Deploy/install external app/module" with compliance check')

# 2. Enable
r = S.get(B + '/admin/modules.php?mode=commonkanban')
r = S.get(B + '/admin/modules.php', params={'action': 'set', 'value': 'modSaunaTools', 'token': token(r.text), 'mode': 'commonkanban'})
r = S.get(B + '/admin/modules.php?mode=common&search_keyword=sauna')
check('Sauna Tools' in text(r.text), 'module listed as "Sauna Tools"')
check(S.get(B + '/custom/saunatools/calculator.php').status_code == 200, 'module enabled')

calc = B + '/custom/saunatools/calculator.php'

# 3. Calculator
r = S.get(calc)
t = text(r.text)
check(r.status_code == 200 and 'Sauna heater size calculator' in t, 'calculator page opens')
check('Enter the room size' not in t and 'kW' in t, 'default room gives a result')
r = S.get(calc, params={'st_go': 1, 'st_u': 'm', 'st_ht': 'electric', 'st_lm': '2.5', 'st_wm': '2', 'st_hm': '1.7', 'st_g': '0', 'st_s': '0'})
t = text(r.text)
check('6.0 to 8.5 kW' in t, "Harvia's worked example 8.5 m³ -> 6.0 to 8.5 kW")
r = S.get(calc, params={'st_go': 1, 'st_u': 'm', 'st_ht': 'electric', 'st_lm': '2.5', 'st_wm': '2', 'st_hm': '2', 'st_g': '1.6', 'st_s': '0'})
t = text(r.text)
check('11.9 m³' in t, 'Harvia L30 example: 11.9 m³ calculated volume')
check('Harvia' in t and 'HUUM, North American sheet' in t, 'table of the three rules')
r = S.get(calc, params={'st_go': 1, 'st_u': 'ft', 'st_ht': 'electric', 'st_lf': '6', 'st_li': '0', 'st_wf': '5', 'st_wi': '0', 'st_hf': '7', 'st_hi': '0', 'st_g': '12', 'st_s': '0'})
t = text(r.text)
check('cu ft' in t and 'kW' in t and 'Electric heater for this room' in t, 'feet and inches room')
r = S.get(calc, params={'st_go': 1, 'st_u': 'm', 'st_ht': 'wood', 'st_lm': '2', 'st_wm': '2.5', 'st_hm': '2.3', 'st_g': '1.89', 'st_s': '0'})
t = text(r.text)
check('A stove for' in t and 'kW at 1 kW' not in t, 'wood stove: volume only, no kW')
r = S.get(calc, params={'st_go': 1, 'st_u': 'm', 'st_ht': 'electric', 'st_lm': '', 'st_wm': '2', 'st_hm': '4'})
t = text(r.text)
check('Enter the length.' in t and 'Check the height' in t, 'missing and out-of-range values are reported')
check('aria-invalid="true"' in r.text, 'invalid fields are marked')
r = S.get(calc, params={'st_go': 1, 'st_u': 'm', 'st_lm': '2', 'st_wm': '2', 'st_hm': '2', 'st_log': '1'})
t = text(r.text)
check('multiplied by 1.5' in t and 'ask the maker' in t, 'log walls: note and no HUUM guess')
r = S.get(calc, params={'st_go': 1, 'st_u': 'm', 'st_lm': '"><b>x</b>', 'st_wm': '2', 'st_hm': '2'})
check('<b>x</b>' not in r.text, 'input is escaped')

# 4. Converter
r = S.get(calc, params={'tool': 'temperature', 'st_t': '180', 'st_tf': 'f'})
t = text(r.text)
check('180 °F is 82.2 °C' in t, '180 °F -> 82.2 °C')
r = S.get(calc, params={'tool': 'temperature', 'st_t': '80', 'st_tf': 'c'})
check('80 °C is 176.0 °F' in text(r.text), '80 °C -> 176.0 °F')
r = S.get(calc, params={'tool': 'temperature', 'st_t': '400', 'st_tf': 'c'})
check('between -60 and 300' in text(r.text), 'converter range error')
check('°F' in t and '93.3' in t, 'table of common readings (200 °F = 93.3 °C)')

# 5. Translations
for lang, needle in (('fr_FR', '6,0 à 8,5 kW'), ('de_DE', '6,0 bis 8,5 kW'), ('es_ES', 'De 6,0 a 8,5 kW'), ('it_IT', 'Da 6,0 a 8,5 kW')):
    r = S.get(calc, params={'lang': lang, 'st_go': 1, 'st_u': 'm', 'st_lm': '2,5', 'st_wm': '2', 'st_hm': '1,7'})
    t = text(r.text)
    check(needle in t, '%s result "%s"' % (lang, needle))
S.get(B + '/index.php', params={'lang': 'en_US'})

# 6. Setup page
r = S.get(B + '/custom/saunatools/admin/setup.php')
check('Units the calculator opens with' in text(r.text), 'setup page opens')
r = S.post(B + '/custom/saunatools/admin/setup.php', data={'token': token(r.text), 'action': 'update', 'SAUNATOOLS_DEFAULT_UNIT': 'ft', 'SAUNATOOLS_DEFAULT_HEATER': 'wood'})
r = S.get(calc)
check('name="st_lf"' in r.text and 'value="wood" checked' in r.text, 'setup: calculator opens in feet with a wood stove')
r = S.get(B + '/custom/saunatools/admin/setup.php')
S.post(B + '/custom/saunatools/admin/setup.php', data={'token': token(r.text), 'action': 'update', 'SAUNATOOLS_DEFAULT_UNIT': 'm', 'SAUNATOOLS_DEFAULT_HEATER': 'electric'})
r = S.get(B + '/custom/saunatools/admin/about.php')
check('GNU GPL v3' in text(r.text), 'about page opens')

# 7. Home widget and menu
r = S.get(B + '/index.php?mainmenu=home')
t = text(r.text)
check('Sauna tools' in t and 'st-box-form' in r.text, 'home page shows the "Sauna tools" widget')
check('193.0' not in t and ('82.2 °C' in t or '82,2 °C' in t), 'widget lists common readings')
check('mainmenu=saunatools' in r.text, 'top menu entry')

if SHOTS:
    from playwright.sync_api import sync_playwright
    os.makedirs(SHOTS, exist_ok=True)
    with sync_playwright() as p:
        b = p.chromium.launch()
        ctx = b.new_context(viewport={'width': 1366, 'height': 900}, device_scale_factor=1)
        ctx.add_cookies([{'name': c.name, 'value': c.value, 'domain': '127.0.0.1', 'path': c.path or '/'} for c in S.cookies])
        pg = ctx.new_page()
        pg.goto(calc + '?st_go=1&st_u=m&st_ht=electric&st_lm=2.4&st_wm=2&st_hm=2.1&st_g=1.4&st_s=0&st_t=180&st_tf=f')
        pg.screenshot(path=os.path.join(SHOTS, 'calculator-metric.png'), full_page=True)
        pg.goto(calc + '?st_go=1&st_u=ft&st_ht=electric&st_lf=7&st_li=0&st_wf=6&st_wi=0&st_hf=7&st_hi=0&st_g=12&st_s=0')
        pg.screenshot(path=os.path.join(SHOTS, 'calculator-feet.png'), full_page=True)
        pg.goto(calc + '?lang=fr_FR&st_go=1&st_u=m&st_ht=wood&st_lm=2,5&st_wm=2,2&st_hm=2,2&st_log=1')
        pg.screenshot(path=os.path.join(SHOTS, 'calculator-wood-fr.png'), full_page=True)
        pg.goto(B + '/index.php?mainmenu=home&lang=en_US')
        pg.screenshot(path=os.path.join(SHOTS, 'home-widget.png'), full_page=False)
        pg.goto(B + '/custom/saunatools/admin/setup.php')
        pg.screenshot(path=os.path.join(SHOTS, 'setup.png'), full_page=False)
        b.close()
    print('   screenshots in', SHOTS)

# 8. Disable
r = S.get(B + '/admin/modules.php?mode=commonkanban')
S.get(B + '/admin/modules.php', params={'action': 'reset', 'confirm': 'yes', 'value': 'modSaunaTools', 'token': token(r.text), 'mode': 'commonkanban'})
r = S.get(calc)
check(r.status_code == 403 or 'Access denied' in text(r.text) or 'not allowed' in text(r.text).lower(), 'disabled module: calculator is refused')
r = S.get(B + '/index.php?mainmenu=home')
check('st-box-form' not in r.text, 'disabled module: widget gone')
# and on again, to leave it installed
r = S.get(B + '/admin/modules.php?mode=commonkanban')
S.get(B + '/admin/modules.php', params={'action': 'set', 'value': 'modSaunaTools', 'token': token(r.text), 'mode': 'commonkanban'})
check(S.get(calc).status_code == 200, 'enabled again')

print('%d ok, %d failed' % (ok, fail))
print('ALL OK' if not fail else 'FAILED')
sys.exit(1 if fail else 0)
