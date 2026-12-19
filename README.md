# DentPilot Vision & Triage Engine (DP-VTE)

Moduł wstępnego wywiadu, kontroli jakości obrazu (client-side) oraz deterministycznego triażu stomatologicznego dla **DentPilot.pl** (docelowo osadzany jako PWA na `https://dentpilot.pl/analiza-ai/`).

> **Status regulacyjny (MVP):** Narzędzie informacyjno-organizacyjne i nawigacyjne (wsparcie doboru specjalizacji i orientacyjnych widełek cenowych). Nie stanowi wyrobu medycznego w rozumieniu MDR ani diagnozy lekarskiej.

## Stack (0 zł / Free Tier)
- **Repozytorium & CI:** GitHub (`dentpilot-core`)
- **Frontend PWA:** Next.js (React) + Tailwind CSS (Vercel / Cloudflare Pages)
- **Computer Vision (client-side):** MediaPipe Face Landmarker + wariancja Laplasjana + LED Torch API
- **Triaż hybrydowy:** Warstwa 1 (deterministyczny JSON w `/data/triage-rules.json` + czerwone flagi) + Warstwa 2 (LLM free tier tylko do ekstrakcji parametrów i podsumowania)
- **Backend / Storage / Auth:** Supabase (PostgreSQL, Storage z retencją RODO, Edge Functions)
- **Giełda zgłoszeń:** Telegram Bot API / Resend (model „kto pierwszy, ten lepszy”)

## Struktura repozytorium (ład IEC 62304 / PARP)
- `/docs` — specyfikacja wymagań, architektura, rejestr ryzyk, notatki pod wnioski grantowe (PARP / Platformy Startowe)
- `/data` — słowniki i reguły deterministyczne (`triage-rules.json`)
- `/src` — kod źródłowy PWA i logiki DP-VTE
- `/tests` — testy automatyczne i przypadki brzegowe (w tym red flags)

## Przepływ pracy
`GitHub Issue` -> gałąź `feature/...` -> kod + `/tests` + aktualizacja `/docs` -> Pull Request -> `main`.
