# 01 — Przeznaczenie medyczne (Intended Purpose) i klasyfikacja

> `SZKIC v0.1` (2027-01-01) · do weryfikacji prawnej i konsultanta MDR · `[instrument]` · nie jest poradą prawną

## 1. Identyfikacja wyrobu
- **Nazwa:** DentPilot — system wstępnej kwalifikacji stomatologicznej (dalej: „System”).
- **Rodzaj:** oprogramowanie jako wyrób medyczny (**MDSW** — Medical Device Software), działające w przeglądarce (PWA/Edge AI) + backend PHP/WordPress.
- **Wytwórca:** `[nazwa spółki — do utworzenia pod projekt]`, `[NIP, adres]`; w fazie R&D: DentPilot (projekt B+R).
- **Wersja dokumentu / wersja produktu:** 0.1 / repo `DP-ENGINE-01` v0.12 i nast.

## 2. Przeznaczenie (Intended Purpose)
System jest przeznaczony do **wspierania wstępnej kwalifikacji stomatologicznej** u osób dorosłych (oraz dzieci z udziałem opiekuna):
1. zbiera ustrukturyzowany **wywiad objawowy** (objaw, czas trwania, ból 0–10, obrzęk, gorączka, uraz, krwawienie, szczękościsk, trudność oddychania, wiek, miasto);
2. **sygnalizuje sytuacje wymagające pilnej pomocy** (deterministyczne „czerwone flagi” → informacja o 112/999/SOR i **blokada** przekazania zgłoszenia);
3. prowadzi pacjenta głosem i wibracją przez **krótkie nagranie wideo** (tylna kamera + lampa), w tym z asystentem kadru (markery twarzy MediaPipe, lokalnie na urządzeniu);
4. ocenia **jakość techniczną** nagrania (jasność, ostrość, obecność zębów w kadrze) i prosi o powtórzenie, jeśli jakość jest niewystarczająca;
5. mapuje wywiad na **proponowaną usługę stomatologiczną** i orientacyjne widełki cenowe (dane regionalne lub deklaracja gabinetu), **bez stawiania diagnozy**;
6. prezentuje listę gabinetów (z filtrami: odległość, NFZ, rabat partnerski) i umożliwia **przekazanie dossier** (wywiad + nagranie + zgody) wybranemu gabinetowi po zgodzie pacjenta; umożliwia też „Umów wizytę”;
7. udostępnia **lekarzowi/gabinetowi** panel z dossier i raportem do wydruku oraz **panel kliniki** (lista zgłoszeń, statystyki).

**Docelowo (po E3.3, jako funkcja w rozwoju):** System może prezentować lekarzowi **wstępne obserwacje** dotyczące ujęcia nagrania (region: zęby/dziąsła/gardło/twarz/tło/inne; orientacja) — wyłącznie jako sugestię **do weryfikacji przez lekarza**.

## 3. Użytkownicy i populacja
| Użytkownik | Rola |
|---|---|
| **Pacjent / opiekun** | wypełnia wywiad, nagrywa wideo, wybiera gabinet, wyraża zgody |
| **Lekarz dentysta / personel gabinetu** | odbiera dossier, weryfikuje nagranie i wywiad, kontaktuje się z pacjentem |
| **Administrator DentPilot** | moderuje zgłoszenia przejęcia wizytówek, dane partnerów, dostęp do paneli |

Populacja docelowa: osoby zgłaszające dolegliwości stomatologiczne (dorośli; dzieci z opiekunem). **Nie dotyczy** nagłych stanów zagrażających życiu — te są kierowane poza Systemem (112/999/SOR).

## 4. Klasyfikacja i ścieżka regulacyjna
- **MDR 2017/745, Załącznik VIII, Reguła 11** (oprogramowanie wspierające decyzje) → wstępnie **klasa IIa** — `[do potwierdzenia przez konsultanta MDR]`.
- **AI Act:** funkcja Edge AI (wstępne obserwacje ujęcia) — kwalifikacja `[do oceny: wysokie ryzyko? human-in-the-loop]`.
- **Etap obecny:** prototyp **R&D** — **nie wprowadzony do obrotu**, bez oznakowania CE, bez deklaracji zgodności. Komercjalizacja **po** certyfikacji (plan w `07-innowacyjnosc-parp.md`).

## 5. Polityka claims (obowiązuje w kodzie, UI, ofertach i wnioskach)
**Wolno:** „wstępna kwalifikacja”, „sugestia”, „orientacyjna wycena”, „informacja dla lekarza”, „wstępne obserwacje — do weryfikacji”.
**Nie wolno:** „diagnoza”, „wykrywa próchnicę/ropień/nowotwór”, „zastępuje badanie lekarza”, „certyfikowany wyrób medyczny” (przed certyfikacją), „gwarantuje trafność”, obietnice efektu leczenia.

## 6. Ograniczenia i przeciwwskazania
1. Brak dostępu do kamery/ internetu/ nowoczesnej przeglądarki → pacjent może pominąć nagranie lub skorzystać z innej ścieżki.
2. Nagranie ma charakter pomocniczy — lekarz może zażądać badania stacjonarnego.
3. System nie analizuje treści medycznej obrazu w sposób diagnostyczny (QC i asystent kadru dotyczą tylko jakości technicznej; Edge AI — wyłącznie ujęcia).
4. Brak SMTP uniemożliwia powiadomienie e-mailem — zgłoszenie pozostaje w panelu (do usunięcia po konfiguracji).

## 7. Powiązane dokumenty
`docs/engine-spec.md` (przepływ, reguły), `03-zarzadzanie-ryzykiem-iso14971.md`, `04-plan-walidacji-klinicznej.md`, `05-ifu-szkic.md`.
