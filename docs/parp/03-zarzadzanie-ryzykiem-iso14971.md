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
