# 10 — Budżet wstępny projektu (12 miesięcy; 600 000 zł grantu + 15% wkładu)

> `SZKIC v0.1.1` (2027-01-01) · **kwoty i kwalifikowalność do potwierdzenia w regulaminie naboru** · `[instrument]` · `[sposób wniesienia wkładu]` · **ryczałt kosztów pośrednich: 7% kosztów bezpośrednich** `[stawka wg regulaminu — P-18 w 11]`

## 1. Założenia
- Dofinansowanie **85% = 600 000 zł**; wkład własny **15% = 105 882 zł**; **razem 705 882 zł**.
- **Koszty pośrednie = ryczałt 7% kosztów bezpośrednich** (podstawa: bezpośrednie faktycznie poniesione). Stąd: **koszty bezpośrednie × 1,07 = 705 882 zł** → **bezpośrednie 659 702,80 zł**, **ryczałt 46 179,20 zł**.
- **Bez „rezerwy”** jako pozycji budżetowej (`[czy regulamin dopuszcza koszty nieprzewidziane — P-18]`). Wersja v0.1 mieszała ryczałt z rezerwą — usunięte.
- **Czas trwania: 12 miesięcy** (`[6/9/12 — do potwierdzenia]`; 6 miesięcy uznajemy za zbyt krótkie na certyfikację i walidację).
- Zespół: kierownik projektu (**UoP**, średnia rynkowa stawka), wsparcie wykonawcze (zlecenia), konsultant medyczny, doradztwo RA/QA, prawnik.
- Wszystkie wydatki projektowe; **Twoje wynagrodzenie = wynagrodzenie kierownika projektu** (koszt kwalifikowalny `[do potwierdzenia]`).
- Rozliczenie `[zaliczka/refundacja — P-10, P-22]`; VAT `[— P-09]`; zaokrąglenia groszowe `[sposób zaokrąglenia we wniosku — do potwierdzenia]`.

## 2. Budżet — koszty bezpośrednie i ryczałt (wariant R1: łączna kwota bez zmian)
| # | Kategoria | Kwota (zł) | % ogółu | Szczegóły |
|---|---|---:|---:|---|
| 1 | **Wynagrodzenie kierownika projektu — UoP** | **132 000,00** | 18,70% | 12 mies. × ok. 11 000 zł kosztu pracodawcy (brutto + składki) — średnia rynkowa `[do potwierdzenia stawką]` |
| 2 | Developer / QA (UoP lub zlecenie/B2B) | 96 000,00 | 13,60% | 12 × 8 000 zł; backend, PWA, testy |
| 3 | Prace B+R zlecone | 75 000,00 | 10,63% | etykietowanie danych (E3.1), wsparcie AI/ML (E3.2), przegląd bezpieczeństwa |
| 4 | Certyfikacja i doradztwo RA/QA | 170 000,00 | 24,08% | MDR (klasa IIa), ISO 13485, IEC 62304, ISO 14971, AI Act, dokumentacja, audyt jednostki notyfikowanej, tłumaczenia |
| 5 | Walidacja kliniczna | 110 000,00 | 15,58% | lekarz prowadzący/konsultant medyczny, koordynacja, opinia KE, ubezpieczenie OC |
| 6 | Infrastruktura i sprzęt | 31 702,80 | 4,49% | hosting, domeny, telefony testowe (2–3), chmura treningowa |
| 7 | Prawo, IP, RODO/DPIA, umowy, znak towarowy | 45 000,00 | 6,38% | prawnik, zgłoszenia IP/znak |
| | **Koszty bezpośrednie — razem** | **659 702,80** | 93,46% | suma pozycji 1–7 |
| 8 | **Koszty pośrednie — ryczałt 7% kosztów bezpośrednich** | **46 179,20** | 6,54% | 7% × 659 702,80 zł = 46 179,20 zł; rozliczane ryczałtem (bez dokumentowania fakturami) `[stawka/podstawa wg regulaminu — P-18]` |
| | **RAZEM** | **705 882,00** | 100% | grant 600 000,00 zł + wkład własny 105 882,00 zł |

Kontrola: 132 000 + 96 000 + 75 000 + 170 000 + 110 000 + 31 702,80 + 45 000 = **659 702,80** → + 7% (46 179,20) = **705 882,00** (zaokrąglenie groszowe `[do ustalenia z operatorem]`).

**Zmiana względem v0.1:** usunięto pozycję „rezerwa” (v0.1: ryczałt + rezerwa = 67 882,00); wolne **21 702,80 zł** przeniesiono do kosztów bezpośrednich: certyfikacja **+10 000,00**, walidacja kliniczna **+5 000,00**, prace B+R **+5 000,00**, infrastruktura **+1 702,80** (`[podział do potwierdzenia]`).

### 2.1. Wariant R2 — bez podnoszenia kosztów bezpośrednich (alternatywa)
| Pozycja | Kwota (zł) |
|---|---:|
| Koszty bezpośrednie (jak w v0.1) | 638 000,00 |
| Koszty pośrednie — ryczałt 7% | 44 660,00 |
| **Razem** | **682 660,00** |
| Grant 85% | 580 261,00 |
| Wkład własny 15% | 102 399,00 |

Wybór wariantu: `[R1 (rekomendowany — pełne 600 000 zł grantu) / R2]` — po odpowiedzi operatora (P-05, P-18 w `11`).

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

## 5. Pozycje wymagające weryfikacji przed wnioskiem (odsyłacze do `11`)
- `[ ]` intensywność wsparcia (85/15?) i maksymalna kwota (600 000 zł?) — **P-05, P-06**
- `[x]` ryczałt kosztów pośrednich przyjęty w budżecie jako **7% kosztów bezpośrednich**; „rezerwa” **wycofana** jako pozycja — `[ ]` potwierdzić z operatorem — **P-18**
- `[ ]` limit wynagrodzenia kierownika i kwalifikowalność UoP — **P-11** (oraz developer: **P-12**)
- `[ ]` kwalifikowalność: certyfikacja, lekarz/KE, sprzęt, prawnik, znak towarowy — **P-14…P-17**
- `[ ]` VAT, data kwalifikowalności kosztów, okres trwałości — **P-09, P-20, P-21**
- `[ ]` forma prawna spółki (sp. z o.o.?) i PKD; wkład własny — sposób wniesienia — **P-01, P-07, P-08**
- `[ ]` wybór wariantu budżetu: **R1** (659 702,80 + ryczałt 46 179,20 = 705 882,00) / **R2** (638 000,00 + 44 660,00 = 682 660,00 → grant 580 261,00)
- `[ ]` zaokrąglenia groszowe (bezpośrednie 659 702,80 + ryczałt 46 179,20 = 705 882,00) i sposób prezentacji kwot we wniosku
