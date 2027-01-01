import assert from 'node:assert/strict';
import fs from 'node:fs';

// Testy statyczne narzędzia etykietowania E3.1 (tools/labeler/index.html):
// komplet klas (region 6 / orientacja 6), klawisze, eksport JSON/CSV, brak zależności sieciowych.
const html = fs.readFileSync(new URL('../tools/labeler/index.html', import.meta.url), 'utf8');

function must(s, label) {
  assert.ok(html.includes(s), 'Brak w labelerze: ' + (label || s));
}

['zeby', 'dziasla', 'gardlo', 'twarz', 'tlo', 'inne'].forEach((s) => must(s, 'region ' + s));
['przod', 'bok_lewy', 'bok_prawy', 'gora', 'dol', 'zgryz'].forEach((s) => must(s, 'orientacja ' + s));
['REGION_KEYS', 'ORIENT_KEYS', 'exportRecords', 'labels-', 'localStorage', 'dp_labeler_v1', 'text/csv', 'frame_t', 'application/json'].forEach((s) => must(s));
assert.ok(!/https?:\/\//.test(html), 'Labeler nie może pobierać niczego z sieci (offline, zero CDN)');
assert.ok(html.includes('dp_labeler_v1'), 'Wersjonowany klucz localStorage');

console.log('Testy E3.1 (labeler) przeszły pomyślnie.');
