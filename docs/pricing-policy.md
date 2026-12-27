# Polityka cen orientacyjnych i godzin (baza placówek)

> Dokument opisuje dane, które nie pochodzą z rejestrów publicznych, ale są ustalane przez DentPilot na potrzeby importu (wymogi PARP: rozdzielenie danych rejestrowych od szacunków redakcyjnych).

## 1. Zasada
- Ceny w wizytówkach gabinetów (do czasu przejęcia wizytówki przez właściciela) są **szacunkami regionalnymi** (widełki „od … zł”) ustawianymi przez DentPilot.
- Po przejęciu wizytówki (`owner_email` ustawione) właściciel może edytować ceny; wartości wpisane przez właściciela mają pierwszeństwo (meta `cena_<klucz>`).
- Godziny otwarcia: RPWDL nie zawiera godzin. Do czasu przejęcia wizytówki stosujemy jednolity szablon domyślny: `pn-pt: 08:00-18:00, sb: 09:00-14:00, nd: nieczynne` (decyzja biznesowa 2026-12-27).
- Oba pola są opisane w `zrodla.json`/`raport.md` przy każdym generowaniu paczki.

## 2. Tabele cen „od” (PLN) — tier: warszawa / major_metro / standard
| Klucz usługi | Etykieta | warszawa | major_metro | standard |
|---|---|---|---|---|
| konsultacja | Konsultacja | 200 | 150 | 120 |
| zachowawcza / zachowawczy / stomatologia_ogolna | Stomatologia zachowawcza (wypełnienie) | 300 | 250 | 200 |
| endodoncja | Endodoncja (leczenie kanałowe) | 1200 | 900 | 700 |
| endodoncja_mikroskopowa | Endodoncja mikroskopowa | 1500 | 1100 | 900 |
| chirurgia | Chirurgia stomatologiczna | 550 | 450 | 350 |
| periodontologia | Periodontologia | 500 | 400 | 300 |
| implantologia | Implantologia | 4500 | 3500 | 3000 |
| protetyka | Protetyka (korona) | 1800 | 1500 | 1200 |
| ortodoncja | Ortodoncja | 2500 | 2200 | 1800 |
| ortodoncja_nakladkowa | Ortodoncja nakładkowa (alignery) | 5000 | 4500 | 3500 |
| estetyczna | Stomatologia estetyczna (bonding) | 650 | 550 | 450 |
| estetyka_licowki | Licówki | 900 | 800 | 650 |
| wybielanie | Wybielanie zębów | 850 | 750 | 600 |
| higienizacja | Higienizacja i profilaktyka | 300 | 250 | 200 |
| stomatologia_dziecieca | Stomatologia dziecięca | 250 | 200 | 150 |
| diagnostyka_rtg_cbct | Diagnostyka RTG/CBCT | 150 | 120 | 100 |

Wartości bazowe oparto na:
- `data/triage-rules.json` (`price_tiers_pln`: warszawa consultation 200–350, root_canal 1200–2800, extraction_surgical 550–1200, crown 1800–3500; major_metro i standard — odpowiednio),
- domyślnych stawkach `DP-LIST-01` (np. zachowawcza 300, chirurgia 550, protetyka 1800, ortodoncja 2500, estetyczna 650, wybielanie 850, higienizacja 300, dziecięca 250, RTG 150),
- treściach FAQ na stronie (kontrolnie: plomba 300–600, endodoncja 900–2200, bonding 650–1100, higienizacja 350–550).

## 3. Zastrzeżenie
Ceny są **orientacyjne** i nie stanowią oferty ani diagnozy; każda wizytówka zawiera disclaimer przy cenach. Zmiany tabeli wymagają aktualizacji tego dokumentu i wpisu w `docs/daily-log.md`.
