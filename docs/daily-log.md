# Dziennik pracy — DentPilot.pl & DP-VTE

> Krótkie podsumowanie na koniec dnia, żeby rano od razu ruszyć z miejsca.
> **Zasady współpracy:** jeden mały krok na wiadomość; zero-cost stack; IEC 62304; **każda zmiana pliku na GitHub (commit / PR) musi być opisana w języku polskim**; przy edycji snippetów WPCode zawsze podajemy **cały gotowy kod do podmiany** (długie snippety dzielone na **2 lub więcej krótszych bloków kodu**, żeby nic się nie ucięło przy kopiowaniu).

- **Po podmianie `DP-PWA-01` v1.1 (test live 2026-12-29):** `/manifest.webmanifest` → **200** `application/manifest+json`, `/sw.js` → **200** `application/javascript`, `/dp-icon.svg` → **200** `image/svg+xml` — **PWA działa**.
- **`DP-SEC-04` v2:** dodane `header_remove( 'X-Powered-By' )` (`send_headers` priorytet 0 + `admin_init`) — usunięcie `X-Powered-By: PHP/8.5` z nagłówków (do wgrania; po wgraniu sprawdzić live). Uwaga: nagłówek `Server: Apache` wymaga zmiany `ServerTokens Prod` w konfiguracji Apache (poza PHP).

## 2026-12-29 — v0.5 `DP-ENGINE-01`: handoff wywiadu na telefon, sortowanie po stronie serwera, wskaźniki na żywo
- **Handoff wywiadu (desktop → telefon):** desktop przy wejściu w krok 2 zapisuje wywiad (`saveHandoff` → AJAX `dp_engine01_handoff_set`, kod = `state.session` z QR `?sesja=<kod>`), serwer trzyma **transient `dp_eng01_ho_<md5(kod)>` przez 15 min** (bez PII: tylko wywiad + slug miasta); telefon po otwarciu linku woła `dp_engine01_handoff_get` (jednorazowo — transient usuwany), wypełnia formularz (`applyHandoff`) i **otwiera krok 2** (nagranie) zamiast kroku 1; użytkownik może wrócić „Wstecz: wywiad” i poprawić. Rate limit `handoff` 30/min, nonce jak reszta. Gdy transient wygasł/brak → telefon startuje normalnie z kroku 1.
- **Sortowanie gabinetów = nowe zapytanie serwera:** `<select>` zastąpiony **chipami** (`Rekomendowane | Najbliżej | Najszybszy termin | Z umową NFZ`, `aria-pressed`), klik woła `refetchCabinets()` → `dp_engine01_triage` z `sort`; `dp_engine01_find_cabinets(..., $sort)` filtruje i zwraca **nową trójkę** (NFZ → tylko `nfz=1`; termin → `slot_days` rosnąco; odległość → `distance` rosnąco, wymaga zgody na lokalizację), z komunikatem, gdy brak kandydatów (fallback do rekomendowanych). Usunięto sortowanie listy w JS.
- **Dedupe gabinetów:** `dp_engine01_dedupe_key` normalizuje adres (część przed pierwszym przecinkiem, bez prefiksów `ul./al./os./aleja/pl./plac/rondo/skwer`, bez `lok. 5`/`m. 12`, bez interpunkcji) + nowy drugi klucz `dp_engine01_title_number_key` (tytuł + numer budynku) — łapie duplikaty różniące się zapisem adresu.
- **Google:** usunięto modal z `iframe` (`dp-eng-gmodal`, `output=embed`) — karta gabinetu ma zwykły link `Opinie Google ↗` → `google.com/maps/search/?api=1&query=…` (`target=_blank`, `rel="noopener nofollow"`). Zero osadzeń zewnętrznych.
- **Nagrywanie:** bitrate **6 → 8 Mbps**; po `getUserMedia` próba **zoom 1.4×** (`track.getCapabilities().zoom` + `applyConstraints`, cicho gdy brak wsparcia).
- **Metryki na żywo:** próbka 64×36 → **160×90**; ostrość **znormalizowana** (`mean|Laplacian| / max(20, luma) × 1000`, próg 60) zamiast wariancji zależnej od rozdzielczości; kadr = **udział jasnych/niskonasyconych pikseli w środku kadru** (20–80% w obu osiach, próg 12%); **3 paski wskaźników** (Światło / Ostrość / Kadr — zielony OK, pomarańczowy uwaga); licznik próbek `state.recStats` → walidacja pokazuje procenty („słabe światło X%, rozmycie Y%, brak zębów w kadrze Z%”) i wysyła `qc_video.live`. Podpowiedzi głosowe co 3 s (było 3,5 s). Progi są heurystyczne (do kalibracji na demo).
- **Pozostałe:** `state.located` (geolokalizacja pytana raz, nie nadpisuje miasta z handoffu/wyszukiwarki); chipy sortowania resetują się do „Rekomendowane” przy nowym wyniku; `applyHandoff` ustawia miasto z etykietą „(przeniesione z komputera)”; wersja `DP_ENGINE01_VERSION` = `0.5`.
- **Walidacja:** `php -l` OK (PHP 8.4 nts portable w `brain/_php85/`, mbstring włączony), `tests/engine-rules.php` → **pass=78 fail=0** (nowe: dedupe z prefiksami/lok./miastem, `title_number_key`), Edge headless: składnia JS `PARSE_OK`; `tests/engine-ui.test.mjs` zaktualizowany do v0.5 (must: handoff, chipy, `sort`, link Google, wskaźniki, `SW = 160`, `8000000`, `caps.zoom`; forbidden: `dp-eng-gmodal`, `output=embed`, `<iframe`, `6000000`, `id="dp-eng-sort"`). `npm test` w CI (Node) — do potwierdzenia po pushu.
- **Decyzja bez odpowiedzi użytkownika:** wybrano rekomendowany wariant handoffu — **transient 15 min** (zamiast przekazywania wywiadu w URL, które ujawniłoby dane zdrowotne w linku/historii). Do zmiany po feedbacku.


- Utworzono `docs/engine-e3-plan.md`: cel (region ujęcia 6 klas, orientacja 6 klas, jakość — uzupełnienie QC), **poza zakresem** wykrywanie chorób (E5/MDR), prywatność (inferencja lokalnie, do serwera tylko `observations[]`).
- Dane: brak legalnego zbioru → źródło 1: własne nagrania demo (bez twarzy, zgody R&D, 300–600 klatek/klasa), źródło 2: gabinet partnerski (osobna zgoda art. 9 RODO, umowa powierzenia, retencja 30–90 dni), źródło 3: tylko zbiory z licencją (CC-BY/CC0); zero scrapowania; etykietowanie lokalne (E3.1), podział 70/15/15 po sesji pacjenta.
- Architektura: TensorFlow.js (WebGL/WASM) + MobileNetV3-Small/EfficientNet-Lite0 (≤ 6 MB, dwie głowy), model w `/wp-content/uploads/dp-models/<wersja>/` ładowany lazy po nagraniu, inferencja na 8–12 klatkach 224×224, timeout 3 s, fallback bez modelu; `observations[]` + `model{name,version}` + `review_required`; sekcja „Wstępne obserwacje” tylko w panelu/raporcie (nie w mailu); feedback lekarza „trafne/nie”.
- Etapy: E3.0 plan → E3.1 etykietowanie+zgody → E3.2 trening baseline (F1 region ≥ 0,85 / orientacja ≥ 0,75 na demo) → E3.3 integracja w `DP-ENGINE-01` v0.5 → E3.4 feedback/iteracje → E3.5 walidacja kliniczna.
- Otwarte decyzje: zakres v0 (region+orientacja?), runtime (TF.js?), pierwsze dane (demo?), czy pacjent widzi obserwacje (rekomendacja: nie), retencja danych treningowych (30/90 dni).
- Bez zmian w działających snippetach (E2.1 v0.4 stabilne; użytkownik testuje na telefonie).

## 2026-12-29 — Fix `DP-PWA-01` v1.1: status 200 dla `/manifest.webmanifest`, `/sw.js`, `/dp-icon.svg`
- **Test live (odczyt):** `/analiza-ai/` (200, CTA `dp-eng-open`, link manifestu, brak literalnego shortcode), `/analiza-ai/status/` (200, `dp-st`, „Nieprawidłowy link statusu”, `noindex`), `/panel-gabinetu/` (200, `dp-panel`) — **działa**.
- **Wykryty błąd:** `/manifest.webmanifest`, `/sw.js`, `/dp-icon.svg` zwracały **HTTP 404** (mimo poprawnego `Content-Type` i treści: `dp-pwa-…`, JSON manifestu) — WordPress ustawia 404 w `handle_404()` **przed** `template_redirect`. Skutek: PWA/„Dodaj do ekranu głównego”/offline shell nie działały.
- **Poprawka (`snippets/dp-pwa-01.php` → v1.1):** `status_header( 200 )` w każdej z trzech gałęzi `dp_pwa01_serve()` + bump `DP_PWA01_VERSION` = `1.1` (cache `dp-pwa-1.1`). Test statyczny `tests/e2-snippets.test.mjs` rozszerzony o `status_header( 200 )`. `php -l` — OK.
- **Do wgrania:** `DP-PWA-01` v1.1 (potem mogę od razu zweryfikować live: manifest/sw/icon → 200).
- **Uwaga bezpieczeństwa (do decyzji):** nagłówki strony pokazują `X-Powered-By: PHP/8.5` — można ukryć w `DP-SEC-04` (`header_remove( 'X-Powered-By' )`); nie zmieniano bez zgody.

## 2026-12-28 — E2.1 (v0.4): wywiad przed nagraniem, scenariusze per objaw, walidacja, ranking, kaskada + `DP-STATUS-01`
- **`DP-ENGINE-01` v0.4:** nowy przepływ **wywiad → nagranie wg scenariusza → walidacja → wynik/gabinety → zgody → status**; **tylna kamera** (`facingMode: exact environment` z fallbackiem `ideal`), 1080p, **6 Mbps**, 20–40 s (ręczny stop), latarka automatyczna; **scenariusze per objaw** (8: `bol_zeba`, `kanalowe_ropien`, `dziasla`, `ogolny`, `brak_zeba`, `proteza`, `zgryz`, `estetyka`; pełne teksty w `docs/engine-scenarios.md`) — głos + napisy + fazy na liście + pasek postępu; **reakcje na metryki kadru** (jasność, ostrość, udział jasnych/niskonasyconych pikseli → „ciemno / za jasno / rozmyte / przybliż”); **walidacja po nagraniu** (czas ≥ min, QC 6 próbek, 2 pytania samooceny; braki → konkretne wskazówki + ponowne nagranie lub świadoma akceptacja); **bez wyciągania klatek** — tylko poster (wybór najlepszej z 6 próbek) + wideo; `media.scenario`, `qc.scenario/self_ok/phases_ok/samples`.
- **Ranking gabinetów:** dedupe po znormalizowanym tytule+adresie (`dp_engine01_dedupe_key` — naprawia „2 te same”), karty z badge'ami (NFZ, ≈km, „termin w ciągu N dni”, „deklaruje usługę”, „-3%” future-ready z meta `dp_partner`/`dp_cashback_pct`), **sortowanie widoczne dla pacjenta** (rekomendowane / najbliżej / najszybszy termin / NFZ / nazwa), **„Opinie Google” w modalu** (iframe `google.com/maps?q=…&output=embed&hl=pl`, ładowany po kliknięciu — bez scrapowania, bez Places API), **bez telefonu gabinetu dla pacjenta**.
- **Kaskada sekwencyjna:** przy wysyłce `dp_patient_token`, `dp_queue` (wybrany gabinet + kandydaci wg rankingu, max 8), `dp_queue_index`, `dp_timeout_at` (timeout: pilna 5 min / dzień 8–20: 15 min / noc: 60 min — `dp_engine01_escalation_minutes`), `status_url` w odpowiedzi; cron **`dp_engine01_escalation_cron`** (co 5 min, harmonogram `dp_five_min`) oznacza `dp_escalation_ready` i wysyła e-mail do pacjenta (jeśli podał).
- **`DP-STATUS-01` (nowy snippet):** strona `/analiza-ai/status/?lead&k` z shortcodem `[dentpilot_status]` — status zgłoszenia, odliczanie, **„Wyślij dossier do następnego gabinetu”** (POST `dp_status_action=escalate`: kolejny gabinet z kolejki, nowy timeout, `dp_escalations`, `dp_dispatch_log`, powiadomienie nowego gabinetu), auto-odświeżanie co 30 s (`dp_status01_poll`), blokady `already/wait/no_more/expired`, alert 112/999, `noindex`; **bez telefonu gabinetu**.
- **`DP-PANEL-01`:** usunięte klatki (zostaje wideo + poster; lekarz zatrzymuje w dowolnym miejscu), informacja o gotowości do eskalacji, scenariusz w opisie nagrania.
- **Walidacja (lokalnie):** `php -l` 23 snippetów (PHP 8.5.14) — OK; `tests/engine-rules.php` (dodane: scenariusze, timeouty, dedupe) → **pass=72 fail=0**; Edge headless: składnia JS `errors=NONE`, QC/QR PASS; testy statyczne `engine-ui` (v0.4), `e2-snippets` (panel bez klatek), **nowy `e2-status.test.mjs`**.
- **Do wgrania w WPCode:** `DP-ENGINE-01` (v0.4), `DP-STATUS-01` (nowy), `DP-PANEL-01` (update). **Do utworzenia:** strona `/analiza-ai/status/` z shortcodem `[dentpilot_status]` (landing `/analiza-ai/` zostaje).

## 2026-12-28 — E2: `DP-ENGINE-01` v0.3 + `DP-PANEL-01` + `DP-PWA-01` + deklaracje w formularzu
- **`DP-ENGINE-01` v0.3 (E2):** po submit — **powiadomienie e-mail do gabinetu** (`dp_engine01_notify_clinic()`): krótkie (pacjent, telefon, termin retencji) + **link do panelu** (`/panel-gabinetu/?lead=ID&t=TOKEN`), **bez danych medycznych i mediów w treści** (decyzja RODO); adres: `owner_email` → `Email:` z treści wizytówki → fallback `admin_email` z prefiksem „brak e-maila gabinetu”; brak SMTP nie blokuje zapisu dossier (`dp_notify_sent`, `dp_notify_to`, `dp_notify_at`, `dp_notify_fallback`). **ffmpeg** (jeśli wykryty): WebM→MP4 (libx264, `-map_metadata -1`, faststart) i czyszczenie metadanych MP4 (`-c copy -map_metadata -1`); `media.transcoded`. Kolumna **„Panel gabinetu”** w adminie; routing preferuje `dp_services_declared` (deklaracje właściciela > RPWDL).
- **`DP-PANEL-01` (nowy snippet):** shortcode `[dentpilot_panel_gabinetu]` na stronie `/panel-gabinetu/` — token `lead`+`t` (`hash_equals`, ważny do retencji), `noindex`; sekcje: pacjent/zgody, wywiad, wstępna kwalifikacja + disclaimer, **wideo z Range + klatki**, przycisk **„Zadzwoń”** (`tel:`), „Raport do druku”/„JSON”, **status obsługi** (`nowe/w_kontakcie/umowione/odrzucone` → meta `dp_status`; POST nonce `dp_panel_action`), ponowna wysyłka e-maila.
- **`DP-PWA-01` (nowy snippet):** `/manifest.webmanifest` (standalone, ikony z `get_site_icon_url()` lub `/dp-icon.svg`), `/sw.js` (offline shell: network-first tylko dla `/analiza-ai/`, cache `dp-pwa-<wersja>`), `/dp-icon.svg` — serwowane z roota przez `template_redirect` (`Service-Worker-Allowed: /`); manifest/theme-color/rejestracja SW tylko na `/analiza-ai/`.
- **Formularz właściciela (E2):** `DP-FORM-01` — nowa sekcja „Deklarowane zabiegi” (11 usług), sprzęt (CBCT, RTG, mikroskop, lampa, skaler, sedacja), najbliższy wolny termin (`dp_slot_days`); `DP-SEC-01` — walidacja i zapis (`dp_services_declared`, `dp_equipment`, `dp_slot_days`); `DP-ADMIN-CLAIMS` — whitelista meta rozszerzona (deklaracje przechodzą przez moderację).
- **Walidacja:** `php -l` wszystkich snippetów (PHP 8.5.14) — OK; `tests/engine-rules.php` rozszerzony o E2 (powiadomienie: adresat/link/telefon/brak treści medycznej/idempotencja/fallback) → **pass=59 fail=0**; nowy `tests/e2-snippets.test.mjs` (statyczne kontrole panel/PWA/formularz/whitelista), `tests/engine-ui.test.mjs` → v0.3.
- **Do wgrania w WPCode:** `DP-ENGINE-01` (v0.3), `DP-PANEL-01` (nowy), `DP-PWA-01` (nowy), `DP-FORM-01`, `DP-SEC-01`, `DP-ADMIN-CLAIMS`. **Do utworzenia:** strona `/panel-gabinetu/` z shortcodem `[dentpilot_panel_gabinetu]` (noindex). **Do sprawdzenia:** pasek diagnostyczny „Dossier silnika” (ffmpeg), SMTP (mail), 403 na `wp-content/dp-private-dossier/` (potwierdzone).

## 2026-12-28 — E1 v0.2.1: `DP-ENGINE-01` — mp4-first, limit POST (413), diagnostyka admina (limity + ffmpeg)
- **Hosting potwierdzony (Site Health):** Apache (`.htaccess` działa), PHP 8.5.14 fpm-fcgi, `upload_max_filesize` **128M**, `post_max_size` **130M**, `memory_limit` 512M, `max_execution_time` 165 s, **Imagick dostępny**, brak Suhosin → nasz request (~3–4 MB) ma ogromny zapas; re-encode posteru/klatek idzie przez Imagick (bez EXIF).
- **`MediaRecorder` mp4-first:** lista `mimeType` = `video/mp4;codecs=avc1.42E01E` → `video/mp4;codecs=avc1` → `video/mp4` → webm vp9/vp8/webm; jeśli wyjdzie WebM, UI pokazuje podglądową notkę „na iPhonie wideo może się nie odtworzyć (poster i klatki będą dostępne)”.
- **Limit POST:** gdy `CONTENT_LENGTH` > `post_max_size` (PHP czyści wtedy `$_POST`/`$_FILES`), submit zwraca **413** z czytelnym komunikatem zamiast „sesja wygasła”; helper `dp_engine01_ini_bytes()`.
- **Diagnostyka w adminie:** pasek `admin_notices` na liście „Dossier silnika” (tylko `manage_options`) pokazuje wersję, `upload_max_filesize`, `post_max_size` i **ścieżkę ffmpeg** (`dp_engine01_ffmpeg_path()`, `shell_exec('command -v ffmpeg')`, cache 24 h) — podstawa decyzji o transkodowaniu WebM→MP4 i czyszczeniu metadanych w E2.
- **Limit zgłoszeń:** `apply_filters( 'dp_engine01_submit_limit', 10 )` — można podnieść w testach bez edycji snippetu.
- **Walidacja (wszystko automatycznie, lokalnie):** `php -l` na PHP **8.5.14** (ta sama wersja co hosting) → „No syntax errors detected”; Edge headless — składnia JS `errors=NONE`; `dpQcScore` + `dpQrMatrix` — wszystkie asercje PASS; **nowy test PHP** `tests/engine-rules.php` (zaślepki WP, 44 asercje: red flagi RF-01…RF-06, mapowanie objaw→usługa, ceny/tier, katalog procedur, clamp bólu, normalizacja miast, haversine, ekstrakcja pól) → **pass=44 fail=0**; `npm run test:php` + krok w CI (`.github/workflows/tests.yml`: `php -l snippets/dp-engine-01.php` + `php tests/engine-rules.php`). Test repo `tests/engine-ui.test.mjs` zaktualizowany do 0.2.1.
- **Do wgrania użytkownik:** podmiana pliku `snippets/dp-engine-01.php` w WPCode (v0.2.1). **Do sprawdzenia:** bezpośredni URL pliku z `wp-content/dp-private-dossier/…` → 403 (Apache).

## 2026-12-28 — E1 v0.2: `DP-ENGINE-01` — overlay, nagranie wideo z głosem, QR-handoff, chipy, miasto geo, raport
- **UX (mobile-first):** shortcode renderuje tylko CTA „Rozpocznij wstępną analizę” + **pełnoekranowy overlay** (prawdziwe „czyste okno” badania — tekst strony znika; ✕/Esc/„wstecz” w historii; blokada scrolla).
- **Krok 1 = nagranie wideo** zamiast 3 zdjęć: `MediaRecorder` 8–10 s (min 3 s; twardy stop 8,5 s), 1280×720, 2,5 Mbps, negocjacja `mimeType` (`video/mp4` → webm vp9/vp8 → webm); przednia kamera domyślnie + **ekran jako lampa**, przełącznik na tylną z **latarką** (`torch` przez `applyConstraints`, gdy wspierana); fallback „Użyj aparatu telefonu” (`capture="environment"`).
- **Wskazówki głosowe (3dCUE-like):** `speechSynthesis` (pl-PL, wybór głosu), te same treści jako napisy (`#dp-eng-cue`) + `navigator.vibrate`; osobne scenariusze dla przedniej kamery (odległość, usta, ruch lewo–prawo, światło, odliczanie) i tylnej (prowadzenie ruchami: wyżej/niżej/bliżej/dalej); reakcje na jasność z podglądu („Ciemno…”, „Za jasno…” max 1×/2,5 s).
- **QC klatek (Edge):** po nagraniu pobierane do 20 klatek (co 0,5 s), ocena istniejącą `dpQcScore`; poster = najlepsza klatka; do 5 klatek z odstępem ≥ 0,8 s; wynik zbiorczy QC (≥ połowa klatek OK) + akceptacja ostrzeżeń. **Bez klasyfikacji treści klatki** (sekcje gardło/dziąsła/zęby dopiero po modelu E3).
- **Desktop:** QR-handoff — kod QR generowany **lokalnie w JS** (własny encoder QR: wersja 4, ECC M, byte mode, RS GF(256), format BCH, wybór maski; bez zewnętrznych API) → `?sesja=<8 znaków>`; telefon po otwarciu automatycznie otwiera overlay na kroku 1 z tą samą sesją. Plus „wgraj plik wideo”.
- **Krok 2:** objaw i „od kiedy” jako **chipy** (radio-buttony stylowane na przyciski); **miasto** — geolokalizacja → nowy endpoint `dp_engine01_locate` (najbliższa placówka z meta geo → miasto z taksonomii `miasto`, cache 1 h) + wyszukiwarka od 2 znaków (`dp_engine01_city_search`, odporna na brak polskich znaków, cache listy terminów 1 h, 10 wyników). Usunięto `<select>` z miastami i checkbox „użyj lokalizacji”.
- **Backend:** `dp_engine01_submit` przyjmuje `dp_video` (≤ 25 MB, magic bytes EBML/ftyp + `finfo`), `dp_poster`, `dp_frame_0..4` (re-encode JPEG bez EXIF), `qc_video`, `media_meta`; nowa meta `dp_media_json` + sekcja `media` w `dp_dossier_json`; **stream wideo z HTTP Range (206/416, Accept-Ranges)**; nowy widok `what=report` — **raport HTML** dla gabinetu (pacjent/zgody, wywiad, wstępna kwalifikacja + disclaimer, wideo z zatrzymywaniem klatek, klatki `@ t=`, QC, retencja) do druku / jako podstawa maila (mail + panel w E2); legacy `what=zeby` dla dossier v0.1 zostaje.
- **Testy:** `tests/engine-qc.test.mjs` bez zmian (przechodzi na wyekstrahowanym `dpQcScore`), nowy `tests/engine-ui.test.mjs` (statyczne kontrole v0.2). Dodatkowo zweryfikowano w Chromium (Edge headless): `dpQcScore` 10/10 PASS + `dpQrMatrix` (rozmiar 33, findery, timing, dark module, zgodność obu kopii formatu, BCH formatu, determinizm, limit długości) — **skan QR na telefonie do potwierdzenia w teście live**.
- **Do zrobienia użytkownik: podmienić cały plik `snippets/dp-engine-01.php` w WPCode**; sprawdzić `upload_max_filesize`/`post_max_size` ≥ 25 MB; test na Android Chrome (priorytet) i iPhone Safari: nagranie z głosem (przód/tył, latarka), QR z desktopu → telefon, raport i wideo z zatrzymaniem klatki pod linkiem tokenowym (`admin-post.php?action=dp_engine01_dossier&lead=ID&t=TOKEN&what=report`).

## 2026-12-28 — Decyzja: lokalizacja prywatnego dossier (E1) = `wp-content/dp-private-dossier/`

- Po wdrożeniu E1 (wgranie `DP-ENGINE-01` w WPCode + podmiana `/analiza-ai/` na shortcode `[dentpilot_analiza_ai]` — zrobione przez użytkownika) wybrano **pozostawienie dossier w `wp-content/dp-private-dossier/`** (bez zmian w kodzie; wariant „katalog poza public_html” odłożony).
- Zabezpieczenia w kodzie: `.htaccess` (`Require all denied` / `Deny from all`), pusty `index.php`, losowy podkatalog `lead-RRRRMMDD-<12 znaków>`, pliki `0600`, podgląd tylko przez PHP po tokenie (`admin-post.php?action=dp_engine01_dossier`), retencja 30 dni.
- **Do weryfikacji po stronie użytkownika:** bezpośredni URL do pliku (`/wp-content/dp-private-dossier/.../photo-zeby.jpg`) ma zwracać 403/404. Jeśli hosting ignoruje `.htaccess` (nginx) → reguła `location ^~ /wp-content/dp-private-dossier/ { deny all; return 403; }` lub powrót do wariantu katalogu poza publicznym rootem.
- Ryzyko przyjęte świadomie: `wp-content` wchodzi w standardowe backupy hostingu — dane zdrowotne w kopiach podlegają tej samej retencji (RODO/DPIA).
- Zapisano w `docs/engine-spec.md` §3; brak zmian w `snippets/dp-engine-01.php`.

## 2026-12-28 — E1: `DP-ENGINE-01` v0.1 (silnik bez LLM: aparat+QC, wywiad, reguły, 3 gabinety, zgody, prywatne dossier)
- Nowy snippet `snippets/dp-engine-01.php` (do wgrania w WPCode): shortcode `[dentpilot_analiza_ai]` + prywatny CPT `dp_lead` + AJAX `dp_engine01_triage` / `dp_engine01_submit` + podgląd dossier `admin-post.php?action=dp_engine01_dossier` + cron `dp_engine01_retention_cron`.
- **Frontend (Edge, Vanilla JS):** 3 sloty zdjęć (ząb/zęby — obowiązkowy, dziąsła, gardło); kamera `getUserMedia` (tylna) + fallback `<input type="file" capture="environment">`; QC na canvas (jasność, ostrość = wariancja Laplace'a, rozdzielczość) w bloku `/* DP-QC-START */ … /* DP-QC-END */`; zdjęcia pozostają w pamięci przeglądarki do kliknięcia „Wyślij dossier” (brak localStorage/IndexedDB, brak uploadu przed zgodą).
- **Wywiad:** objaw, czas trwania, ból 0–10, ból nocny, obrzęk, gorączka, uraz, krwawienie, szczękościsk, trudność w połykaniu/oddychaniu, szybko narastający obrzęk, wiek (dorosły/dziecko), NFZ, miasto (taksonomia `miasto`), opis ≤500 znaków, opcjonalna geolokalizacja (tylko za zgodą, do odległości).
- **Reguły (PHP, jedno źródło prawdy):** red flagi RF-01…RF-06 (obrzęk twarzy/szyi + gorączka, szczękościsk/oddychanie, szybki obrzęk, uraz, krwawienie nie do zatamowania, ból ≥8 z obrzękiem/gorączką) → pilny komunikat 112/999/SOR i **blokada** zgłoszenia (także serwerowo, HTTP 409); mapowanie objaw → usługa wg `docs/engine-spec.md` §5 (ból zęba: endodoncja przy bólu nocnym/≥7/długim czasie; dziecko → `stomatologia_dzieciecka` jako główna); pilność `planowa`/`pilna`; widełki cen wg tierów `warszawa`/`major_metro`/`standard` (`docs/pricing-policy.md`); czas fotela + materiały z katalogu procedur v0 (§6); `summary` i disclaimer bez nazwy choroby/diagnozy.
- **Routing gabinetów:** `placowka` + taksonomia `miasto` (max 60 kandydatów), scoring: dopasowanie usługi (główna +6, fallback +1…3), NFZ (+4, jeśli wybrane), odległość haversine (+2 ≤5 km, +1 ≤10 km); top 3 + uzupełnienie placówkami z miasta (flaga `fallback`, komunikat „potwierdź zakres usług telefonicznie”).
- **Zgody i dossier:** dwa osobne checkboxy (kontakt; zdjęcia+dossier — dane zdrowotne art. 9 RODO) + telefon wymagany; serwer ponownie waliduje zgody i wywiad; zdjęcia: max 5 MB, JPG/PNG/WebP, min. 200×200, re-encode do JPEG (1920 px, q85 — usuwa EXIF), zapis do `wp-content/dp-private-dossier/lead-…/` (`.htaccess` deny + `index.php`, `0600`) poza `/uploads/`; dossier JSON (wywiad, wynik reguł, QC, zgody, kontakt, gabinet, `llm_used:false`, `retention_until`) w meta `dp_dossier_json` i `dossier.json`; retencja 30 dni (filtr `dp_engine01_retention_days`) + cron czyszczący wpisy i pliki.
- **Bezpieczeństwo:** nonce `dp_engine01_triage`, honeypot `dp_hp`, rate limit (triage 40/min, submit 10/h per IP), `X-Robots-Tag: noindex, nofollow` na podglądzie dossier, `wp_robots` noindex dla parametrów `dp_dossier`/`dp_lead`, audyt wyświetleń (`dp_views`, `dp_last_view`).
- **Testy:** `tests/engine-qc.test.mjs` — testy logiki QC wyciętej z snippetu (blok `DP-QC-START/END`): ciemne/małe, płaskie (nieostre), szachownica (OK), prześwietlone, rozdzielczość z oryginału, puste dane.
- **Dokumentacja:** `docs/snippets-registry.md` (nowy wiersz `DP-ENGINE-01`, lista 20 snippetów, mapa zależności) + `memory-bank/` (progress/active_context/brief).
- **Do zrobienia po stronie użytkownika:** wgrać `DP-ENGINE-01` w WPCode, podmienić na `/analiza-ai/` Forminator 1617/2187 na shortcode `[dentpilot_analiza_ai]`, sprawdzić czy katalog `wp-content/` jest zapisywalny i czy `.htaccess` blokuje `dp-private-dossier` (test: bezpośredni URL do zdjęcia → 403), przetestować red flagę (np. obrzęk twarzy + gorączka) oraz pełny przepływ zgód.

## 2026-12-27 — E0: specyfikacja silnika triażu (R&D / MDSW)
- Wybór wariantu B: **Edge AI (kamera lokalnie) + rdzeń regułowy + opcjonalny LLM tylko do języka** (budżet, bez PII).
- Utworzono `docs/engine-spec.md`: intended purpose (trial R&D, bez deklaracji diagnozy), przepływ użytkownika, Edge + hybrydowy upload zdjęć/dossier po zgodzie pacjenta, red flagi, mapowanie objaw → usługa, katalog procedur v0 (roboczy, do walidacji klinicznej), routing gabinetów, RODO/DPIA/MDR, roadmapa E1–E5.
- Zaktualizowano `memory-bank/project_brief.md`, `active_context.md`, `progress.md` (wizja MDSW/PARP, brak konsultanta na starcie, etapy E0–E5).
- Następny krok: **E1 — `DP-ENGINE-01` v0.1** (aparat+QC, wywiad, red flagi/reguły, 3 gabinety, zgody, prywatne dossier; bez LLM).

## 2026-12-27 — Naprawa tytułów bazy 500: cudzysłowy i duplikaty
- Wykryto: CSV 500 wierszy → tylko **453 unikalne tytuły** (23 grupy duplikatów); WP All Import scala duplikaty → live **454 wpisy** (3 brakujące tytuły + 4 pozostałości), dlatego ponowny import „tylko nieistniejące” nic nie dodawał.
- `tools/fix-titles.ps1`: usuwa cudzysłowy (proste i typograficzne) z `post_title` oraz z dopisywanej ulicy; duplikatom dopisuje ` – <ulica>`; wynik: **500 rekordów, 500 unikalnych tytułów, 0 cudzysłowów**.
- Rekomendacja: usunąć wszystkie istniejące `placowka` (to baza importowa/testowa) i zaimportować `dane-legalne/warszawa-500.csv` od nowa — powinno powstać 500 wpisów.

## 2026-12-27 — Przegląd strony i poprawki ważne: DP-LIST-01 v7.5, DP-FAQ-01, DP-SCHEMA-01
- Przegląd live: `/gabinety/warszawa/` 454 karty (REST `X-WP-Total: 454` z 500 w CSV); strony regionów (`pomorskie`, `radom-i-okolice`) pokazywały 454 karty Warszawy; FAQ mówiło „5 placówek” zamiast 454; brak meta description/JSON-LD na wizytówkach; brak sitemap CPT `placowka`/`miasto`; brak atrybucji OSM; `Cache-Control: no-store` na home i liście.
- `DP-LIST-01` v7.5: domyślne `miasto` = pusty atrybut → slug strony; brak terminu/0 placówek → empty state (koniec wyświetlania Warszawy na stronach województw/miast).
- `DP-FAQ-01`: licznik z `WP_Query::found_posts` (3 przykładowe nazwy) + poprawna odmiana (`placówka/placówki/placówek`); treść „jest obecnie X placówek” zamiast „zweryfikowano 5”.
- Nowy `DP-SCHEMA-01`: JSON-LD `Dentist` (adres, geo, godziny, telefon/email/strona tylko z treści) + atrybucja OSM w stopce (ODbL).
- Do Twoich zadań: sitemap CPT `placowka` + `miasto` w Rank Math, meta title/description, uzupełnienie 46 brakujących placówek (454/500), SMTP + usunięcie `DP-OTP-TEST`.

## 2026-12-27 — Baza Warszawy 500: generator z deduplikacją, OSM/Overpass, DP-LIST-01 v7.4
- `tools/fetch-legal-data.ps1`: nowe `-Dedupe` (klucz: znormalizowany adres + telefon), `-OutName`, priorytet wszystkich NFZ=1; poprawki PowerShell (`[bool]$Dedupe`, `.ToArray()` zamiast `@($lista)`).
- Wygenerowano `dane-legalne/warszawa-500.csv`: 500 rekordów z 2505 po deduplikacji (usunięto 1288 duplikatów); NFZ=1: 74; specjalizacje: zachowawcza 444, chirurgia 25, protetyka 24, ortodoncja 22, periodontologia 8, dziecięca 5 (RPWDL nie ma endodoncji/implantologii/estetycznej jako specjalizacji — filtry bez danych do czasu przejęć).
- `tools/enrich-osm.ps1`: OSM/Overpass (808 elementów → 704 POI z nazwą i współrzędnymi), dopasowanie po Geo + podobieństwie nazwy, tylko jawne tagi Godziny/Telefon/Email/Strona; siatka geo 0,005°.
- `docs/data-sourcing-compliance.md`: OSM/Overpass dopuszczone także dla godzin/kontaktu (ODbL, atrybucja, bez scrapingu katalogów); telefon RPWDL `public=false` nadal niepublikowany.
- `snippets/dp-list-01.php` v7.4: „Pokaż więcej” (24 karty, filtry resetują), wyświetlanie Telefon/Email/Strona z `post_content`.
- Geokodowanie: Geo w **465/500** rekordów (437 nowych + 26 cache + 2 z OSM; 35 bez Geo).
- Enrichment OSM: **81/500** dopasowanych (Geo + nazwa lub adres OSM); uzupełniono: godziny **40**, telefon **30**, e-mail **18**, strona **31**. OSM pokrycie ogółem: 451 godzin, 261 telefonów, 102 e-maile, 238 stron (na 808 elementów).
- Commit: `cb5306d` (narzędzia + polityka); kolejny commit: baza 500 + enrichment + DP-LIST-01 v7.4.

## 2026-12-27 — DP-LIST-01 v7.3: filtr zabiegów i status geolokalizacji
- Użytkownik ustawił w WordPressie adresy na HTTPS; potwierdzone: `http://dentpilot.pl/...` → **301** na HTTPS (to warunek działania `navigator.geolocation`; wcześniejszy brak filtrowania odległości wynikał z insecure context / `userLat=0`).
- `DP-LIST-01` v7.3 (`snippets/dp-list-01.php`):
  - karty: atrybut `data-services` z rozpoznanych `Specjalizacje`,
  - przycisk **„Wszystkie zabiegi”** (domyślnie aktywny; suwak ceny wyłączony, etykieta „Wybierz zabieg, aby filtrować po cenie”),
  - przyciski zabiegów: zachowawcza, endodoncja, chirurgia, **implantologia**, protetyka, ortodoncja, estetyczna; kliknięcie filtruje po `data-services` i włącza suwak ceny,
  - grupowanie: zachowawcza += periodontologia/higienizacja/dziecięca/diagnostyka; endodoncja += mikroskopowa; ortodoncja += nakładkowa; estetyczna += licówki/wybielanie,
  - status geolokalizacji `#dp-geo-status` (sukces / brak zgody / brak HTTPS).
- Test po wgraniu: domyślnie 20 gabinetów; `zachowawcza` → 18, `protetyka` → 3, `ortodoncja` → 2, pozostałe → 0 (dane próbki RPWDL); suwak odległości wymaga HTTPS + zgody przeglądarki.
- Commit po polsku: `feat(lista-gabinetow): filtr zabiegow, wszystkie zabiegi, implantologia i status geolokalizacji (v7.3)`.

## 2026-12-27 — DP-FORM-01 (rekonstrukcja), DP-IMPORT-01 v2 i geokodowanie (suwak odległości)
- **Ustalenie:** plik `DP-FORM-01.txt` (23 842 B) zawierał w rzeczywistości kod `DP-LIST-01` v6 (nie formularz); strona `/zarzadzaj-gabinetem/` nadal pokazywała literalny shortcode. Plik przeniesiono do `snippets/_archive/dp-form-01-OLD-content-was-dp-list-01-v6.txt`.
- **Odtworzono `DP-FORM-01`** (`snippets/dp-form-01.php`): shortcode `[dentpilot_zarzadzaj_gabinetem]`; krok 1 (wysyłka OTP), krok 2 (OTP + edycja adresu, kodu pocztowego, telefonu, godzin pon–nd, specjalizacji z `dp_get_specs_catalog()` i widełek cen); nonce, honeypot, komunikaty z transientów `DP-SEC-01`; wyszukiwarka placówki przy braku `?gabinet=`.
- **`DP-IMPORT-01` → v2:** hook `pmxi_saved_post` parsuje linię `Geo: lat,lon` z `post_content` i zapisuje meta `szerokosc_geo` / `dlugosc_geo` (zastąpiło legacy czytające stary CSV z `uploads/dp-imports/`).
- **Nowy skrypt `tools/geocode-csv.ps1`:** geokodowanie adresów przez Nominatim (OSM, ODbL 1.0, limit 1 req/s, `User-Agent`, cache `dane-legalne/geo-cache.json`), dopisuje `Geo: lat,lon` do `post_content`; wynik końcowy: **20/20 rekordów** z `Geo:` (zakres 52.14–52.33 / 20.89–21.16; dla trudnych adresów fallback upraszczający numer budynku).
- Zaktualizowano `docs/csv-import-schema.md` (`Geo:`), `docs/data-sourcing-compliance.md` (OSM/Nominatim + atrybucja), `docs/generator-tool-spec.md`, `docs/snippets-registry.md` (DP-FORM-01 ACTIVE — rekonstrukcja; DP-IMPORT-01 v2).
- **Weryfikacja live (2026-12-27 po wgraniu):** `/zarzadzaj-gabinetem/?gabinet=ada-alina-braksator-trautsolt` renderuje formularz (`forms=2`, `dp_manage_action` ×2, `dp_hours` pon–nd, 16 checkboxów specjalizacji, 48 pól cen), brak literalnego shortcode; lista `/gabinety/warszawa/` — 20 kart, wszystkie `data-lat`/`data-lon` niezerowe (np. `52.14234 / 21.053039`) → suwak odległości ma dane.
- Otwarte (użytkownik): dodać w stopce szablonu atrybucję OSM „Dane geolokalizacyjne © OpenStreetMap contributors (ODbL)”.

## 2026-12-27 — Rejestr snippetów, archiwum i porządki w repo
- Otrzymano eksport 18 snippetów z WPCode (`snippets/snippety/*.txt`; kody PHP bez `<?php`). Przekonwertowano do `snippets/<id>.php` (dodano `<?php`, UTF-8 bez BOM); `DP-LIST-01` w repo pozostał jako v7.2 (import był v7.1).
- Utworzono `docs/snippets-registry.md` (ID, plik, rola, typ, hooki/shortcode, status, zależności) + mapę zależności i listę braków.
- **Ustalenie:** utracony snippet to `DP-FORM-01` („Shortcode Formularza Zarządzania Wizytówką”) — eksport ma 0 B; rejestrował `[dentpilot_zarzadzaj_gabinetem]`, dlatego `/zarzadzaj-gabinetem/` pokazuje literalny shortcode. Odzyskanie po stronie użytkownika.
- Wykryto do wyłączenia/aktualizacji: `DP-IMPORT-01` (legacy — stary `uploads/dp-imports/warszawa_wp_import.csv`), `DP-OTP-TEST` (tymczasowy), `DP-GEO-CALC` (brak konsumenta AJAX), niespójność `DP-CORE-SPECS` vs `DP-LIST-01` (klucze `zachowawcza`/`estetyczna`).
- Porządki: usunięto 13 starych generatorów fake-danych, `warszawa-pilotaż.csv`, puste `Warszawa/`, `tools/_work/` (249 MB), `docs/nfz-ui-spec.md`; szkice NFZ przeniesiono do `snippets/_archive/`; dodano `.gitignore`.

## 2026-12-27 — Poprawki DP-LIST-01 (v7) + nowy format paczki testowej
- Zdiagnozowano po imporcie 20 gabinetów: karty pokazywały domyślne `Pn–Pt: 08:00–20:00` i jedną domyślną cenę, brak badge NFZ, filtry godzin nie działały (wszystkie `data-*` = 0); `data-niedziela` nie było emitowane w ogóle.
- Poprawiono snippet `DP-LIST-01` (plik `snippets/dp-list-01.php`, v7):
  - `dp_list_infer_hours_flags` — obsługa `HH:MM` i `H.MM`, flaga `niedziela`, poprawka wykrywania weekendu („nieczynne”/„zamknięte”),
  - `dp_list_pick_flag` — dla nieprzejętych wizytówek flagi z treści mają priorytet nad meta (meta ma domyślne `0` z SCF),
  - NFZ — priorytet `post_content` dla nieprzejętych (po `owner_email` — meta),
  - ceny — poprawione etykiety `Cena <klucz> od`; usunięty błędny globalny fallback `Cena konsultacja od`; zgodność wstecz z `Cena konsultacja/wypełnienie/kanałowe/bonding od`,
  - specjalizacje — pomijanie nieznanych kluczy; fallback `zachowawcza` tylko gdy brak pasujących,
  - dodano `periodontologia` do `$services_map`; `data-niedziela` w karcie.
- Generator `tools/fetch-legal-data.ps1`: nowy format `post_content` — `Adres`, `Godziny` (domyślnie `pn-pt: 08:00-18:00, sb: 09:00-14:00, nd: nieczynne`), `NFZ`, `Cena <klucz> od` (tier Warszawa), `Specjalizacje` jako klucze snippetu; parametry `-HoursText`, `-PriceTier`; mapowanie RPWDL → klucze (`zachowawcza`, `protetyka`, `ortodoncja`, `periodontologia`, ...).
- Dodano `docs/pricing-policy.md` (tabele cen warszawa / major_metro / standard + zasada edycji po przejęciu wizytówki).
- Przegenerowano `dane-legalne/warszawa-test-20.csv` (20 rekordów, 10× `NFZ: 1`, godziny + ceny + klucze specjalizacji).
- Weryfikacja live po ponownym imporcie: godziny i filtry `do16/do18/weekend` działają; strona nadal używa `DP-LIST-01` v6 (brak `data-niedziela`, `data-price-endodoncja=900`, `data-nfz=0`) — v7 czeka na wgranie w WPCode. W v7.1 dodano `dp_list_parse_spec_list` (odporność na puste meta SCF `specjalizacje`).
- Błąd przy podmianie: `Cannot redeclare function dp_render_gabinetow_v6()` — stary snippet v6 był aktywny równolegle z nowym. W v7.2 przemianowano funkcję główną na `dp_render_gabinetow_v7` i dodano guard `if ( ! function_exists( 'dp_render_gabinetow_v7' ) )`; trzeba wyłączyć stary snippet v6 oraz błędny snippet, do którego przypadkiem wklejono kod.
- Następny krok: podmiana wpisów testowych w WP, wgranie `DP-LIST-01` v7, wyczyszczenie cache xSpeed i ponowny test strony/filtrów.

## 2026-12-26 — Legalny downloader + próbna paczka 20 realnych gabinetów (Warszawa)
- Zbudowano skrypt `tools/fetch-legal-data.ps1` (PowerShell): pobiera RPWDL (dane.gov.pl, dataset 728 — indywidualne praktyki lekarskie, CSV/ZIP; dane na 2025-11-06) oraz umowy NFZ z `api.nfz.gov.pl/app-umw-api/agreements` (2026, oddział 07 = mazowiecki, `serviceType=07` = leczenie stomatologiczne).
- Statystyki źródeł: RPWDL — 161 728 wierszy wspólników, 34 635 wierszy z zawodem „lekarz dentysta” (32 369 ksiąg), 3 381 praktyk dentystycznych z adresem korespondencyjnym w Warszawie, 3 984 księgi z adresami świadczeń w Warszawie (7 170 wierszy; 6 639 z telefonem); 3 793 kandydatów (praktyka + telefon + adres). NFZ — 695 umów, 548 unikalnych NIP; dopasowanie NFZ: 125 / 3 793 kandydatów.
- Wynik: `dane-legalne/warszawa-test-20.csv` — 20 realnych gabinetów (sortowane alfabetycznie, 20 unikalnych ulic; 10× `NFZ: 1`, 10× `NFZ: 0`; format 3 kolumn `post_title,post_content,miasto`), `dane-legalne/zrodla.json`, `dane-legalne/raport.md`.
- Ograniczenia: RPWDL nie dostarcza godzin otwarcia ani cen (pola pominięte, nie wymyślano); telefon pozostaje poza `post_content` (public=false); `NFZ: 0` = brak potwierdzenia w umowach NFZ (dopasowanie NIP/nazwa), nie stwierdzenie braku umowy.
- Następny krok: import próbnej paczki przez darmowy WP All Import i weryfikacja wyświetlania `DP-LIST-01`.

## 2026-12-25 — Audyt danych i korekta dokumentacji
- **Audyt wykazał:** skrypty w repozytorium (`generate-*.mjs`, `generate_*.py`, `build_*.py`, `gen.php`, `run-gen.js`, `gen_warszawa.ps1`) generują **fikcyjne dane** (pętle z nazwami typu `#201`, zmyślone adresy/ceny) – nie pobierają danych z żadnego legalnego źródła (RPWDL/CEIDG/NFZ); `build_warszawa_final.py` importuje `urllib.request`, ale nie wykonuje żadnego zapytania.
- **Stan paczek `Warszawa/`:** 13 plików CSV: `paczka-1` – 5 rekordów z uszkodzonym CSV (niecytowane przecinki w `post_content`, brak polskich znaków), `paczka-2..12` – po 200 rekordów, `paczka-13` – 12 rekordów; łącznie 2217 rekordów (nie 2412). Dane fikcyjne – **nie importować**.
- **Decyzja:** nie wgrywać obecnych paczek; kolejność: korekta dokumentacji → legalny downloader → próbna paczka 20 gabinetów → test importu i wyświetlania.
- **Korekta dokumentacji:** poprawiono `docs/csv-import-schema.md` (numeracja, podział format 3-kolumnowy / 21-kolumnowy), `docs/generator-tool-spec.md` (spec legalnego pobierania danych), `docs/wp-placowka-contract.json` (`claim_flow.mode` → `public_registry_import_then_claim`), `memory-bank/*`.

## 2026-12-21 — Dzisiejsza sesja (Parametr NFZ w bazie i umowie)
- [x] Utworzono lokalny skrypt w pliku `generate-csv.mjs`, który generuje plik `warszawa-pilotaż.csv` z 19 kolumnami (w tym NFZ, godziny i SEO).
- [x] Utworzono program automatyzujący generowanie kompletnej bazy danych dla Warszawy i dzielący ją na bezpieczne pakiety (`generate-warszawa-batches.mjs`). Pliki zapisywane są bezpośrednio w dedykowanym folderze `dane-warszawa`. *(korekta 2026-12-25: skrypt generuje dane syntetyczne, nie pochodzące z legalnych rejestrów; katalog `dane-warszawa` nie istnieje – pliki trafiły do `Warszawa`; nie używać do importu)*


- [x] Utworzono gotowy snippet w pliku `snippets/dp-list-nfz-card.php`, zawierający szablon boksu placówki na liście gabinetów z obsługą metadanej `nfz` (wyświetlający zielony badge „Umowa z NFZ”, gdy gabinet posiada kontrakt).



- Zaktualizowano preferowany format godzin otwarcia w `docs/csv-import-schema.md` na zwarty format typu `pn-pt: 8.00-18.00, sb: 9.00-14.00, nd: nieczynne` (zamiast "od-do", żeby zajmował mniej miejsca).


- Ustalono zasadę: **wszystkie opisy zmian/commitów/PR na GitHub po polsku**.
- Poprawki `DP-DEMAND-01` / `DP-SEARCH-01` / SMTP / `DP-VTE` **przeniesione na jutro (2026-12-21)**.
- Omówiono źródła bazy gabinetów: nie scrapujemy Google Maps ani cudzych katalogów (`najlepsidentysci.pl`) ze względu na regulaminy, ochronę baz danych *sui generis* i ryzyko przy audycie PARP/inwestorskim. Legalne, darmowe alternatywy: **RPWDL**, **CEIDG/REGON (PKD 86.23.Z)**, **API/otwarte dane NFZ** (a gdy plik CSV jest gotowy, możemy go od razu oczyścić pod WP All Import).

## 2026-12-19 — Zrobione i zweryfikowane

### WordPress (`dentpilot.pl`, pilotaż Warszawa)
- [x] **`DP-SEC-03`** — dopisano realną akcję `'dp_search_clinics'` do `$protected_actions`. Zweryfikowane na żywo: **60 × `200 OK`**, **#61 → `429 Too Many Requests` + `Retry-After: 60`** *(test na `q=aa`, więc tabela `wp_dp_city_demand` pozostała czysta)*.
- Dodano dokument polityki legalności danych: `docs/data-sourcing-compliance.md` (zgodność z RODO i wymogami grantu PARP – rezygnacja ze scrapowania komercyjnych map/katalogów na rzecz rejestrów publicznych i modelu Opt-In).

- [x] **`DP-SEC-01`** — przy braku `owner_email` nie nadpisuje już żywej wizytówki `publish` przed akceptacją admina (zmiany buforowane w `dp_pending_changes_json`); naprawiony TTL w `dp_verify_otp()` (`expires_at`); ochrona przed częściowym POST i godzinami po północy.
- [x] **`DP-ADMIN-CLAIMS`** — **Akceptuj** sprawdza zajętość `owner_email`, stosuje dozwolone klucze z `dp_pending_changes_json` i czyści bufor; **Odrzuć** usuwa bufor bez zmiany publicznego wpisu; dodano `dp_claim_reviewed_by` i dopisek `+ proponowane zmiany danych`.
- [x] **`DP-LIST-01`** — czyta `specjalizacje` (tablica z `DP-SEC-01`) z fallbackiem `zakres_zabiegow`; fallback adresu/godzin z `post_content` i inferencja flag godzin dla świeżych rekordów z CSV; `mb_strtolower` dla polskich liter; poprawna odmiana `placówka / placówki / placówek`.
- [x] **Test E2E przejęcia i moderacji** — przeszedł (`Odrzuć` bez zmiany danych → `Akceptuj` z przypisaniem `owner_email` i nowych danych).
- [x] **`.htaccess` (Apache + `xSpeed Static Cache`)** — naprawiono warunek HSTS (`expr=%{HTTPS} == 'on' || %{HTTP:X-Forwarded-Proto} == 'https'`) i przeniesiono nagłówki bezpieczeństwa na poziom serwera z `camera=(self)` pod `/analiza-ai/`. Zweryfikowane na żywo na **HIT (static)** i **BYPASS** (`HSTS`, `nosniff`, `SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`) oraz `/xmlrpc.php` → **`403`**.
- [x] **`DP-SEC-04`** — wyrównano `Permissions-Policy` na `camera=(self)`, żeby PHP zgadzał się z `.htaccess`.

### Repozytorium `DP-VTE`
- [x] **`docs/wp-placowka-contract.json`** — wyrównany z żywymi kluczami meta WordPressa (`specjalizacje` jako canonical, `zakres_zabiegow` jako fallback, dodane `kod_pocztowy`, `telefon` [private], `godziny_dni_json`, `cennik_widelki`, `owner_email`, `pending_owner_email`, `dp_pending_changes_json`, `dp_claim_requested_at`, `dp_claim_reviewed_at`, `dp_claim_reviewed_by` oraz flagi `claim_flow`). Poprawność JSON zweryfikowana.
- [ ] *Środowisko lokalne:* brak `git` i `node` w PATH (do zainstalowania/sprawdzenia, gdy wrócimy do kodowania `DP-VTE` i testów `node --test`).

### Otwarte rzeczy (na jutro / kolejny etap)
1. **Nazwy snippetów w WPCode (kosmetyka):** nazwać nieopisane snippety jako **`DP-DEMAND-01`** (`wp_dp_city_demand` + `Statystyki popytu`) oraz **`DP-SEARCH-01`** (`[dentpilot_wyszukiwarka]` + `wp_ajax_dp_search_clinics`).
2. **Drobiazgi w `DP-DEMAND-01` i `DP-SEARCH-01`:** flaga wersji tabeli zamiast `SHOW TABLES LIKE` na każdym `init`, limit 120 znaków dla `city_query`, obsługa `429` w JS wyszukiwarki zamiast wypisywania surowego JSON.
3. **SMTP (`wp_mail()`):** jeszcze nie skonfigurowane — **`DP-OTP-TEST`** zostaje tymczasowo pod bramką `manage_options`. Zaraz po uruchomieniu SMTP: **wyłączyć i usunąć `DP-OTP-TEST`** oraz wyczyścić wzmianki o „dymku TEST OTP” w `DP-SEC-01`.
4. **Dalsza higiena i start `DP-VTE`:** zgodność importu danych z regulaminami źródeł, sprawdzenie wklejenia/uruchomienia `docs/supabase-*.sql` i przejście do frontendu PWA na `https://dentpilot.pl/analiza-ai/`.
