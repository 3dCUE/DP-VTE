# Scenariusze nagrania — DP-ENGINE-01 v0.6 (E2.1)

> Teksty cue'ów są **identyczne** z tabelą `SCENARIOS` w `snippets/dp-engine-01.php` (sekcja 7, JS). Źródło zmian: tu + w kodzie.
> **v0.6:** fazy są **sekwencyjne** — następne polecenie pada dopiero po skończeniu poprzedniego (`onend`, z timeoutem awaryjnym) plus pauza `gap` (2,2–2,6 s). Lektor mówi spokojniej (`rate 0.88`, `pitch 0.95`), zdania są krótkie. Na starcie: zapowiedź („Za chwilę zaczniemy nagrywanie…”), po jej skończeniu start nagrania + „**Nagrywanie rozpoczęte.**”; na końcu (po ostatniej fazie + 2,5 s lub po przycisku) „**Koniec nagrywania. Dziękuję.**”. Czasy w tabeli są orientacyjne (min = minimum walidacji, max = limit bezpieczeństwa / pasek postępu).
> Zasada: najpierw **spokojna technika** (odległość w zapowiedzi, światło, ostrość — system dodatkowo reaguje na metryki kadru), potem **merytoryka** (co pokazać).

| Scenariusz | Kiedy | min/max (s) | Pytania samooceny |
|---|---|---|---|
| `bol_zeba` | objaw „Ból zęba” (bez bólu nocy) | 24 / 60 | pokazano ząb, który boli · widać dziąsło przy tym zębie |
| `kanalowe_ropien` | „Kanałowe / ropień” lub ból zęba + ból w nocy | 24 / 60 | pokazano zmienione miejsce · pokazano gardło lub okolicę szyi |
| `dziasla` | „Dziąsła / krwawienie” | 22 / 55 | dziąsła z przodu · dziąsła z obu stron |
| `ogolny` | „Kamień / higienizacja”, „RTG / CBCT”, „Inne” | 22 / 55 | zęby z przodu · boki i gardło |
| `brak_zeba` | „Brak zęba / implant” | 22 / 55 | luka z przodu i z boku · widać sąsiednie zęby |
| `proteza` | „Proteza / korona” | 22 / 55 | proteza/korona · widać zgryz |
| `zgryz` | „Zgryz / aparat” | 22 / 55 | zgryz z przodu · oba boki |
| `estetyka` | „Estetyka” (wybielanie, licówki, bonding) | 22 / 55 | uśmiech z przodu · oba profile |

## Fazy (teksty głosowe, sekwencyjnie z pauzą)

**bol_zeba** (intro: około 40 s, telefon spokojnie, tylna kamera, lampa)
1. Powoli otwórz usta.
2. Pokaż ząb, który boli — najpierw z przodu.
3. Wskaż palcem ten ząb.
4. Teraz powoli przesuń telefon na bok. Pokaż ten ząb z boku.
5. Delikatnie podnieś palcem wargę. Pokaż dziąsło przy tym zębie.
6. Przesuń telefon na drugą stronę. Pokaż zęby dla porównania.
7. Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.

**kanalowe_ropien**
1. Powoli otwórz usta.
2. Pokaż ząb i dziąsło, które są najbardziej zmienione.
3. Wskaż palcem to miejsce.
4. Przesuń telefon na bok. Pokaż obrzęk lub dziąsło z boku.
5. Otwórz szeroko usta i powiedz A. Pokaż gardło.
6. Opuść telefon. Pokaż brodę oraz szyję z obu stron.
7. Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.

**dziasla**
1. Powoli otwórz usta.
2. Delikatnie odsłoń palcem wargę. Pokaż dziąsła z przodu.
3. Powoli przesuń palcem wzdłuż dziąseł w prawą stronę.
4. Teraz w lewo.
5. Pokaż dziąsło od strony języka, jeśli możesz.
6. Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.

**ogolny**
1. Powoli otwórz usta. Pokaż zęby górne i dolne z przodu.
2. Powoli przesuń telefon na bok w prawo.
3. Teraz na bok w lewo.
4. Otwórz szeroko usta i pokaż gardło.
5. Zamknij usta i pokaż uśmiech.
6. Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.

**brak_zeba**
1. Powoli otwórz usta. Pokaż miejsce po brakującym zębie z przodu.
2. Wskaż palcem lukę po zębie.
3. Powoli przesuń telefon na bok. Pokaż lukę z profilu.
4. Zamknij zęby i pokaż cały łuk.
5. Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.

**proteza**
1. Powoli otwórz usta. Pokaż protezę, koronę lub most z przodu.
2. Powoli przesuń telefon na bok w prawo.
3. Teraz na bok w lewo.
4. Zamknij zęby. Pokaż zgryz.
5. Pokaż okoliczne dziąsła.
6. Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.

**zgryz**
1. Zamknij zęby. Pokaż zgryz z przodu.
2. Powoli obróć głowę. Pokaż zgryz z prawego boku.
3. Teraz z lewego boku.
4. Pokaż zęby dolne bez zwarcia.
5. Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.

**estetyka**
1. Uśmiechnij się. Pokaż zęby w zgryzie.
2. Powoli obróć głowę o czterdzieści pięć stopni w lewo.
3. Teraz o czterdzieści pięć stopni w prawo.
4. Pokaż zęby górne i dolne osobno.
5. Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.

## Reakcje na metryki kadru (podczas nagrywania, tylko gdy lektor milczy, min. 1×/6 s)

Kolejka mowy (`speechQ`) sprawia, że podpowiedź **nie przerywa** polecenia scenariusza — czeka, aż lektor skończy.

- jasność < 45 → „Jest ciemno. Włącz lampę lub obróć się w stronę światła.”
- jasność > 215 → „Jest za jasno. Odsuń się od okna.”
- ostrość (mean|Laplacian| / jasność × 1000) < 60 → „Obraz jest rozmyty. Przytrzymaj telefon nieruchomo.”
- po 5 s udział jasnych, mało nasyconych pikseli w środku kadru (20–80%) < 12% → „Przybliż telefon. Zęby powinny wypełniać środek kadru.”

## Walidacja po nagraniu

Zaliczone, gdy: **czas ≥ `min`** scenariusza, **jakość techniczna** (≥ połowa próbek QC OK), **obie odpowiedzi samooceny** zaznaczone, **fazy** (czas ≥ 0,9 × `min`). W przeciwnym razie: lista braków + „Nagraj ponownie wg wskazówek”; można też świadomie zaznaczyć „Akceptuję ostrzeżenia walidacji”. Dodatkowo pokazywane są procenty z podpowiedzi na żywo (światło / rozmycie / kadr).

## Skan twarzy — Etap A (kamera przednia, v0.13)

> Krok 2 (po wywiadzie, przed nagraniem ust): **kamera przednia**, **bez nagrywania i bez wysyłki obrazu** — do serwera trafiają tylko liczby (`face_obs` → `dossier.observations`). Zadania: `neutral` — twarz w spokoju (asymetria lewa/prawa policzków i żuchwy), `smile` — uśmiech (symetria kącików ust 61/291). Konfiguracja: `SCENARIOS.<id>.face.tasks` w `snippets/dp-engine-01.php`.

| Scenariusz | Zadania skanu twarzy | Po co |
|---|---|---|
| `bol_zeba` | `neutral` | asymetria policzków/żuchwy (możliwy obrzęk) |
| `kanalowe_ropien` | `neutral` | asymetria — kluczowa (ropień/obrzęk) |
| `dziasla` | `neutral` | kontrola ogólna |
| `ogolny` | `neutral` | kontrola ogólna |
| `brak_zeba` | `neutral`, `smile` | symetria uśmiechu |
| `proteza` | `neutral`, `smile` | symetria uśmiechu |
| `zgryz` | `neutral`, `smile` | linia pośrodkowa uśmiechu |
| `estetyka` | `neutral`, `smile` | symetria uśmiechu (kolor szkliwa — później) |

Progi (heurystyczne, `[do kalibracji na nagraniach demo]`): `brak` < 0,05 · `widoczna` ≥ 0,05 · `znaczna` ≥ 0,12. Skan można pominąć przyciskiem „Pomiń skan — przejdź do nagrania ust”.
