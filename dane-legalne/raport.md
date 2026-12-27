# Raport pobrania legalnych danych - Warszawa

- Wygenerowano: 2026-12-27 17:28
- Plik CSV: `warszawa-500.csv` (500 rekordow)
- Data danych RPWDL: 2025-11-06
- RPWDL: wspolnicy 161728 (dentysci: 34635); praktyki dentystyczne: 34689; w miescie Warszawa: 3381
- RPWDL adresy swiadczen w miescie Warszawa: 7170 wierszy; kandydaci (z telefonem, pierwszy adres na ksiedze): 3793
- NFZ: umowy 2026 oddzial 07 (stomatologia): 695; unikalne NIP: 548
- Po deduplikacji (unikalny adres+telefon): 2505 kandydatow (usunieto duplikatow: 1288)
- Kandydaci z flaga NFZ=1 (NIP/nazwa): 74 / 2505
- Rekordy z flaga NFZ=1 w paczce: 74 / 500
- Rozklad specjalizacji w paczce: zachowawcza: 444, chirurgia: 25, protetyka: 24, ortodoncja: 22, periodontologia: 8, stomatologia_dziecieca: 5

## Ograniczenia
- Godziny: szablon domyslny `pn-pt: 08:00-18:00, sb: 09:00-14:00, nd: nieczynne` (do czasu przejecia wizytowki przez wlasciciela).
- Ceny: szacunki regionalne (tier `warszawa`, patrz docs/pricing-policy.md), edytowalne po przejeciu wizytowki.
- Flaga NFZ=0 oznacza brak potwierdzenia w umowach NFZ (dopasowanie po NIP/nazwie), a nie stwierdzenie braku umowy.
- Telefon nie trafia do post_content (pole public=false w kontrakcie).
- Specjalizacje w post_content to klucze rozpoznawane przez DP-LIST-01 (np. zachowawcza, protetyka).

## Import
- WP All Import (darmowy): 3 kolumny: post_title -> Tytul, post_content -> Tresc, miasto -> taksonomia miasto.
- Szczegoly formatu: docs/csv-import-schema.md (sekcja A).

## Geokodowanie i OSM / Overpass (ODbL)
- Geokodowanie (Nominatim/OSM, 1 req/s): Geo w 465/500 rekordow (437 nowych + 26 z cache + 2 z OSM; 35 bez Geo).
- OSM/Overpass: 808 elementow, 704 POI z nazwa i wspolrzednymi; dopasowano 81/500 rekordow (Geo + podobienstwo nazwy lub adres OSM).
- Uzupelniono z jawnych tagow OSM: godziny 40, telefon 30, e-mail 18, strona 31; Geo dodane dla 2 rekordow bez geokodowania.
- Telefon RPWDL (`public=false`) nie jest publikowany; telefony pochodza wylacznie z jawnych tagow OSM.

## Tytuly (2026-12-27)
- `tools/fix-titles.ps1`: usunieto cudzyslowy z `post_title` (proste i typograficzne) oraz z dopisywanej ulicy; duplikatom nazw dopisano ` - <ulica>`.
- Wynik: 500 rekordow, 500 unikalnych tytulow (wczesniej 453 unikalne przy 500 wierszach), 0 cudzyslowow w tytulach.
- Uwaga: import do WP All Import wymaga usuniecia starych wpisow `placowka` i wgrania CSV od nowa (500 wpisow).
