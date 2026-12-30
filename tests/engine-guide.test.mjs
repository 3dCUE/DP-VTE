import assert from 'node:assert/strict';
import fs from 'node:fs';

// Testy E3-G: asystent kadru — czysta funkcja dpGuideEval wycięta wprost ze snippetu DP-ENGINE-01.
const php = fs.readFileSync(new URL('../snippets/dp-engine-01.php', import.meta.url), 'utf8');
const start = php.indexOf('/* DP-GUIDE-START */');
const end = php.indexOf('/* DP-GUIDE-END */');
assert.ok(start > -1 && end > start, 'Brak bloku DP-GUIDE w snippecie DP-ENGINE-01');
const code = php.slice(start, end);
const dpGuideEval = new Function(code + '\nreturn dpGuideEval;')();

// syntetyczna siatka twarzy (478 pkt); nadpisujemy tylko potrzebne punkty: 61/291 = kąciki ust, 13/14 = wargi wewnętrzne
function mesh(over) {
  const lm = [];
  for (let i = 0; i < 478; i++) lm.push({ x: 0.5, y: 0.5 });
  Object.entries(over).forEach(([i, p]) => { lm[Number(i)] = { x: p[0], y: p[1] }; });
  return lm;
}
const centered = () => mesh({ 61: [0.40, 0.55], 291: [0.60, 0.55], 13: [0.50, 0.52], 14: [0.50, 0.58] });

// 1. Poprawny kadr: usta w środku, otwarte, szerokość OK → ok
let r = dpGuideEval(centered(), { luma: 120, toothRatio: 0.05 }, 0);
assert.equal(r.ok, true);
assert.equal(r.state, 'ok');

// 2. Usta zamknięte → open_mouth
r = dpGuideEval(mesh({ 61: [0.40, 0.55], 291: [0.60, 0.55], 13: [0.50, 0.52], 14: [0.50, 0.535] }), { luma: 120 }, 0);
assert.equal(r.state, 'open_mouth');

// 3. Usta za bardzo po prawej / po lewej → move_right / move_left
r = dpGuideEval(mesh({ 61: [0.65, 0.55], 291: [0.85, 0.55], 13: [0.75, 0.52], 14: [0.75, 0.58] }), { luma: 120 }, 0);
assert.equal(r.state, 'move_right');
r = dpGuideEval(mesh({ 61: [0.15, 0.55], 291: [0.35, 0.55], 13: [0.25, 0.52], 14: [0.25, 0.58] }), { luma: 120 }, 0);
assert.equal(r.state, 'move_left');

// 4. Usta nisko / wysoko → move_down / move_up
r = dpGuideEval(mesh({ 61: [0.40, 0.80], 291: [0.60, 0.80], 13: [0.50, 0.78], 14: [0.50, 0.83] }), { luma: 120 }, 0);
assert.equal(r.state, 'move_down');
r = dpGuideEval(mesh({ 61: [0.40, 0.20], 291: [0.60, 0.20], 13: [0.50, 0.18], 14: [0.50, 0.23] }), { luma: 120 }, 0);
assert.equal(r.state, 'move_up');

// 5. Za blisko (twarz ucięta przy krawędzi): bez zębów → too_close, z zębami → ok_close
const clipped = mesh({ 61: [0.40, 0.55], 291: [0.60, 0.55], 13: [0.50, 0.52], 14: [0.50, 0.58], 10: [0.004, 0.5] });
r = dpGuideEval(clipped, { luma: 120, toothRatio: 0.02 }, 0);
assert.equal(r.state, 'too_close');
r = dpGuideEval(clipped, { luma: 120, toothRatio: 0.2 }, 0);
assert.equal(r.state, 'ok_close');
assert.equal(r.ok, true);

// 6. Usta zbyt małe w kadrze → closer
r = dpGuideEval(mesh({ 61: [0.475, 0.55], 291: [0.525, 0.55], 13: [0.50, 0.53], 14: [0.50, 0.57] }), { luma: 120 }, 0);
assert.equal(r.state, 'closer');

// 7. Brak markerów (za blisko / brak twarzy): ciemno → dark; zęby w kadrze → ok_close; bez zębów → no_face
r = dpGuideEval(null, { luma: 20, toothRatio: 0.2 }, 0);
assert.equal(r.state, 'dark');
r = dpGuideEval(null, { luma: 120, toothRatio: 0.2 }, 7000);
assert.equal(r.state, 'ok_close');
r = dpGuideEval(null, { luma: 120, toothRatio: 0.02 }, 1000);
assert.equal(r.state, 'no_face');
r = dpGuideEval(null, { luma: 120, toothRatio: 0.02 }, 9000);
assert.ok(r.msg.indexOf('Nie widzę zębów') > -1);

console.log('Testy E3-G (asystent kadru: dpGuideEval) przeszły pomyślnie.');
