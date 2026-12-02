/* Writes the expected answers of the JavaScript original (reference/heater.js, a byte-for-byte
 * copy of the DIVELUX web calculator's sizing logic) as JSON lines, one case per line:
 *   {"fn": "calc" | "num" | "ftInToM" | "mToFtIn" | "sqftToM2" | "fToC" | "cToF", "args": [...], "want": ...}
 * tests/heater_test.php reads them and runs the same input through the PHP port.
 * Run: node tests/make_reference.js > /tmp/sauna_tools_reference.jsonl
 */
'use strict';
const H = require('./reference/heater.js');

const out = [];
const add = (fn, args, want) => out.push(JSON.stringify({ fn, args, want }));
// NaN and Infinity do not survive JSON, so they travel as strings and come back as such.
const enc = (v) => (typeof v === 'number' && !isFinite(v) ? String(v) : v);

/* 1. The grid the web calculator's own test walks through (69,696 rooms). */
for (let L = 0.9; L <= 6.001; L += 0.3)
  for (let W = 0.9; W <= 6.001; W += 0.51)
    for (let Ht = 1.7; Ht <= 3.001; Ht += 0.13)
      for (const glass of [0, 0.5, 2, 6])
        for (const masonry of [0, 3])
          for (const log of [false, true])
            for (const heater of ['electric', 'wood']) {
              const input = { length: L, width: W, height: Ht, glass, masonry, log, heater };
              add('calc', [input], H.calc(input));
            }

/* 2. Manufacturers' worked examples and edge cases, including values typed into a form (strings). */
[
  { length: 2.5, width: 2, height: 2, glass: 1.6 },
  { length: 2.0, width: 2.5, height: 2.3, glass: 0.9 * 2.1, heater: 'wood' },
  { length: 2, width: 1.8, height: 2.2, glass: 1.8 * 2.2 },
  { length: 2.5, width: 2, height: 1.7 },
  { length: 2, width: 2, height: 2, glass: 1, log: true },
  { length: H.ftInToM(6, 0), width: H.ftInToM(5, 0), height: H.ftInToM(7, 0), glass: H.sqftToM2(12) },
  { length: '2,5', width: '2', height: '2' },
  { length: ' 2.4m', width: '2.1 ', height: '2.10', glass: '1,2', masonry: '' },
  { length: '0.9', width: '6', height: '1.7' },
  { length: '0.8999999999', width: '6.0000000009', height: '3.0000000009' },
  { length: '0.8999', width: '2', height: '2' },
  { length: '6.01', width: '2', height: '2' },
  { length: 2, width: 2, height: 2, glass: 40, masonry: 0 },
  { length: 2, width: 2, height: 2, glass: 40.01 },
  { length: 2, width: 2, height: 2, glass: '-0' },
  { length: 1, width: 1, height: 2, glass: 30 },
  { length: 1, width: 1, height: 2, glass: 5, masonry: 5 },
  { length: 0.9, width: 0.9, height: 1.7, glass: 6.66, masonry: 0 },
  {},
  { length: 'abc', width: 2, height: 2 },
  { length: 0.5, width: 2, height: 2 },
  { length: 2, width: 9, height: 2 },
  { length: 2, width: 2, height: 1 },
  { length: 2, width: 2, height: 4 },
  { length: 2, width: 2, height: 2, glass: -1 },
  { length: 2, width: 2, height: 2, masonry: 'x' },
  { length: 'Infinity', width: 2, height: 2 },
  { length: '1e0', width: '2E0', height: '.2e1' },
  { length: '+2', width: '2.', height: '2.3abc' },
  { length: 2, width: 2, height: 2.31, log: 'yes', heater: 'wood' },
  { length: 2, width: 2, height: 2.31, log: '0', heater: 'gas' },
  { length: 2, width: 2, height: 2.31, log: 0, heater: 'electric' },
  { length: 2, width: 2, height: 2.31, log: '' },
  { length: 5.99, width: 5.99, height: 2.99, glass: 39.9, masonry: 39.9, log: true }
].forEach((i) => add('calc', [i], H.calc(i)));

/* 3. Feet and inches as typed into the form (the PHP fragment converts with the same helpers). */
for (let ft = 0; ft <= 20; ft++)
  for (let inch = 0; inch < 12; inch += 0.5) {
    add('ftInToM', [String(ft), String(inch)], H.ftInToM(String(ft), String(inch)));
  }
[['', ''], ['6', ''], ['', '8'], ['6,5', '3'], ['x', '4'], ['7', '11.9']].forEach((a) => add('ftInToM', a, H.ftInToM(a[0], a[1])));
for (let m = 0.85; m <= 6.2; m += 0.0137) add('mToFtIn', [m], H.mToFtIn(m));
for (let a = 0; a <= 430; a += 0.7) add('sqftToM2', [String(a)], H.sqftToM2(String(a)));
['', '12', '12,5', 'abc', '1e2'].forEach((a) => add('sqftToM2', [a], enc(H.sqftToM2(a))));

/* 4. num(): JavaScript parseFloat after the first comma becomes a point. */
['', ' ', '2', '2.5', '2,5', '2,5,1', ' 7ft', 'ft7', '-3', '+3', '.5', '5.', '1e3', '1e', '1e-2x', 'Infinity', '-Infinity',
  'NaN', '0x10', '00012', '1_000', '\t\n 4', ' 3', '１２', 'true', '1.2.3'].forEach((s) => add('num', [s], enc(H.num(s))));

/* 5. Temperature: the converter fragment shows (°F − 32) × 5/9 and °C × 9/5 + 32 rounded to 0.1. */
for (let f = -60; f <= 300; f += 0.5) add('fToC', [f], H.round((f - 32) * 5 / 9, 1));
for (let c = -60; c <= 300; c += 0.5) add('cToF', [c], H.round(c * 9 / 5 + 32, 1));

process.stdout.write(out.join('\n') + '\n');
process.stderr.write(out.length + ' reference cases written\n');
