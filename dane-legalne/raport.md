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
