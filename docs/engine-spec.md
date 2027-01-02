# Specyfikacja silnika DentPilot (E0 — wersja robocza R&D)

> Status: **E0 / trial R&D** (2026-12-27). Dokument opisuje intended purpose, przepływ danych, zasady bezpieczeństwa i roadmapę. **Nie jest deklaracją wyrobu medycznego** — do czasu certyfikacji (MDR/CE) narzędzie działa jako „wstępna analiza przesiewowa / triage” i nie stawia diagnozy.

## 1. Cel i status prawny
- **Cel docelowy:** certyfikowany wyrób medyczny (MDSW, MDR 2017/745 + EU AI Act), finansowanie z PARP/inkubacji.
- **Stan obecny:** brak konsultanta klinicznego i certyfikacji; budujemy namacalne demo do pokazania stomatologowi po E1/E2.
- **Komunikacja UI/API (obowiązkowa):** „Wstępna kwalifikacja do konsultacji stomatologicznej — **nie diagnoza, nie porada medyczna**”; „Lekarz zawsze samodzielnie ocenia zdjęcia i stan pacjenta”; „W nagłych przypadkach dzwoń 112/999 lub zgłoś się na SOR/pomoc doraźną”.
- **Intended purpose (trial):** wsparcie wyboru specjalisty i gabinetu na podstawie wywiadu i zdjęć z kamery smartfona oraz przekazanie gabinetowi wstępnej dokumentacji po akceptacji pacjenta.
- **Poza zakresem trial:** diagnoza, planowanie leczenia, leki, automatyczne umawianie bez akceptacji pacjenta.

## 2. Przepływ użytkownika
1. Wejście na `/analiza-ai/` (landing PWA, indeksowalny) → „Rozpocznij wstępną analizę”.
2. **Sesja anonimowa:** losowy `session_id` (UUID), bez konta i danych osobowych.
3. **Nagranie (Edge, v0.2):** jedno krótkie nagranie wideo **8–10 s** (min. 3 s, limit 15 s) z kamery telefonu: `MediaRecorder` w przeglądarce (przednia kamera domyślnie + ekran jako lampa; przełącznik na tylną z latarką `torch`) lub systemowy rejestrator (`capture="environment"`); **wskazówki głosowe** (`speechSynthesis`, pl-PL) + napisy + wibracje (odległość 15–20 cm, otwarcie ust, ruch lewo–prawo, światło; przy tylnej kamerze prowadzenie ruchami: wyżej/niżej/bliżej/dalej) + reakcje na jasność. **Nagranie pozostaje w pamięci przeglądarki i nie jest wysyłane na serwer.** Z nagrania wybierane jest automatycznie do 5 klatek + poster z QC technicznym (jasność/ostrość/rozdzielczość — `dpQcScore`, bez klasyfikacji treści). Na desktopie: QR-handoff na telefon (`?sesja=<kod>`) lub wgranie pliku wideo.
4. **Wywiad:** główny objaw i czas trwania jako **chipy-przyciski**, ból 0–10, obrzęk, gorączka, uraz, krwawienie, wiek (dziecko/dorosły), NFZ, **miasto z geolokalizacji** (najbliższa placówka) lub z wyszukiwarki (min. 2 znaki); opcjonalnie wolny opis.
5. **Rdzeń regułowy:** red flagi → pilny komunikat; w przeciwnym razie mapowanie objaw → usługa/specjalista, pilność, orientacyjne widełki cenowe i czas/materiały („do potwierdzenia przez lekarza”).
6. **Wynik:** rekomendowany specjalista/usługa + 3 dopasowane gabinety (miasto, usługa, NFZ, godziny, opcjonalnie odległość za zgodą) + CTA.
7. **Akceptacja pacjenta:** wybór gabinetu i **odrębne zgody**: (a) RODO na kontakt, (b) na udostępnienie zdjęć i dossier wybranemu gabinetowi.
8. **Dossier:** dopiero teraz nagranie + poster + klatki + strukturalny JSON są wysyłane na serwer i zapisywane prywatnie; gabinet dostaje bezpieczny link (raport HTML z wideo do zatrzymywania klatek i klatkami) i może zadzwonić oraz umówić wizytę (panel + mail w E2).
9. **Po sesji:** brak zapisanych zdjęć w telefonie; na serwerze tylko lead/dossier wg retencji; wynik osobisty `noindex`.

**Aktualizacja v0.4 (E2.1 — wdrożone):** kolejność zmieniona na **wywiad → nagranie sterowane objawem → walidacja nagrania → wynik/gabinety (ranking z sortowaniem) → zgody → wyślij → strona statusu pacjenta**. Szczegóły:
- nagranie: **tylko tylna kamera** (`facingMode: exact environment`), 1080p, 6 Mbps, 20–40 s (ręczny stop), latarka włączana automatycznie, scenariusze per objaw (`docs/engine-scenarios.md`), prowadzenie głosem + napisy + reakcje na metryki kadru;
- walidacja: czas ≥ min scenariusza, QC techniczne (6 próbek), 2 pytania samooceny; brak spełnienia → konkretne wskazówki + „Nagraj ponownie” (lub świadoma akceptacja);
- **bez wyciągania klatek** — zostaje poster + wideo (lekarz sam zatrzymuje w dowolnym miejscu);
- gabinety: **deduplikacja** (znormalizowany tytuł+adres), karty z etykietami (cena orientacyjna, odległość, NFZ, deklarowany termin, zgodność usługi, badge partnera „-3%” future-ready), widoczne sortowanie (rekomendowane / najbliżej / najszybszy termin / NFZ / nazwa), „Opinie Google” w modalu (iframe Google Maps ładowany po kliknięciu — bez scrapowania i bez Places API), **bez telefonu gabinetu dla pacjenta**;
- **kaskada sekwencyjna**: kolejka gabinetów wg wybranego sortowania, timeout (pilna 5 min / dzień 8–20: 15 min / noc: 60 min), cron co 5 min oznacza gotowość do eskalacji (+ e-mail do pacjenta, jeśli podał), pacjent na stronie statusu (`/analiza-ai/status/?lead&k`, `DP-STATUS-01`) klika „Wyślij dossier do następnego gabinetu” — nowy gabinet dostaje powiadomienie, poprzedni wpis w logu eskalacji.

**Aktualizacja v0.5 (2026-12-29 — wdrożone w repo, do wgrania):** poprawki z testu live:
- **handoff wywiadu na telefon:** desktop zapisuje wywiad przy wejściu w krok 2 (`dp_engine01_handoff_set`, kod z QR `?sesja=<kod>`); serwer trzyma go w **transient 15 min** (`dp_eng01_ho_<md5>`, jednorazowo, bez PII — tylko wywiad i slug miasta); telefon po zeskanowaniu QR odtwarza wywiad (`dp_engine01_handoff_get`) i wchodzi od razu w krok nagrania (może wrócić i poprawić);
- **sortowanie = nowe zapytanie do serwera:** chipy (rekomendowane / najbliżej / najszybszy termin / NFZ) wołają `dp_engine01_triage` z `sort`; serwer filtruje i zwraca nową trójkę gabinetów (z komunikatem, gdy kryterium nie ma pokrycia → rekomendowane);
- **dedupe:** klucz odporny na prefiksy (`ul./al./os.`), `lok.`/`m.` i miasto po przecinku + drugi klucz tytuł+numer budynku;
- **Google:** zwykły link do wyszukiwania opinii (bez `iframe`/modala);
- **nagrywanie:** 8 Mbps, zoom 1,4× gdy kamera wspiera; metryki 160×90, ostrość znormalizowana, kadr = zęby w środku (20–80% kadru), 3 paski wskaźników na żywo, procenty w walidacji.

**Aktualizacja v0.6 (2026-12-29 — wdrożone w repo, do wgrania):** poprawki lektora i gabinetów z testu live:
- **lektor spokojny i nieprzerywany:** kolejka mowy (`speechQ`) — zdania nie kasują się nawzajem (`cancel()` tylko przy zamknięciu/stopie); tempo `0.88`, ton `0.95`, preferencja spokojniejszego głosu pl-PL; fazy scenariusza **sekwencyjnie** po skończeniu wypowiedzi + pauza 2,2–2,6 s; podpowiedzi z metryk tylko gdy lektor milczy (min. 6 s);
- **jasny start i koniec:** zapowiedź → „Nagrywanie rozpoczęte.” + pulsująca kropka „● Nagrywanie”; automatyczny koniec po skrypcie (+2,5 s) lub przyciskiem → „**Koniec nagrywania. Dziękuję.**” (jednorazowo, `speakNow`);
- **dłuższe nagrania bez pośpiechu:** scenariusze ~35–45 s (min 22–24 s, limit 55–60 s, limit bezpieczeństwa 75 s); limit pliku wideo **60 MB** (`dp_engine01_video_max_mb`, hosting `post_max_size=130M`);
- **krok 4 — wybór gabinetu na przyciskach:** karty-radiobuttony (nazwa + adres + NFZ/km/termin) zamiast listy rozwijanej `<select name="clinic">`; ukryte pole `clinic` dla zgodności wysyłki, preselekcja z kroku 3;
- **NFZ — logika i diagnostyka:** sortowanie wydzielone do czystej funkcji `dp_engine01_apply_sort()` (testy PHP); odpowiedź triage zawiera `nfz_total` i `total`; przy filtrze NFZ UI zawsze pokazuje „Gabinetów z umową NFZ w tym mieście: X.” albo „nie znaleziono gabinetów z umową NFZ (sprawdzono N placówek) — pokazujemy rekomendowane”.

**Aktualizacja v0.7 (2026-12-29 — wdrożone w repo, do wgrania):** poprawki po teście live:
- **tylko tylna kamera + lampa:** strumień jest weryfikowany (`getSettings().facingMode`, nazwa urządzenia) — przednia kamera jest **odrzucana** z komunikatem (na komputerze: QR / wgranie pliku); `torch: true` od razu + ponowienia po 350/900 ms; zapowiedź głosowa mówi, że **kamera jest z tyłu telefonu po przeciwnej stronie niż ekran**;
- **bez checkboxa „Preferuję gabinet z NFZ” w wywiadzie** — preferencja NFZ zostaje jako chip „Z umową NFZ” w wynikach;
- **dedupe v3:** tytuł bazowy (bez dopisku „– ulica”) + znormalizowany adres + numer budynku + ten sam adres i podobna nazwa (`similar_text` ≥ 60%) — łapie np. duplikaty „Adent”; wydzielone do `dp_engine01_dedupe_rows()` (testy);
- **ceny gabinetów + sortowanie „Najtaniej”:** `dp_engine01_placowka_info()` czyta ceny (meta `cena_<klucz>` > `cennik_widelki` > treść „Cena <klucz> od”), dla usługi pacjenta liczy `price_from`/`price_source`; karta pokazuje „cena gabinetu: od X zł” albo „widełki regionalne”; chip „Najtaniej” (`sort=price`) z uczciwym komunikatem, gdy ceny są jednakowe (dziś w Warszawie wszystkie są z widełek) lub brak;
- **5 wyników + „Załaduj więcej”:** `dp_engine01_triage` przyjmuje `limit` (domyślnie 5, max 20) i `offset`; odpowiedź ma `total`, `has_more`, `offset`, `limit`; przycisk doładowuje kolejne 5 (kaskada nadal bierze pierwsze 8 kandydatów z serwera).

**Aktualizacja v0.7.2 (2026-12-29 — wdrożone w repo, do wgrania):**
- **usunięty przycisk „Użyj aparatu telefonu (macro/4K)”** (mniej opcji = mniej błędów; zostaje „Nagraj film (tylna kamera + lampa)” + „Wgraj plik wideo” na desktopie/awaryjnie); komunikaty bez odwołań do usuniętej opcji; `source` w dossier ograniczony do `browser`/`upload`;
- **większe odstępy po nagraniu:** checkboxy samooceny (`Pokazano…`) mają odstęp 12 px i większe pole klikalne, przycisk „Nagraj ponownie” jest pełnej szerokości z 14 px nad i 20 px pod — trudniej przypadkiem trafić w przycisk;
- **ostrzeżenie o świetle lampy:** lektor mówi „Uwaga: lampa świeci jasno i może podrażnić oczy — możesz je przymknąć na czas nagrywania”, a pod przyciskiem nagrywania jest widoczna notka (`#dp-eng-light-note`).

**Aktualizacja v0.8 (E3‑G, 2026-12-29 — wdrożone w repo, wymaga wgrania plików modelu na hosting):** asystent kadru z markerami twarzy (szczegóły: `docs/engine-face-guide.md`):
- **MediaPipe Face Landmarker** (478 pkt, Apache‑2.0) + `@mediapipe/tasks-vision` **self‑hostowane** w `wp-content/uploads/dp-models/faceguide/1/` (bez CDN), ładowane leniwie po kliknięciu „Nagraj film” (import ESM + wasm + model ~14 MB, cache 30 dni); inferencja lokalnie — obraz nie opuszcza telefonu;
- faza **„Ustawienie kadru”** (`preRoll`, do 15 s): lektor prowadzi głosem („Przesuń w lewo/prawo”, „Podnieś/Opuść”, „Otwórz usta”, „Przybliż/Odsuń”, „Dobrze — trzymaj tak”) + wibracja; po 1,2 s stabilnego OK automatyczny start nagrywania; podczas nagrywania te same oceny jako podpowiedzi (tylko gdy lektor milczy);
- czysta funkcja `dpGuideEval(landmarks, stats, elapsed)` wycięta między `/* DP-GUIDE-START/END */` (testy `tests/engine-guide.test.mjs`), fallback: brak modelu/WASM → dotychczasowe metryki (jasność/ostrość/zęby w środku kadru).

**Aktualizacja v0.8.1 (2026-12-29 — wdrożone w repo, do wgrania):**
- **asystent kadru — obiektyw w górnym rogu:** zapowiedź i komunikaty mówią wprost „Kamera jest z tyłu telefonu, w górnym rogu… Skieruj tym górnym rogiem na usta, a nie środkiem telefonu” (naprzemiennie z podpowiedzią o odległości ~40 cm);
- **kierowanie bez markerów twarzy:** analiza całego kadru (udział jasnych/niskonasyconych pikseli = zęby + ich środek ciężkości `toothAll/toothCx/toothCy`); gdy zęby są poza środkiem → „Przesuń telefon w prawo/lewo/w górę/w dół” (możliwe łączenie), blisko środka → `ok_close`/„Przybliż…”;
- **dedupe v3.1:** normalizacja ukośnika w adresie („16A./A” == „16A /A” == „16A/A”) — łapie duplikat AGADENT Zawiszy 16A/A;
- **Opinie Google w popupie:** modal z `iframe` (mapa ładowana dopiero po kliknięciu) + „Otwórz w Google Maps (nowa karta)”; zamykanie przyciskiem, tłem i `Esc`; strona pod modalem zostaje (nie tracimy pacjenta).

**Aktualizacja v0.13 (Etap A, 2027-01-01 — wdrożone w repo, do wgrania):** skan twarzy — kamera przednia, bez nagrywania; do serwera trafiają tylko liczby (obserwacje):
- **nowy krok 2 „Skan twarzy”** (po wywiadzie, przed nagraniem ust): kamera przednia (selfie, podgląd lustrzany), 3–5 s na zadanie, **bez zapisu obrazu i bez wysyłki wideo**; kroki: 0 powitanie, 1 wywiad, **2 skan twarzy**, 3 nagranie (tylna + lampa), 4 wyniki, 5 zgody;
- **czysta funkcja `dpFaceEval(landmarks, {task})`** (`/* DP-FACE-START/END */`, testy `tests/engine-face.test.mjs`): QC frontalności (yaw/roll/pitch z 33/263/1/152), asymetria par konturu policzków/żuchwy (234/454, 93/323, 132/361, 58/288, 172/397, 136/365, 150/379, 149/378, 176/400, 148/377) względem linii pośrodkowej; `asym` = średnia dwóch największych ratios; progi: `brak` < 0,05, `widoczna` ≥ 0,05, `znaczna` ≥ 0,12; strona pacjenta (lewa strona obrazu = prawa pacjenta); zadanie `smile` — symetria kącików ust (61/291); `dpFaceAgg()` — mediana próbek + strona większościowa;
- **konfiguracja per scenariusz** (`SCENARIOS.face.tasks`): `neutral` dla wszystkich; `neutral + smile` dla `brak_zeba`, `proteza`, `zgryz`, `estetyka` (→ `docs/engine-scenarios.md`);
- **zapis:** `face_obs` → `dp_engine01_face_obs()` (sanityzacja) → `dossier.observations`; panel gabinetu i raport HTML: sekcja **„Wstępne obserwacje (do weryfikacji przez lekarza)”**;
- progi heurystyczne — `[do kalibracji na nagraniach demo]`; to wstępna obserwacja, nie diagnoza.

**Aktualizacja v0.13.1 (2027-01-01 — wdrożone w repo, do wgrania):** diagnostyka i odporność skanu twarzy:
- gdy brak modelu na serwerze (`fg.state = 'off'`): czytelny komunikat „Skan twarzy jest niedostępny (brak modelu analizy twarzy na serwerze)…” (dotąd skan był po cichu pomijany i kamera zamykała się natychmiast);
- oczekiwanie na doładowanie modelu do 12 s (`face.wait0`) — limit zadania (8 s) liczony dopiero od gotowości modelu, podpowiedź „Przygotowuję analizę twarzy…”;
- `getUserMedia` z fallbackiem: `{facingMode:{ideal:'user'},1280×720}` → `{video:true}`; `live.play()` po `srcObject`; w komunikacie błędu kamery nazwa wyjątku (`[NotAllowedError]` itd.);
- **wymóg wdrożeniowy:** pliki `models/faceguide/1/` (`.htaccess`, `face_landmarker.task`, `vision_bundle.mjs`, `wasm/vision_wasm_internal.js`, `wasm/vision_wasm_internal.wasm`) muszą być wgrane na hosting do `wp-content/uploads/dp-models/faceguide/1/` — na live były **404**, więc skan twarzy i asystent kadru (v0.8) nie mają modelu.

**Aktualizacja v0.13.2 (2027-01-01 — wdrożone w repo, do wgrania):** auto-wykrywanie katalogu modelu twarzy w `dp_engine01_render()`:
- `$fg_rel = '/uploads/dp-models/faceguide/1/'`; jeśli brak tam `vision_bundle.mjs`, a jest w `/uploads/dp-models/faceguide/` → używane jest `.../faceguide/` (`file_exists` na `WP_CONTENT_DIR`, filtr `dp_engine01_faceguide_base` nadal działa);
- powód: na live pliki wgrano do `.../dp-models/faceguide/` (bez `1/`) → model się nie wczytywał, skan „migał i znikał”, a ponowna próba od razu pokazywała brak modelu;
- docelowo można przywrócić wersjonowany katalog `faceguide/1/` — kod obsłuży obie ścieżki.

**Aktualizacja v0.13.3 (2027-01-01 — wdrożone w repo, do wgrania):** prowadzenie „za rękę” (uniwersalne — także dla seniorów):
- skan twarzy: **głos lektora** (`sayVoice`: intro, komunikaty kadrowania, „Teraz uśmiechnij się i pokaż zęby”, podsumowanie), **zielona elipsa** (`#dp-eng-face-oval`) + kadrowanie w `dpFaceEval` (`frame {cx,cy,w,h,fit,move}` — `closer/farther/left/right/up/down`; próbki tylko przy `fit=true`), **widoczne kroki** (`#dp-eng-face-steps`);
- **głos w wywiadzie i powitaniu**; **przełącznik głosu** w pasku (`#dp-eng-voice`, `state.voiceOff` — wycisza całe badanie; `speak()` zachowuje callbacki, więc nagrywanie startuje też przy wyciszeniu);
- kierunki kadrowania liczone pod lustrzany podgląd przedniej kamery (lewo/prawo).

**Aktualizacja v0.9 (E4.5, 2026-12-29 — wdrożone w repo, do wgrania):** program partnerski — szczegóły w `docs/partner-program.md`:
- `DP-FORM-01` — przy każdym zabiegu select „Rabat DentPilot” (bez / 3% / 5% / 10%); `DP-SEC-01` zapisuje `discount` w `cennik_widelki` (0/3/5/10); `DP-ADMIN-CLAIMS` — kolumna „Program partnerski” z przełącznikiem `dp_partner` (admin);
- `DP-ENGINE-01`: rabaty tylko dla gabinetów partnerskich (`discount_pct` per usługa pacjenta, fallback `dp_cashback_pct`), cena po rabacie, **checkboxy „3% / 5% / 10% taniej” (co najmniej)** w wynikach zamiast chipa „Najtaniej”, karty z badge `-X%` i „z rabatem DentPilot: X zł”, komunikat o liczbie gabinetów z rabatem, filtr w `dp_engine01_triage` (`discount`);
- dossier/raport/`DP-PANEL-01`: „Rabat DentPilot: X% na [usługa] — do zastosowania w gabinecie”; `dp_partner_discount` meta.

## 3. Architektura danych: Edge + hybryda (RODO)
- **Przed akceptacją:** brak uploadu zdjęć; brak zapisu w IndexedDB/localStorage po zamknięciu karty; sesja anonimowa.
- **Po akceptacji:** upload przez uwierzytelniony endpoint (nonce, sesja, rate limit); walidacja MIME/rozmiaru (**v0.2: 1 nagranie wideo** ≤ 25 MB — WebM/MP4 po magic bytes + `finfo`; poster i do 5 klatek jako JPEG ≤ 5 MB, ponownie kodowane przez `wp_get_image_editor` → bez EXIF); losowe nazwy katalogu; katalog prywatny poza publicznym `/uploads/` (`.htaccess` deny + streaming przez PHP po tokenie/uprawnieniu, wideo z HTTP Range 206); **v0.3 (E2):** jeśli na hostingu jest ffmpeg — WebM→MP4 (H.264, `-map_metadata -1`) oraz czyszczenie metadanych MP4 (`-c copy -map_metadata -1`); gdy ffmpeg brak — bez transkodowania (ryzyko rezydualne: plik z systemowego aparatu może mieć metadane; nagrania z przeglądarki są czyste).
  - **Decyzja o lokalizacji (2026-12-28, E1 `DP-ENGINE-01`):** dossier zapisywane w `wp-content/dp-private-dossier/lead-RRRRMMDD-<losowe>/` (`.htaccess` deny + pusty `index.php`, pliki `0600`, podgląd wyłącznie przez PHP po tokenie). **Wymóg wdrożeniowy:** sprawdzić na hostingu, że bezpośredni URL do pliku zwraca 403/404; jeśli hosting ignoruje `.htaccess` (nginx), dodać regułę `location ^~ /wp-content/dp-private-dossier/ { deny all; return 403; }` albo przenieść katalog poza publiczny root (opcja w `dp_engine01_private_dir()` — filtr/stała). Kopie zapasowe obejmujące `wp-content` podlegają tej samej retencji (dane zdrowotne — art. 9 RODO).
- **Dostęp gabinetu (E2 — wdrożone):** prywatny CPT `dp_lead` + link tokenowy `…/panel-gabinetu/?lead=ID&t=TOKEN` (`DP-PANEL-01`, `noindex`, ważny do końca retencji) + powiadomienie e-mail (`dp_engine01_notify_clinic` — krótkie, bez danych medycznych, tylko link do panelu); brak publicznych URLi plików. Mail idzie przez `wp_mail()` (wymaga SMTP).
- **Retencja (trial):** domyślnie 30 dni dla zdjęć/dossier (konfigurowalne), automatyczne czyszczenie; prawo wycofania zgody i usunięcia.
- **Hosting:** UE; kopie zapasowe objęte retencją; DPA z dostawcą hostingu.
- **LLM (E4):** nigdy nie otrzymuje zdjęć, imienia, telefonu ani e-maila; tylko zanonimizowany tekst/struktura objawów.

## 4. Red flagi (do walidacji klinicznej)
Natychmiastowy komunikat o pilnej pomocy (112/999, SOR, stomatologiczna pomoc doraźna NFZ), bez standardowego leada:
- obrzęk twarzy/szyi + gorączka, trudność w połykaniu/oddychaniu, szczękościsk,
- uraz zęba/zębów (w tym ząb wybity) lub uraz szczęki/twarzy,
- krwawienie, którego nie udaje się zatamować,
- silny ból (≥8/10) z obrzękiem/gorączką lub szybko narastający obrzęk.
Red flagi są nadrzędne wobec reguł i (w przyszłości) wobec wyniku LLM.

## 5. Mapowanie objaw → usługa
| Obszar / objaw | Klucz usługi (`DP-LIST-01`) | Specjalista | Uwagi |
|---|---|---|---|
| ból zęba, próchnica, plomba | `zachowawcza` → `endodoncja` | stomatolog / endodonta | ból nocny, długi → endodoncja |
| leczenie kanałowe, ropień | `endodoncja` (fallback `zachowawcza`) | endodonta | obrzęk/gorączka → red flag |
| ząb mądrości, ekstrakcja | `chirurgia` | chirurg stomatologiczny | |
| dziągła, krwawienie, kamień | `periodontologia` / `higienizacja` | periodontolog / higienistka | |
| brak zęba, implant | `implantologia` (fallback `chirurgia`/`protetyka`) | implantolog | CBCT — dopisać do dossier |
| proteza, korona, most | `protetyka` | protetyk | |
| krzywy zgryz, aparat | `ortodoncja` | ortodonta | |
| wybielanie, licówki, bonding | `estetyczna` | stomatolog estetyczny | |
| dziecko (do ~18 lat) | `stomatologia_dzieciecka` | stomatolog dziecięcy | |
| RTG/CBCT, diagnostyka | `diagnostyka_rtg_cbct` | stomatolog/RTG | |
- Brak placówek z daną usługą: fallback na `zachowawcza`/`chirurgia` + komunikat „potwierdź zakres usług w gabinecie”; nigdy pusta lista, jeśli w mieście są placówki.
- Wynik reguł: `primary_service`, `service_keys[]`, `urgency` (`planowa`/`pilna`/`emergency`), `red_flag`, `price_min/max`, `summary`, `disclaimer` — bez nazwy choroby/diagnozy.

## 6. Katalog procedur v0 (ROBOCZY — do weryfikacji klinicznej)
Czasy i materiały to **szacunki robocze** demo; stomatolog potwierdzi je przed E5.

| Usługa / etap | Orientacyjny czas fotela | Materiały / sprzęt |
|---|---|---|
| konsultacja | 15–30 min | przegląd, RTG (opcjonalnie) |
| `zachowawcza` | 30–60 min | znieczulenie, koferdam, kompozyt, wiertła, lampa |
| `endodoncja` | 60–120 min | znieczulenie, narzędzia endo, iryganty, opatrunek, RTG |
| `endodoncja_mikroskopowa` | 90–150 min | mikroskop, narzędzia endo, iryganty |
| `chirurgia` | 30–90 min | znieczulenie, narzędzia chirurgiczne, szwy, opatrunek |
| `periodontologia` | 30–60 min | ultradźwięki, kirety, leki miejscowe |
| `higienizacja` | 45–60 min | skaler, piaskarka, pasta, fluoryzacja |
| `implantologia` | 60–120 min | implant, zestaw chirurgiczny, znieczulenie, szwy, CBCT |
| `protetyka` (wizyta) | 60–90 min (2–4 wizyty) | skan/wyciski, materiały protetyczne, cement |
| `ortodoncja` (konsultacja) | 30–60 min | skan 3D, zdjęcia, plan leczenia |
| `estetyczna` | 30–90 min | kompozyt, lampa, wybielacz, licówki |
| `stomatologia_dzieciecka` | 20–45 min | znieczulenie, lakowanie, opatrunki |
| `diagnostyka_rtg_cbct` | 10–20 min | RTG/CBCT |

## 7. Routing gabinetów i dossier
- **Dobór:** `placowka` w mieście (taksonomia `miasto`); preferencja: usługa z `Specjalizacje`, NFZ (jeśli wybrane), godziny, odległość (jeśli zgoda na geolokalizację); top 3; link do `/placowka/<slug>/`.
- **Dossier gabinetu:** zdjęcia (dentysta sam ocenia), wywiad (objaw, czas, ból, red flagi), wynik reguł oznaczony „wstępna informacja — do weryfikacji”, orientacyjny czas/materiały, dane kontaktowe pacjenta i zgody.
- **Dostęp:** prywatny CPT `dp_lead` + bezpieczny link/panel (E2), audyt wyświetleń, retencja 30 dni (trial), brak publicznych URLi.
- **Baza gabinetów:** routing wymaga deklarowanych zabiegów/sprzętu/czasu przez właściciela (rozszerzenie formularza przejęcia w E2); dane RPWDL są tylko startowe.
- **Kaskada sekwencyjna (v0.4):** jeden aktywny gabinet naraz; `dp_queue` (kolejka wg wybranego sortowania, wybrany gabinet jako pierwszy), `dp_queue_index`, `dp_timeout_at`, `dp_escalation_ready` (cron `dp_engine01_escalation_cron` co 5 min), `dp_escalations`, `dp_dispatch_log`; eskalacja z `DP-STATUS-01` (`/analiza-ai/status/?lead&k`, token pacjenta `dp_patient_token` — inny niż gabinetowy). Brak równoległej wysyłki do kilku gabinetów (przyjazność dla gabinetów — pierwszy gabinet, który odpisze, ma wyłączność).

## 8. RODO / AI Act / MDR — zasady od początku
- Zdjęcia zębów/dziąseł/gardła i wynik triażu to **dane zdrowotne (art. 9 RODO)** — zgody, DPIA, informacja o retencji/prawach, możliwość wycofania.
- Brak scrapowania obrazów medycznych z internetu; zbiór do przyszłego modelu tylko legalny, z zgodą/umową i governancją.
- Dokumentacja pod MDR od E0: intended purpose, risk register, wymagania, testy, change control (IEC 62304/ISO 14971/62366, AI Act — high-risk).
- Do certyfikacji: UI/API bez diagnozy; stomatolog zawsze weryfikuje zdjęcia; wynik tylko „wstępna kwalifikacja”.

## 9. Roadmapa
- **E1 (zrealizowane v0.3):** `DP-ENGINE-01` — overlay + nagranie wideo z głosem, QC klatek (Edge), wywiad na chipach, miasto geo/wyszukiwarka, red flagi/reguły, 3 gabinety, zgody, prywatne dossier (wideo+klatki+JSON), raport HTML, stream Range, powiadomienie e-mail, ffmpeg (WebM→MP4, metadane); bez LLM.
- **E2 (zrealizowane, do wgrania):** `DP-PANEL-01` (panel/link gabinetu), `DP-PWA-01` (manifest/SW, offline shell), rozszerzenie `DP-FORM-01`/`DP-SEC-01`/`DP-ADMIN-CLAIMS` (deklarowane zabiegi/sprzęt/termin → routing).
- **E2.1 / v0.4 (zrealizowane, do wgrania):** wywiad przed nagraniem, scenariusze nagrania per objaw (`docs/engine-scenarios.md`), walidacja nagrania, tylna kamera 1080p/6 Mbps, bez klatek, ranking+dedupe+Google modal, kaskada sekwencyjna + `DP-STATUS-01` (strona statusu pacjenta, timeouty, eskalacja).
- **v0.5 (2026-12-29, do wgrania):** handoff wywiadu z komputera na telefon (transient 15 min, `dp_engine01_handoff_set/get`), sortowanie gabinetów po stronie serwera (chipy: rekomendowane/najbliżej/najszybszy termin/NFZ → nowa trójka gabinetów), dedupe odporny na prefiksy i `lok.`/`m.`, link do opinii Google zamiast `iframe`, metryki na żywo 160×90 z paskami wskaźników (światło/ostrość/kadr), zoom 1,4× gdy wspierany, 8 Mbps.
- **v0.6 (2026-12-29, do wgrania):** lektor — kolejka mowy (bez `cancel()`), tempo 0,88/ton 0,95, fazy sekwencyjne z pauzami, podpowiedzi z metryk tylko gdy lektor milczy; „Nagrywanie rozpoczęte” + kropka „● Nagrywanie”, „Koniec nagrywania. Dziękuję.” (automatycznie po skrypcie lub przyciskiem); scenariusze ~35–45 s (min 22–24 s, limit 55–60 s) i limit wideo 60 MB (`dp_engine01_video_max_mb`); krok 4 — wybór gabinetu na kartach-przyciskach zamiast `<select>`; sortowanie w `dp_engine01_apply_sort()` + `nfz_total`/`total` w odpowiedzi triage i czytelny komunikat NFZ.
- **v0.7 (2026-12-29, do wgrania):** tylko tylna kamera (weryfikacja `facingMode`/etykiety, przednia odrzucona; lampa od razu + ponowienia; zapowiedź o kamerze z tyłu), bez checkboxa NFZ w wywiadzie, dedupe v3 (`dp_engine01_dedupe_rows()` — tytuł bazowy + adres + numer + podobieństwo nazw przy tym samym adresie), ceny gabinetów (`price_from`/`price_source`: meta > `cennik_widelki` > treść) + chip „Najtaniej” z komunikatem o jednakowych cenach, lista **5 wyników + „Załaduj więcej”** (`limit`/`offset`/`total`/`has_more` w `dp_engine01_triage`).
- **v0.7.2 (2026-12-29, do wgrania):** bez przycisku „Użyj aparatu telefonu (macro/4K)” (zostaje tylna kamera + wgrywanie pliku), większe odstępy checkboxów samooceny i przycisku „Nagraj ponownie”, głosowe + widoczne ostrzeżenie o świetle lampy („możesz przymknąć oczy”).
- **v0.8 / E3‑G (2026-12-29, do wgrania + pliki modelu):** asystent kadru — MediaPipe Face Landmarker self‑hostowany (`/wp-content/uploads/dp-models/faceguide/1/`), prowadzenie głosem/wibracją w fazie „Ustawienie kadru” (pre‑roll) i podczas nagrywania, funkcja `dpGuideEval()` + testy, fallback na dotychczasowe metryki.
- **v0.8.1 (2026-12-29, do wgrania):** asystent — wskazówka „obiektyw w górnym rogu telefonu”, kierowanie z pełnego kadru (środek ciężkości zębów: prawo/lewo/góra/dół), dedupe adresów z ukośnikiem (AGADENT 16A./A), Opinie Google w popupie (modal z iframe ładowanym po kliknięciu, Esc/tło/Zamknij, link „nowa karta”).
- **v0.9 / E4.5 (2026-12-29, do wgrania):** program partnerski — rabaty per zabieg (0/3/5/10%) w formularzu gabinetu (`DP-FORM-01`/`DP-SEC-01`), przełącznik partnera w `DP-ADMIN-CLAIMS`, checkboxy „3/5/10% taniej (co najmniej)” w wynikach (zamiast „Najtaniej”), ceny po rabacie i badge `-X%`, rabat w dossier/raporcie/`DP-PANEL-01`.
- **E3:** Edge AI (prototyp na urządzeniu; wynik jako „obserwacje do weryfikacji”, bez diagnozy).
- **E4:** LLM tylko do języka (provider-agnostycznie, limit budżetu, DPA/UE, bez zdjęć/PII).
- **E5:** konsultant kliniczny + walidacja + dokumentacja MDR/PARP.

## 10. Otwarte do walidacji później
- Dokładne czasy/materiały (konsultant), dobór modelu Edge AI i zbiór danych, szyfrowanie/retention zdjęć, SMTP do powiadomień, ostateczna forma panelu gabinetu.

