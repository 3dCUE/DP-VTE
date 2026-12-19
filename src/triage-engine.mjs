/**
 * DP-VTE Warstwa 1: deterministyczny silnik triażu (bez wywołań LLM).
 * Weryfikuje czerwone flagi blokujące, dobiera specjalizację, czas wizyty i widełki cenowe.
 */

const CITY_TIER_MAP = {
  warszawa: 'warszawa',
  krakow: 'major_metro',
  wroclaw: 'major_metro',
  poznan: 'major_metro',
  gdansk: 'major_metro',
  katowice: 'major_metro',
  lodz: 'major_metro',
  szczecin: 'major_metro'
};

export function resolvePriceTier(citySlug = '') {
  const normalized = String(citySlug || '')
    .trim()
    .toLowerCase()
    .replace(/\s+/g, '-');
  return CITY_TIER_MAP[normalized] || 'standard';
}

export function evaluateDeterministicTriage(rules, patientInput = {}) {
  const redFlagsConfig = rules?.red_flags || {};
  const criteria = Array.isArray(redFlagsConfig.criteria) ? redFlagsConfig.criteria : [];
  const triggeredFlags = [];

  for (const rule of criteria) {
    const val = patientInput[rule.field];
    if (rule.op === 'gt' && typeof val === 'number' && val > rule.value) {
      triggeredFlags.push(rule.id);
    } else if (rule.op === 'eq' && val === rule.value) {
      triggeredFlags.push(rule.id);
    }
  }

  if (triggeredFlags.length > 0 && redFlagsConfig.blocking) {
    return {
      status: 'emergency_blocked',
      action: redFlagsConfig.action || 'emergency_sor_112',
      message: redFlagsConfig.message_pl || 'Pilny stan — skontaktuj się z 112 lub SOR.',
      triggeredFlags,
      specialty: null,
      slotMinutes: null,
      priceRangePln: null
    };
  }

  const specialtyKey = rules?.specialties?.[patientInput.specialty]
    ? patientInput.specialty
    : 'zachowawczy';
  const specialtySpec = rules?.specialties?.[specialtyKey] || {
    label_pl: 'Stomatologia zachowawcza',
    default_slot_min: 40
  };

  const tier = resolvePriceTier(patientInput.citySlug);
  const serviceKey = patientInput.serviceKey || 'consultation';
  const range = rules?.price_tiers_pln?.[tier]?.[serviceKey] || null;

  return {
    status: 'ok_triage',
    action: 'marketplace_routing',
    message: null,
    triggeredFlags: [],
    specialty: {
      key: specialtyKey,
      label: specialtySpec.label_pl
    },
    slotMinutes: specialtySpec.default_slot_min,
    priceTier: tier,
    priceRangePln: range ? { min: range[0], max: range[1] } : null
  };
}
