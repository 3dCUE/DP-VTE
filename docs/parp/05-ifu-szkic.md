# 05 — Instrukcja użytkowania (IFU) — szkic

> `SZKIC v0.1` (2027-01-01) · do weryfikacji prawnej/MDR · wersja produktu: repo v0.14.x · `[instrument]`

## 1. Przeznaczenie (skrót)
DentPilot to oprogramowanie wspierające **wstępną kwalifikację stomatologiczną**: wywiad objawowy, krótkie nagranie wideo według wskazówek, orientacyjna wycena i przekazanie dossier wybranemu gabinetowi. **To nie diagnoza ani porada medyczna.** Lekarz samodzielnie ocenia nagranie i stan pacjenta.

## 2. Ostrzeżenia (ważne)
- W nagłych przypadkach (**obrzęk twarzy/szyi z gorączką, trudność w oddychaniu lub połykaniu, szczękościsk, uraz, krwawienie nie do zatamowania, silny ból ≥ 8 z obrzękiem**) **dzwoń 112/999 lub zgłoś się na SOR** — System zablokuje zgłoszenie i pokaże ten komunikat.
- Wynik „wstępnej kwalifikacji” i widełki cen są **orientacyjne**; ostateczna cena i sposób leczenia po badaniu w gabinecie.
- Nie używaj Systemu do przesyłania danych innych osób bez ich zgody.

## 3. Pacjent — kroki
1. **Wywiad:** objaw, czas trwania, ból (0–10), obrzęk, gorączka, uraz, krwawienie, szczękościsk/oddychanie, wiek, miasto, opcjonalny opis.
2. **Nagranie:** na telefonie — kamera **tylna + lampa** (kamera jest w górnym rogu telefonu — skieruj tym rogiem na usta), trzymaj telefon ok. 25 cm od ust; słuchaj poleceń asystenta (głos + wibracja).
   - Na komputerze: zeskanuj kod QR (kontynuacja na telefonie) lub wgraj plik wideo.
   - Lampa błyskowa może podrażnić oczy — możesz przymknąć je na czas nagrywania.
3. **Wyniki:** zobacz wstępną kwalifikację, proponowaną usługę i orientacyjny koszt; wybierz gabinet (filtry: odległość, NFZ, rabat partnerski).
4. **Zgody i wysyłka:** podaj imię i telefon (wymagane), e-mail opcjonalnie; zaznacz **zgodę na kontakt** i **zgodę na przekazanie nagrania i wywiadu wybranemu gabinetowi** (dane zdrowotne — art. 9 RODO); wyślij dossier.
5. **Status:** śledź na stronie statusu; możesz poprosić o wysłanie zgłoszenia do kolejnego gabinetu lub zażądać usunięcia danych.
6. Alternatywnie: **„Umów wizytę”** na wizytówce gabinetu (imię + telefon + zgoda; gabinet otrzymuje zgłoszenie i oddzwania).

## 4. Gabinet (lekarz / personel)
1. Otrzymujesz powiadomienie z linkiem do **panelu gabinetu** (`/panel-gabinetu/?lead=…&t=…`) — bez danych medycznych w treści e-maila.
2. W panelu: pacjent i zgody, wywiad, wstępna kwalifikacja (z disclaimerem), wideo (z możliwością zatrzymania), poster, raport do wydruku/JSON, status obsługi (`nowe / w kontakcie / umówione / odrzucone`).
3. **Weryfikujesz samodzielnie** nagranie i wywiad; decyzję i ewentualne leczenie podejmujesz w gabinecie.
4. **Panel kliniki** (`/panel-kliniki/?gabinet=…&k=…`): lista zgłoszeń (dossier i „Umów wizytę”) z wybranego okresu (7/30/90 dni), statystyki (wyświetlenia wizytówki, wyniki triage, umówione), eksport CSV. Link i token są poufne — nie udostępniaj ich osobom trzecim.
5. Rabat DentPilot (jeśli gabinet jest partnerem): zadeklarowany w Wizytówce per zabieg (3/5/10%) — honorujesz wobec pacjentów DentPilot.

## 5. Wymagania techniczne
- Przeglądarka: aktualne Chrome/Edge (Android/Windows), Safari (iOS).
- Kamera tylna telefonu + lampa; zgoda na kamerę; stabilne połączenie.
- Nagrania: do 60 s (limit 60 MB); plik wideo WebM/MP4.

## 6. Prywatność i retencja
- Nagrania i dossier trafiają wyłącznie do wybranego gabinetu, po Twoich zgodach.
- **Retencja: 30 dni** od wysłania (potem automatyczne usunięcie danych i plików). Możesz wcześniej zażądać usunięcia.
- Dane kontaktowe: tylko do obsługi zgłoszenia; brak profilowania reklamowego.

## 7. Konserwacja i wersja
- IFU odpowiada wersji produktu z repo (v0.14.x); numer wersji i historia zmian w `docs/parp/README.md` oraz `docs/daily-log.md`.
