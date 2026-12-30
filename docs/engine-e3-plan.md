# E3 — Edge AI: plan (prototyp „obserwacje do weryfikacji”)

> Status: **plan / E3.0** (2026-12-29). Dokument opisuje zakres, dane, architekturę i etapy lokalnego modelu (Edge) dla DentPilot.
> Zasada nadrzędna: **żadnych diagnoz** — model wskazuje jedynie **wstępne obserwacje** („wstępnie: ujęcie zębów @ t=6 s”), które lekarz zawsze weryfikuje samodzielnie. Brak nazw chorób, brak automatycznych decyzji medycznych.

## 1. Cel E3

Dodać do silnika (`DP-ENGINE-01`) **lokalny (na telefonie) model**, który z klatek nagrania rozpoznaje **układ materiału**, a nie chorobę:

| Obserwacja | Co robi | Po co |
|---|---|---|
| **O1 — region ujęcia** | klasyfikuje klatkę: `zeby` / `dziasla` / `gardlo` / `twarz` / `tlo` / `inne` | automatyczne sekcje w raporcie/panelu („zęby”, „dziąsła”, „gardło”) |
| **O2 — orientacja ujęcia** | `przod` / `bok_lewy` / `bok_prawy` / `góra` / `dół` / `zgryz` | uporządkowanie klatek w raporcie dla lekarza |
| **O3 — jakość ujęcia** | wykorzystanie istniejących metryk QC (jasność/ostrość) + ewentualnie „kadr wypełniony zębami” | lepsze wskazówki walidacji (uzupełnienie heurystyk z v0.4) |

**Poza zakresem E3 (dopiero E5 + MDR):** wykrywanie próchnicy, stanów zapalnych, ropni, klasyfikacja chorób, jakiekolwiek „prawdopodobieństwo schorzenia”. To funkcje medyczne wymagające certyfikacji.

**Zasada prywatności (zgodnie z E1/E2):** inferencja odbywa się **na urządzeniu pacjenta** (przeglądarka, WebGL/WASM). Klatki nie są wysyłane do serwera w celu analizy; do dossier trafiają tylko małe obserwacje (`observations[]`), razem z wideo po zgodach.

## 2. Zakres v0 (rekomendowany)

1. **Region (6 klas)** i **orientacja (6 klas)** — dwie głowy klasyfikacji na wspólnym backbone.
2. Wejście: klatki próbkowane z nagrania (już dziś 6 próbek do QC — E3 zwiększy do 8–12), roboczo 224×224 (resize z canvas).
3. Wyjście na klatkę: `{t, region, region_conf, orientation, orientation_conf, ok}`.
4. Agregacja: posortowane po czasie „sugerowane ujęcia” (np. zęby: t≈3 s, 6 s; dziąsła: t≈14 s; gardło: t≈15 s) z progiem pewności (np. ≥ 0,6; słabsze pomijane).
5. Prezentacja: **tylko lekarzowi** (panel + raport) — sekcja „Wstępne obserwacje (do weryfikacji)”; pacjent widzi wyłącznie jakość techniczną (bez etykiet regionów, żeby nie sugerować wyniku).

## 3. Dane (kluczowe ograniczenie)

Nie ma legalnego zbioru zdjęć stomatologicznych — i **nie wolno** go pozyskiwać scrapowaniem. Plan:

- **Źródło 1 — zbiór demonstracyjny (start):** własne nagrania zespołu (autor + chętni dorośli), kadry **bez twarzy** (tylko jama ustna) + klatki „tło/twarz” z kamery testowej; pisemna zgoda na użytek R&D (wzór zgody w repo). Cel: 300–600 klatek na klasę regionu (min. ~1000–2000 łącznie).
- **Źródło 2 — gabinet partnerski (po demo):** nagrania pacjentów z **osobną zgodą** na użytek rozwoju modelu (art. 9 RODO: zgoda wyraźna, cel „trening modelu”, prawo wycofania), umowa powierzenia przetwarzania, brak twarzy, brak metadanych, retencja danych treningowych 30–90 dni, rejestr zbiorów (RODO art. 30).
- **Źródło 3 — zbiory publiczne:** tylko z jasną licencją zezwalającą na użytek komercyjny i trening (np. CC-BY / CC0); każdy zbiór weryfikowany indywidualnie (karta źródła w `docs/`). Zero scrapowania portali/Google.
- **Etykietowanie:** lokalne narzędzie w przeglądarce (E3.1) — siatka klatek, klawisze 1–6 (region) i Q/W/E/R/T/Y (orientacja), eksport JSON/CSV; 2 etykietujących + adjudykacja różnic; instrukcja w repo.
- **Podział danych:** 70/15/15 **po sesji pacjenta** (nie po klatce — żeby te same usta nie były w treningu i walidacji). Metryki: accuracy, F1 per klasa, macierz pomyłek; osobny zbiór „inne telefony/oświetlenie”.

## 4. Architektura techniczna (zero-cost)

- **Runtime:** **TensorFlow.js** (WebGL → fallback WASM) — rekomendacja: dojrzałe, proste ładowanie plików statycznych, wsparcie Androida i iOS (Safari). Alternatywa: ONNX Runtime Web (WASM/WebGPU) — do porównania w E3.2.
- **Model:** lekki backbone (MobileNetV3-Small lub EfficientNet-Lite0) z dwiema głowami (region, orientacja); rozmiar docelowy **≤ 6 MB** (int8/fp16); wersjonowany `model.json` + shardy + `model-meta.json` (`name`, `version`, `sha256`, `classes`, `thresholds`).
- **Hosting modelu:** `/wp-content/uploads/dp-models/<wersja>/` (statyczne, cache roczne, hash w nazwie) — pobierane **lazy** dopiero po nagraniu (nie opóźnia startu strony).
- **Inferencja:** w `DP-ENGINE-01` po nagraniu i QC (E3.3): 8–12 klatek (co ~2 s) → tensor 224×224 → wyniki per klatka → agregacja → `observations[]` w `media`/`qc_video`; **timeout 3 s**, fallback: brak modelu/za słaby telefon → pomiń obserwacje (heurystyki zostają).
- **Dossier/panel/raport:** `observations: [{t, region, region_conf, orientation, orientation_conf}]`, `model: {name, version}`, flaga `review_required: true`; w panelu i raporcie sekcja **„Wstępne obserwacje (do weryfikacji)”** z linkami do klatek `@ t=`; w mailu do gabinetu — **bez** obserwacji (mail bez danych medycznych).
- **Feedback lekarza:** w panelu przy każdej sugestii „trafne / nie” (meta `dp_model_feedback`) → zbiór do iteracji modelu; bez PII.

## 5. Etapy (kamienie milowe)

| Etap | Zakres | Wynik / kryterium |
|---|---|---|
| **E3.0** | ten plan (zakres, dane, architektura, ryzyka) | dokument + decyzje |
| **E3.1** | narzędzie do etykietowania (lokalne, przeglądarkowe) + wzór zgody + instrukcja | pierwsze 300–500 klatek demo |
| **E3.2** | trening baseline (offline: Python/Colab, poza produkcją, zero kosztu) → eksport TF.js | F1 region ≥ 0,85; orientacja ≥ 0,75 (na danych demo); karta modelu z metrykami i ograniczeniami |
| **E3.3** | integracja w `DP-ENGINE-01` (v0.5): lazy load, inferencja lokalna, agregacja, zapis `observations`, UI pacjenta (tylko „analiza lokalna…”), panel/raport sekcje „wstępne” | działający prototyp na telefonie; brak regresji E2.1 |

### E3‑G (dodane 2026-12-29, wdrożone v0.8) — asystent kadru (markery twarzy)
Szybki krok **przed** własnym modelem region/orientacja: użycie gotowego **MediaPipe Face Landmarker** (478 pkt) **lokalnie** w telefonie do prowadzenia pacjenta głosem/wibracją (tylna kamera — ekran niewidoczny): dwufazowo (twarz z ~40–60 cm → przybliżenie → fallback na metryki zębów), z automatycznym startem nagrywania po stabilnym „OK”. Model/biblioteka self‑hostowane w `/wp-content/uploads/dp-models/faceguide/1/` (bez CDN). Szczegóły, komunikaty, pliki i instrukcja wgrania: **`docs/engine-face-guide.md`**. Nie jest to model diagnostyczny — tylko jakość kadru; model E3 (region/orientacja) pozostaje w planie E3.1–E3.3.
| **E3.4** | feedback lekarza + iteracja modelu (nowe wersje modelu bez zmian w kodzie — `model-meta.json`) | ≥ 2 iteracje, raport z błędów |
| **E3.5** | (przed E5) walidacja kliniczna z konsultantem, test na pacjentach, dokumentacja MDR | wejście do E5 |

## 6. Ryzyka i ograniczenia (uczciwie)

1. **Mało danych** → model może być słaby poza zbiorem demo; dlatego UI zawsze mówi „wstępnie — do weryfikacji”, a lekarz może zignorować sugestie.
2. **Rozbieżność dystrybucji** (oświetlenie, telefon, karnacja, makijaż, protezy) → augmentacja, test na różnych urządzeniach, granice w karcie modelu.
3. **Wydajność** słabych telefonów → limit 8–12 klatek, 224 px, WASM fallback, timeout; brak blokowania wysyłki.
4. **Automation bias** (lekarz ślepo ufa sugestiom) → wyraźne „wstępnie”, brak nazw chorób, lekarz zawsze widzi pełne wideo.
5. **Prawne** (dane zdrowotne, dzieci) → zgody, umowy powierzenia, brak twarzy/metadanych, retencja, rejestr zbiorów, DPIA update.
6. **MDR/AI Act** → do E5 to prototyp R&D; żadnych deklaracji medycznych; karta modelu i change control od początku.

## 7. Decyzje do podjęcia (otwarte)

1. Zakres v0: **region + orientacja** (rekomendacja) czy od razu „jakość ujęcia” jako trzecia głowa?
2. Runtime: **TensorFlow.js** (rekomendacja) czy ONNX Runtime Web?
3. Pierwsze dane: **własne nagrania demo** (rekomendacja — brak umów, szybko) czy od razu gabinet partnerski?
4. Czy pacjent widzi cokolwiek z obserwacji? (rekomendacja: **nie** — tylko lekarz w panelu/raporcie).
5. Retencja danych treningowych: 30 czy 90 dni?

## 8. Koszty

- Runtime: **0 zł** (inferencja w przeglądarce).
- Hosting modelu: kilka MB statycznych plików na istniejącym hostingu.
- Trening: offline (lokalnie / Colab free) — 0 zł.
- Czas: etykietowanie i nagrania demo — własny (największy koszt projektu E3).

