/**
 * DP-VTE Warstwa 2: normalizacja danych wejściowych pod silnik deterministyczny.
 * Bez wywołań sieciowych w tym module — przyjmuje już sparsowany JSON z LLM (free tier).
 */

const ALLOWED_SPECIALTIES = new Set([
  'chirurgia',
  'endodoncja',
  'protetyka',
  'ortodoncja',
  'zachowawczy',
  'estetyczny'
]);

const ALLOWED_SERVICES = new Set([
  'consultation',
  'root_canal',
  'extraction_surgical',
  'crown'
]);

export function sanitizeLlmExtraction(rawPayload = {}, context = {}) {
  const feverRaw = Number(rawPayload?.fever_c);
  const fever_c = Number.isFinite(feverRaw) && feverRaw >= 34 && feverRaw <= 43 ? feverRaw : null;

  const specialty = ALLOWED_SPECIALTIES.has(rawPayload?.specialty)
    ? rawPayload.specialty
    : 'zachowawczy';

  const serviceKey = ALLOWED_SERVICES.has(rawPayload?.service_key)
    ? rawPayload.service_key
    : 'consultation';

  return {
    citySlug: String(context?.citySlug || 'warszawa').trim().toLowerCase(),
    fever_c,
    trismus: Boolean(rawPayload?.trismus),
    neck_or_floor_swelling_rapid: Boolean(rawPayload?.neck_or_floor_swelling_rapid),
    swallowing_or_breathing_difficulty: Boolean(rawPayload?.swallowing_or_breathing_difficulty),
    specialty,
    serviceKey,
    patientSummaryPl:
      typeof rawPayload?.summary_pl === 'string'
        ? rawPayload.summary_pl.trim().slice(0, 600)
        : ''
  };
}
