# Struktura kolumn pliku CSV do importu danych gabinetów (DentPilot.pl)

> Ten dokument definiuje format plików CSV przeznaczonych do importu danych placówek (przez darmowy WP All Import) oraz rozszerzony schemat kolumn zgodny z umową struktur `docs/wp-placowka-contract.json`.

## A. Format docelowy dla darmowego WP All Import (3 kolumny)

Darmowa wersja WP All Import nie obsługuje Custom Fields, dlatego dane meta są przenoszone w treści wpisu (`post_content`), a plik CSV ma dokładnie 3 kolumny:

| Nr | Nazwa kolumny w CSV | Odpowiednik w WP | Typ danych / Format | Opis / Przykład |
|----|---------------------|------------------|---------------------|-----------------|
| 1 | `post_title` | `post_title` (Tytuł wpisu) | Tekst | Nazwa gabinetu / placówki (np. *Stomatologia Estetyczna Dentica*) |
| 2 | `post_content` | `post_content` (Treść wpisu) | HTML / Tekst | Dane placówki: `Adres: …<br>Godziny: …<br>NFZ: 0\|1<br>Cena konsultacja od: …<br>Cena <klucz> od: …<br>Specjalizacje: <klucz>, …` |
| 3 | `miasto` | Taksonomia `miasto` | Tekst | Nazwa miasta w mianowniku (np. *Warszawa*) |

### Format `post_content` — wymagania parsera `DP-LIST-01`
- `Adres:` — pełny adres (ulica, nr, kod, miasto).
- `Godziny:` — godziny w formacie `HH:MM` (np. `pn-pt: 08:00-18:00, sb: 09:00-14:00, nd: nieczynne`). Parser flag godzin (`dp_list_infer_hours_flags`) nie rozpoznaje formatu z kropką (`8.00`) — generator normalizuje godziny do `HH:MM`.
- `NFZ:` — `0` lub `1`. Dla wizytówek nieprzejętych (`owner_email` puste) `DP-LIST-01` czyta to pole z treści; po przejęciu wizytówki priorytet ma meta `nfz`.
- `Cena <klucz> od:` — ceny usług; `<klucz>` zgodny z tabelą usług `DP-LIST-01`: `zachowawcza`, `zachowawczy`, `stomatologia_ogolna`, `endodoncja`, `endodoncja_mikroskopowa`, `chirurgia`, `periodontologia`, `implantologia`, `protetyka`, `ortodoncja`, `ortodoncja_nakladkowa`, `estetyczna`, `estetyka_licowki`, `wybielanie`, `higienizacja`, `stomatologia_dziecieca`, `diagnostyka_rtg_cbct`. Obsługiwane wstecznie: `Cena konsultacja od`, `Cena wypełnienie od`, `Cena kanałowe od`, `Cena bonding od` (tylko dla właściwych grup usług).
- `Specjalizacje:` — lista **kluczy usług** rozpoznawanych przez `DP-LIST-01`, oddzielona przecinkami (np. `zachowawcza, protetyka`); nieznane słownictwo jest pomijane, a gdy nic nie pasuje — wyświetla się `zachowawcza`.
- `Geo:` — opcjonalne współrzędne geograficzne `lat,lon` (np. `Geo: 52.142340,21.053039`) używane przez suwak odległości w `DP-LIST-01` (`data-lat`/`data-lon`). Współrzędne pochodzą z OpenStreetMap/Nominatim (ODbL) i są dodawane skryptem `tools/geocode-csv.ps1`; po imporcie `DP-IMPORT-01` v2 zapisuje je do meta `szerokosc_geo`/`dlugosc_geo`.
- `Telefon:`, `Email:`, `Strona:` — opcjonalne pola kontaktowe (wyświetlane przez `DP-LIST-01` v7.4). Uzupełniane wyłącznie z jawnych tagów OSM/Overpass (`tools/enrich-osm.ps1`, ODbL); brak danych nie jest uzupełniany domyślnymi wartościami.

Przykład `post_content`:
`Adres: ul. Meander 22, 02-791 Warszawa<br>Godziny: pn-pt: 08:00-18:00, sb: 09:00-14:00, nd: nieczynne<br>NFZ: 0<br>Cena konsultacja od: 200<br>Cena zachowawcza od: 300<br>…<br>Geo: 52.142340,21.053039<br>Specjalizacje: zachowawcza`

Godziny w paczkach testowych to szablon domyślny (do czasu przejęcia wizytówki), a ceny — szacunki regionalne; szczegóły w `docs/pricing-policy.md`.

Wymagania formatu CSV:
- kodowanie UTF-8 z polskimi znakami,
- każde pole zawierające przecinek, cudzysłów lub znak nowej linii musi być ujęte w cudzysłowy (znaki `"` podwajane),
- pierwszy wiersz zawiera nagłówki kolumn.

## B. Format rozszerzony (21 kolumn) — tylko dla importera własnego / WP All Import Pro

> **Uwaga:** ten wariant NIE jest używany w darmowym WP All Import (brak obsługi Custom Fields). Numeracja poniżej jest uporządkowana rosnąco (poprzednia wersja dokumentu miała kolejność 16 → 20 → 21 → 17–19 i pusty wiersz przerywający tabelę).

| Nr | Nazwa kolumny w CSV | Odpowiednik meta w WP (`wp-placowka-contract`) | Typ danych / Format | Opis / Przykład |
|----|---------------------|------------------------------------------------|---------------------|-----------------|
| 1 | `post_title` | `post_title` (Tytuł wpisu) | Tekst | Nazwa gabinetu / placówki (np. *Stomatologia Estetyczna Dentica*) |
| 2 | `post_content` | `post_content` (Treść wpisu) | HTML / Tekst | Opis gabinetu (opcjonalnie, z fallbackiem do adresu/godzin) |
| 3 | `miasto` | Taksonomia `miasto` | Tekst | Nazwa miasta (np. *Warszawa*) |
| 4 | `adres` | `adres` (canonical) / `ulica_i_numer` | Tekst | Ulica i numer budynku/lokalu (np. *ul. Marszałkowska 10/2*) |
| 5 | `kod_pocztowy` | `kod_pocztowy` | Tekst | Kod pocztowy w formacie XX-XXX (np. *00-001*) |
| 6 | `telefon` | `telefon` (private) | Tekst | Numer telefonu kontaktowego (np. *+48 22 123 45 67*) |
| 7 | `godziny_otwarcia` | `godziny_otwarcia` (`godziny`) | Tekst | Tekstowy opis godzin otwarcia (np. *pn-pt: 8.00-18.00, sb: 9.00-14.00, nd: nieczynne* lub *24/7*) |
| 8 | `nfz` | `nfz` (flaga publiczna) | Liczba / Flaga (`0` / `1` lub `tak` / `nie`) | Czy gabinet posiada kontrakt z NFZ |
| 9 | `google_maps_url` | `google_maps_url` (`link_mapy`) | URL | Link do Map Google (opcjonalnie) |
| 10 | `specjalizacje` | `specjalizacje` (`zakres_zabiegow`) | Tekst (rozdzielany przecinkami lub tablica JSON) | Zakres zabiegów i specjalizacji (np. *implantologia, ortodoncja, stomatologia zachowawcza*) |
| 11 | `liczba_foteli` | `liczba_foteli` (`chairs_count`) | Liczba całkowita | Liczba foteli dentystycznych w gabinecie (np. *3*) |
| 12 | `cennik_widelki` | `cennik_widelki` (`price_ranges_json`) | JSON / Tekst | Widełki cenowe i ceny zabiegów (uwzględniające specyfikę regionalną i powiązanie z automatycznym FAQ) |
| 13 | `cena_konsultacja_od` | `cena_konsultacja_od` | Liczba | Minimalna cena konsultacji w danym regionie (np. *150*) |
| 14 | `cena_wypelnienie_od` | `cena_wypelnienie_od` | Liczba | Minimalna cena wypełnienia (np. *250*) |
| 15 | `cena_kanalowe_od` | `cena_kanalowe_od` | Liczba | Minimalna cena leczenia kanałowego (np. *600*) |
| 16 | `cena_bonding_od` | `cena_bonding_od` | Liczba | Minimalna cena bondingu (np. *500*) |
| 17 | `owner_email` | `owner_email` | Email | Adres email właściciela (jeśli gabinet ma zweryfikowanego właściciela, w przeciwnym razie puste) |
| 18 | `meta_title` | `_yoast_wpseo_title` / `rank_math_title` | Tekst | Opcjonalny własny tytuł SEO (Title) podstrony gabinetu |
| 19 | `meta_description` | `_yoast_wpseo_metadesc` / `rank_math_description` | Tekst | Opcjonalny własny opis SEO (Meta Description) podstrony gabinetu |
| 20 | `do_16` | `do_16` (flaga publiczna) | Liczba / Flaga (`0` / `1`) | Czy gabinet czynny do min. 16:00 |
| 21 | `do_18` | `do_18` (flaga publiczna) | Liczba / Flaga (`0` / `1`) | Czy gabinet czynny do min. 18:00 |

> **Uwaga dot. generatora `generate-csv.mjs`:** generuje on 19 kolumn z sekcji B bez kolumn `do_16`/`do_18` (numery 20–21); nie jest to format wymagany przez darmowy WP All Import. Przed użyciem generatora należy go dostosować do formatu docelowego z sekcji A.

