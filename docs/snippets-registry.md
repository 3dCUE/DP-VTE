# Rejestr snippetów DentPilot.pl (WPCode)

> Stan na: 2026-12-27. Źródło: eksport z WPCode (`snippets/snippety/*.txt`, 2026-12-27) oraz aktualny plik `snippets/dp-list-01.php` (v7.5).
> Konwencja: w WPCode snippety PHP wklejamy **bez** `<?php` (WPCode dodaje je sam). Kopie w repo `snippets/<id>.php` mają na początku `<?php`, żeby były samodzielnymi plikami PHP (UTF-8 bez BOM).

## Zasady utrzymania rejestru
- Nowy snippet → nowy wiersz + plik `snippets/<id>.php` (lub `.js`/`.css`/`.html`).
- Wyłączenie/usunięcie → zmiana statusu: `ACTIVE`, `INACTIVE`, `TEMP`, `LEGACY`, `MISSING`.
- Każda zmiana kodu → wpis w `docs/daily-log.md` (po polsku) + aktualizacja wersji w uwagach.

## Lista snippetów (20)

| ID | Plik (repo) | Rola | Typ | Gdzie użyty (shortcode / hook / strona) | Status | Zależności i uwagi |
|---|---|---|---|---|---|---|
| **DP-ADMIN-CLAIMS** | `snippets/dp-admin-claims.php` | Panel moderacji zgłoszeń przejęcia wizytówek (kolumna, filtr, Akceptuj/Odrzuć) | PHP | admin: `edit.php?post_type=placowka`; hooki `manage_placowka_posts_columns`, `admin_init`, `admin_notices`, `restrict_manage_posts`, `pre_get_posts` | ACTIVE | Czyta `dp_claim_status`, `pending_owner_email`, `dp_claim_requested_at`, `dp_pending_changes_json`, `owner_email` (z `DP-SEC-01`); zapisuje `dp_claim_reviewed_at`, `dp_claim_reviewed_by`; stosuje tylko dozwolone meta z bufora |
| **DP-CORE-SPECS** | `snippets/dp-core-specs.php` | Wspólny katalog specjalizacji `dp_get_specs_catalog()` | PHP | globalny rejestr funkcji | ACTIVE | Używany przez `DP-SEC-01` (walidacja `dp_specs`); uwaga: katalog nie ma kluczy `zachowawcza`, `zachowawczy`, `estetyczna`, których używa `DP-LIST-01` — do ujednolicenia |
| **DP-DEMAND-01** | `snippets/dp-demand-01.php` | Tabela `wp_dp_city_demand` + statystyki popytu (admin) | PHP | funkcja `dp_log_city_demand()`; menu admina „Statystyki popytu”; hook `init` | ACTIVE | Używany przez `DP-SEARCH-01`; opcja wersji `dp_city_demand_db_ver` = 1.1 |
| **DP-ENGINE-01** | `snippets/dp-engine-01.php` | Silnik wstępnej kwalifikacji stomatologicznej (E1, v0.1, bez LLM): aparat+QC (Edge), wywiad, red flagi/reguły, 3 gabinety, zgody, prywatne dossier | PHP + CSS/JS inline | shortcode `[dentpilot_analiza_ai]`; AJAX `dp_engine01_triage` / `dp_engine01_submit`; `admin-post.php?action=dp_engine01_dossier`; CPT `dp_lead`; cron `dp_engine01_retention_cron`; hook `wp_robots` | ACTIVE (do wgrania) | Nowy CPT `dp_lead` (prywatny, `public=false`, `show_in_rest=false`, bez `create_posts`); katalog prywatny `wp-content/dp-private-dossier/` (`.htaccess` deny + `index.php`, pliki `0600`, re-encode JPEG bez EXIF przez `wp_get_image_editor`); retencja 30 dni (`dp_engine01_retention_days` filtr); token dossier + `X-Robots-Tag: noindex, nofollow`; nonce `dp_engine01_triage`, honeypot `dp_hp`, rate limit (triage 40/min, submit 10/h); czyta `placowka` (`Adres`, `NFZ`, `Specjalizacje`) + meta `szerokosc_geo`/`dlugosc_geo`; zależność miękka: `DP-SEC-01` (`dp_get_client_ip`) |
| **DP-FAQ-01** | `snippets/dp-faq-01.php` | FAQ regionalne + schema.org `FAQPage` (JSON-LD) | PHP | shortcode `[dentpilot_faq_miasto]`; strony miast (np. `/gabinety/warszawa/`) | ACTIVE | Parametry: `miasto`, `miejscownik`, `dopelniacz`, `region`, `ceny`; liczy placówki `placowka` po taksonomii `miasto` (found_posts + poprawna odmiana); ceny wg tierów `warszawa`/`metro`/`standard` |
| **DP-FAQ-CSS-01** | `snippets/dp-faq-css-01.php` | Style CSS akordeonu FAQ Elementor | PHP/HTML/CSS | hook `wp_head` (priorytet 9999) | ACTIVE | Globalne style `.elementor-accordion` / `.e-n-accordion` |
| **DP-FORM-01** | `snippets/dp-form-01.php` | Shortcode formularza **zarządzania wizytówką** (OTP + edycja danych, godzin, specjalizacji i cen) | PHP + CSS | shortcode `[dentpilot_zarzadzaj_gabinetem]`; strona `/zarzadzaj-gabinetem/?gabinet=<slug>` | ACTIVE (rekonstrukcja) | Odtworzony od zera po utracie oryginału; współpracuje z `DP-SEC-01` (POST `dp_manage_action` `send_otp`/`save_changes`, `dp_manage_nonce`, `dp_gabinet_slug`, `dp_owner_email`, `dp_otp_code`, `dp_company_website_hp`, `dp_adres`, `dp_kod_pocztowy`, `dp_telefon`, `dp_hours[]`, `dp_specs[]`, `dp_prices[]`) i `DP-CORE-SPECS` (`dp_get_specs_catalog()`); pokazuje komunikaty z transientów `DP-SEC-01`; wyszukiwarka placówki gdy brak `?gabinet=` |
| **DP-FORM-CSS-01** | `snippets/dp-form-css-01.php` | Style CSS formularzy Forminator + kalkulatora | PHP/HTML/CSS | hook `wp_head` (priorytet 999) | ACTIVE | Style `form.forminator-ui`, `.forminator-custom-form`, `#forminator-module-1617` (kalkulator) |

| **DP-GEO-CALC** | `snippets/dp-geo-calc.php` | Haversine + endpoint AJAX filtrów geo/cena | PHP | funkcja `dp_calculate_distance()`; AJAX `dp_filter_clinics` (`wp_ajax_`/`nopriv`) | ACTIVE (do weryfikacji użycia) | Czyta meta `szerokosc_geo`, `dlugosc_geo`, `cena_konsultacja_od`; brak wywołania w JS `DP-LIST-01`/`DP-SEARCH-01` — sprawdzić, czy nie jest to legacy |
| **DP-GEO-PRICE-FILTER** | `snippets/dp-geo-price-filter.php` | Rejestracja meta REST: geo + cena + `is_claimed` | PHP | hook `init` | ACTIVE | Meta: `szerokosc_geo`, `dlugosc_geo`, `cena_konsultacja_od`, `is_claimed` (`show_in_rest`) |
| **DP-IMPORT-01** | `snippets/dp-import-01.php` | Synchronizacja meta po imporcie WP All Import (współrzędne `Geo:`) | PHP | hook `pmxi_saved_post` (CPT `placowka`) | ACTIVE (v2) | Wersja v2 zastąpiła legacy czytające stary `uploads/dp-imports/warszawa_wp_import.csv`: parsuje `Geo: lat,lon` z `post_content` i zapisuje meta `szerokosc_geo` / `dlugosc_geo` (dla `DP-LIST-01` i `DP-GEO-CALC`) |
| **DP-LIST-01** | `snippets/dp-list-01.php` | Lista gabinetów + filtry (zabiegi, ceny, miasto, NFZ, godziny, odległość, wyszukiwarka) | PHP + CSS/JS inline | shortcode `[dentpilot_lista_gabinetow]`; `/gabinety/warszawa/` | ACTIVE (v7.5) | Główna funkcja `dp_render_gabinetow_v7` (guard `function_exists`); czyta `post_content` (`Adres`, `Godziny`, `NFZ`, `Geo`, `Telefon`, `Email`, `Strona`, `Cena <klucz> od`, `Specjalizacje`) i meta; v7.3: `data-services` + filtr zabiegów, suwak ceny, status geolokalizacji `#dp-geo-status`; v7.4: paginacja „Pokaż więcej” (24 karty) + wyświetlanie pól kontaktowych z `post_content`; v7.5: lokalizacja z atrybutu lub sluga strony, empty state zamiast wyświetlania Warszawy na stronach regionów |
| **DP-OTP-TEST** | `snippets/dp-otp-test.php` | Tymczasowy podgląd kodu OTP dla admina | PHP | filtr `wp_mail` + `loop_start`/`wp_footer`; strona `/zarzadzaj-gabinetem/` | **TEMP** — usunąć po konfiguracji SMTP | Łapie OTP z maila o temacie „Kod weryfikacyjny DentPilot.pl”; banner tylko dla `manage_options`; zależny od `DP-SEC-01` |
| **DP-POSTS-01** | `snippets/dp-posts-01.php` | Siatka artykułów blogowych (Baza wiedzy) | PHP | shortcode `[dentpilot_wpisy]` (parametry `kategoria`, `ilosc`) | ACTIVE | Standardowe `post` + kategorie; styl inline |
| **DP-SCHEMA-01** | `snippets/dp-schema-01.php` | JSON-LD `Dentist` dla wizytówek + atrybucja OSM (ODbL) w stopce | PHP | hooki `wp_head` (30), `wp_footer` (20) | ACTIVE (do wgrania) | Czyta `post_content` (`Adres`, `Godziny`, `Telefon`, `Email`, `Strona`, `Geo`) i meta geo; bez telefonu RPWDL; stopka: „© OpenStreetMap contributors (ODbL)” |
| **DP-SEARCH-01** | `snippets/dp-search-01.php` | Wyszukiwarka modalna AJAX (miasto/gabinet) | PHP + JS inline | shortcode `[dentpilot_wyszukiwarka]`; AJAX `dp_search_clinics` | ACTIVE | Wymaga `DP-SEC-03` (limit 60/min) i opcjonalnie `DP-DEMAND-01` (`dp_log_city_demand`); linkuje do `/analiza-ai/` |

| **DP-SEC-01** | `snippets/dp-sec-01.php` | Obsługa formularza zarządzania gabinetem: OTP, nonce, honeypot, rate limit, bufor zmian | PHP | hook `init` (POST `dp_manage_action`); strona `/zarzadzaj-gabinetem/` (formularz z `DP-FORM-01`); funkcje `dp_verify_otp()`, `dp_get_client_ip()` | ACTIVE | Wymaga formularza z `DP-FORM-01`; używa `dp_get_specs_catalog()` z `DP-CORE-SPECS`; zapisuje meta: `pending_owner_email`, `dp_claim_status`, `dp_claim_requested_at`, `dp_pending_changes_json`; `wp_mail()` (brak SMTP → `DP-OTP-TEST`) |
| **DP-SEC-03** | `snippets/dp-sec-03.php` | Rate limiting AJAX wyszukiwarki | PHP | hook `init` priorytet 5; akcje `dp_search_clinics`, `dentpilot_wyszukiwarka`, `dp_search_placowki`, `dentpilot_search` | ACTIVE | Limit 60/min/IP → `429` + `Retry-After: 60`; powiązany z `DP-SEARCH-01` |
| **DP-SEC-04** | `snippets/dp-sec-04.php` | Nagłówki bezpieczeństwa HTTP + blokada XML-RPC | PHP | filtry `xmlrpc_enabled`, `wp_head` (remove generator), hook `send_headers` | ACTIVE | Nagłówki: X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy; spójne z `.htaccess` |
| **DP-WOJ-01** | `snippets/dp-woj-01.php` | Siatka przycisków województw | PHP/HTML/CSS | shortcode `[dentpilot_wojewodztwa]`; strona `/gabinety/` | ACTIVE | Linki `/gabinety/<wojewodztwo>/` |

## Mapa zależności (skrót)
- **Formularz „Zarządzaj gabinetem”:** `DP-FORM-01` (brak) → `DP-SEC-01` → (`DP-CORE-SPECS`, `DP-OTP-TEST` w testach) → meta dla `DP-ADMIN-CLAIMS`.
- **Wyszukiwarka:** `DP-SEARCH-01` → `DP-SEC-03` (limit) + `DP-DEMAND-01` (statystyki).
- **Lista gabinetów:** `DP-LIST-01` (czyta `post_content` + meta; NFZ/godziny/ceny).
- **SEO/GEO:** `DP-FAQ-01` + `DP-FAQ-CSS-01` (strony miast), `DP-WOJ-01` (strona `/gabinety/`), `DP-POSTS-01` (Baza wiedzy).
- **Geo/ceny:** `DP-GEO-PRICE-FILTER` (meta REST) + `DP-GEO-CALC` (AJAX odległości — sprawdzić użycie).
- **Import:** `DP-IMPORT-01` — **legacy** (stary CSV), do wyłączenia.
- **Silnik (E1):** `DP-ENGINE-01` (shortcode `[dentpilot_analiza_ai]` na `/analiza-ai/`, CPT `dp_lead`, prywatny katalog dossier, cron retencji) ← czyta `placowka`/`miasto` (jak `DP-LIST-01`) i opcjonalnie `dp_get_client_ip()` z `DP-SEC-01`.

## Braki i ryzyka
1. ~~`DP-FORM-01`~~ — **odtworzony** (`snippets/dp-form-01.php`, rekonstrukcja); wymaga wgrania w WPCode i testu `/zarzadzaj-gabinetem/`. Oryginalny eksport (0 B) był nadpisany kodem `DP-LIST-01` v6 — kopia w `snippets/_archive/dp-form-01-OLD-content-was-dp-list-01-v6.txt`.
2. `DP-OTP-TEST` — czasowy; usunąć po konfiguracji SMTP (`wp_mail()`).
3. `DP-GEO-CALC` — brak widocznego konsumenta AJAX `dp_filter_clinics`; do weryfikacji.
4. Niespójność katalogów specjalizacji: `DP-CORE-SPECS` vs `services_map` w `DP-LIST-01` (`zachowawcza`, `zachowawczy`, `estetyczna`) — `DP-FORM-01` mapuje aliasy przy odczycie.
5. Suwak odległości: wymaga `Geo:` w `post_content` (skrypt `tools/geocode-csv.ps1`) i meta `szerokosc_geo`/`dlugosc_geo` (`DP-IMPORT-01` v2) oraz zgody przeglądarki na geolokalizację. Współrzędne OSM (ODbL) — wymagana atrybucja w stopce.

