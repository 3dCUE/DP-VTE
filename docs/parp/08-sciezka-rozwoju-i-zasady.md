# 08 — Ścieżka rozwoju i zasady przed złożeniem wniosku (stage‑gate)

> `SZKIC v0.1` (2027-01-01) · **priorytet: żadne działanie przed wnioskiem nie może kolidować z procedurami programu** · `[instrument]`

## 1. Etapy (stage‑gate)
| Etap | Co wolno | Czego nie wolno / na co uważać | Dowód |
|---|---|---|---|
| **0. Przygotowanie (teraz)** | prototyp R&D, testy wewnętrzne, dokumentacja MDR, zbieranie zgód R&D, rozmowy z gabinetami | **brak sprzedaży** wyrobu/abonamentu jako gotowego produktu; **brak deklaracji CE**; **brak obietnic medycznych**; nie zgłaszać kosztów do innych programów | repo, ten pakiet, `docs/daily-log.md` |
| **1. Inkubacja** (Platformy Startowe — jeśli wybrane) | udział w inkubacji operatora, mentoring, walidacja pomysłu | nie zawierać zobowiązań wykluczających grant (np. wyłączność, zbycie IP) | umowa inkubacji `[ ]` |
| **2. Wniosek do PARP** | przygotowanie wniosku, budżet, harmonogram, zespół | nie rozpoczynać wydatków „pod projekt” przed podpisaniem umowy o dofinansowanie; koszty poniesione przed datą kwalifikowalności **nie** będą refundowane | wniosek `[ ]` |
| **3. Projekt** | realizacja wg kamieni milowych, wynagrodzenia zespołu, certyfikacja, walidacja | zmiany zakresu tylko przez aneks; dokumentowanie każdego wydatku | raporty, faktury, dziennik |

## 2. Zasady „wolno / nie wolno” (obowiązują wszystkich w zespole)
**Wolno:**
1. rozwijać prototyp i go testować (oznaczenie „wersja testowa/R&D”, bez CE),
2. zbierać dane demo/R&D z pisemną zgodą (`docs/consent-rd.md`) i anonimizować,
3. publikować materiały edukacyjne bez claims medycznych,
4. rozmawiać z gabinetami o pilocie (bez pobierania opłat za wyrób przed decyzją `[potwierdzić z operatorem]`),
5. rejestrować godziny/koszty jako wkład własny (arkusz + dziennik).

**Nie wolno:**
1. reklamować się jako „wyrób medyczny”, „certyfikowany”, „diagnozuje”,
2. sprzedawać abonamentów/„programu partnerskiego” jako gotowej usługi medycznej przed CE i decyzją programu,
3. używać tych samych kosztów w dwóch źródłach finansowania (dublowanie),
4. scrapować danych ani używać zdjęć bez zgód,
5. zawierać umów z wyłącznością/zastawem IP, które mogłyby blokować projekt PARP.

## 3. Ślad audytowy / dowody dla PARP
- **Kod:** git (historia commitów, autor, daty) + wersje `DP_*_VERSION` + testy CI.
- **Dokumentacja:** `docs/parp/*`, `docs/engine-spec.md`, `docs/snippets-registry.md`, `docs/daily-log.md`.
- **Wkład własny:** rejestr czasu (arkusz: data, osoba, zadanie, godziny) — `[do założenia]`; koszty własne (faktury) `[do założenia]`.
- **Dane:** rejestr zbiorów (RODO art. 30), zgody, polityka retencji (`06`).
- **Zgody/umowy:** gabinety partnerskie (pilotaż), zgody R&D, umowy z konsultantami.

## 4. Checklista przed złożeniem wniosku
- `[ ]` wybrany instrument i regulamin naboru (→ `09`)
- `[ ]` spółka utworzona (jeśli wymagana) / PKD zgodne z oprogramowaniem medycznym `[ ]`
- `[ ]` budżet i harmonogram zgodne z limitami (→ `10`, weryfikacja kwot i ryczałtów)
- `[ ]` wkład własny 15% — źródło i sposób wniesienia potwierdzone
- `[ ]` zgoda na wynagrodzenie kierownika w projekcie (UoP) — zgodna z regulaminem
- `[ ]` IP przeniesione/licencjonowane do spółki `[ ]`
- `[ ]` dokumentacja MDR w wersji dołączonej do wniosku (ten pakiet)
- `[ ]` brak konfliktu z innymi programami (oświadczenia)
- `[ ]` terminy: data kwalifikowalności kosztów, okres trwałości `[ ]`

## 5. Rytm przeglądów
Co miesiąc: przegląd ryzyk (`03`), postęp E‑etapów, zgodność z zasadami (ten dokument). Wpis w `docs/daily-log.md`.
