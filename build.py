#!/usr/bin/env python3
"""Builds dist/module_saunatools-<version>.zip: copies the language files from _build/ (adding the
Module/Permission keys for the module number), COPYING, and zips saunatools/ at the root of the archive."""
import os, re, shutil, zipfile, hashlib
R = os.path.dirname(os.path.abspath(__file__)); M = os.path.join(R, 'saunatools')
desc = open(os.path.join(M, 'core/modules/modSaunaTools.class.php')).read()
num = re.search(r'\$this->numero = (\d+);', desc).group(1)
ver = re.search(r"\$this->version = '([^']+)';", desc).group(1)
for f in sorted(os.listdir(os.path.join(R, '_build'))):
    if not f.endswith('.lang'):
        continue
    code = f[:-5]; s = open(os.path.join(R, '_build', f), encoding='utf-8').read()
    kv = dict((l.split('=', 1)[0].strip(), l.split('=', 1)[1].strip()) for l in s.splitlines() if '=' in l and not l.startswith('#'))
    perm = {'en_US': 'Use the sauna heater calculator and temperature converter', 'fr_FR': 'Utiliser le calculateur de poêle de sauna et le convertisseur de température',
            'de_DE': 'Saunaofen-Rechner und Temperatur-Umrechner verwenden', 'es_ES': 'Usar la calculadora de estufa de sauna y el conversor de temperatura',
            'it_IT': 'Usare il calcolatore della stufa per sauna e il convertitore di temperatura'}[code]
    extra = '\n# Module number %s\nModule%sName = %s\nModule%sDesc = %s\nPermission%s01 = %s\n' % (num, num, kv['ModuleSaunaToolsName'], num, kv['SaunaToolsDescription'], num, perm)
    os.makedirs(os.path.join(M, 'langs', code), exist_ok=True)
    open(os.path.join(M, 'langs', code, 'saunatools.lang'), 'w', encoding='utf-8').write(s.rstrip('\n') + '\n' + extra)
shutil.copy('/usr/share/common-licenses/GPL-3', os.path.join(M, 'COPYING'))
os.makedirs(os.path.join(R, 'dist'), exist_ok=True)
out = os.path.join(R, 'dist', 'module_saunatools-%s.zip' % ver)
if os.path.exists(out):
    os.remove(out)
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
    for root, dirs, files in os.walk(M):
        dirs.sort()
        for fn in sorted(files):
            p = os.path.join(root, fn); arc = os.path.relpath(p, R)
            zi = zipfile.ZipInfo(arc, date_time=(2026, 12, 2, 0, 0, 0)); zi.compress_type = zipfile.ZIP_DEFLATED
            zi.external_attr = 0o644 << 16
            z.writestr(zi, open(p, 'rb').read())
print(out, hashlib.sha256(open(out, 'rb').read()).hexdigest())
