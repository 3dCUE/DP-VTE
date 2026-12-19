import assert from 'node:assert/strict';
import fs from 'node:fs';
import { sanitizeLlmExtraction } from '../src/triage-llm-mapper.mjs';
import { evaluateDeterministicTriage } from '../src/triage-engine.mjs';

const rules = JSON.parse(fs.readFileSync(new URL('../data/triage-rules.json', import.meta.url), 'utf8'));

// 1. Nieznana specjalizacja i usługa trafiają do bezpiecznych wartości domyślnych
{
  const normalized = sanitizeLlmExtraction(
    {
      specialty: 'nieznana_specjalizacja',
      service_key: 'nieznana_usluga',
      fever_c: '36.6',
      summary_pl: '  Ból przy nagryzaniu po stronie prawej.  '
    },
    { citySlug: 'warszawa' }
  );

  assert.equal(normalized.specialty, 'zachowawczy');
  assert.equal(normalized.serviceKey, 'consultation');
  assert.equal(normalized.fever_c, 36.6);
  assert.equal(normalized.patientSummaryPl, 'Ból przy nagryzaniu po stronie prawej.');
}

// 2. Czerwona flaga z wyjścia LLM jest zachowana i blokuje wycenę w silniku deterministycznym
{
  const normalized = sanitizeLlmExtraction(
    {
      specialty: 'chirurgia',
      service_key: 'extraction_surgical',
      fever_c: 39.1,
      neck_or_floor_swelling_rapid: true
    },
    { citySlug: 'warszawa' }
  );

  const result = evaluateDeterministicTriage(rules, normalized);
  assert.equal(result.status, 'emergency_blocked');
  assert.deepEqual(result.triggeredFlags, ['RF-01', 'RF-03']);
  assert.equal(result.priceRangePln, null);
}

console.log('Wszystkie testy DP-VTE triage-llm-mapper przeszły pomyślnie.');
