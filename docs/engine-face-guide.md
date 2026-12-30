# E3‑G — Asystent kadru (markery twarzy) — `DP-ENGINE-01` v0.8

> Status: **wdrożone w repo (2026-12-29), wymaga wgrania plików modelu na hosting**. Cel: lektor/„asystent” widzi kamerą (tylną) i **głosem + wibracją** prowadzi pacjenta tak, aby w kadrze były usta/zęby — bez patrzenia na ekran (przy tylnej kamerze ekran jest niewidoczny).

## Zasada
- **Inferencja lokalnie** (telefon, WebAssembly/WebGL). Obraz z kamery **nie opuszcza urządzenia** — do dossier trafia tylko wideo po zgodach (jak dotychczas).
- Model: **MediaPipe Face Landmarker** (478 punktów twarzy) z `@mediapipe/tasks-vision` (Apache‑2.0). Pliki **self‑hostowane** (zero CDN, zero kosztów).
- **Fallback:** brak WASM / brak plików modelu / wolne łącze → asystent się nie uruchamia, zostają dotychczasowe podpowiedzi (jasność/ostrość/udział zębów w środku kadru) i nagrywanie działa jak w v0.7.2.

## v0.8.1 — poprawki po teście live
- **Obiektyw w górnym rogu:** zapowiedź i podpowiedzi mówią wprost: „Kamera jest z tyłu telefonu, w górnym rogu… Skieruj tym górnym rogiem na usta, a nie środkiem telefonu” (naprzemiennie z „…około 40 cm od twarzy”) — bo intuicyjne celowanie środkiem telefonu trafiało w brodę.
- **Kierowanie bez markerów twarzy:** `guideStats()` liczy teraz także **pełny kadr**: `toothAll` (udział jasnych/niskonasyconych pikseli w całym kadrze) oraz środek ciężkości `toothCx/toothCy`. Gdy markery nie widzą twarzy, ale zęby są w kadrze → `dpGuideMoveMsg()` mówi „Przesuń telefon w prawo/lewo/w górę/w dół” (możliwe łączenie), a gdy są blisko środka → `ok_close` / „Przybliż trochę telefon do ust”.
- Testy: `tests/engine-guide.test.mjs` — dodane przypadki pełnego kadru (7 nowych asercji); ponadto w Address key: `dp_engine01_address_key()` normalizuje ukośnik (`16A./A` == `16A/A`).

## Przebieg (krok 2 – nagranie)
1. Po starcie tylnej kamery i zapowiedzi lektora uruchamia się faza **„Ustawienie kadru”** (`preRoll`, do ~15 s): co ~0,42 s pobierane są landmarki twarzy i metryki zębów → `dpGuideEval()`.
2. Komunikaty (głos z kolejki mowy + napis na ekranie, wibracja przy OK):
   - brak twarzy → „Skieruj telefon na usta, około czterdziestu centymetrów od twarzy.” (po 6 s: „Nie widzę zębów w kadrze. Przesuń telefon tak, aby usta były w środku.”),
   - twarz ucięta przy krawędzi i brak zębów → „Odsuń trochę telefon od twarzy.”,
   - usta poza środkiem (próg ±0,12 kadru) → „Przesuń telefon w lewo/prawo.”, „Podnieś/Opuść telefon.”,
   - usta zamknięte (szer. rozwarcia warg < 0,12 szerokości ust) → „Otwórz usta.”,
   - usta za małe (< 9% szerokości kadru) → „Przybliż trochę telefon do ust.”,
   - **OK** (usta wyśrodkowane, otwarte, odpowiednia wielkość) lub **OK_close** (markery zgubione przy zbliżeniu, ale zęby ≥ 12% środka kadru) → „Dobrze — trzymaj tak.”;
   - po **1,2 s stabilnego OK** → automatyczny start nagrywania (`beginCapture`).
3. Podczas nagrywania asystent nadal działa (te same oceny), ale podpowiedzi idą **tylko gdy lektor milczy** (min. 6 s od poprzedniej) — nie przerywają scenariusza.

## Pliki modelu (do wgrania na hosting)
Lokalnie: `models/faceguide/1/` (folder w `.gitignore`; odtworzenie: `tools/fetch-faceguide.ps1`):
- `vision_bundle.mjs` (~138 KB),
- `wasm/vision_wasm_internal.js` (~204 KB),
- `wasm/vision_wasm_internal.wasm` (~9,6 MB),
- `face_landmarker.task` (~3,8 MB),
- `.htaccess` (MIME `.mjs`/`.wasm` + Cache‑Control 30 dni).

**Docelowa ścieżka na hostingu:** `wp-content/uploads/dp-models/faceguide/1/` — wgraj **całą zawartość** folderu (z podfolderem `wasm/` i `.htaccess`). Ścieżkę można zmienić filtrem `dp_engine01_faceguide_base` (atrybut `data-faceguide` na `#dp-eng`).

Weryfikacja po wgraniu (przeglądarka):
- `https://dentpilot.pl/wp-content/uploads/dp-models/faceguide/1/vision_bundle.mjs` → 200, `text/javascript`
- `.../wasm/vision_wasm_internal.wasm` → 200, `application/wasm`
- `.../face_landmarker.task` → 200

## Testy
- `tests/engine-guide.test.mjs` — wycina `/* DP-GUIDE-START */ … /* DP-GUIDE-END */` ze snippetu i sprawdza `dpGuideEval()` na syntetycznych landmarkach (9 przypadków: ok, otwórz usta, lewo/prawo/góra/dół, za blisko / ok_close, za małe usta, brak twarzy/ciemno).
- `tests/engine-ui.test.mjs` — obecność `loadFaceGuide`, `faceGuideTick`, `preRoll`, `guideStats`, `vision_bundle.mjs`, `face_landmarker.task`, `data-faceguide`, brak CDN (jsdelivr/unpkg/cdnjs).

## Ryzyka / ograniczenia
- Landmarki potrzebują całej twarzy → przy 20–25 cm model gubi twarz; dlatego dwufazowo (twarz z ~40–60 cm → przybliżenie → metryki zębów / `ok_close`).
- Wasm ~9,6 MB + model ~3,8 MB pobierane raz, leniwie dopiero po kliknięciu „Nagraj film” (i cache 30 dni); przy wolnym łączu asystent może nie zdążyć przed startem → nagrywanie i tak startuje (fallback).
- iOS: `import()`/WASM działa od Safari 15+; przy braku wsparcia — fallback.
- Bez zmian w medycznym zakresie: asystent jedynie ustawia kadr (jakość techniczna), nie ocenia stanu zdrowia.
