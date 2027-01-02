# Progress — DentPilot (DP-VTE)

> Odtworzone 2027-01-01 z `docs/daily-log.md` i historii git. Najnowsze na górze.

## 2027-01-01 — v0.13.3: skan twarzy „za rękę” (głos, elipsa, kroki) + wyciszenie
- [x] elipsa `#dp-eng-face-oval` (ok/warn) + kadrowanie `frame {fit, move}` w `dpFaceEval` (closer/farther/left/right/up/down)
- [x] głos `sayVoice` w skanie twarzy (intro, korekty, smile, podsumowanie) + kroki `#dp-eng-face-steps`
- [x] głos w wywiadzie i powitaniu; przełącznik `#dp-eng-voice` (`state.voiceOff`, guard w `speak()`)
- [x] testy: `engine-face.test.mjs` §8 (kadrowanie), `engine-ui` must v0.13.3, `engine-rules` v0.13.3; JScript: 18/18 + 11/11
- [ ] do wgrania: `DP-ENGINE-01` v0.13.3 (WPCode + purge) + test telefonu

## 2027-01-01 — v0.13 (Etap A): skan twarzy (kamera przednia)
- [x] krok 2 „Skan twarzy” (kamera przednia, bez nagrywania; kroki przemapowane 0–5)
- [x] `dpFaceEval`/`dpFaceAgg`/`dpFaceLevel` (`DP-FACE-START/END`) + `SCENARIOS.face.tasks`
- [x] `face_obs` → `dossier.observations`; panel + raport: „Wstępne obserwacje (do weryfikacji)”
- [x] testy: `tests/engine-face.test.mjs`, `engine-rules.php` (sekcja 12), `engine-ui.test.mjs` (v0.13); JScript: pass=18 fail=0
- [x] wgrane: `DP-ENGINE-01` v0.13.2 (WPCode + purge) — test telefonu OK: kamera skanu twarzy się włącza; pliki modelu są w `wp-content/uploads/dp-models/faceguide/`

## 2027-01-01 — Tor 1 (c.d.): pakiet PARP 0.1.1 + memory-bank
- [x] `docs/parp/11-pytania-do-operatora.md` — 29 pytań (A–F), rejestr odpowiedzi, szkielet pisma
- [x] `10-budzet-wstepny.md` v0.1.1 — ryczałt 7% (659 702,80 + 46 179,20 = 705 882,00); wariant R2; bez „rezerwy”
- [x] `09` v0.1.1 — odsyłacz do 11; `README` v0.1.1 — spis, kontrola, §5 rejestr uwag (0.2)
- [x] `tools/build-parp-package.php` — pętla 01–11, wersja 0.1.1; `_PAKIET-DO-DRUKU.md` przebudowany (12 dok.)
- [x] `memory-bank/` odtworzony (project_brief, active_context, progress)

## 2027-01-01 — Tor 1: pakiet dokumentacji MDR/PARP (commit 4a122d5)
- [x] `docs/parp/` — 11 dokumentów v0.1 (README + 01–10): intended purpose (kl. IIa wstępnie), QMS/IEC 62304, ISO 14971 (R-01…R-15), plan oceny klinicznej (red flagi ≥ 99%), IFU, DPIA/RODO, innowacyjność, stage-gate, wybór instrumentu (Platformy Startowe; backup FEPW), budżet 600 000 + 15% / 12 mies.
- [x] `tools/build-parp-package.php` → `_PAKIET-DO-DRUKU.md` (do druku, PDF z VS Code)

## 2026-12-29 — v0.14.x: panel kliniki, formularz OTP, E3.1 labeler
- [x] E3.1 `tools/labeler/index.html` (v1.0) + `docs/labeler-howto.md` + `tests/labeler.test.mjs` (9/9) — etykietowanie offline (O1 region 1–6, O2 orientacja Q W E R T Y)
- [x] `DP-CLINIC-01` v1.1 — panel kliniki: okres 7/30/90, filtr typu, aktywność dzienna, CSV, token
- [x] `DP-WIZ-01` v1.4 (liczniki wyświetleń), `DP-ENGINE-01` v0.12 (liczniki wyników), `DP-ADMIN-CLAIMS` (kolumna „Panel kliniki”)
- [x] v0.14.1 — formularz: edycja wizytówki dopiero po OTP (`verify_otp`, sesja `dp_edit_ok_` 30 min)
- [x] v0.13–v0.13.4 — wygląd kart/usług; v0.13.3 naprawa testów CI

## 2026-12-29 — v0.8–v0.12: asystent kadru, program partnerski, formularz
- [x] v0.8 / E3‑G asystent kadru (MediaPipe Face Landmarker, self-hosted); v0.8.1 poprawki (górny róg telefonu, dedupe AGADENT, Opinie Google w popupie)
- [x] v0.9 / E4.5 program partnerski: rabaty 3/5/10% per zabieg, filtr „co najmniej”, `DP-PANEL-01`; v0.9.1–v0.9.2 poprawki admin/formularz (OTP przed honeypotem)
- [x] v0.10 `DP-WIZ-01` (wizytówka na froncie); v0.11 rabat „z DentPilot nawet X% taniej”, godziny sklejane, telefon ukryty
- [x] v0.12 formularz (24/7, NFZ, 16 usług, radia rabatów) + backfill zabiegów (499 placówek)

## 2026-12-27 — E0/E1/E2: fundament
- [x] `docs/engine-spec.md` (E0); `DP-ENGINE-01` v0.1–v0.7.x (dossier, QC, red flagi, kaskada, PWA, status pacjenta, panel gabinetu)
- [x] `docs/snippets-registry.md` — rejestr snippetów; zgody `docs/consent-rd.md`; `docs/data-sourcing-compliance.md`

## Do zrobienia / do wgrania
- [ ] **WPCode (wgranie + purge + test, wg daily-log „do wgrania”)**: `DP-CLINIC-01`, `DP-WIZ-01` v1.4, `DP-ENGINE-01` v0.12, `DP-ADMIN-CLAIMS`, `DP-PWA-01` v1.1, `DP-SEC-04` v2, `DP-STATUS-01`, `DP-PANEL-01`, `DP-BOOK-01`
- [ ] **PARP**: wysłać `11` → rejestr odpowiedzi → wybór instrumentu (`09 §5`); uwagi prawnika → wersja 0.2 (`README §5`); `[ ]` z `08 §4`
- [ ] **E3.1**: nagrania demo + zgody → 300–600 klatek/klasę; **E3.2**: trening baseline → TF.js; **E3.3**: integracja w `DP-ENGINE-01`
- [ ] `DP-GEO-CALC` — sprawdzić użycie (możliwy legacy); `DP-OTP-TEST` — usunąć po SMTP; ujednolicić katalog specjalizacji (`DP-CORE-SPECS` vs `DP-LIST-01`)
