-- DP-VTE: Atomowe przejęcie zgłoszenia („kto pierwszy, ten lepszy”)
-- Zwraca kontakt pacjenta wyłącznie pierwszemu gabinetowi, który przejmie otwarty lead.

create or replace function public.claim_triage_lead(
  p_lead_id uuid,
  p_clinic_wp_id bigint
)
returns table (
  claimed boolean,
  lead_id uuid,
  patient_phone text,
  claimed_at timestamptz
)
language plpgsql
security definer
set search_path = public
as $$
declare
  v_claimed_at timestamptz;
  v_phone text;
begin
  update public.triage_leads
  set
    status = 'claimed',
    claimed_by_clinic_wp_id = p_clinic_wp_id,
    claimed_at = now()
  where id = p_lead_id
    and status = 'open'
    and expires_at > now()
  returning triage_leads.claimed_at into v_claimed_at;

  if v_claimed_at is null then
    return query select false, p_lead_id, null::text, null::timestamptz;
    return;
  end if;

  select c.patient_phone
  into v_phone
  from public.triage_lead_contacts c
  where c.lead_id = p_lead_id;

  return query select true, p_lead_id, v_phone, v_claimed_at;
end;
$$;
