import assert from 'node:assert/strict';
import fs from 'node:fs';
import { evaluateDeterministicTriage, resolvePriceTier } from '../src/triage-engine.mjs';

const rules = JSON.parse(fs.readFileSync(new URL('../data/triage-rules.json', import.meta.url), 'utf8'));

// 1. Czerwona flaga: gorączka > 38°C blokuje wycenę i kieruje na SOR/112 (region startowy: Warszawa / mazowieckie)
{
  const res = evaluateDeterministicTriage(rules, {
    fever_c: 38.6,
    citySlug: 'warszawa',
    specialty: 'endodoncja',
    serviceKey: 'root_canal'
  });
  assert.equal(res.status, 'emergency_blocked');
  assert.equal(res.action, 'emergency_sor_112');
  assert.deepEqual(res.triggeredFlags, ['RF-01']);
  assert.equal(res.priceRangePln, null);
}

// 2. Czerwona flaga: szczękościsk / trudności w przełykaniu (mazowieckie)
{
  const res = evaluateDeterministicTriage(rules, {
    trismus: true,
    swallowing_or_breathing_difficulty: true,
    citySlug: 'piaseczno'
  });
  assert.equal(res.status, 'emergency_blocked');
  assert.deepEqual(res.triggeredFlags, ['RF-02', 'RF-04']);
}

// 3. Poprawny triaż bez czerwonych flag: Warszawa -> warszawa, mazowieckie (poza Warszawą) -> standard, Kraków -> major_metro
{
  assert.equal(resolvePriceTier('piaseczno'), 'standard');
  assert.equal(resolvePriceTier('krakow'), 'major_metro');
  assert.equal(resolvePriceTier('warszawa'), 'warszawa');

  const res = evaluateDeterministicTriage(rules, {
    fever_c: 36.7,
    trismus: false,
    citySlug: 'warszawa',
    specialty: 'ortodoncja',
    serviceKey: 'consultation'
  });
  assert.equal(res.status, 'ok_triage');
  assert.equal(res.specialty.key, 'ortodoncja');
  assert.equal(res.slotMinutes, 30);
  assert.deepEqual(res.priceRangePln, { min: 200, max: 350 });
}

console.log('Wszystkie testy DP-VTE triage-engine przeszły pomyślnie.');
