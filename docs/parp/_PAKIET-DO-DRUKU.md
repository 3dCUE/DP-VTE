# PAKIET DO DRUKU — DentPilot (MDR / PARP)

> Wersja: 0.1.1 · Data: 2027-01-01 · Status: SZKICE do weryfikacji prawnej i konsultanta MDR.
> Plik wygenerowany przez `tools/build-parp-package.php` — edytuj pliki źródłowe w `docs/parp/`, potem uruchom skrypt ponownie.

## Spis treści

- [Pakiet dokumentacji regulacyjnej i projektowej — DentPilot (MDR / PARP)](#pakiet-dokumentacji-regulacyjnej-i-projektowej-dentpilot-mdr-parp) — `README.md`
- [01 — Przeznaczenie medyczne (Intended Purpose) i klasyfikacja](#01-przeznaczenie-medyczne-intended-purpose-i-klasyfikacja) — `01-przeznaczenie-medyczne.md`
- [02 — System zarządzania jakością i proces wg IEC 62304](#02-system-zarzadzania-jakoscia-i-proces-wg-iec-62304) — `02-qms-iec62304.md`
- [03 — Zarządzanie ryzykiem (ISO 14971)](#03-zarzadzanie-ryzykiem-iso-14971) — `03-zarzadzanie-ryzykiem-iso14971.md`
- [04 — Plan oceny klinicznej (MDR Zał. XIV, MEDDEV 2.7/1 rev. 4)](#04-plan-oceny-klinicznej-mdr-zal-xiv-meddev-2-7-1-rev-4) — `04-plan-walidacji-klinicznej.md`
- [05 — Instrukcja użytkowania (IFU) — szkic](#05-instrukcja-uzytkowania-ifu-szkic) — `05-ifu-szkic.md`
- [06 — RODO / DPIA — aktualizacja (nowe przetwarzania)](#06-rodo-dpia-aktualizacja-nowe-przetwarzania) — `06-dpia-rodo-aktualizacja.md`
- [07 — Innowacyjność i stan techniki (pod wniosek PARP)](#07-innowacyjnosc-i-stan-techniki-pod-wniosek-parp) — `07-innowacyjnosc-parp.md`
- [08 — Ścieżka rozwoju i zasady przed złożeniem wniosku (stage‑gate)](#08-sciezka-rozwoju-i-zasady-przed-zlozeniem-wniosku-stage-gate) — `08-sciezka-rozwoju-i-zasady.md`
- [09 — Wybór instrumentu wsparcia (PARP / Podkarpacie)](#09-wybor-instrumentu-wsparcia-parp-podkarpacie) — `09-wybor-instrumentu-parp.md`
- [10 — Budżet wstępny projektu (12 miesięcy; 600 000 zł grantu + 15% wkładu)](#10-budzet-wstepny-projektu-12-miesiecy-600-000-zl-grantu-15-wkladu) — `10-budzet-wstepny.md`
- [11 — Pytania do operatora/PARP na piśmie (przed decyzją)](#11-pytania-do-operatora-parp-na-pismie-przed-decyzja) — `11-pytania-do-operatora.md`

<div style="page-break-after: always;"></div>

# Pakiet dokumentacji regulacyjnej i projektowej — DentPilot (MDR / PARP)

> **Status:** `SZKIC v0.1.1` (2027-01-01) — materiał roboczy do weryfikacji **prawnika i konsultanta MDR**. Nie stanowi porady prawnej ani dokumentacji zatwierdzonej.
> **Właściciel dokumentu:** DentPilot (projekt R&D, docelowo wyrób medyczny — MDSW). **Wersja produktu w repo:** `DP-ENGINE-01` v0.12 / `DP-WIZ-01` v1.4 / `DP-CLINIC-01` v1.1.
> **Kontekst finansowania:** ścieżka **inkubacja → wniosek PARP → projekt**; dokumenty są **instrument-agnostyczne** (pola `[instrument]` uzupełniane po wyborze programu). **Etap obecny: B+R / prototyp — nie wprowadzamy wyrobu do obrotu, brak deklaracji CE/MDR.**

## 1. Spis dokumentów

| Nr | Plik | Zakres |
|---|---|---|
| 00 | `README.md` | okładka, kontrola dokumentów, instrukcja druku |
| 01 | `01-przeznaczenie-medyczne.md` | Intended purpose, klasyfikacja MDR, polityka claims, granice produktu |
| 02 | `02-qms-iec62304.md` | proces wg IEC 62304, SOUP, konfiguracja, weryfikacja, change control |
| 03 | `03-zarzadzanie-ryzykiem-iso14971.md` | metoda i rejestr ryzyk (ISO 14971) |
| 04 | `04-plan-walidacji-klinicznej.md` | plan oceny klinicznej (MDR Zał. XIV) |
| 05 | `05-ifu-szkic.md` | instrukcja użytkowania (pacjent + gabinet) |
| 06 | `06-dpia-rodo-aktualizacja.md` | RODO/DPIA — nowe przetwarzania i retencja |
| 07 | `07-innowacyjnosc-parp.md` | stan techniki vs DentPilot, TRL, IP, komercjalizacja po certyfikacji |
| 08 | `08-sciezka-rozwoju-i-zasady.md` | stage-gate: inkubacja → wniosek → projekt; zasady „wolno/nie wolno” |
| 09 | `09-wybor-instrumentu-parp.md` | porównanie ścieżek (Platformy Startowe / SMART / FEPW) + rekomendacja + pytania do instytucji |
| 10 | `10-budzet-wstepny.md` | budżet wstępny 12 miesięcy (600 000 + 15% wkładu; ryczałt 7%) |
| 11 | `11-pytania-do-operatora.md` | pytania do operatora/PARP na piśmie (P-01…P-29, A–F), rejestr odpowiedzi, szkielet pisma |

## 2. Kontrola dokumentów
| Wersja | Data | Zmiana | Autor |
|---|---|---|---|
| 0.1 | 2027-01-01 | utworzenie pakietu (Tor 1) | DentPilot / R&D |
| 0.1.1 | 2027-01-01 | nowy dokument **11** (pytania do operatora + pismo + rejestr); **09**: odsyłacz do 11; **10**: budżet pod ryczałt 7% kosztów bezpośrednich (bez „rezerwy”, wariant R1/R2); README: spis dokumentów, rejestr uwag (§5) | DentPilot / R&D |

## 3. Zasady redakcji (obowiązujące w pakiecie)
1. **Brak deklaracji medycznych** poza zakresem intended purpose; wszystkie funkcje AI opisane jako „wstępne obserwacje do weryfikacji przez lekarza”.
2. **Ślad audytowy**: każdy dokument wskazuje implementację w repo (pliki, testy, wersje).
3. Pola `[ ]` = do uzupełnienia po decyzji (instrument, dane spółki, daty, kwoty).
4. Dokumenty są **wersjonowane w git** (historia zmian = dziennik zmian dokumentu).

## 4. Druk (wersja fizyczna)
1. Uruchom: `php tools/build-parp-package.php` → powstaje **`docs/parp/_PAKIET-DO-DRUKU.md`** (spis treści + wszystkie dokumenty + podziały stron).
2. Otwórz `_PAKIET-DO-DRUKU.md` w VS Code → podgląd Markdown (`Ctrl+Shift+V`) → `Ctrl+P` → **Drukuj → Zapisz jako PDF** (A4, marginesy domyślne).
3. Alternatywnie: dowolny edytor Markdown z eksportem do PDF/DOCX.

## 5. Rejestr uwag prawnych i MDR (pod wersję 0.2)
> Wersja **0.2** powstaje po przeglądzie pakietu przez prawnika i konsultanta MDR. Uwagi wpisujemy tutaj (po polsku), potem nanosimy je na dokumenty i podbijamy wersje.

| # | Dokument | Uwaga (cytacja / streszczenie) | Źródło (prawnik / MDR / operator) | Decyzja (przyjęta / odrzucona / do wyjaśnienia) | Wersja |
|---|---|---|---|---|---|
| 1 | `[np. 01]` | `[ ]` | `[ ]` | `[ ]` | `[0.2]` |

<div style="page-break-after: always;"></div>

# 01 — Przeznaczenie medyczne (Intended Purpose) i klasyfikacja

> `SZKIC v0.1` (2027-01-01) · do weryfikacji prawnej i konsultanta MDR · `[instrument]` · nie jest poradą prawną

## 1. Identyfikacja wyrobu
- **Nazwa:** DentPilot — system wstępnej kwalifikacji stomatologicznej (dalej: „System”).
- **Rodzaj:** oprogramowanie jako wyrób medyczny (**MDSW** — Medical Device Software), działające w przeglądarce (PWA/Edge AI) + backend PHP/WordPress.
- **Wytwórca:** `[nazwa spółki — do utworzenia pod projekt]`, `[NIP, adres]`; w fazie R&D: DentPilot (projekt B+R).
- **Wersja dokumentu / wersja produktu:** 0.1 / repo `DP-ENGINE-01` v0.12 i nast.

## 2. Przeznaczenie (Intended Purpose)
System jest przeznaczony do **wspierania wstępnej kwalifikacji stomatologicznej** u osób dorosłych (oraz dzieci z udziałem opiekuna):
1. zbiera ustrukturyzowany **wywiad objawowy** (objaw, czas trwania, ból 0–10, obrzęk, gorączka, uraz, krwawienie, szczękościsk, trudność oddychania, wiek, miasto);
2. **sygnalizuje sytuacje wymagające pilnej pomocy** (deterministyczne „czerwone flagi” → informacja o 112/999/SOR i **blokada** przekazania zgłoszenia);
3. prowadzi pacjenta głosem i wibracją przez **krótkie nagranie wideo** (tylna kamera + lampa), w tym z asystentem kadru (markery twarzy MediaPipe, lokalnie na urządzeniu);
4. ocenia **jakość techniczną** nagrania (jasność, ostrość, obecność zębów w kadrze) i prosi o powtórzenie, jeśli jakość jest niewystarczająca;
5. mapuje wywiad na **proponowaną usługę stomatologiczną** i orientacyjne widełki cenowe (dane regionalne lub deklaracja gabinetu), **bez stawiania diagnozy**;
6. prezentuje listę gabinetów (z filtrami: odległość, NFZ, rabat partnerski) i umożliwia **przekazanie dossier** (wywiad + nagranie + zgody) wybranemu gabinetowi po zgodzie pacjenta; umożliwia też „Umów wizytę”;
7. udostępnia **lekarzowi/gabinetowi** panel z dossier i raportem do wydruku oraz **panel kliniki** (lista zgłoszeń, statystyki).

**Docelowo (po E3.3, jako funkcja w rozwoju):** System może prezentować lekarzowi **wstępne obserwacje** dotyczące ujęcia nagrania (region: zęby/dziąsła/gardło/twarz/tło/inne; orientacja) — wyłącznie jako sugestię **do weryfikacji przez lekarza**.

## 3. Użytkownicy i populacja
| Użytkownik | Rola |
|---|---|
| **Pacjent / opiekun** | wypełnia wywiad, nagrywa wideo, wybiera gabinet, wyraża zgody |
| **Lekarz dentysta / personel gabinetu** | odbiera dossier, weryfikuje nagranie i wywiad, kontaktuje się z pacjentem |
| **Administrator DentPilot** | moderuje zgłoszenia przejęcia wizytówek, dane partnerów, dostęp do paneli |

Populacja docelowa: osoby zgłaszające dolegliwości stomatologiczne (dorośli; dzieci z opiekunem). **Nie dotyczy** nagłych stanów zagrażających życiu — te są kierowane poza Systemem (112/999/SOR).

## 4. Klasyfikacja i ścieżka regulacyjna
- **MDR 2017/745, Załącznik VIII, Reguła 11** (oprogramowanie wspierające decyzje) → wstępnie **klasa IIa** — `[do potwierdzenia przez konsultanta MDR]`.
- **AI Act:** funkcja Edge AI (wstępne obserwacje ujęcia) — kwalifikacja `[do oceny: wysokie ryzyko? human-in-the-loop]`.
- **Etap obecny:** prototyp **R&D** — **nie wprowadzony do obrotu**, bez oznakowania CE, bez deklaracji zgodności. Komercjalizacja **po** certyfikacji (plan w `07-innowacyjnosc-parp.md`).

## 5. Polityka claims (obowiązuje w kodzie, UI, ofertach i wnioskach)
**Wolno:** „wstępna kwalifikacja”, „sugestia”, „orientacyjna wycena”, „informacja dla lekarza”, „wstępne obserwacje — do weryfikacji”.
**Nie wolno:** „diagnoza”, „wykrywa próchnicę/ropień/nowotwór”, „zastępuje badanie lekarza”, „certyfikowany wyrób medyczny” (przed certyfikacją), „gwarantuje trafność”, obietnice efektu leczenia.

## 6. Ograniczenia i przeciwwskazania
1. Brak dostępu do kamery/ internetu/ nowoczesnej przeglądarki → pacjent może pominąć nagranie lub skorzystać z innej ścieżki.
2. Nagranie ma charakter pomocniczy — lekarz może zażądać badania stacjonarnego.
3. System nie analizuje treści medycznej obrazu w sposób diagnostyczny (QC i asystent kadru dotyczą tylko jakości technicznej; Edge AI — wyłącznie ujęcia).
4. Brak SMTP uniemożliwia powiadomienie e-mailem — zgłoszenie pozostaje w panelu (do usunięcia po konfiguracji).

## 7. Powiązane dokumenty
`docs/engine-spec.md` (przepływ, reguły), `03-zarzadzanie-ryzykiem-iso14971.md`, `04-plan-walidacji-klinicznej.md`, `05-ifu-szkic.md`.

<div style="page-break-after: always;"></div>

# 02 — System zarządzania jakością i proces wg IEC 62304

> `SZKIC v0.1` (2027-01-01) · do weryfikacji z konsultantem QA/RA · `[instrument]`

## 1. Zakres i klasa bezpieczeństwa
- **Produkt:** DentPilot MDSW (`DP-ENGINE-01`, `DP-WIZ-01`, `DP-LIST-01`, `DP-BOOK-01`, `DP-PANEL-01`, `DP-CLINIC-01`, `DP-FORM-01`, `DP-SEC-01`, `DP-ADMIN-CLAIMS`, `DP-PWA-01`, `DP-SCHEMA-01` — pełna lista w `docs/snippets-registry.md`).
- **Klasa wg IEC 62304 (§4.3):** wstępnie **B** (brak bezpośredniego zagrożenia życia; red flagi kierują do 112/999 poza Systemem) — `[do potwierdzenia w analizie ryzyka]`.
- **Etap:** prototyp R&D → dojrzewanie procesu pod MDR (ISO 13485 docelowo).

## 2. Cykl życia (mapowanie IEC 62304 → dowody w repo)
| Etap | Co robimy | Dowód |
|---|---|---|
| Planowanie | zakres, etapy E0–E5 | `docs/engine-spec.md`, `docs/engine-e3-plan.md`, ten pakiet |
| Wymagania | funkcje, red flagi, wywiad, wydajność, RODO | `docs/engine-spec.md` §1–§9, `data/triage-rules.json` |
| Architektura | WP snippets (PHP), Edge JS (vanilla + MediaPipe + TF.js w planie), dossier w katalogu prywatnym | `docs/snippets-registry.md`, mapa zależności |
| Implementacja | wersjonowane snippety (`DP_*_VERSION`), commity po polsku | `snippets/*.php`, git log |
| Weryfikacja | testy jednostkowe/logiczne, linty, CI, testy live | `tests/*.test.mjs` (9/9), `tests/engine-rules.php` 112, `tests/wiz-rules.php` 50, `tests/clinic-rules.php` 19, `.github/workflows/tests.yml` |
| Zwolnienie do użycia | warunki: CI zielone + test live + wpis w dzienniku | `docs/daily-log.md` |
| Utrzymanie | poprawki v0.x.y, przegląd ryzyk, aktualizacje SOUP | dziennik, rejestr ryzyk |
| Rozwiązywanie problemów | rejestr usterek i decyzji | `docs/daily-log.md` |

## 3. Lista SOUP (Software of Unknown Provenance)
| SOUP | Wersja / źródło | Zastosowanie | Ryzyko / kontrola |
|---|---|---|---|
| **WordPress** | 7.x (hosting OVH) | CMS, CPT `placowka`/`dp_lead`, AJAX | aktualizacje wtyczek (1818 → do przeglądu); hardening `DP-SEC-04` |
| **PHP** | 8.5.14 fpm-fcgi | snippety backendu | `php -l` w CI; brak rozszerzeń krytycznych poza mbstring |
| **MySQL/MariaDB** | hosting | dane WP/meta | dostawca hostingu, kopie |
| **MediaPipe `@mediapipe/tasks-vision`** | 0.10.21 (self-host `models/faceguide/1/`) | asystent kadru (478 pkt twarzy) | inferencja lokalna; brak CDN; fallback bez modelu |
| **Model `face_landmarker.task`** | self-host, `.htaccess` MIME/cache | markery twarzy | wersjonowany, sha `[ ]` |
| **TensorFlow.js (plan E3.3)** | `[do ustalenia wersji]` | model region/orientacja (wstępne obserwacje) | lazy-load, timeout 3 s, fallback; wpis w rejestrze SOUP przed wdrożeniem |
| **xSpeed Cache** | hosting | cache strony | purge po zmianach (procedura w dzienniku) |
| **WP Mail SMTP** | wtyczka WP | wysyłka e-maili (OTP, powiadomienia, „Umów wizytę”) | konfiguracja SMTP OVH `[po potwierdzeniu OVH]`; brak SMTP = degradacja bez blokady zapisu |
| **ffmpeg** | brak na hostingu | transkodowanie WebM→MP4 | funkcja pomijana, wideo WebM; decyzja o wdrożeniu `[ ]` |
| **Przeglądarki** | Chrome/Edge, Safari | WebRTC, MediaRecorder, SpeechSynthesis | testy na Android/iOS; fallback przy braku funkcji |

## 4. Zarządzanie konfiguracją i zmiany
1. Źródło prawdy: repo git (`main`); każdy krok = commit po polsku + wpis w `docs/daily-log.md` + `memory-bank`.
2. Wersja w kodzie: stałe `DP_ENGINE01_VERSION`, `DP_WIZ01_VERSION`, `DP_CLINIC01_VERSION`, `DP_PWA01_VERSION`; podbijane przy każdej zmianie zachowania.
3. Zmiana w snippecie = aktualizacja testów (`tests/*.test.mjs`, `tests/*-rules.php`) i **CI zielone przed push**.
4. Zmiany modeli AI (E3.3): wyłącznie przez `model-meta.json` (`name`, `version`, `sha256`, `classes`, `thresholds`) — bez zmian w kodzie; karta modelu w repo.
5. Zmiany schematu danych/meta — opisane w `docs/snippets-registry.md`.

## 5. Weryfikacja (stan na 2027-01-01)
- `node --test tests/*.test.mjs` → **9/9**; `php tests/engine-rules.php` **112/112**; `wiz-rules.php` **50/50**; `clinic-rules.php` **19/19**; `php -l` OK.
- Luki do zamknięcia: `php -l` **wszystkich** snippetów w CI (dziś tylko engine/wiz/clinic) — `[do zrobienia, Tor 3]`; testy E2E przeglądarkowe `[ ]`.

## 6. Zwolnienie i dokumentacja towarzysząca
- Brak zwolnienia medycznego do obrotu na etapie R&D (brak CE).
- Karta modelu (szablon): `docs/parp/…` → `model-meta.json` w `docs/model-card-template.md` `[do utworzenia w E3.2]`.

<div style="page-break-after: always;"></div>

# 03 — Zarządzanie ryzykiem (ISO 14971)

> `SZKIC v0.1` (2027-01-01) · do weryfikacji z konsultantem QA/RA · `[instrument]`

## 1. Metoda
- Cykl: identyfikacja zagrożeń → oszacowanie ryzyka (P – prawdopodobieństwo 1–5, S – ciężkość 1–5, R = P×S) → mitygacja → weryfikacja → ryzyko rezydualne → przegląd.
- Progi: **R ≤ 4** akceptowalne; **5–9** wymaga mitygacji; **≥ 10** niedopuszczalne (chyba że mitygacja obniży).
- Ocena wstępna (R&D) — po wdrożeniu procesu ISO 13485 dokument zaktualizowany po testach klinicznych.

## 2. Rejestr ryzyk (wstępny)

| ID | Zagrożenie / sytuacja | Szkoda | P | S | R | Mitygacja (w kodzie/procedurze) | Weryfikacja | Rezyd. |
|---|---|---|---|---:|---:|---:|---|---|---|
| R-01 | Czerwona flaga zignorowana / nie pokazana | Opóźnienie pilnej pomocy | 2 | 5 | 10 | Red flagi deterministyczne **przed** AI i wyceną; blokada wysyłki dossier (HTTP 409); komunikat 112/999/SOR | `tests/engine-rules.php` (RF-01…RF-06) | 4 |
| R-02 | Fałszywe poczucie bezpieczeństwa („system nic nie wykrył”) | Opóźniona diagnoza | 2 | 4 | 8 | Wszędzie disclaimer „wstępna kwalifikacja, nie diagnoza”; brak nazw chorób; lekarz widzi pełne wideo | przegląd UI + IFU; testy statyczne | 4 |
| R-03 | Złe ujęcie (broda/policzek zamiast zębów) | Bezużyteczne nagranie | 4 | 3 | 12 | Asystent kadru (MediaPipe) + prowadzenie głosem, „kamera w górnym rogu”, QC + walidacja z prośbą o powtórzenie | `guide-rules`, testy live na telefonie | 6 |
| R-04 | Błędna obserwacja modelu Edge AI (zły region/orientacja) | Dezinformacja lekarza | 3 | 3 | 9 | Tylko „wstępne obserwacje”, próg pewności ≥ 0,6, lekarz zawsze widzi wideo; feedback „trafne/nie” | E3.2/E3.3 walidacja, karta modelu | 4 |
| R-05 | Bias modelu (skóra, oświetlenie, protezy, telefon) | Nierówne działanie | 3 | 3 | 9 | Zbiór demo + „inne telefony”; metryki per klasa; ograniczenia w karcie modelu; human-in-the-loop | walidacja E3.5 | 4 |
| R-06 | Wyciek nagrania/dossier | Naruszenie prywatności (dane art. 9) | 2 | 5 | 10 | Katalog `wp-content/dp-private-dossier/` `.htaccess deny` + losowy podkatalog, pliki 0600, token + `hash_equals`, `noindex`, re-encode bez EXIF | test 403 na URL, przegląd `DP-SEC-04` | 4 |
| R-07 | Nadretencja danych | Niezgodność RODO | 2 | 4 | 8 | Retencja 30 dni + cron czyszczący (dossier i pliki); retencja R&D 30–90 dni wg zgody | test crona/inspekcja meta | 2 |
| R-08 | Ujawnienie tokenu panelu gabinetu/kliniki | Nieuprawniony dostęp do pacjentów | 3 | 4 | 12 | Tokeny 32 znaki (`hash_equals`), `noindex,nofollow`, pole kopiowania tylko w adminie, rotacja `dp_clinic_token` w razie wycieku | przegląd kodu, test 403 bez tokenu | 6 |
| R-09 | Odrzucenie fałszywe (honeypot + autofill) | Utrata zaufania / brak zapisu | 3 | 2 | 6 | Honeypot `display:none`, weryfikowany **po** OTP; poprawny kod przechodzi | `tests/e2-snippets` (kolejność) | 2 |
| R-10 | Brak wysyłki e-mail (SMTP) | Gabinet nie wie o zgłoszeniu | 4 | 3 | 12 | Zgłoszenia zawsze w `dp_lead` + panelu kliniki; SMTP w konfiguracji; fallback `admin_email`; `dp_notify_sent` | monitorowanie `dp_notify_sent`, panel | 6 |
| R-11 | Duplikaty/nieaktualne dane placówek | Błędny wybór gabinetu | 3 | 2 | 6 | Dedupe v3 (tytuł bazowy+adres), backfill usług, weryfikacja właściciela (OTP), moderacja zgłoszeń | testy PHP (dedupe) + przegląd bazy | 4 |
| R-12 | Nieuprawniona edycja wizytówki | Fałszywe dane w ofercie | 2 | 4 | 8 | OTP + sesja edycji 30 min + moderacja zmian dla nieprzejętych wizytówek; whitelist meta | `tests/e2-snippets`, test live | 4 |
| R-13 | Przeciążenie/nadużycie endpointów (spam zgłoszeń) | Niedostępność, koszty | 3 | 2 | 6 | Rate limity (triage 40/min, submit 10/h, booking 8/10 min), nonce, honeypot | testy limitów (np. DP-SEC-03 429) | 4 |
| R-14 | Niezgodność prawna komunikacji (claims) | Sankcje UOKiK / podważenie wniosku | 2 | 5 | 10 | Polityka claims (`01`), jawne oznaczenie partnerstwa i kryteriów, „nie diagnoza” w UI/IFU | przegląd treści + prawnik | 4 |
| R-15 | Awaria hostingu / utrata danych | Przerwa działania, utrata dossier | 2 | 4 | 8 | Kopie hostingu, dziennik/commit repo, dokumentacja procedury odtworzenia `[ ]` | test odtworzenia `[ ]` | 4 |

## 3. Wnioski wstępne
1. Ryzyka najwyższe (R-03, R-08, R-10) wymagają **testów live** przed pilotażem i procedur operacyjnych (SMTP, rotacja tokenów).
2. Żadne ryzyko nie jest eliminowane wyłącznie przez AI — zawsze działa **human-in-the-loop** i pełne wideo.
3. Przegląd rejestru: po każdym etapie (E3.2, E3.3, E3.5) oraz po incydencie; wpis w dzienniku.

## 4. Powiązane
`docs/regulatory-scope-and-risks.md` (start), `04-plan-walidacji-klinicznej.md`, `docs/engine-spec.md`.

<div style="page-break-after: always;"></div>

# 04 — Plan oceny klinicznej (MDR Zał. XIV, MEDDEV 2.7/1 rev. 4)

> `SZKIC v0.1` (2027-01-01) · do weryfikacji z konsultantem medycznym i prawnikiem · `[instrument]`

## 1. Cel oceny
Wykazanie, że System (MDSW, klasa IIa wstępnie) **bezpiecznie wspiera wstępną kwalifikację stomatologiczną** i nie wprowadza w błąd:
- **C1 — bezpieczeństwo triage:** czy czerwone flagi są wykrywane kompletnie (wysoka czułość) i czy pacjent z objawami pilnymi nie otrzymuje komunikatu „planowe”?
- **C2 — trafność mapowania usługa/widełki:** zgodność proponowanej usługi i widełek z oceną lekarza.
- **C3 — jakość dossier:** czy lekarz otrzymuje kompletny, czytelny materiał (wywiad + nagranie + zgody) umożliwiający kontakt?
- **C4 (po E3.3) — zgodność wstępnych obserwacji** (region/orientacja) z oceną lekarza.
- **C5 — użyteczność i dostępność:** pacjent kończy proces bez pomocy (czas, błędy, powody przerwania).

## 2. Pytania badawcze i punkty końcowe
| ID | Pytanie | Punkt końcowy | Kryterium akceptacji (wstępne) |
|---|---|---|---|
| C1 | Czy system poprawnie klasyfikuje przypadki pilne? | czułość red flag (odsetek wykrytych) | **czułość ≥ 99%** (0 przeoczeń w zbiorze ≥ 300 przypadków symulowanych/walidacyjnych) |
| C2 | Zgodność mapowania usługi | % zgodnych z oceną 2 lekarzy | ≥ 85% (kappa ≥ 0,6) |
| C3 | Kompletność dossier | % dossier z wywiadem + wideo + zgodami + oceną jakości | ≥ 95% |
| C4 | Zgodność obserwacji AI z lekarzem | precision/recall per klasa | precision ≥ 0,80 dla „zęby”, ≥ 0,70 pozostałe; `[do kalibracji]` |
| C5 | Ukończenie procesu przez pacjenta | % rozpoczętych → wysłane dossier | ≥ 70%; mediana czasu ≤ 5 min |

## 3. Populacja i próba
- Pacjenci zgłaszający się do gabinetów partnerskich (dorośli; dzieci z opiekunem) + przypadki symulowane (scenariusze red flag) — `[szczegóły rekrutacji]`.
- Wielkość: `[min. N = 100–300 pacjentów, 300+ przypadków red flag]` — do ustalenia z konsultantem i biostatystykiem.
- Kryteria wyłączenia: nagłe stany wymagające natychmiastowej pomocy (kierowane poza Systemem), brak zgody.

## 4. Metody i dane
1. **Analiza danych z pilotażu** (anonimizowane dossier, oceny lekarzy z panelu: `dp_status`, feedback „trafne/nie”).
2. **Badanie obserwacyjne** w gabinetach partnerskich (zgody art. 9 RODO, umowa powierzenia).
3. **Testy symulowane** (scenariusze red flag: RF-01…RF-06 — `tests/engine-rules.php` + testy eksperckie).
4. **E3.5 — walidacja kliniczna modelu** (karta modelu, zbiór testowy „inne telefony”).

## 5. Etyka, RODO, rejestracja
- Opinia komisji bioetycznej: `[ ]` (wymagana przed zbieraniem danych pacjentów na potrzeby oceny klinicznej).
- Rejestracja badania: `[ ]`; ubezpieczenie OC: `[ ]`.
- Zgody: `docs/consent-rd.md` (R&D) + zgody w procesie (art. 9 RODO), prawo wycofania, retencja 30–90 dni.

## 6. Analiza i raport
- Statystyka: czułość/swoistość, PPV/NPV, kappa, macierz pomyłek; przedziały ufności; analiza podgrup (wiek, urządzenie, oświetlenie).
- Dokumenty wyjściowe: **CER** (Clinical Evaluation Report), plan przeglądu literatury, karta modelu, raport z błędów.
- Kryteria „stop”: czułość red flag < 99% → blokada pilotażu i korekta reguł.

## 7. Harmonogram (w ramach 12 miesięcy projektu)
| Miesiąc | Działanie |
|---|---|
| M1–2 | plan, zgody, umowy z gabinetami, opinia KE `[ ]` |
| M3–6 | pilotaż (100–300 pacjentów), zbieranie ocen lekarzy |
| M6–9 | E3.2–E3.3 (model), zbiór testowy, testy symulowane |
| M9–12 | analiza, CER, karta modelu, wnioski do dokumentacji MDR |

<div style="page-break-after: always;"></div>

# 05 — Instrukcja użytkowania (IFU) — szkic

> `SZKIC v0.1` (2027-01-01) · do weryfikacji prawnej/MDR · wersja produktu: repo v0.14.x · `[instrument]`

## 1. Przeznaczenie (skrót)
DentPilot to oprogramowanie wspierające **wstępną kwalifikację stomatologiczną**: wywiad objawowy, krótkie nagranie wideo według wskazówek, orientacyjna wycena i przekazanie dossier wybranemu gabinetowi. **To nie diagnoza ani porada medyczna.** Lekarz samodzielnie ocenia nagranie i stan pacjenta.

## 2. Ostrzeżenia (ważne)
- W nagłych przypadkach (**obrzęk twarzy/szyi z gorączką, trudność w oddychaniu lub połykaniu, szczękościsk, uraz, krwawienie nie do zatamowania, silny ból ≥ 8 z obrzękiem**) **dzwoń 112/999 lub zgłoś się na SOR** — System zablokuje zgłoszenie i pokaże ten komunikat.
- Wynik „wstępnej kwalifikacji” i widełki cen są **orientacyjne**; ostateczna cena i sposób leczenia po badaniu w gabinecie.
- Nie używaj Systemu do przesyłania danych innych osób bez ich zgody.

## 3. Pacjent — kroki
1. **Wywiad:** objaw, czas trwania, ból (0–10), obrzęk, gorączka, uraz, krwawienie, szczękościsk/oddychanie, wiek, miasto, opcjonalny opis.
2. **Nagranie:** na telefonie — kamera **tylna + lampa** (kamera jest w górnym rogu telefonu — skieruj tym rogiem na usta), trzymaj telefon ok. 25 cm od ust; słuchaj poleceń asystenta (głos + wibracja).
   - Na komputerze: zeskanuj kod QR (kontynuacja na telefonie) lub wgraj plik wideo.
   - Lampa błyskowa może podrażnić oczy — możesz przymknąć je na czas nagrywania.
3. **Wyniki:** zobacz wstępną kwalifikację, proponowaną usługę i orientacyjny koszt; wybierz gabinet (filtry: odległość, NFZ, rabat partnerski).
4. **Zgody i wysyłka:** podaj imię i telefon (wymagane), e-mail opcjonalnie; zaznacz **zgodę na kontakt** i **zgodę na przekazanie nagrania i wywiadu wybranemu gabinetowi** (dane zdrowotne — art. 9 RODO); wyślij dossier.
5. **Status:** śledź na stronie statusu; możesz poprosić o wysłanie zgłoszenia do kolejnego gabinetu lub zażądać usunięcia danych.
6. Alternatywnie: **„Umów wizytę”** na wizytówce gabinetu (imię + telefon + zgoda; gabinet otrzymuje zgłoszenie i oddzwania).

## 4. Gabinet (lekarz / personel)
1. Otrzymujesz powiadomienie z linkiem do **panelu gabinetu** (`/panel-gabinetu/?lead=…&t=…`) — bez danych medycznych w treści e-maila.
2. W panelu: pacjent i zgody, wywiad, wstępna kwalifikacja (z disclaimerem), wideo (z możliwością zatrzymania), poster, raport do wydruku/JSON, status obsługi (`nowe / w kontakcie / umówione / odrzucone`).
3. **Weryfikujesz samodzielnie** nagranie i wywiad; decyzję i ewentualne leczenie podejmujesz w gabinecie.
4. **Panel kliniki** (`/panel-kliniki/?gabinet=…&k=…`): lista zgłoszeń (dossier i „Umów wizytę”) z wybranego okresu (7/30/90 dni), statystyki (wyświetlenia wizytówki, wyniki triage, umówione), eksport CSV. Link i token są poufne — nie udostępniaj ich osobom trzecim.
5. Rabat DentPilot (jeśli gabinet jest partnerem): zadeklarowany w Wizytówce per zabieg (3/5/10%) — honorujesz wobec pacjentów DentPilot.

## 5. Wymagania techniczne
- Przeglądarka: aktualne Chrome/Edge (Android/Windows), Safari (iOS).
- Kamera tylna telefonu + lampa; zgoda na kamerę; stabilne połączenie.
- Nagrania: do 60 s (limit 60 MB); plik wideo WebM/MP4.

## 6. Prywatność i retencja
- Nagrania i dossier trafiają wyłącznie do wybranego gabinetu, po Twoich zgodach.
- **Retencja: 30 dni** od wysłania (potem automatyczne usunięcie danych i plików). Możesz wcześniej zażądać usunięcia.
- Dane kontaktowe: tylko do obsługi zgłoszenia; brak profilowania reklamowego.

## 7. Konserwacja i wersja
- IFU odpowiada wersji produktu z repo (v0.14.x); numer wersji i historia zmian w `docs/parp/README.md` oraz `docs/daily-log.md`.

<div style="page-break-after: always;"></div>

# 06 — RODO / DPIA — aktualizacja (nowe przetwarzania)

> `SZKIC v0.1` (2027-01-01) · do weryfikacji z prawnikiem/IOD · `[instrument]`

## 1. Administratorzy i role
- **DentPilot** (`[nazwa spółki — po utworzeniu]`) — administrator danych pacjenta w serwisie (wywiad, nagranie, zgody, zgłoszenie).
- **Gabinet** — odrębny administrator dossier przekazanego po zgodzie pacjenta (kontakt, leczenie).
- Podmioty przetwarzające: hosting (OVH), dostawca SMTP `[OVH, po konfiguracji]`, `[inni — brak]`. Zero CDN; model AI z własnego hostingu.

## 2. Nowe/zmienione przetwarzania (stan v0.14.x)
| Proces | Dane | Podstawa | Retencja | Uwagi |
|---|---|---|---|---|
| Dossier (wywiad + wideo + zgody) | dane zdrowotne (art. 9), telefon/e-mail, opcjonalnie imię | art. 6(1)(a/b) + art. 9(2)(a) — zgoda | **30 dni** | pliki `wp-content/dp-private-dossier/`, `.htaccess deny`, re-encode bez EXIF |
| „Umów wizytę” (`DP-BOOK-01`) | imię, telefon, e-mail (opcj.), preferowany termin | zgoda na kontakt (art. 6(1)(a)) | 30 dni `[do potwierdzenia]` | tworzy `dp_lead` (`dp_booking=1`), powiadamia gabinet |
| Panel kliniki (`DP-CLINIC-01`) | lista zgłoszeń + statystyki | art. 6(1)(f) — realizacja umowy partnerskiej | 30 dni (dossier) / statystyki dzienne 60 dni | token `dp_clinic_token`, `noindex`, bez PII w statystykach |
| Statystyki wyświetleń | liczniki zbiorcze (bez danych osobowych) | art. 6(1)(f) | 60 dni dziennik + sumy | `dp_stat_views`, `dp_stat_results`, `dp_stat_daily` |
| R&D — zbiór nagrań demo | nagrania bez twarzy + etykiety | art. 9(2)(a) — **odrębna zgoda** (`docs/consent-rd.md`) | 30–90 dni | brak identyfikatorów; podział 70/15/15 po sesji |
| OTP do edycji wizytówki | e-mail, kod (hash) | art. 6(1)(b/f) | kod 15 min; sesja edycji 30 min | honeypot po OTP; rate limit |
| Formularz „Zarządzaj gabinetem” | e-mail, dane placówki | umowa/uzasadniony interes | do moderacji | zmiany nieprzejętych → `dp_pending_changes_json` |

## 3. Ocena ryzyka dla praw i wolności (DPIA, skrót)
- **Wysokie ryzyko** ze względu na dane zdrowotne (art. 9) i wideo → wymagane: zgody, minimalizacja, retencja, szyfrowanie transportu (HTTPS), kontrola dostępu (tokeny, `0600`, `.htaccess`).
- Środki: `DP-SEC-04` (nagłówki), `hash_equals` dla tokenów, `noindex` paneli, katalog prywatny poza `/uploads/`, re-encode JPEG bez EXIF, brak telefonu gabinetu na froncie (kontakt przez DentPilot).
- Ryzyko rezydualne: backup hostingu zawiera dossier do 30 dni — zgodnie z polityką retencji `[potwierdzić z OVH]`.

## 4. Prawa osób
- Dostęp, sprostowanie, usunięcie, ograniczenie, przenoszenie, sprzeciw, wycofanie zgody: kanał `[e-mail IOD]`; realizacja techniczna: usunięcie dossier + meta + plików (cron retencji).
- Zgoda R&D: odrębna, dobrowolna, wycofalna (`docs/consent-rd.md`).

## 5. Rejestr czynności (art. 30) — uzupełnić
`[ ]` rejestr zbiorów, podstawa, kategorie, odbiorcy, retencja, środki bezpieczeństwa — do prowadzenia od utworzenia spółki.

<div style="page-break-after: always;"></div>

# 07 — Innowacyjność i stan techniki (pod wniosek PARP)

> `SZKIC v0.1` (2027-01-01) · `[instrument]` · bez deklaracji medycznych poza intended purpose

## 1. Na czym polega innowacyjność
| Obszar | Stan rynkowy (typowo) | DentPilot | Wartość |
|---|---|---|---|
| Kwalifikacja wstępna | formularze, katalogi, wyszukiwarki | **wywiad regułowy + krótkie wideo** + deterministyczne **red flagi** (bez LLM w ścieżce decyzji) | bezpieczeństwo (112/999), brak halucynacji |
| Prowadzenie pacjenta przy nagraniu | brak lub tekstowe instrukcje | **asystent kadru** (MediaPipe Face Landmarker, **lokalnie na telefonie**, głos + wibracja, dwufazowo: twarz → przybliżenie) | jakość materiału bez patrzenia na ekran |
| Analiza obrazu | chmura/black-box | **Edge AI** (plan E3): wstępne obserwacje **region/orientacja** kadru, model ≤ 6 MB, inferencja lokalna | prywatność + koszt 0 zł |
| Przekazanie zgłoszenia | telefon/e-mail | **dossier** (wywiad + wideo + QC + zgody) + **kaskada** do kolejnych gabinetów + strona statusu | kompletny materiał dla lekarza |
| Wycena | „zapytaj gabinet” | orientacyjne widełki regionalne + **ceny/rabaty gabinetu** (deklaracja), uczciwe komunikaty | przewidywalność kosztu |
| Gabinet | brak narzędzi | **panel gabinetu** (dossier) + **panel kliniki** (statystyki, CSV) + **program partnerski** (rabaty per zabieg 3/5/10%) | relacja pacjent–gabinet i przewaga gabinetu |

## 2. Nowość w skali kraju/regionu
- **Połączenie** w jednym procesie: przesiew regułowy + wideo z lokalnym asystentem + Edge AI ujęcia + rabaty partnerskie — brak takiego rozwiązania w katalogach/wyszukiwarkach (Booksy, Znany Lekarz) i w katalogach NFZ.
- **Zero-cost AI:** cała inferencja u pacjenta (przeglądarka), brak kosztów chmury i brak wysyłki obrazu → model możliwy do skalowania w małych gabinetach i w regionie.
- **Bezpieczeństwo:** red flagi przed AI, brak diagnozy (MDR/AI Act human-in-the-loop), pełna ścieżka audytowa (repo, testy, rejestry).

## 3. Poziom gotowości technologicznej (TRL)
| Element | TRL dziś | Docelowo w projekcie |
|---|---|---|
| Silnik triage + wideo + dossier (E1/E2/E2.1) | **7–8** (działa produkcyjnie na dentpilot.pl) | 9 (po certyfikacji) |
| Asystent kadru (E3‑G) | 7 (wdrożony na telefonach) | 8 |
| Model Edge AI region/orientacja (E3.1–E3.3) | **3–4** (dane: narzędzie etykietowania gotowe) | 6–7 |
| Panel kliniki + program partnerski | 7 | 8 |

## 4. Własność intelektualna
- Kod: repo git (autor: DentPilot / `[spółka]`), licencje SOUP zgodne z komercją (WordPress GPL, MediaPipe Apache‑2.0 `[potwierdzić]`, TF.js Apache‑2.0).
- Znak towarowy „DentPilot”: `[zgłoszenie UPRP — plan]`; domena `dentpilot.pl`; dane: rejestry publiczne + wkład własny (`docs/data-sourcing-compliance.md`).

## 5. Komercjalizacja (po certyfikacji)
- **Model B2B2C:** pacjent bezpłatnie; gabinety: abonament partnera (99/199 zł) + rabaty dla pacjentów DentPilot; opcjonalnie usługi premium (raport, priorytet).
- **Skalowanie:** cała Polska (16 województw), eksport (język EN/UA `[plan]`) — dopiero po CE i walidacji klinicznej.
- **Wskaźniki:** liczba gabinetów, wyświetlenia wizytówek, zgłoszenia, umówione wizyty (panel kliniki — dane z v0.14).

## 6. Ryzyka innowacji (skrót — pełne w `03`)
1. Regulacje (MDR/AI Act) → ścieżka klasy IIa, human‑in‑the‑loop, dokumentacja od dziś.
2. Jakość danych AI (mało danych) → zbiór demo 300–600 klatek/klasę + gabinet partnerski (zgody).
3. Adopcja gabinetów → program partnerski z realną korzyścią (pacjent + rabat + panel).

<div style="page-break-after: always;"></div>

# 08 — Ścieżka rozwoju i zasady przed złożeniem wniosku (stage‑gate)

> `SZKIC v0.1` (2027-01-01) · **priorytet: żadne działanie przed wnioskiem nie może kolidować z procedurami programu** · `[instrument]`

## 1. Etapy (stage‑gate)
| Etap | Co wolno | Czego nie wolno / na co uważać | Dowód |
|---|---|---|---|
| **0. Przygotowanie (teraz)** | prototyp R&D, testy wewnętrzne, dokumentacja MDR, zbieranie zgód R&D, rozmowy z gabinetami | **brak sprzedaży** wyrobu/abonamentu jako gotowego produktu; **brak deklaracji CE**; **brak obietnic medycznych**; nie zgłaszać kosztów do innych programów | repo, ten pakiet, `docs/daily-log.md` |
| **1. Inkubacja** (Platformy Startowe — jeśli wybrane) | udział w inkubacji operatora, mentoring, walidacja pomysłu | nie zawierać zobowiązań wykluczających grant (np. wyłączność, zbycie IP) | umowa inkubacji `[ ]` |
| **2. Wniosek do PARP** | przygotowanie wniosku, budżet, harmonogram, zespół | nie rozpoczynać wydatków „pod projekt” przed podpisaniem umowy o dofinansowanie; koszty poniesione przed datą kwalifikowalności **nie** będą refundowane | wniosek `[ ]` |
| **3. Projekt** | realizacja wg kamieni milowych, wynagrodzenia zespołu, certyfikacja, walidacja | zmiany zakresu tylko przez aneks; dokumentowanie każdego wydatku | raporty, faktury, dziennik |

## 2. Zasady „wolno / nie wolno” (obowiązują wszystkich w zespole)
**Wolno:**
1. rozwijać prototyp i go testować (oznaczenie „wersja testowa/R&D”, bez CE),
2. zbierać dane demo/R&D z pisemną zgodą (`docs/consent-rd.md`) i anonimizować,
3. publikować materiały edukacyjne bez claims medycznych,
4. rozmawiać z gabinetami o pilocie (bez pobierania opłat za wyrób przed decyzją `[potwierdzić z operatorem]`),
5. rejestrować godziny/koszty jako wkład własny (arkusz + dziennik).

**Nie wolno:**
1. reklamować się jako „wyrób medyczny”, „certyfikowany”, „diagnozuje”,
2. sprzedawać abonamentów/„programu partnerskiego” jako gotowej usługi medycznej przed CE i decyzją programu,
3. używać tych samych kosztów w dwóch źródłach finansowania (dublowanie),
4. scrapować danych ani używać zdjęć bez zgód,
5. zawierać umów z wyłącznością/zastawem IP, które mogłyby blokować projekt PARP.

## 3. Ślad audytowy / dowody dla PARP
- **Kod:** git (historia commitów, autor, daty) + wersje `DP_*_VERSION` + testy CI.
- **Dokumentacja:** `docs/parp/*`, `docs/engine-spec.md`, `docs/snippets-registry.md`, `docs/daily-log.md`.
- **Wkład własny:** rejestr czasu (arkusz: data, osoba, zadanie, godziny) — `[do założenia]`; koszty własne (faktury) `[do założenia]`.
- **Dane:** rejestr zbiorów (RODO art. 30), zgody, polityka retencji (`06`).
- **Zgody/umowy:** gabinety partnerskie (pilotaż), zgody R&D, umowy z konsultantami.

## 4. Checklista przed złożeniem wniosku
- `[ ]` wybrany instrument i regulamin naboru (→ `09`)
- `[ ]` spółka utworzona (jeśli wymagana) / PKD zgodne z oprogramowaniem medycznym `[ ]`
- `[ ]` budżet i harmonogram zgodne z limitami (→ `10`, weryfikacja kwot i ryczałtów)
- `[ ]` wkład własny 15% — źródło i sposób wniesienia potwierdzone
- `[ ]` zgoda na wynagrodzenie kierownika w projekcie (UoP) — zgodna z regulaminem
- `[ ]` IP przeniesione/licencjonowane do spółki `[ ]`
- `[ ]` dokumentacja MDR w wersji dołączonej do wniosku (ten pakiet)
- `[ ]` brak konfliktu z innymi programami (oświadczenia)
- `[ ]` terminy: data kwalifikowalności kosztów, okres trwałości `[ ]`

## 5. Rytm przeglądów
Co miesiąc: przegląd ryzyk (`03`), postęp E‑etapów, zgodność z zasadami (ten dokument). Wpis w `docs/daily-log.md`.

<div style="page-break-after: always;"></div>

# 09 — Wybór instrumentu wsparcia (PARP / Podkarpacie)

> `SZKIC v0.1.1` (2027-01-01) · **do potwierdzenia w aktualnych regulaminach naborów** · `[instrument]`

## 1. Sytuacja wyjściowa (stan na 2027-01-01)
- Brak spółki — **spółka do utworzenia pod projekt**.
- Model: **inkubacja → wniosek → projekt**.
- Grant ok. **600 000 zł** + **15% wkładu własnego** (85% wsparcia).
- Zespół: 1–2 osoby (kierownik projektu na UoP, wsparcie B+R zlecone); czas: **12 miesięcy**.
- Produkt: MDSW (klasa IIa wstępnie), etap R&D (TRL 3–8 zależnie od elementu).

## 2. Porównanie ścieżek
| Kryterium | **Platformy Startowe (PARP)** | **FENG — Ścieżka SMART (PARP)** | **FEPW 2021–2027 (Podkarpacie; WUP/UM, nie PARP)** |
|---|---|---|---|
| Dla kogo | startupy z pomysłem; **inkubacja → nowa firma** | istniejące przedsiębiorstwa (MŚP) z planem B+R/wdrożenia | przedsiębiorcy z Podkarpacia (B+R, wdrożenia, bony, usługi) |
| Czy pasuje do „brak spółki” | **tak** (spółka po inkubacji) | nie (trzeba istnieć w dniu złożenia) | zależy od działania (członek = przedsiębiorca) |
| Kwota | zwykle rzędu **~600 tys. zł** w etapie grantowym | zależna od ścieżki i wielkości firmy | zwykle niższe kwoty / bony |
| Wkład własny | często **15–20%** | zależny (np. 20–30%+) | zależny od działania; bywa 15% |
| Inkubacja | **tak (etap 1)** | nie | nie (czasem usługi rozwojowe) |
| Złożoność wniosku | średnia, dwuetapowo | wysoka (B+R + wdrożenie, kryteria strategiczne) | średnia/niska (regionalne) |
| Kiedy wybrać | **gdy budujemy spółkę od zera i chcemy wsparcia w inkubacji** | gdy firma ma zespół, historię i zdolność do wdrożenia | jako **backup** albo uzupełnienie (np. bony na usługi) |

## 3. Rekomendacja wstępna
1. **Ścieżka główna: Platformy Startowe (PARP)** — najlepiej pasuje do „brak spółki → inkubacja → wniosek ~600 tys. zł + 15% wkładu”.
2. **Backup: FEPW (Podkarpacie)** — sprawdzić aktualne nabory (B+R, bony na innowacje, usługi rozwojowe); 15% wkładu jest tam często spotykane.
3. **Ścieżka SMART** — rozważyć dopiero, gdy będzie spółka z zespołem i planem wdrożenia; obecnie ryzyko odrzucenia wysokie.

## 4. Pytania do zadania operatorowi/PARP na piśmie (przed decyzją)
> Pełna lista pytań (**P-01…P-29**, grupy A–F), rejestr odpowiedzi i szkielet pisma: **`11-pytania-do-operatora.md`**. Poniżej skrót — 10 pytań.
1. Czy przy braku spółki mogę aplikować jako osoba fizyczna / czy spółkę tworzy się po inkubacji? Jaki typ spółki i PKD?
2. Jaka jest **maksymalna intensywność wsparcia** i **maksymalna kwota grantu** w bieżącym naborze (czy 600 000 zł + 15% jest dopuszczalne)?
3. Czy **wynagrodzenie kierownika projektu (UoP)** jest kosztem kwalifikowalnym? Jakie limity stawek (średnie rynkowe)?
4. Jak rozliczane są **koszty pośrednie** (ryczałt 7% / 15% / inny)?
5. Czy w kosztach bezpośrednich kwalifikują się: **certyfikacja (MDR/ISO 13485/IEC 62304/ISO 14971, audyt NB), lekarz konsultant, walidacja kliniczna, prawnik/IP, telefony testowe, hosting**?
6. Czy **wkład własny** może być wniesiony w formie wynagrodzenia/środków własnych i w jakiej proporcji?
7. Czy praca wykonana **przed złożeniem wniosku** może być wkładem własnym / czy koszty muszą być poniesione po dacie kwalifikowalności?
8. Jak wygląda **przeniesienie IP** (kod, dane, znak towarowy) do nowej spółki i czy jest wymagane?
9. Jaki jest **maksymalny czas trwania projektu** (czy 12 miesięcy jest dopuszczalne) i okres trwałości?
10. Czy **równoległe ubieganie się** o FEPW (inne koszty) jest dozwolone i jak uniknąć podwójnego finansowania?

## 5. Decyzja i kryteria wyboru
- Jeśli odpowiedzi potwierdzą: brak spółki OK, 600 tys. + 15%, 12 miesięcy, wynagrodzenie kierownika kwalifikowalne → **wybieramy Platformy Startowe**.
- Jeśli nie: wybieramy **FEPW** (najbliższe działanie B+R/wdrożenie dla MŚP) i dostosowujemy budżet (`10`).
- Po decyzji: uzupełniamy `[instrument]` we wszystkich dokumentach i budżet (`10`) pod limity regulaminu.

<div style="page-break-after: always;"></div>

# 10 — Budżet wstępny projektu (12 miesięcy; 600 000 zł grantu + 15% wkładu)

> `SZKIC v0.1.1` (2027-01-01) · **kwoty i kwalifikowalność do potwierdzenia w regulaminie naboru** · `[instrument]` · `[sposób wniesienia wkładu]` · **ryczałt kosztów pośrednich: 7% kosztów bezpośrednich** `[stawka wg regulaminu — P-18 w 11]`

## 1. Założenia
- Dofinansowanie **85% = 600 000 zł**; wkład własny **15% = 105 882 zł**; **razem 705 882 zł**.
- **Koszty pośrednie = ryczałt 7% kosztów bezpośrednich** (podstawa: bezpośrednie faktycznie poniesione). Stąd: **koszty bezpośrednie × 1,07 = 705 882 zł** → **bezpośrednie 659 702,80 zł**, **ryczałt 46 179,20 zł**.
- **Bez „rezerwy”** jako pozycji budżetowej (`[czy regulamin dopuszcza koszty nieprzewidziane — P-18]`). Wersja v0.1 mieszała ryczałt z rezerwą — usunięte.
- **Czas trwania: 12 miesięcy** (`[6/9/12 — do potwierdzenia]`; 6 miesięcy uznajemy za zbyt krótkie na certyfikację i walidację).
- Zespół: kierownik projektu (**UoP**, średnia rynkowa stawka), wsparcie wykonawcze (zlecenia), konsultant medyczny, doradztwo RA/QA, prawnik.
- Wszystkie wydatki projektowe; **Twoje wynagrodzenie = wynagrodzenie kierownika projektu** (koszt kwalifikowalny `[do potwierdzenia]`).
- Rozliczenie `[zaliczka/refundacja — P-10, P-22]`; VAT `[— P-09]`; zaokrąglenia groszowe `[sposób zaokrąglenia we wniosku — do potwierdzenia]`.

## 2. Budżet — koszty bezpośrednie i ryczałt (wariant R1: łączna kwota bez zmian)
| # | Kategoria | Kwota (zł) | % ogółu | Szczegóły |
|---|---|---:|---:|---|
| 1 | **Wynagrodzenie kierownika projektu — UoP** | **132 000,00** | 18,70% | 12 mies. × ok. 11 000 zł kosztu pracodawcy (brutto + składki) — średnia rynkowa `[do potwierdzenia stawką]` |
| 2 | Developer / QA (UoP lub zlecenie/B2B) | 96 000,00 | 13,60% | 12 × 8 000 zł; backend, PWA, testy |
| 3 | Prace B+R zlecone | 75 000,00 | 10,63% | etykietowanie danych (E3.1), wsparcie AI/ML (E3.2), przegląd bezpieczeństwa |
| 4 | Certyfikacja i doradztwo RA/QA | 170 000,00 | 24,08% | MDR (klasa IIa), ISO 13485, IEC 62304, ISO 14971, AI Act, dokumentacja, audyt jednostki notyfikowanej, tłumaczenia |
| 5 | Walidacja kliniczna | 110 000,00 | 15,58% | lekarz prowadzący/konsultant medyczny, koordynacja, opinia KE, ubezpieczenie OC |
| 6 | Infrastruktura i sprzęt | 31 702,80 | 4,49% | hosting, domeny, telefony testowe (2–3), chmura treningowa |
| 7 | Prawo, IP, RODO/DPIA, umowy, znak towarowy | 45 000,00 | 6,38% | prawnik, zgłoszenia IP/znak |
| | **Koszty bezpośrednie — razem** | **659 702,80** | 93,46% | suma pozycji 1–7 |
| 8 | **Koszty pośrednie — ryczałt 7% kosztów bezpośrednich** | **46 179,20** | 6,54% | 7% × 659 702,80 zł = 46 179,20 zł; rozliczane ryczałtem (bez dokumentowania fakturami) `[stawka/podstawa wg regulaminu — P-18]` |
| | **RAZEM** | **705 882,00** | 100% | grant 600 000,00 zł + wkład własny 105 882,00 zł |

Kontrola: 132 000 + 96 000 + 75 000 + 170 000 + 110 000 + 31 702,80 + 45 000 = **659 702,80** → + 7% (46 179,20) = **705 882,00** (zaokrąglenie groszowe `[do ustalenia z operatorem]`).

**Zmiana względem v0.1:** usunięto pozycję „rezerwa” (v0.1: ryczałt + rezerwa = 67 882,00); wolne **21 702,80 zł** przeniesiono do kosztów bezpośrednich: certyfikacja **+10 000,00**, walidacja kliniczna **+5 000,00**, prace B+R **+5 000,00**, infrastruktura **+1 702,80** (`[podział do potwierdzenia]`).

### 2.1. Wariant R2 — bez podnoszenia kosztów bezpośrednich (alternatywa)
| Pozycja | Kwota (zł) |
|---|---:|
| Koszty bezpośrednie (jak w v0.1) | 638 000,00 |
| Koszty pośrednie — ryczałt 7% | 44 660,00 |
| **Razem** | **682 660,00** |
| Grant 85% | 580 261,00 |
| Wkład własny 15% | 102 399,00 |

Wybór wariantu: `[R1 (rekomendowany — pełne 600 000 zł grantu) / R2]` — po odpowiedzi operatora (P-05, P-18 w `11`).

## 3. Wkład własny — warianty (do wyboru po regulaminie)
| Wariant | Kwota | Uwagi |
|---|---:|---|
| A. Gotówkowy | 105 882 | środki własne/pożyczka; najprostszy w rozliczeniu |
| B. W naturze — część wynagrodzenia kierownika | `[ ]` | wymaga zgody operatora na „wkład niepieniężny” |
| C. Mieszany | `[ ]` | np. 50% gotówka + 50% wynagrodzenie |

## 4. Harmonogram 12 miesięcy (kamienie milowe)
| M | Działanie | Efekt |
|---|---|---|
| 1–2 | SRS/architektura, dokumentacja MDR (start), umowy z gabinetami | dokumenty, umowy |
| 1–4 | E3.1: zbiór demo 300–600 klatek | zbiór + etykiety |
| 3–6 | E3.2: trening baseline (MobileNet/EfficientNet, 2 głowy), eksport TF.js | model v1 + karta |
| 5–8 | E3.3: integracja modelu w `DP-ENGINE-01` (lazy, fallback), testy telefonów | wersja z obserwacjami |
| 5–9 | Walidacja kliniczna (pacjenci, lekarze, ocena zgodności) | dane + raport |
| 6–11 | Dokumentacja ISO 13485/IEC 62304/14971, audyt NB (jeśli dotyczy) | pakiet certyfikacyjny |
| 10–12 | Analiza, CER, karta modelu, wnioski, rozliczenie | raport końcowy |

## 5. Pozycje wymagające weryfikacji przed wnioskiem (odsyłacze do `11`)
- `[ ]` intensywność wsparcia (85/15?) i maksymalna kwota (600 000 zł?) — **P-05, P-06**
- `[x]` ryczałt kosztów pośrednich przyjęty w budżecie jako **7% kosztów bezpośrednich**; „rezerwa” **wycofana** jako pozycja — `[ ]` potwierdzić z operatorem — **P-18**
- `[ ]` limit wynagrodzenia kierownika i kwalifikowalność UoP — **P-11** (oraz developer: **P-12**)
- `[ ]` kwalifikowalność: certyfikacja, lekarz/KE, sprzęt, prawnik, znak towarowy — **P-14…P-17**
- `[ ]` VAT, data kwalifikowalności kosztów, okres trwałości — **P-09, P-20, P-21**
- `[ ]` forma prawna spółki (sp. z o.o.?) i PKD; wkład własny — sposób wniesienia — **P-01, P-07, P-08**
- `[ ]` wybór wariantu budżetu: **R1** (659 702,80 + ryczałt 46 179,20 = 705 882,00) / **R2** (638 000,00 + 44 660,00 = 682 660,00 → grant 580 261,00)
- `[ ]` zaokrąglenia groszowe (bezpośrednie 659 702,80 + ryczałt 46 179,20 = 705 882,00) i sposób prezentacji kwot we wniosku

<div style="page-break-after: always;"></div>

# 11 — Pytania do operatora/PARP na piśmie (przed decyzją)

> `SZKIC v0.1` (2027-01-01) · **do wysłania po wybraniu operatora/naboru** · `[operator]` · `[nabór]` · **nie jest poradą prawną**
> Cel: uzyskać **pisemne** potwierdzenia przed złożeniem wniosku i przed ponoszeniem kosztów „pod projekt” (→ `08` stage-gate, `09` wybór instrumentu, `10` budżet). Pytania 1–10 w `09 §4` to skrót — pełna lista poniżej.

## 1. Kontekst (do wklejenia w pismo)
- Projekt: **DentPilot / DP-VTE** — oprogramowanie medyczne (MDSW, wstępnie klasa IIa wg MDR, reguła 11) w fazie **B+R/prototyp** (TRL 3–8 zależnie od elementu; `07`). **Brak decyzji CE/MDR** i brak wprowadzania do obrotu.
- Model finansowania (docelowy): **inkubacja → wniosek PARP → projekt 12 miesięcy**; grant ok. **600 000 zł** + **15% wkładu własnego** (85/15).
- Stan formalny: **brak spółki** (`[do utworzenia]`), zespół 1–2 osoby (kierownik projektu na UoP + wsparcie B+R zlecone).
- Pytania dotyczą: formy prawnej, budżetu i kwalifikowalności, harmonogramu, IP, zgodności z innymi programami.

## 2. Pytania (A–F)
> Odpowiedzi prosimy **na piśmie** (e-mail z odpowiedzią albo pismo) — wpisujemy je do rejestru w §3 i odsyłamy do dokumentów `08`/`09`/`10`. `[ ]` = brak odpowiedzi.

### A. Forma prawna i aplikowanie
- **P-01** Czy przy braku spółki mogę aplikować jako osoba fizyczna, czy spółka musi istnieć już w dniu złożenia wniosku? Kiedy najpóźniej musi powstać (po inkubacji / przed podpisaniem umowy / przed pierwszą wypłatą)? Jaki typ spółki (sp. z o.o.?) i jakie PKD (np. 62.01.Z, 72.11.Z, 86.23.Z)? — *dotyczy: 08 §4, 09 §5.* Odpowiedź: `[ ]`
- **P-02** Czy wspólnicy/kierownik projektu mogą być jednocześnie beneficjentem i wykonawcą? Jakie oświadczenia o braku powiązań są wymagane? — Odpowiedź: `[ ]`
- **P-03** Czy osoba fizyczna może złożyć wniosek, jeśli spółka powstanie w trakcie? Co dzieje się z kosztami/wkładem poniesionymi przed utworzeniem spółki? — Odpowiedź: `[ ]`
- **P-04** Czy zmiana formy prawnej (działalność jednoosobowa → sp. z o.o.) w trakcie projektu wymaga aneksu/zmiany wniosku? — Odpowiedź: `[ ]`

### B. Finanse i wkład własny
- **P-05** Jaka jest **maksymalna kwota grantu** i **maksymalna intensywność wsparcia** w bieżącym naborze — czy **600 000 zł + 15% wkładu (85%)** jest dopuszczalne? — *dotyczy: 10 §1–2.* Odpowiedź: `[ ]`
- **P-06** Minimalna/maksymalna wartość projektu — czy **705 882 zł** mieści się w widełkach? — Odpowiedź: `[ ]`
- **P-07** W jakiej formie można wnieść **wkład własny** (gotówka, wynagrodzenie kierownika, koszty własne)? Czy dopuszczalny jest wkład niepieniężny i co może być uznane za wkład (praca, IP)? — *dotyczy: 10 §3.* Odpowiedź: `[ ]`
- **P-08** Czy wkład własny może stanowić wynagrodzenie kierownika projektu (w proporcji grant:wkład)? Jakie dokumenty potwierdzają wniesienie (lista płac, wyciągi, rejestr czasu)? — Odpowiedź: `[ ]`
- **P-09** VAT — czy koszty brutto są kwalifikowalne, jeśli beneficjent odlicza VAT? Czy w modelu B2B2C (usługi dla gabinetów) obowiązuje zwolnienie z VAT? — Odpowiedź: `[ ]`
- **P-10** Kiedy i w jakich transzach wypłacane jest dofinansowanie (zaliczka / refundacja)? Czy potrzebna jest płynność/środki pomostowe na start? — Odpowiedź: `[ ]`

### C. Kwalifikowalność kosztów
- **P-11** **Wynagrodzenie kierownika projektu (UoP)** — czy kwalifikowalne? Jakie limity stawek (średnie rynkowe) i maksymalny udział wynagrodzeń w budżecie? — *dotyczy: 10 poz. 1.* Odpowiedź: `[ ]`
- **P-12** Developer/QA (UoP lub zlecenie/B2B) — czy kwalifikowalne obie formy? Jakie limity? — *10 poz. 2.* Odpowiedź: `[ ]`
- **P-13** **Prace B+R zlecone** (etykietowanie danych E3.1, wsparcie AI/ML E3.2, przegląd bezpieczeństwa) — kwalifikowalność, limity, warunki powiązań z wykonawcą? — *10 poz. 3.* Odpowiedź: `[ ]`
- **P-14** **Certyfikacja MDR (klasa IIa)**: jednostka notyfikowana/audyt, ISO 13485, IEC 62304, ISO 14971, AI Act, dokumentacja, tłumaczenia — czy wszystko kwalifikowalne w kosztach bezpośrednich? Czy jest limit na doradztwo/zlecenia? — *10 poz. 4.* Odpowiedź: `[ ]`
- **P-15** **Walidacja kliniczna**: lekarz prowadzący/konsultant medyczny, koordynacja, opinia komisji etycznej (KE), ubezpieczenie OC — kwalifikowalne? Czy badanie z udziałem pacjentów wymaga KE w projekcie B+R? — *10 poz. 5.* Odpowiedź: `[ ]`
- **P-16** **Prawo, IP, RODO/DPIA, umowy, znak towarowy (UPRP)** — kwalifikowalne? — *10 poz. 7.* Odpowiedź: `[ ]`
- **P-17** **Infrastruktura i sprzęt**: hosting, domeny, telefony testowe (2–3), chmura treningowa — kwalifikowalne? Limity dla środków trwałych/wyposażenia? — *10 poz. 6.* Odpowiedź: `[ ]`
- **P-18** **Koszty pośrednie — ryczałt**: jaka stawka w naborze (**7%** / 15% / inna) i od jakiej podstawy (koszty bezpośrednie poniesione)? Czy w budżecie można ująć **rezerwę / koszty nieprzewidziane** jako pozycję? — *dotyczy: 10 §1–2 (przyjęto ryczałt 7%, bez rezerwy).* Odpowiedź: `[ ]`
- **P-19** Czy koszty **utrzymania po zakończeniu projektu** (hosting, domeny, utrzymanie modelu) są kwalifikowalne w okresie trwałości, czy muszą być pokryte z własnych środków? — Odpowiedź: `[ ]`

### D. Harmonogram i rozliczenia
- **P-20** Maksymalny/minimalny **czas trwania projektu** — czy 12 miesięcy jest dopuszczalne? Jaki jest **okres trwałości** (lata, obowiązki)? — *dotyczy: 10 §4, 08 §4.* Odpowiedź: `[ ]`
- **P-21** **Data kwalifikowalności kosztów** — od kiedy (od dnia złożenia wniosku / podpisania umowy / rozpoczęcia projektu)? Czy koszty poniesione przed umową (dokumentacja, zgody, rejestr czasu) mogą być uznane za wkład własny? — Odpowiedź: `[ ]`
- **P-22** **Rozliczenie** — zaliczkowo/refundacyjnie, w jakich transzach? Czy obowiązują kamienie milowe/etapy? Czy przesunięcia między pozycjami budżetu wymagają aneksu? — Odpowiedź: `[ ]`
- **P-23** Jakie **dokumenty** są wymagane na etapie inkubacji i wniosku (wniosek, biznesplan, studium wykonalności, oświadczenia, zgody)? — Odpowiedź: `[ ]`

### E. Własność intelektualna
- **P-24** Czy **IP** (kod, dane, znak towarowy, domena) musi być przeniesione do nowej spółki? W jakim trybie (cesja, licencja wyłączna/niewyłączna) i czy są wymagania dotyczące wyłączności? — *dotyczy: 07 §4, 08 §2.* Odpowiedź: `[ ]`
- **P-25** Czy **kod/dane/znak** wniesione przez osobę fizyczną (wspólnika) mogą stanowić wkład niepieniężny do spółki? Jak to wycenić/dokumentować? — Odpowiedź: `[ ]`
- **P-26** Kto posiada prawa do **raportów, wyników badań i danych** powstałych w projekcie — beneficjent w całości, czy operator ma prawa/wymóg udostępnienia? — Odpowiedź: `[ ]`

### F. Zgodność z innymi programami i obowiązki
- **P-27** Czy **równoległe ubieganie się** o wsparcie z **FEPW** (Podkarpacie — bony, usługi rozwojowe, inne koszty) jest dozwolone? Jak wygląda oświadczenie o braku podwójnego finansowania? — *dotyczy: 09 §2–3.* Odpowiedź: `[ ]`
- **P-28** Jakie **zobowiązania w okresie trwałości** (utrzymanie spółki, zatrudnienia, wskaźników, sprawozdawczość, kontrole)? — Odpowiedź: `[ ]`
- **P-29** Co się dzieje, jeśli spółka nie powstanie lub projekt nie zostanie ukończony (zwrot grantu, zabezpieczenia, ubezpieczenie)? — Odpowiedź: `[ ]`

## 3. Rejestr wysyłki i odpowiedzi
| Nr | Skrót pytania | Wysłano (data) | Odpowiedź (data) | Treść / źródło | Wpływ na dokumenty |
|---|---|---|---|---|---|
| P-01 | Aplikowanie bez spółki, typ spółki, PKD | `[ ]` | `[ ]` | `[ ]` | 08 §4, 09 §5 |
| P-02 | Beneficjent = wykonawca; oświadczenia | `[ ]` | `[ ]` | `[ ]` | 08 §4 |
| P-03 | Osoba fizyczna → spółka w trakcie; koszty przed spółką | `[ ]` | `[ ]` | `[ ]` | 08 §4, 10 §3 |
| P-04 | Zmiana formy prawnej a aneks | `[ ]` | `[ ]` | `[ ]` | 08 §1 |
| P-05 | Maks. grant i intensywność (600 tys. + 15%) | `[ ]` | `[ ]` | `[ ]` | 09 §4, 10 §1 |
| P-06 | Min/maks. wartość projektu (705 882 zł) | `[ ]` | `[ ]` | `[ ]` | 10 §1 |
| P-07 | Forma wkładu własnego (gotówka/natura) | `[ ]` | `[ ]` | `[ ]` | 10 §3 |
| P-08 | Wkład = wynagrodzenie kierownika; dokumenty | `[ ]` | `[ ]` | `[ ]` | 10 §3 |
| P-09 | VAT (brutto/netto, zwolnienie B2B2C) | `[ ]` | `[ ]` | `[ ]` | 10 §5 |
| P-10 | Transze wypłat / płynność | `[ ]` | `[ ]` | `[ ]` | 10 §4–5 |
| P-11 | Kierownik UoP — kwalifikowalność, limity | `[ ]` | `[ ]` | `[ ]` | 10 poz. 1 |
| P-12 | Developer/QA UoP/zlecenie — limity | `[ ]` | `[ ]` | `[ ]` | 10 poz. 2 |
| P-13 | Prace B+R zlecone — limity, powiązania | `[ ]` | `[ ]` | `[ ]` | 10 poz. 3 |
| P-14 | Certyfikacja MDR/ISO/IEC/AI Act/audyt NB | `[ ]` | `[ ]` | `[ ]` | 10 poz. 4 |
| P-15 | Walidacja kliniczna, KE, OC | `[ ]` | `[ ]` | `[ ]` | 10 poz. 5 |
| P-16 | Prawo, IP, RODO/DPIA, znak towarowy | `[ ]` | `[ ]` | `[ ]` | 10 poz. 7 |
| P-17 | Hosting, domeny, telefony, chmura | `[ ]` | `[ ]` | `[ ]` | 10 poz. 6 |
| P-18 | Ryczałt kosztów pośrednich (7%/15%), rezerwa | `[ ]` | `[ ]` | `[ ]` | 10 §1–2 |
| P-19 | Koszty utrzymania po projekcie (okres trwałości) | `[ ]` | `[ ]` | `[ ]` | 10 §5 |
| P-20 | Czas trwania 12 mies., okres trwałości | `[ ]` | `[ ]` | `[ ]` | 10 §4 |
| P-21 | Data kwalifikowalności; koszty przed umową | `[ ]` | `[ ]` | `[ ]` | 08 §1–2, 10 §5 |
| P-22 | Rozliczenie/transze/kamienie milowe/przesunięcia | `[ ]` | `[ ]` | `[ ]` | 10 §4–5 |
| P-23 | Dokumenty na etapie inkubacji/wniosku | `[ ]` | `[ ]` | `[ ]` | 08 §4 |
| P-24 | Przeniesienie IP do spółki (cesja/licencja) | `[ ]` | `[ ]` | `[ ]` | 07 §4, 08 §4 |
| P-25 | Wkład niepieniężny (kod/dane/znak) | `[ ]` | `[ ]` | `[ ]` | 07 §4, 10 §3 |
| P-26 | Prawa do raportów, wyników, danych | `[ ]` | `[ ]` | `[ ]` | 07 §4 |
| P-27 | Równoległe FEPW / brak podwójnego finansowania | `[ ]` | `[ ]` | `[ ]` | 09 §2–3, 08 §2 |
| P-28 | Zobowiązania w okresie trwałości | `[ ]` | `[ ]` | `[ ]` | 08 §4 |
| P-29 | Niepowodzenie projektu / zwrot grantu | `[ ]` | `[ ]` | `[ ]` | 08 §1 |

## 4. Szkielet pisma (do uzupełnienia i wysłania)
```
Do: [operator / PARP — nazwa, adres e-mail]
Od: [imię i nazwisko], [telefon], [e-mail]
Data: [ ]
Dotyczy: nabór [nazwa naboru] — pytania przed złożeniem wniosku (DentPilot / DP-VTE)

Szanowni Państwo,

prowadzę prace B+R nad projektem DentPilot (oprogramowanie wspierające wstępną kwalifikację stomatologiczną; na obecnym etapie prototyp — bez deklaracji CE/MDR). Planuję ubiegać się o wsparcie w naborze [nazwa] i przed złożeniem wniosku chciałbym potwierdzić kilka kwestii formalnych, finansowych i dotyczących kwalifikowalności kosztów.

Proszę o odpowiedź na piśmie na poniższe pytania (numeracja wg załączonej listy P-01…P-29):
1. [P-01] …
2. [P-05] …
…

Odpowiedzi posłużą wyłącznie do przygotowania wniosku i budżetu. Załączam skrótową charakterystykę projektu [1 str., opcjonalnie].

Z poważaniem,
[imię i nazwisko], [stanowisko/podpis]

Załączniki: [ ] lista pytań (`11-pytania-do-operatora.md`), [ ] skrót charakterystyki projektu
```

## 5. Zasady i kolejność wysyłki
1. Wysyłamy **mailem na adres operatora/naboru** (i/lub przez formularz kontaktowy) — treść z §4; kopia w `docs/` (wersja do wysłania) i wpis w `docs/daily-log.md`.
2. Odpowiedzi wpisujemy do rejestru (§3): **data, treść, źródło**; pola `[ ]` w `08`/`09`/`10` uzupełniamy dopiero po odpowiedzi (z odsyłaczem do numeru P-xx).
3. Po odpowiedziach: **decyzja o instrumencie** (`09 §5`) i **wariant budżetu** (`10 §2.1`: R1/R2) — wpis w `daily-log.md`.
4. Żadnych zobowiązań (umowy, wydatki „pod projekt”) przed pisemnym potwierdzeniem — zasady z `08 §2`.

---

_Koniec pakietu · wygenerowano: 2027-01-01 18:01_
