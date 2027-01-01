# 04 — Plan oceny klinicznej (MDR Zał. XIV, MEDDEV 2.7/1 rev. 4)

> `SZKIC v0.1` (2027-01-01) · do weryfikacji z konsultantem medycznym i prawnikiem · `[instrument]`

## 1. Cel oceny
Wykazanie, że System (MDSW, klasa IIa wstępnie) **bezpiecznie wspiera wstępną kwalifikację stomatologiczną** i nie wprowadza w błąd:
- **C1 — bezpieczeństwo triage:** czy czerwone flagi są wykrywane kompletnie (wysoka czułość) i czy pacjent z objawami pilnymi nie otrzymuje komunikatu „planowe”?
- **C2 — trafność mapowania usługa/widełki:** zgodność proponowanej usługi i widełek z oceną lekarza.
- **C3 — jakość dossier:** czy lekarz otrzymuje kompletny, czytelny materiał (wywiad + nagranie + zgody) umożliwiający kontakt?
- **C4 (po E3.3) — zgodność wstępnych obserwacji** (region/orientacja) z oceną lekarza.
- **C5 — użyteczność i dostępność:** pacjent kończy proces bez pomocy (czas, błędy, powody przerwania).

## 2. Pytania badawcze i punkty końcowe
| ID | Pytanie | Punkt końcowy | Kryterium akceptacji (wstępne) |
|---|---|---|---|
| C1 | Czy system poprawnie klasyfikuje przypadki pilne? | czułość red flag (odsetek wykrytych) | **czułość ≥ 99%** (0 przeoczeń w zbiorze ≥ 300 przypadków symulowanych/walidacyjnych) |
| C2 | Zgodność mapowania usługi | % zgodnych z oceną 2 lekarzy | ≥ 85% (kappa ≥ 0,6) |
| C3 | Kompletność dossier | % dossier z wywiadem + wideo + zgodami + oceną jakości | ≥ 95% |
| C4 | Zgodność obserwacji AI z lekarzem | precision/recall per klasa | precision ≥ 0,80 dla „zęby”, ≥ 0,70 pozostałe; `[do kalibracji]` |
| C5 | Ukończenie procesu przez pacjenta | % rozpoczętych → wysłane dossier | ≥ 70%; mediana czasu ≤ 5 min |

## 3. Populacja i próba
- Pacjenci zgłaszający się do gabinetów partnerskich (dorośli; dzieci z opiekunem) + przypadki symulowane (scenariusze red flag) — `[szczegóły rekrutacji]`.
- Wielkość: `[min. N = 100–300 pacjentów, 300+ przypadków red flag]` — do ustalenia z konsultantem i biostatystykiem.
- Kryteria wyłączenia: nagłe stany wymagające natychmiastowej pomocy (kierowane poza Systemem), brak zgody.

## 4. Metody i dane
1. **Analiza danych z pilotażu** (anonimizowane dossier, oceny lekarzy z panelu: `dp_status`, feedback „trafne/nie”).
2. **Badanie obserwacyjne** w gabinetach partnerskich (zgody art. 9 RODO, umowa powierzenia).
3. **Testy symulowane** (scenariusze red flag: RF-01…RF-06 — `tests/engine-rules.php` + testy eksperckie).
4. **E3.5 — walidacja kliniczna modelu** (karta modelu, zbiór testowy „inne telefony”).

## 5. Etyka, RODO, rejestracja
- Opinia komisji bioetycznej: `[ ]` (wymagana przed zbieraniem danych pacjentów na potrzeby oceny klinicznej).
- Rejestracja badania: `[ ]`; ubezpieczenie OC: `[ ]`.
- Zgody: `docs/consent-rd.md` (R&D) + zgody w procesie (art. 9 RODO), prawo wycofania, retencja 30–90 dni.

## 6. Analiza i raport
- Statystyka: czułość/swoistość, PPV/NPV, kappa, macierz pomyłek; przedziały ufności; analiza podgrup (wiek, urządzenie, oświetlenie).
- Dokumenty wyjściowe: **CER** (Clinical Evaluation Report), plan przeglądu literatury, karta modelu, raport z błędów.
- Kryteria „stop”: czułość red flag < 99% → blokada pilotażu i korekta reguł.

## 7. Harmonogram (w ramach 12 miesięcy projektu)
| Miesiąc | Działanie |
|---|---|
| M1–2 | plan, zgody, umowy z gabinetami, opinia KE `[ ]` |
| M3–6 | pilotaż (100–300 pacjentów), zbieranie ocen lekarzy |
| M6–9 | E3.2–E3.3 (model), zbiór testowy, testy symulowane |
| M9–12 | analiza, CER, karta modelu, wnioski do dokumentacji MDR |
