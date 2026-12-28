import assert from 'node:assert/strict';
import fs from 'node:fs';

// Test logiki QC (Edge) wyciętej wprost ze snippetu DP-ENGINE-01 — sprawdzamy kod, który trafia na produkcję.
const php = fs.readFileSync(new URL('../snippets/dp-engine-01.php', import.meta.url), 'utf8');
const start = php.indexOf('/* DP-QC-START */');
const end = php.indexOf('/* DP-QC-END */');
assert.ok(start > -1 && end > start, 'Brak bloku DP-QC w snippecie DP-ENGINE-01');

const code = php.slice(start, end);
const dpQcScore = new Function(code + '\nreturn dpQcScore;')();

function image(w, h, fn) {
  const px = new Uint8ClampedArray(w * h * 4);
  for (let y = 0; y < h; y++) {
    for (let x = 0; x < w; x++) {
      const v = fn(x, y);
      const i = (y * w + x) * 4;
      px[i] = v;
      px[i + 1] = v;
      px[i + 2] = v;
      px[i + 3] = 255;
    }
  }
  return px;
}

// 1. Ciemne i za małe zdjęcie → co najmniej 'ciemne' i 'rozdzielczosc'
{
  const qc = dpQcScore(image(320, 240, () => 8), 320, 240);
  assert.equal(qc.ok, false);
  assert.ok(qc.issues.includes('ciemne'));
  assert.ok(qc.issues.includes('rozdzielczosc'));
}

// 2. Płaskie szare zdjęcie → nieostre, bez problemów z jasnością i rozdzielczością
{
  const qc = dpQcScore(image(800, 600, () => 128), 800, 600);
  assert.equal(qc.ok, false);
  assert.deepEqual(qc.issues, ['nieostre']);
}

// 3. Ostra szachownica → QC OK
{
  const qc = dpQcScore(image(800, 600, (x, y) => ((x + y) % 2 ? 255 : 0)), 800, 600);
  assert.equal(qc.ok, true);
  assert.ok(qc.sharpness > 30);
  assert.ok(qc.brightness > 100 && qc.brightness < 155);
}

// 4. Prześwietlone zdjęcie → 'przeswietlone'
{
  const qc = dpQcScore(image(800, 600, () => 250), 800, 600);
  assert.ok(qc.issues.includes('przeswietlone'));
}

// 5. Rozdzielczość liczona z oryginału (próbka QC 640×480, oryginał 320×240)
{
  const qc = dpQcScore(image(640, 480, (x, y) => ((x + y) % 2 ? 255 : 0)), 640, 480, 320, 240);
  assert.ok(qc.issues.includes('rozdzielczosc'));
  assert.equal(qc.ok, false);
}

// 6. Puste dane → brak wyjątku i bezpieczny wynik
{
  const qc = dpQcScore(new Uint8ClampedArray(0), 0, 0);
  assert.equal(qc.ok, false);
  assert.deepEqual(qc.issues, ['brak_danych']);
}

console.log('Testy DP-ENGINE-01 (QC zdjęć) przeszły pomyślnie.');
