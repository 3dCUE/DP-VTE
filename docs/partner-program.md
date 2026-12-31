# E4.5 — Program partnerski DentPilot (abonament + rabaty 3/5/10%)

> Status: **wdrożone w repo (2026-12-29)**, wymaga wgrania 5 snippetów. Abonament: jeden plan (99 lub 199 zł/mies., rozliczany poza WP). W kodzie wyłącznie flaga partnera + rabaty per zabieg.

## 1. Model danych (`placowka`)
| Pole | Typ | Znaczenie |
|---|---|---|
| `dp_partner` | meta `'1'`/`'0'` | Gabinet w programie partnerskim (aktywacja: admin — kolumna „Program partnerski” na liście placówek w `DP-ADMIN-CLAIMS`, link „włącz/wyłącz program”) |
| `cennik_widelki` | JSON (meta) | Wiersze `{service, min, max, discount}`; `discount ∈ {0,3,5,10}` (0 = bez rabatu); `service` = klucz usługi (np. `higienizacja`, `implantologia`) lub jej nazwa — mapowane na kanoniczny klucz silnika |
| `dp_cashback_pct` | meta (legacy) | Dawna globalna wartość rabatu; silnik używa jej jako fallback, gdy brak rabatu per usługa |

Rabat jest **wyłączany automatycznie**, gdy `dp_partner != 1` (wyłączenie programu ukrywa rabaty w wynikach, dossier i panelu).

## 2. Formularz gabinetu (`DP-FORM-01` + `DP-SEC-01`)
- Przy każdym zabiegu (obok pól „od/do zł”) select **„Rabat DentPilot”: bez rabatu / rabat 3% / rabat 5% / rabat 10%** (`dp_prices[i][discount]`).
- Zapis: `DP-SEC-01` waliduje wartość (tylko 0/3/5/10) i zapisuje do wiersza `cennik_widelki`; zmiany nieprzejętych wizytówek przechodzą moderację (`DP-ADMIN-CLAIMS` — `cennik_widelki` jest na whiteliście, bez zmian).

## 3. Silnik (`DP-ENGINE-01` v0.9)
- `dp_engine01_discounts_from_widelki()` — mapa usługa → % (tylko 3/5/10).
- W `find_cabinets()`: dla usługi pacjenta `discount_pct` (gabinet partnerski: rabat per usługa → fallback `dp_cashback_pct`), `price_after = round(price_from * (100 - pct) / 100)` (gdy znana cena gabinetu).
- Filtr `discount` w `dp_engine01_triage` (wartość 3/5/10 = **„co najmniej X%”**; **min z zaznaczonych** checkboxów) — `dp_engine01_apply_discount_filter()` filtruje przed sortowaniem/paginacją; w obrębie filtra wyższy rabat najpierw, remisy wg score; brak trafień → wszystkie dopasowane + komunikat.
- UI (krok 3): chipy sortowania (Rekomendowane / Najbliżej / Najszybszy termin / Z umową NFZ) + **checkboxy „Rabat DentPilot (co najmniej): ☐ 3% taniej ☐ 5% taniej ☐ 10% taniej”** (chip „Najtaniej” usunięty).
- Karta gabinetu: badge `-X%` (lub „gabinet partnerski” gdy partner bez rabatu), **cena gabinetu + tag** „**z DentPilot −X%: Y zł**” (v0.10; wcześniej „z rabatem DentPilot: …”) albo „z DentPilot −X% na [usługa] — udziela gabinet (program partnerski)”. Wizytówka (`DP-WIZ-01`) i lista (`DP-LIST-01`): badge **„z DentPilot nawet X% taniej”** (najwyższy rabat gabinetu) + tag „z DentPilot −X%: Y zł” przy cenie konkretnej usługi; **telefon gabinetu ukryty** (kontakt wyłącznie przez DentPilot); lista sortowana: partnerzy najpierw, potem alfabetycznie.
- Dossier: `partner_discount: {pct, service_label}` + meta `dp_partner_discount`; raport HTML i panel (`DP-PANEL-01`) pokazują: „**Rabat DentPilot: X% na [usługa]** — do zastosowania w gabinecie (pacjent przyszedł z DentPilot)”.

## 3a. Moderacja zgłoszeń przejęcia (`DP-ADMIN-CLAIMS` v0.9.1)
- Na liście placówek (kolumna „Zgłoszenie przejęcia”) przy statusie `pending_review` są **zawsze widoczne przyciski**: „Akceptuj zgłoszenie” (primary) i „Odrzuć” — nie polegamy na `row-actions` (CSS motywów bywa kapryśny).
- Kolumna pokazuje diagnostykę: e-mail zgłaszającego, datę, „+ proponowane zmiany danych”, obecnego `owner_email` (jeśli jest) oraz ostrzeżenie „Brak e-maila w zgłoszeniu — akceptacja zastosuje zmiany bez przypisania właściciela”.
- Handler `approve`: **konflikt tylko wtedy, gdy istnieje INNY właściciel** (`owner_email` różny od zgłoszonego); ta sama osoba (ten sam e-mail) lub brak e-maila **nie blokują** zastosowania oczekujących zmian (wcześniej każdy ustawiony `owner_email` blokował akceptację). Komunikat po akcji podaje, co zastosowano (liczba pól) i czy przypisano właściciela.
- Uwaga: „E-mail użyty do weryfikacji” w formularzu to **e-mail osoby zarządzającej wizytówką** (po akceptacji staje się `owner_email`), nie e-mail „gabinetu”.

## 4. Regulamin / zgodność — checklista (poza kodem)
1. **Jawne oznaczenie** gabinetów partnerskich (badge na karcie) + opublikowane kryteria rankingu (usługa, odległość, NFZ, termin, rabat) — wymóg przejrzystości (UOKiK).
2. **Regulamin programu partnerskiego:** warunki abonamentu (99/199 zł/mies.), progi rabatu (3/5/10%), obowiązek honorowania rabatu dla pacjentów z dossier DentPilot, sposób weryfikacji (dossier w panelu gabinetu), reklamacje, zawieszenie/wyłączenie partnera.
3. **Umowa partnerska** + faktura za abonament (rozliczane poza WP; w kodzie brak płatności online).
4. **Informacja dla pacjenta:** rabat udziela gabinet; ceny orientacyjne, ostateczna cena po badaniu; brak gwarancji najniższej ceny.
5. **RODO:** brak nowych danych osobowych; `dp_partner`/`cennik_widelki` to dane placówki (jawne w wizytówce).

## 5. Testy
- `tests/engine-rules.php` (sekcja 11): `discounts_from_widelki` (3/5/10, pomija 7%), `price_after_discount` (300→270, 4500→4365, 0→null), `apply_discount_filter` (≥5 → 10 i 5 z 10 pierwszym; =10 → tylko 10; 0 → bez filtra; brak trafień → wszystkie + komunikat).
- `tests/engine-ui.test.mjs` (v0.10): must m.in. `dp_engine01_apply_discount_filter`, `dp-eng-disc-chips`, `>3% taniej<`, `z DentPilot −`, `dp-eng-disc-tag`, `partner_discount`, `dp_partner_discount`; forbidden: `data-sort="price"`, `>Najtaniej<`.
- `tests/e2-snippets.test.mjs`: formularz (`[discount]`, „Rabat DentPilot”, rabat 3/5/10%), zapis (`$row['discount']`), admin (`Program partnerski`, `dp_partner_toggle`), panel (`partner_discount`, `Rabat DentPilot`).

## 6. Wdrożenie u użytkownika
Wgrać w WPCode: `DP-FORM-01`, `DP-SEC-01`, `DP-ADMIN-CLAIMS`, `DP-ENGINE-01` v0.9, `DP-PANEL-01` → purge xSpeed → test:
1. Lista placówek w adminie: kolumna „Program partnerski” → „włącz program” dla wybranego gabinetu.
2. Formularz gabinetu: ustaw rabat (np. 10% higienizacja) → zapisz (OTP; dla nieprzejętej wizytówki przez moderację).
3. `/analiza-ai/`: wynik → checkbox „10% taniej” → karty z badge `-10%` i ceną po rabacie + komunikat; wyślij dossier → panel/raport pokazują „Rabat DentPilot: 10% na …”.
