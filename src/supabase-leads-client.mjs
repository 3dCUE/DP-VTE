/**
 * DP-VTE: Klient giełdy zgłoszeń dla Supabase (model „kto pierwszy, ten lepszy”).
 * Oczekuje wstrzykniętego klienta Supabase lub funkcji fetch/rpc zgodnej z kontraktem.
 */

export function buildAnonymousLeadPayload(triageResult, input = {}) {
  if (!triageResult || triageResult.status !== 'ok_triage') {
    throw new Error('Nie można utworzyć zgłoszenia zablokowanego przez czerwoną flagę.');
  }

  const citySlug = String(input.citySlug || 'warszawa').trim().toLowerCase();
  const summaryAnon = String(input.summaryAnon || '').trim().slice(0, 600);

  if (!summaryAnon) {
    throw new Error('Brak zanonimizowanego podsumowania wywiadu.');
  }

  if (!input.consentArt9Accepted) {
    throw new Error('Wymagana wyraźna zgoda z art. 9 ust. 2 lit. a RODO.');
  }

  return {
    city_slug: citySlug,
    specialty: triageResult.specialty.key,
    service_key: input.serviceKey || 'consultation',
    slot_minutes: triageResult.slotMinutes,
    price_tier: triageResult.priceTier,
    red_flag_blocked: false,
    summary_anon: summaryAnon,
    photo_storage_path: input.photoStoragePath || null,
    consent_art9_at: new Date().toISOString(),
    status: 'open'
  };
}

export async function claimLeadForClinic(rpcClient, { leadId, clinicWpId }) {
  if (!rpcClient || typeof rpcClient.rpc !== 'function') {
    throw new Error('Nieprawidłowy klient RPC Supabase.');
  }

  if (!leadId || !Number.isInteger(Number(clinicWpId)) || Number(clinicWpId) <= 0) {
    throw new Error('Wymagane poprawne leadId oraz clinicWpId.');
  }

  const { data, error } = await rpcClient.rpc('claim_triage_lead', {
    p_lead_id: leadId,
    p_clinic_wp_id: Number(clinicWpId)
  });

  if (error) {
    throw new Error(`Błąd przejęcia zgłoszenia: ${error.message || error}`);
  }

  const row = Array.isArray(data) ? data[0] : data;
  return {
    claimed: Boolean(row?.claimed),
    leadId: row?.lead_id || leadId,
    patientPhone: row?.claimed ? row?.patient_phone || null : null,
    claimedAt: row?.claimed_at || null
  };
}
