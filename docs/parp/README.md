# Pakiet dokumentacji regulacyjnej i projektowej — DentPilot (MDR / PARP)

> **Status:** `SZKIC v0.1.1` (2027-01-01) — materiał roboczy do weryfikacji **prawnika i konsultanta MDR**. Nie stanowi porady prawnej ani dokumentacji zatwierdzonej.
> **Właściciel dokumentu:** DentPilot (projekt R&D, docelowo wyrób medyczny — MDSW). **Wersja produktu w repo:** `DP-ENGINE-01` v0.12 / `DP-WIZ-01` v1.4 / `DP-CLINIC-01` v1.1.
> **Kontekst finansowania:** ścieżka **inkubacja → wniosek PARP → projekt**; dokumenty są **instrument-agnostyczne** (pola `[instrument]` uzupełniane po wyborze programu). **Etap obecny: B+R / prototyp — nie wprowadzamy wyrobu do obrotu, brak deklaracji CE/MDR.**

## 1. Spis dokumentów

| Nr | Plik | Zakres |
|---|---|---|
| 00 | `README.md` | okładka, kontrola dokumentów, instrukcja druku |
| 01 | `01-przeznaczenie-medyczne.md` | Intended purpose, klasyfikacja MDR, polityka claims, granice produktu |
| 02 | `02-qms-iec62304.md` | proces wg IEC 62304, SOUP, konfiguracja, weryfikacja, change control |
| 03 | `03-zarzadzanie-ryzykiem-iso14971.md` | metoda i rejestr ryzyk (ISO 14971) |
| 04 | `04-plan-walidacji-klinicznej.md` | plan oceny klinicznej (MDR Zał. XIV) |
| 05 | `05-ifu-szkic.md` | instrukcja użytkowania (pacjent + gabinet) |
| 06 | `06-dpia-rodo-aktualizacja.md` | RODO/DPIA — nowe przetwarzania i retencja |
| 07 | `07-innowacyjnosc-parp.md` | stan techniki vs DentPilot, TRL, IP, komercjalizacja po certyfikacji |
| 08 | `08-sciezka-rozwoju-i-zasady.md` | stage-gate: inkubacja → wniosek → projekt; zasady „wolno/nie wolno” |
| 09 | `09-wybor-instrumentu-parp.md` | porównanie ścieżek (Platformy Startowe / SMART / FEPW) + rekomendacja + pytania do instytucji |
| 10 | `10-budzet-wstepny.md` | budżet wstępny 12 miesięcy (600 000 + 15% wkładu; ryczałt 7%) |
| 11 | `11-pytania-do-operatora.md` | pytania do operatora/PARP na piśmie (P-01…P-29, A–F), rejestr odpowiedzi, szkielet pisma |

## 2. Kontrola dokumentów
| Wersja | Data | Zmiana | Autor |
|---|---|---|---|
| 0.1 | 2027-01-01 | utworzenie pakietu (Tor 1) | DentPilot / R&D |
| 0.1.1 | 2027-01-01 | nowy dokument **11** (pytania do operatora + pismo + rejestr); **09**: odsyłacz do 11; **10**: budżet pod ryczałt 7% kosztów bezpośrednich (bez „rezerwy”, wariant R1/R2); README: spis dokumentów, rejestr uwag (§5) | DentPilot / R&D |

## 3. Zasady redakcji (obowiązujące w pakiecie)
1. **Brak deklaracji medycznych** poza zakresem intended purpose; wszystkie funkcje AI opisane jako „wstępne obserwacje do weryfikacji przez lekarza”.
2. **Ślad audytowy**: każdy dokument wskazuje implementację w repo (pliki, testy, wersje).
3. Pola `[ ]` = do uzupełnienia po decyzji (instrument, dane spółki, daty, kwoty).
4. Dokumenty są **wersjonowane w git** (historia zmian = dziennik zmian dokumentu).

## 4. Druk (wersja fizyczna)
1. Uruchom: `php tools/build-parp-package.php` → powstaje **`docs/parp/_PAKIET-DO-DRUKU.md`** (spis treści + wszystkie dokumenty + podziały stron).
2. Otwórz `_PAKIET-DO-DRUKU.md` w VS Code → podgląd Markdown (`Ctrl+Shift+V`) → `Ctrl+P` → **Drukuj → Zapisz jako PDF** (A4, marginesy domyślne).
3. Alternatywnie: dowolny edytor Markdown z eksportem do PDF/DOCX.

## 5. Rejestr uwag prawnych i MDR (pod wersję 0.2)
> Wersja **0.2** powstaje po przeglądzie pakietu przez prawnika i konsultanta MDR. Uwagi wpisujemy tutaj (po polsku), potem nanosimy je na dokumenty i podbijamy wersje.

| # | Dokument | Uwaga (cytacja / streszczenie) | Źródło (prawnik / MDR / operator) | Decyzja (przyjęta / odrzucona / do wyjaśnienia) | Wersja |
|---|---|---|---|---|---|
| 1 | `[np. 01]` | `[ ]` | `[ ]` | `[ ]` | `[0.2]` |
