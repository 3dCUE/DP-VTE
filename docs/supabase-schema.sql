-- DP-VTE: Schemat bazodanowy dla zgłoszeń i giełdy „kto pierwszy, ten lepszy”
-- Uwaga: PII (telefon) ujawniane dopiero po akceptacji przez pierwszy gabinet.

create extension if not exists "pgcrypto";

create table if not exists public.triage_leads (
  id uuid primary key default gen_random_uuid(),
  created_at timestamptz not null default now(),
  expires_at timestamptz not null default (now() + interval '14 days'),
  city_slug text not null,
  specialty text not null,
  service_key text not null,
  slot_minutes integer not null default 40,
  price_tier text not null default 'standard',
  red_flag_blocked boolean not null default false,
  summary_anon text not null,
  photo_storage_path text,
  consent_art9_at timestamptz not null,
  status text not null default 'open' check (status in ('open', 'claimed', 'expired', 'closed')),
  claimed_by_clinic_wp_id bigint,
  claimed_at timestamptz
);

create table if not exists public.triage_lead_contacts (
  lead_id uuid primary key references public.triage_leads(id) on delete cascade,
  patient_phone text not null,
  created_at timestamptz not null default now()
);

create index if not exists idx_triage_leads_city_status
  on public.triage_leads (city_slug, status, created_at desc);

create index if not exists idx_triage_leads_expires_at
  on public.triage_leads (expires_at);

alter table public.triage_leads enable row level security;
alter table public.triage_lead_contacts enable row level security;
