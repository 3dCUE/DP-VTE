import assert from 'node:assert/strict';
import fs from 'node:fs';

// Testy v0.13 (Etap A): skan twarzy — czyste funkcje dpFaceEval / dpFaceAgg / dpFaceLevel wycięte ze snippetu DP-ENGINE-01.
const php = fs.readFileSync(new URL('../snippets/dp-engine-01.php', import.meta.url), 'utf8');
const start = php.indexOf('/* DP-FACE-START */');
const end = php.indexOf('/* DP-FACE-END */');
assert.ok(start > -1 && end > start, 'Brak bloku DP-FACE w snippecie DP-ENGINE-01');
const code = php.slice(start, end);
const F = new Function(code + '\nreturn { dpFaceEval: dpFaceEval, dpFaceAgg: dpFaceAgg, dpFaceLevel: dpFaceLevel };')();
const dpFaceEval = F.dpFaceEval;
const dpFaceAgg = F.dpFaceAgg;
const dpFaceLevel = F.dpFaceLevel;

// syntetyczna siatka twarzy (478 pkt): oczy 33/263, nos 1, broda 152, kontur policzków/żuchwy + kąciki ust 61/291
function mesh(over) {
  const lm = [];
  for (let i = 0; i < 478; i++) lm.push({ x: 0.5, y: 0.5, z: 0 });
  const base = {
    33: [0.35, 0.40], 263: [0.65, 0.40],
    1: [0.50, 0.52], 168: [0.50, 0.45], 152: [0.50, 0.75],
    234: [0.25, 0.55], 454: [0.75, 0.55],
    93: [0.28, 0.58], 323: [0.72, 0.58],
    132: [0.30, 0.68], 361: [0.70, 0.68],
    58: [0.27, 0.62], 288: [0.73, 0.62],
    172: [0.33, 0.72], 397: [0.67, 0.72],
    136: [0.35, 0.70], 365: [0.65, 0.70],
    150: [0.40, 0.73], 379: [0.60, 0.73],
    149: [0.42, 0.74], 378: [0.58, 0.74],
    176: [0.44, 0.74], 400: [0.56, 0.74],
    148: [0.46, 0.75], 377: [0.54, 0.75],
    61: [0.42, 0.60], 291: [0.58, 0.60],
  };
  Object.entries(base).forEach(([i, p]) => { lm[Number(i)] = { x: p[0], y: p[1], z: 0 }; });
  Object.entries(over || {}).forEach(([i, p]) => { lm[Number(i)] = { x: p[0], y: p[1], z: 0 }; });
  return lm;
}

// 1. Twarz symetryczna, frontalna → asym 0, poziom „brak”
let r = dpFaceEval(mesh(), { task: 'neutral' });
assert.equal(r.ok, true);
assert.equal(r.frontal, true);
assert.equal(r.asym, 0);
assert.equal(r.level, 'brak');
assert.equal(r.side, '');
assert.ok(r.msg.indexOf('symetryczna') > -1);

// 2. Przesunięte punkty policzka/żuchwy po jednej stronie (obrzęk) → asymetria „widoczna”, strona pacjenta R
r = dpFaceEval(mesh({ 234: [0.20, 0.55], 132: [0.25, 0.68] }), { task: 'neutral' });
assert.equal(r.ok, true);
assert.equal(r.frontal, true);
assert.ok(r.asym >= 0.09 && r.asym < 0.12, 'asym ~0.101, jest ' + r.asym);
assert.equal(r.level, 'widoczna');
assert.equal(r.side, 'R');
assert.ok(r.msg.indexOf('prawej') > -1);

// 3. Głowa obrócona (nos przesunięty względem oczu) → brak frontalności, bez oceny
r = dpFaceEval(mesh({ 1: [0.62, 0.52] }), { task: 'neutral' });
assert.equal(r.ok, false);
assert.equal(r.frontal, false);
assert.equal(r.asym, null);
assert.ok(r.msg.indexOf('prosto w kamerę') > -1);

// 4. Brak markerów / za mało punktów → bezpieczny wynik
r = dpFaceEval(null, { task: 'neutral' });
assert.equal(r.ok, false);
assert.equal(r.frontal, false);
assert.ok(r.msg.indexOf('Nie widzę twarzy') > -1);
r = dpFaceEval([{ x: 0.5, y: 0.5 }], { task: 'neutral' });
assert.equal(r.ok, false);

// 5. Zadanie „smile”: symetryczne kąciki ust → 0; przesunięty kącik → „znaczna”
r = dpFaceEval(mesh(), { task: 'smile' });
assert.equal(r.ok, true);
assert.equal(r.task, 'smile');
assert.equal(r.level, 'brak');
r = dpFaceEval(mesh({ 61: [0.38, 0.60] }), { task: 'smile' });
assert.equal(r.ok, true);
assert.equal(r.asym, 0.2);
assert.equal(r.level, 'znaczna');
assert.equal(r.side, 'R');

// 6. Agregacja próbek: mediana + strona większościowa; śmieci pomijane
let agg = dpFaceAgg([
  { ok: true, frontal: true, asym: 0.06, side: 'R' },
  { ok: true, frontal: true, asym: 0.08, side: 'R' },
  { ok: false, frontal: false, asym: null, side: '' },
  { ok: true, frontal: false, asym: 0.5, side: 'L' },
], 'neutral');
assert.equal(agg.task, 'neutral');
assert.equal(agg.asym, 0.07);
assert.equal(agg.level, 'widoczna');
assert.equal(agg.side, 'R');
assert.equal(agg.n, 2);
agg = dpFaceAgg([{ ok: true, frontal: true, asym: 0.03, side: 'L' }, { ok: true, frontal: true, asym: 0.05, side: 'L' }, { ok: true, frontal: true, asym: 0.09, side: 'L' }], 'smile');
assert.equal(agg.task, 'smile');
assert.equal(agg.asym, 0.05);
assert.equal(agg.level, 'widoczna');
assert.equal(dpFaceAgg([], 'neutral'), null);
assert.equal(dpFaceAgg(null, 'neutral'), null);

// 7. Progi poziomów
assert.equal(dpFaceLevel(0.049), 'brak');
assert.equal(dpFaceLevel(0.05), 'widoczna');
assert.equal(dpFaceLevel(0.119), 'widoczna');
assert.equal(dpFaceLevel(0.12), 'znaczna');
assert.equal(dpFaceLevel(null), '');

// 8. v0.13.3: kadrowanie (elipsa) — bbox 478 pkt → frame.fit / frame.move
function moveMesh(fn) {
  const lm = mesh();
  for (let i = 0; i < lm.length; i++) { const p = fn(lm[i].x, lm[i].y); lm[i] = { x: p.x, y: p.y, z: 0 }; }
  return lm;
}
let fr = dpFaceEval(mesh(), { task: 'neutral' });
assert.equal(fr.frame.fit, true);
assert.equal(fr.frame.move, '');
fr = dpFaceEval(moveMesh((x, y) => ({ x: 0.5 + (x - 0.5) * 0.5, y: 0.5 + (y - 0.5) * 0.5 })), { task: 'neutral' });
assert.equal(fr.frame.move, 'closer');
assert.ok(fr.msg.indexOf('Przybliż telefon') > -1);
fr = dpFaceEval(moveMesh((x, y) => ({ x: x - 0.15, y: y })), { task: 'neutral' });
assert.equal(fr.frame.move, 'left');
assert.ok(fr.msg.indexOf('w lewo') > -1);
fr = dpFaceEval(moveMesh((x, y) => ({ x: x + 0.15, y: y })), { task: 'neutral' });
assert.equal(fr.frame.move, 'right');
fr = dpFaceEval(moveMesh((x, y) => ({ x: x, y: y - 0.30 })), { task: 'neutral' });
assert.equal(fr.frame.move, 'up');
assert.ok(fr.msg.indexOf('Podnieś telefon') > -1);
fr = dpFaceEval(moveMesh((x, y) => ({ x: x, y: y + 0.30 })), { task: 'neutral' });
assert.equal(fr.frame.move, 'down');

console.log('Testy v0.13 (skan twarzy: dpFaceEval/dpFaceAgg/dpFaceLevel) przeszły pomyślnie.');
