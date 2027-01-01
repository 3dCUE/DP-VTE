# 10 — Budżet wstępny projektu (12 miesięcy; 600 000 zł grantu + 15% wkładu)

> `SZKIC v0.1` (2027-01-01) · **kwoty i kwalifikowalność do potwierdzenia w regulaminie naboru** · `[instrument]` · `[sposób wniesienia wkładu]`

## 1. Założenia
- Dofinansowanie **85% = 600 000 zł**; wkład własny **15% = 105 882 zł**; **razem 705 882 zł**.
- **Czas trwania: 12 miesięcy** (`[6/9/12 — do potwierdzenia]`; 6 miesięcy uznajemy za zbyt krótkie na certyfikację i walidację).
- Zespół: kierownik projektu (**UoP**, średnia rynkowa stawka), wsparcie wykonawcze (zlecenia), konsultant medyczny, doradztwo RA/QA, prawnik.
- Wszystkie wydatki projektowe; **Twoje wynagrodzenie = wynagrodzenie kierownika projektu** (koszt kwalifikowalny `[do potwierdzenia]`).

## 2. Budżet — koszty bezpośrednie (szkielet)
| # | Kategoria | Kwota (zł) | % | Szczegóły |
|---|---|---:|---:|---|
| 1 | **Wynagrodzenie kierownika projektu — UoP** | **132 000** | 18,7% | 12 mies. × ok. 11 000 zł kosztu pracodawcy (brutto + składki) — średnia rynkowa `[do potwierdzenia stawką]` |
| 2 | Developer / QA (UoP lub zlecenie/B2B) | 96 000 | 13,6% | 12 × 8 000 zł; backend, PWA, testy |
| 3 | Prace B+R zlecone | 70 000 | 9,9% | etykietowanie danych (E3.1), wsparcie AI/ML (E3.2), przegląd bezpieczeństwa |
| 4 | Certyfikacja i doradztwo RA/QA | 160 000 | 22,7% | MDR (klasa IIa), ISO 13485, IEC 62304, ISO 14971, AI Act, dokumentacja, audyt jednostki notyfikowanej, tłumaczenia |
| 5 | Walidacja kliniczna | 105 000 | 14,9% | lekarz prowadzący/konsultant medyczny, koordynacja, opinia KE, ubezpieczenie OC |
| 6 | Infrastruktura i sprzęt | 30 000 | 4,3% | hosting, domeny, telefony testowe (2–3), chmura treningowa |
| 7 | Prawo, IP, RODO/DPIA, umowy, znak towarowy | 45 000 | 6,4% | prawnik, zgłoszenia IP/znak |
| 8 | Koszty pośrednie (ryczałt) / rezerwa | 67 882 | 9,6% | ryczałt wg regulaminu (np. 7% lub 15% kosztów bezpośrednich) + rezerwa |
| | **RAZEM** | **705 882** | 100% | w tym wkład własny **105 882 zł** |

## 3. Wkład własny — warianty (do wyboru po regulaminie)
| Wariant | Kwota | Uwagi |
|---|---:|---|
| A. Gotówkowy | 105 882 | środki własne/pożyczka; najprostszy w rozliczeniu |
| B. W naturze — część wynagrodzenia kierownika | `[ ]` | wymaga zgody operatora na „wkład niepieniężny” |
| C. Mieszany | `[ ]` | np. 50% gotówka + 50% wynagrodzenie |

## 4. Harmonogram 12 miesięcy (kamienie milowe)
| M | Działanie | Efekt |
|---|---|---|
| 1–2 | SRS/architektura, dokumentacja MDR (start), umowy z gabinetami | dokumenty, umowy |
| 1–4 | E3.1: zbiór demo 300–600 klatek | zbiór + etykiety |
| 3–6 | E3.2: trening baseline (MobileNet/EfficientNet, 2 głowy), eksport TF.js | model v1 + karta |
| 5–8 | E3.3: integracja modelu w `DP-ENGINE-01` (lazy, fallback), testy telefonów | wersja z obserwacjami |
| 5–9 | Walidacja kliniczna (pacjenci, lekarze, ocena zgodności) | dane + raport |
| 6–11 | Dokumentacja ISO 13485/IEC 62304/14971, audyt NB (jeśli dotyczy) | pakiet certyfikacyjny |
| 10–12 | Analiza, CER, karta modelu, wnioski, rozliczenie | raport końcowy |

## 5. Pozycje wymagające weryfikacji przed wnioskiem
- `[ ]` intensywność wsparcia (85/15?) i maksymalna kwota (600 000 zł?)
- `[ ]` ryczałt kosztów pośrednich i czy „rezerwa” jest dopuszczalna jako pozycja
- `[ ]` limit wynagrodzenia kierownika i kwalifikowalność UoP
- `[ ]` kwalifikowalność: certyfikacja, lekarz, KE, sprzęt, prawnik, znak towarowy
- `[ ]` VAT (kwalifikowalny/niekwalifikowalny), data kwalifikowalności kosztów, okres trwałości
- `[ ]` forma prawna spółki (sp. z o.o.?) i PKD; `[ ]` wkład własny — sposób wniesienia
