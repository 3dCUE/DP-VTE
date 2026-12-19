import assert from 'node:assert/strict';
import { buildAnonymousLeadPayload, claimLeadForClinic } from '../src/supabase-leads-client.mjs';

const sampleOkTriage = {
  status: 'ok_triage',
  specialty: { key: 'endodoncja', label: 'Endodoncja (kanałowe)' },
  slotMinutes: 60,
  priceTier: 'warszawa'
};

// 1. Blokada bez zgody RODO z art. 9
assert.throws(
  () =>
    buildAnonymousLeadPayload(sampleOkTriage, {
      citySlug: 'warszawa',
      summaryAnon: 'Ból zęba przy nagryzaniu od 2 dni.',
      consentArt9Accepted: false
    }),
  /RODO/
);

// 2. Blokada dla zgłoszenia z czerwoną flagą
assert.throws(
  () =>
    buildAnonymousLeadPayload(
      { status: 'emergency_blocked' },
      {
        citySlug: 'warszawa',
        summaryAnon: 'Gorączka i obrzęk.',
        consentArt9Accepted: true
      }
    ),
  /czerwoną flagę/
);

// 3. Poprawny payload anonimowego leada (Warszawa)
{
  const payload = buildAnonymousLeadPayload(sampleOkTriage, {
    citySlug: 'warszawa',
    serviceKey: 'root_canal',
    summaryAnon: 'Ból pulsujący po stronie lewej.',
    consentArt9Accepted: true
  });
  assert.equal(payload.city_slug, 'warszawa');
  assert.equal(payload.specialty, 'endodoncja');
  assert.equal(payload.slot_minutes, 60);
  assert.equal(payload.status, 'open');
  assert.equal(payload.red_flag_blocked, false);
}

// 4. Przejęcie zgłoszenia przez pierwszy gabinet (mock RPC)
{
  const mockRpc = {
    async rpc(fnName, params) {
      assert.equal(fnName, 'claim_triage_lead');
      assert.equal(params.p_clinic_wp_id, 42);
      return {
        data: [
          {
            claimed: true,
            lead_id: params.p_lead_id,
            patient_phone: '+48500100200',
            claimed_at: '2026-12-19T09:30:00.000Z'
          }
        ],
        error: null
      };
    }
  };

  const res = await claimLeadForClinic(mockRpc, {
    leadId: '00000000-0000-0000-0000-000000000001',
    clinicWpId: 42
  });
  assert.equal(res.claimed, true);
  assert.equal(res.patientPhone, '+48500100200');
}

console.log('Wszystkie testy DP-VTE supabase-leads-client przeszły pomyślnie.');
