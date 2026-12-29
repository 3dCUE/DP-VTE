# Scenariusze nagrania — DP-ENGINE-01 v0.4 (E2.1)

> Teksty cue'ów są **identyczne** z tabelą `SCENARIOS` w `snippets/dp-engine-01.php` (sekcja 7, JS). Źródło zmian: tu + w kodzie.
> Każdy scenariusz: czas minimalny (`min`), limit (`max`), lista faz `[ms, tekst]` czytanych głosem i pokazywanych na ekranie, 2 pytania samooceny (checkboxy po nagraniu).
> Zasada: najpierw **technika** (odległość, światło, ostrość — system dodatkowo reaguje na metryki kadru: ciemno / za jasno / rozmyte / „przybliż — zęby w środku kadru”), potem **merytoryka** (co pokazać).

| Scenariusz | Kiedy | min/max (s) | Pytania samooceny |
|---|---|---|---|
| `bol_zeba` | objaw „Ból zęba” (bez bólu nocy) | 22 / 34 | pokazano ząb, który boli · widać dziąsło przy tym zębie |
| `kanalowe_ropien` | „Kanałowe / ropień” lub ból zęba + ból w nocy | 22 / 34 | pokazano zmienione miejsce · pokazano gardło lub okolicę szyi |
| `dziasla` | „Dziąsła / krwawienie” | 18 / 28 | dziąsła z przodu · dziąsła z obu stron |
| `ogolny` | „Kamień / higienizacja”, „RTG / CBCT”, „Inne” | 18 / 28 | zęby z przodu · boki i gardło |
| `brak_zeba` | „Brak zęba / implant” | 18 / 28 | luka z przodu i z boku · widać sąsiednie zęby |
| `proteza` | „Proteza / korona” | 18 / 28 | proteza/korona · widać zgryz |
| `zgryz` | „Zgryz / aparat” | 18 / 28 | zgryz z przodu · oba boki |
| `estetyka` | „Estetyka” (wybielanie, licówki, bonding) | 18 / 28 | uśmiech z przodu · oba profile |

## Fazy (teksty głosowe)

**bol_zeba**
0. Trzymaj telefon 20 do 30 centymetrów od ust. Włącz lampę.
3. Otwórz usta. Pokaż ząb, który boli — najpierw z przodu.
7. Wskaż palcem ząb, który boli.
10. Przesuń telefon na bok — pokaż ten ząb z boku.
14. Podnieś palcem wargę i pokaż dziąsło przy tym zębie.
18. Przesuń na drugą stronę i pokaż zęby dla porównania.
22. Prawie gotowe — przytrzymaj jeszcze chwilę.

**kanalowe_ropien**
0. Telefon 20 do 30 centymetrów od ust. Włącz lampę.
3. Pokaż ząb i dziąsło, które są najbardziej zmienione.
7. Wskaż palcem to miejsce.
10. Przesuń na bok — pokaż obrzęk lub dziąsło z boku.
14. Otwórz szeroko usta i powiedz A — pokaż gardło.
18. Opuść telefon i pokaż brodę oraz szyję z obu stron.
22. Prawie gotowe — przytrzymaj jeszcze chwilę.

**dziasla**
0. Telefon 20 do 30 centymetrów od ust. Włącz lampę.
3. Odsłoń palcem wargę i pokaż dziąsła z przodu.
7. Przesuń palcem wzdłuż dziąseł w prawą stronę.
11. Teraz w lewo.
15. Pokaż dziąsło od strony języka, jeśli możesz.
19. Prawie gotowe — przytrzymaj jeszcze chwilę.

**ogolny**
0. Telefon 20 do 30 centymetrów od ust. Włącz lampę.
3. Otwórz usta i pokaż zęby górne i dolne z przodu.
7. Przesuń telefon na bok w prawo.
10. Teraz na bok w lewo.
13. Otwórz szeroko i pokaż gardło.
17. Zamknij usta i pokaż uśmiech.
20. Prawie gotowe — przytrzymaj jeszcze chwilę.

**brak_zeba**
0. Telefon 20 do 30 centymetrów od ust. Włącz lampę.
3. Pokaż miejsce po brakującym zębie z przodu.
7. Wskaż palcem lukę po zębie.
10. Przesuń na bok — pokaż lukę z profilu.
14. Zamknij zęby i pokaż cały łuk.
18. Prawie gotowe — przytrzymaj jeszcze chwilę.

**proteza**
0. Telefon 20 do 30 centymetrów od ust. Włącz lampę.
3. Pokaż protezę, koronę lub most z przodu.
7. Przesuń na bok w prawo.
10. Teraz na bok w lewo.
13. Zamknij zęby — pokaż zgryz.
17. Pokaż okoliczne dziąsła.
20. Prawie gotowe — przytrzymaj jeszcze chwilę.

**zgryz**
0. Telefon 20 do 30 centymetrów od ust. Włącz lampę.
3. Zamknij zęby i pokaż zgryz z przodu.
7. Obróć głowę — pokaż zgryz z prawego boku.
11. Teraz z lewego boku.
15. Pokaż zęby dolne bez zwarcia.
19. Prawie gotowe — przytrzymaj jeszcze chwilę.

**estetyka**
0. Trzymaj telefon 25 do 35 centymetrów od twarzy. Unikaj ostrego światła z tyłu.
3. Uśmiechnij się — pokaż zęby w zgryzie.
7. Obróć głowę 45 stopni w lewo.
10. Teraz 45 stopni w prawo.
13. Pokaż zęby górne i dolne osobno.
17. Prawie gotowe — przytrzymaj jeszcze chwilę.

## Reakcje na metryki kadru (podczas nagrywania, max 1×/3,5 s)

- jasność < 45 → „Ciemno. Włącz lampę lub obróć się w stronę światła.”
- jasność > 215 → „Za jasno. Odsuń się od okna.”
- ostrość (wariancja Laplace'a) < 20 → „Obraz jest rozmyty. Przytrzymaj telefon nieruchomo przez chwilę.”
- po 5 s udział jasnych, mało nasyconych pikseli < 3% → „Przybliż telefon — zęby powinny wypełniać środek kadru.”

## Walidacja po nagraniu

Zaliczone, gdy: **czas ≥ `min`** scenariusza, **jakość techniczna** (≥ połowa próbek QC OK), **obie odpowiedzi samooceny** zaznaczone, **fazy** (czas ≥ 0,9 × `min`). W przeciwnym razie: lista braków + „Nagraj ponownie wg wskazówek”; można też świadomie zaznaczyć „Akceptuję ostrzeżenia walidacji”.
