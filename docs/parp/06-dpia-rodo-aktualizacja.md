# 06 — RODO / DPIA — aktualizacja (nowe przetwarzania)

> `SZKIC v0.1` (2027-01-01) · do weryfikacji z prawnikiem/IOD · `[instrument]`

## 1. Administratorzy i role
- **DentPilot** (`[nazwa spółki — po utworzeniu]`) — administrator danych pacjenta w serwisie (wywiad, nagranie, zgody, zgłoszenie).
- **Gabinet** — odrębny administrator dossier przekazanego po zgodzie pacjenta (kontakt, leczenie).
- Podmioty przetwarzające: hosting (OVH), dostawca SMTP `[OVH, po konfiguracji]`, `[inni — brak]`. Zero CDN; model AI z własnego hostingu.

## 2. Nowe/zmienione przetwarzania (stan v0.14.x)
| Proces | Dane | Podstawa | Retencja | Uwagi |
|---|---|---|---|---|
| Dossier (wywiad + wideo + zgody) | dane zdrowotne (art. 9), telefon/e-mail, opcjonalnie imię | art. 6(1)(a/b) + art. 9(2)(a) — zgoda | **30 dni** | pliki `wp-content/dp-private-dossier/`, `.htaccess deny`, re-encode bez EXIF |
| „Umów wizytę” (`DP-BOOK-01`) | imię, telefon, e-mail (opcj.), preferowany termin | zgoda na kontakt (art. 6(1)(a)) | 30 dni `[do potwierdzenia]` | tworzy `dp_lead` (`dp_booking=1`), powiadamia gabinet |
| Panel kliniki (`DP-CLINIC-01`) | lista zgłoszeń + statystyki | art. 6(1)(f) — realizacja umowy partnerskiej | 30 dni (dossier) / statystyki dzienne 60 dni | token `dp_clinic_token`, `noindex`, bez PII w statystykach |
| Statystyki wyświetleń | liczniki zbiorcze (bez danych osobowych) | art. 6(1)(f) | 60 dni dziennik + sumy | `dp_stat_views`, `dp_stat_results`, `dp_stat_daily` |
| R&D — zbiór nagrań demo | nagrania bez twarzy + etykiety | art. 9(2)(a) — **odrębna zgoda** (`docs/consent-rd.md`) | 30–90 dni | brak identyfikatorów; podział 70/15/15 po sesji |
| OTP do edycji wizytówki | e-mail, kod (hash) | art. 6(1)(b/f) | kod 15 min; sesja edycji 30 min | honeypot po OTP; rate limit |
| Formularz „Zarządzaj gabinetem” | e-mail, dane placówki | umowa/uzasadniony interes | do moderacji | zmiany nieprzejętych → `dp_pending_changes_json` |

## 3. Ocena ryzyka dla praw i wolności (DPIA, skrót)
- **Wysokie ryzyko** ze względu na dane zdrowotne (art. 9) i wideo → wymagane: zgody, minimalizacja, retencja, szyfrowanie transportu (HTTPS), kontrola dostępu (tokeny, `0600`, `.htaccess`).
- Środki: `DP-SEC-04` (nagłówki), `hash_equals` dla tokenów, `noindex` paneli, katalog prywatny poza `/uploads/`, re-encode JPEG bez EXIF, brak telefonu gabinetu na froncie (kontakt przez DentPilot).
- Ryzyko rezydualne: backup hostingu zawiera dossier do 30 dni — zgodnie z polityką retencji `[potwierdzić z OVH]`.

## 4. Prawa osób
- Dostęp, sprostowanie, usunięcie, ograniczenie, przenoszenie, sprzeciw, wycofanie zgody: kanał `[e-mail IOD]`; realizacja techniczna: usunięcie dossier + meta + plików (cron retencji).
- Zgoda R&D: odrębna, dobrowolna, wycofalna (`docs/consent-rd.md`).

## 5. Rejestr czynności (art. 30) — uzupełnić
`[ ]` rejestr zbiorów, podstawa, kategorie, odbiorcy, retencja, środki bezpieczeństwa — do prowadzenia od utworzenia spółki.
