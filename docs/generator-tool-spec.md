# Narzędzie do pobierania legalnych danych placówek (Warszawa – pilotaż)

> Cel: zasilenie bazy `placowka` danymi wyłącznie z legalnych, otwartych źródeł publicznych, zgodnie z `docs/data-sourcing-compliance.md` i wymogami grantu PARP (audytowalność pochodzenia danych).

## Dozwolone źródła danych
- **RPWDL** (Rejestr Podmiotów Wykonujących Działalność Leczniczą) – dane udostępniane przez Centrum e-Zdrowia na portalu `dane.gov.pl` (pliki zbiorcze ZIP/CSV/XML, aktualizowane regularnie).
- **API NFZ** – `https://api.nfz.gov.pl/app-itl-api/` (terminy leczenia, placówki stomatologiczne) oraz `https://api.nfz.gov.pl/app-umw-api/` (umowy, kontrakt NFZ).
- **CEIDG / REGON** – filtr PKD `86.23.Z` (praktyka lekarska dentystyczna) – opcjonalne potwierdzenie działalności.
- **Model Opt-In** – dane dodawane samodzielnie przez właścicieli gabinetów (poza tym narzędziem).

Zakazane: scrapowanie Google Maps, `najlepsidentysci.pl` i innych komercyjnych katalogów oraz generowanie fikcyjnych rekordów.

## Zakres działania narzędzia
1. Pobranie plików/odpowiedzi API z wybranego źródła (z zapisem surowych danych do katalogu roboczego).
2. Filtr: praktyki stomatologiczne (PKD 86.23.Z / komórki organizacyjne stomatologii) + miasto Warszawa.
3. Normalizacja: polskie znaki, adres, kod pocztowy (XX-XXX), telefon, godziny (jeśli dostępne), deduplikacja.
4. Zapis wyniku: CSV w formacie docelowym dla darmowego WP All Import (3 kolumny: `post_title`, `post_content`, `miasto`; szczegóły w `docs/csv-import-schema.md`).
5. Zapis metadanych pochodzenia (`zrodla.json`): nazwa zbioru, URL, data pobrania, licencja/status otwartych danych – wymagane do audytu PARP.
6. Raport: liczba pobranych rekordów, liczba unikalnych placówek, liczba miast.

## Uwagi techniczne
- Środowisko lokalne: obecnie brak `node`/`python` w PATH; dopuszczalna implementacja w PowerShell (bez zewnętrznych zależności) lub po instalacji Node.js (instalator `node.msi`).
- Narzędzie nie może zapisywać danych testowych/fikcyjnych do bazy produkcyjnej.

## Implementacja
- Skrypt: `tools/fetch-legal-data.ps1` (PowerShell; do pobrania używa `curl.exe`).
- Uruchomienie: `powershell -NoProfile -ExecutionPolicy Bypass -File tools\fetch-legal-data.ps1 -City Warszawa -MaxRecords 20`
- Parametry: `-City`, `-MaxRecords`, `-OutDir`, `-NfzBranch` (domyślnie `07`), `-NfzYear` (domyślnie `2026`), `-HoursText` (domyślnie `pn-pt: 08:00-18:00, sb: 09:00-14:00, nd: nieczynne`), `-PriceTier` (`warszawa` / `major_metro` / `standard`), `-ForceRefresh`.
- Wynik: `dane-legalne/<miasto>-test-<n>.csv` (3 kolumny: `post_title`, `post_content`, `miasto`), `dane-legalne/zrodla.json`, `dane-legalne/raport.md`.
- Format `post_content`: `Adres`, `Godziny`, `NFZ`, `Geo`, `Cena <klucz> od` (pola dla usług z tabeli `DP-LIST-01`), `Specjalizacje` jako klucze usług. Szczegóły: `docs/csv-import-schema.md` (sekcja A); ceny i godziny: `docs/pricing-policy.md`.
- Geokodowanie: `tools/geocode-csv.ps1` (Nominatim/OSM, ODbL 1.0, limit 1 req/s, nagłówek `User-Agent`, cache `dane-legalne/geo-cache.json`) dopisuje `Geo: lat,lon` do `post_content`; po imporcie `DP-IMPORT-01` v2 zapisuje meta `szerokosc_geo`/`dlugosc_geo` (suwak odległości `DP-LIST-01`). Uruchomienie: `powershell -NoProfile -ExecutionPolicy Bypass -File tools\geocode-csv.ps1`.
- Surowe dane i cache: `tools/_work/` (archiwum RPWDL + wypakowane CSV, strony API NFZ).
