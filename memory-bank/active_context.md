# Aktywny kontekst — DentPilot (DP-VTE)

> Stan na **2027-01-01**. Ten plik odtworzono po nieobecności katalogu `memory-bank/` w repo.

## Co teraz (ostatni krok)
- **Silnik — Etap A (v0.13.2, 2027-01-01):** skan twarzy (kamera przednia, bez nagrywania) — `dpFaceEval`/`dpFaceAgg` (`DP-FACE-START/END`), `face_obs` → `dossier.observations`, panel/raport „Wstępne obserwacje”; kroki 0–5 (2 = skan twarzy, 3 = nagranie); **v0.13.1:** komunikat o braku modelu (`fg.state='off'`), oczekiwanie na model do 12 s, fallback `getUserMedia`, błąd kamery z nazwą wyjątku; **v0.13.2:** auto-wykrywanie katalogu modelu (`faceguide/1/` albo `faceguide/` — na live pliki są w `faceguide/` bez `1/`); **do wgrania: `DP-ENGINE-01` v0.13.2 w WPCode + purge**.
- **Tor 1 — pakiet dokumentacji MDR/PARP** w `docs/parp/` w wersji **0.1.1** (SZKICE do weryfikacji prawnika i konsultanta MDR):
  - **`11-pytania-do-operatora.md`** (nowy, v0.1): 29 pytań (P-01…P-29, grupy A–F), rejestr wysyłki/odpowiedzi, szkielet pisma do operatora.
  - **`10-budzet-wstepny.md`** (v0.1.1): budżet pod **ryczałt 7% kosztów bezpośrednich**: bezpośrednie 659 702,80 + ryczałt 46 179,20 = 705 882,00 (grant 600 000 + wkład 105 882); **R1** (rekomendowany) / **R2** (638 000 + 44 660 = 682 660 → grant 580 261 / wkład 102 399); „rezerwa” usunięta.
  - **`09`** (v0.1.1): odsyłacz do `11` w pkt 4; **`README`** (v0.1.1): wiersz `11`, kontrola `0.1.1`, **§5 „Rejestr uwag prawnych i MDR (pod wersję 0.2)”**.
  - `tools/build-parp-package.php`: pętla `01`–`11`, `Wersja: 0.1.1`; `_PAKIET-DO-DRUKU.md` przebudowany (12 dokumentów).
- `memory-bank/` odtworzony (`project_brief.md`, `active_context.md`, `progress.md`).

## Otwarte (czeka na zewnętrzne wejście)
- `[ ]` **wysłać pytania z `11`** do operatora/PARP → odpowiedzi do rejestru (`11 §3`) → wybór **instrumentu** (`09 §5`) i **wariantu budżetu** (`10 §2.1`).
- `[ ]` **wersja 0.2** pakietu — po uwagach prawnika/konsultanta MDR (wpisywać do `README §5`).
- `[ ]` uzupełnić `[instrument]`, dane spółki, PKD, VAT, datę kwalifikowalności, okres trwałości (checklista `08 §4`).
- `[ ]` uruchomić `php tools/build-parp-package.php` (kanoniczny generator; w tym środowisku **brak php/node w PATH** — pakiet przebudowany emulacją PowerShell, zweryfikowaną bajt-w-bajt na plikach z HEAD).
- `[ ]` wgrania w WPCode po stronie użytkownika — patrz `progress.md` („Do zrobienia / do wgrania”).

## Wersje produktu w repo (orientacyjnie)
`DP-ENGINE-01` v0.13 · `DP-WIZ-01` v1.4 · `DP-LIST-01` v7.12 · `DP-CLINIC-01` v1.1 · `DP-BOOK-01` v1.0 · `DP-PWA-01` v1.1 · `DP-SEC-04` v2 · `DP-STATUS-01` i `DP-PANEL-01` (do wgrania).

## Najbliższe kroki
1. Odpowiedzi operatora → uzupełnić `[ ]` w `08`/`09`/`10` (z odsyłaczami P-xx); wybrać wariant budżetu (R1/R2).
2. Uwagi prawnika → `README §5` → wersja `0.2` (nanieść na 01–11, podbić nagłówki, rebuild pakietu, daily-log).
3. E3.1: nagrania demo (zgody `docs/consent-rd.md`) → etykietowanie `tools/labeler/` → 300–600 klatek/klasę → E3.2 trening baseline (poza produkcją).

## Pułapki / zasady (przypomnienie)
- **Nie wprowadzamy wyrobu do obrotu przed certyfikacją**; brak deklaracji medycznych; oznaczenia „R&D / wersja testowa”.
- Nie ponosić wydatków „pod projekt” przed datą kwalifikowalności (potwierdzić — `11` P-21).
- Commity po polsku; po zmianie snippetu — testy (`npm test`, `php tests/*-rules.php`) i wpis w `docs/daily-log.md`.
- W tym środowisku brak `php` i `node` — walidacja PHP/Node u użytkownika / w CI (`.github/workflows/tests.yml`).
