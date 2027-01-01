# DentPilot (DP-VTE) — brief projektu

> Odtworzone 2027-01-01 (katalog `memory-bank/` nie istniał w repo) — źródła: `docs/daily-log.md`, `docs/snippets-registry.md`, `docs/engine-spec.md`, `docs/engine-e3-plan.md`, `docs/parp/*`, historia git.

## 1. Wizja
- **DentPilot.pl** — platforma wspierająca pacjenta w wyborze stomatologa i gabinetu: wywiad + krótkie wideo z telefonu → **wstępna kwalifikacja** (red flagi, mapowanie objaw → usługa/specjalista, orientacyjne widełki cenowe) → **dossier** dla gabinetu → kaskada do kolejnych gabinetów + strona statusu pacjenta.
- **DP-VTE** = moduł: wstępny wywiad, kontrola jakości obrazu (client-side), deterministyczny triaż (JSON reguł), (plan) **Edge AI** — obserwacje region/orientacja kadru.
- Model **B2B2C**: pacjent bezpłatnie; gabinety — abonament partnerski (99/199 zł/mies., rozliczany poza WP) + rabaty dla pacjentów (3/5/10% per zabieg); `docs/partner-program.md`, `docs/partner-program-regulamin.md`, `docs/partner-program-umowa.md`.
- Panele: `DP-PANEL-01` (panel gabinetu — dossier), `DP-CLINIC-01` (panel kliniki — statystyki/CSV), `DP-BOOK-01` („Umów wizytę”).

## 2. Status regulacyjny (obowiązuje w komunikacji i kodzie)
- Etap: **B+R / prototyp (trial R&D)** — **brak CE/MDR**, **brak sprzedaży wyrobu jako gotowego produktu**, brak obietnic medycznych.
- Cel docelowy: **MDSW (MDR 2017/745 + EU AI Act), wstępnie klasa IIa** (reguła 11) — certyfikacja w projekcie PARP.
- Claims (obowiązkowe w UI): „Wstępna kwalifikacja… **nie diagnoza, nie porada medyczna**”; „Lekarz zawsze samodzielnie ocenia…”; „W nagłych przypadkach 112/999…”. Model E3 = tylko **wstępne obserwacje do weryfikacji**, bez nazw chorób.
- Pakiet dokumentacji: `docs/parp/` (README, 01–10 + **11-pytania-do-operatora**) — **SZKICE do weryfikacji prawnika/konsultanta MDR**; zasady: brak deklaracji medycznych, ślad audytowy w repo, `[ ]` = do uzupełnienia, wersjonowanie w git.

## 3. Stack (0 zł / free tier)
- **WordPress** (WPCode — snippety w `snippets/`, eksporty w `snippets/snippety/`), PHP, inline JS/CSS.
- Front: shortcode `[dentpilot_analiza_ai]` na `/analiza-ai/`, PWA (`DP-PWA-01`), MediaRecorder (mp4-first), MediaPipe Face Landmarker (asystent kadru, self-hosted), plan: TensorFlow.js (model E3 ≤ 6 MB, inferencja lokalnie).
- Backend/storage: WP (CPT `placowka`, CPT `dp_lead`), `wp-content/dp-private-dossier/`, transienty, cron retencji 30 dni.
- CI: `.github/workflows/tests.yml` — `npm test` (Node 20, `node --test`) + `php -l` i `php tests/*-rules.php` (engine 112, wiz 50, clinic 19).

## 4. Etapy (roadmapa — `docs/engine-spec.md`, `docs/engine-e3-plan.md`)
- **E0** plan/specyfikacja · **E1** `DP-ENGINE-01` (kamera+QC, wywiad, red flagi, gabinety, zgody, dossier) · **E2** `DP-PANEL-01`, `DP-PWA-01`, deklaracje zabiegów/sprzętu · **E2.1** `DP-STATUS-01` (strona statusu + kaskada sekwencyjna) · **E3‑G** asystent kadru (v0.8) · **E3.1–E3.5** dane → trening baseline → integracja modelu → feedback → walidacja · **E4.5** program partnerski · **E5** certyfikacja/CE.
- Wersje produktu w repo: `DP-ENGINE-01` **v0.12**, `DP-WIZ-01` **v1.4**, `DP-LIST-01` v7.12, `DP-CLINIC-01` **v1.1** (`docs/parp/README.md`).

## 5. Struktura repo (skrót)
- `snippets/` — źródło prawdy kodu WP (WPCode bez `<?php`); `snippets/snippety/` — eksporty .txt; `snippets/_archive/`
- `tests/` — `*.test.mjs` (Node `node --test`) + `*-rules.php` (`engine-rules.php` 112, `wiz-rules.php` 50, `clinic-rules.php` 19); `package.json`: `test`, `test:php`
- `docs/` — specyfikacje (`engine-spec.md`, `engine-e3-plan.md`, `engine-face-guide.md`, `engine-scenarios.md`, `labeler-howto.md`), `snippets-registry.md` (rejestr 26 snippetów), `daily-log.md`, `parp/` (pakiet MDR/PARP: README + 01–10 + 11), `consent-rd.md`, `data-sourcing-compliance.md`, `pricing-policy.md`, regulaminy partnerskie
- `tools/` — `build-parp-package.php`, `labeler/index.html`, skrypty danych (`fetch-legal-data.ps1`, `geocode-csv.ps1`, `enrich-osm.ps1`, `fetch-faceguide.ps1`); `tools/_work/` — cache (gitignore)
- `models/faceguide/1/` — binaria self-hosted (gitignore, odtwarzalne skryptem); `data/`, `dane-legalne/`, `src/`
- `memory-bank/` — brief/active_context/progress (ten katalog)

## 6. Zasady współpracy
- **Jeden mały krok na wiadomość**; zero-cost stack; IEC 62304 jako szkielet procesu.
- **Commity i dokumentacja po polsku**; przy edycji snippetów WPCode — **cały gotowy kod** do podmiany (długie snippety dzielone na 2+ bloki).
- Każda zmiana = kod + testy + docs + wpis `docs/daily-log.md` + commit; przed push CI zielone (`npm test`, `php -l`).
- Wersje w kodzie: stałe `DP_*_VERSION`; zmiana zachowania = podbicie wersji + aktualizacja testów (must/forbidden w `tests/e2-snippets.test.mjs`, `tests/engine-ui.test.mjs`).
- Podgląd tego, co jest w repo, a czego jeszcze nie wgrano: sekcja „do wgrania” w `docs/daily-log.md` i `memory-bank/progress.md`.

## 7. Finansowanie (PARP) — skrót
- Ścieżka: **inkubacja → wniosek PARP → projekt**; rekomendacja: **Platformy Startowe** (backup: **FEPW Podkarpacie**); porównanie: `docs/parp/09`.
- Budżet wstępny (`docs/parp/10` v0.1.1): **12 miesięcy**, **600 000 zł grantu (85%) + 105 882 zł wkładu (15%) = 705 882 zł**; koszty bezpośrednie 659 702,80 + **ryczałt 7%** 46 179,20; wariant R2 (638 000 + 44 660 = 682 660) jako alternatywa.
- Zasady stage-gate (wolno/nie wolno): `docs/parp/08`; pytania do operatora (P-01…P-29): `docs/parp/11`; rejestr uwag (wersja 0.2): `docs/parp/README.md §5`.

## 8. Najważniejsze dokumenty
| Dokument | Po co |
|---|---|
| `docs/parp/README.md` | okładka pakietu MDR/PARP, kontrola wersji, rejestr uwag (0.2) |
| `docs/parp/08` | stage-gate i zasady „wolno / nie wolno” |
| `docs/parp/09` | wybór instrumentu (Platformy Startowe / SMART / FEPW) |
| `docs/parp/10` | budżet wstępny (ryczałt 7%, R1/R2) |
| `docs/parp/11` | pytania do operatora na piśmie + rejestr odpowiedzi + szkielet pisma |
| `docs/engine-spec.md` | intended purpose (trial), przepływ, roadmapa E1–E5 |
| `docs/engine-e3-plan.md` | plan Edge AI (O1 region, O2 orientacja, O3 jakość) |
| `docs/snippets-registry.md` | rejestr snippetów i zależności |
| `docs/daily-log.md` | dziennik pracy (źródło prawdy o zmianach) |