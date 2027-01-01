# E3.1 — narzędzie etykietowania klatek (lokalne, offline)

> Plik: `tools/labeler/index.html` (v1.0). Otwórz w przeglądarce (dwuklik) — działa w 100% lokalnie, bez internetu i bez wysyłki danych na serwer.

## 1. Przygotowanie materiału (demo)
1. Nagraj krótkie wideo (10–40 s) telefonem — **bez twarzy** (jama ustna, dziąsła, zęby, zgryz) lub użyj istniejących nagrań demo z pisemną zgodą (`docs/consent-rd.md`).
2. Nie wpisuj w nazwach plików ani w polu „Sesja” danych osobowych — używaj identyfikatorów typu `demo-2026-12-A`, `demo-2026-12-B` (jedna sesja = jedno nagranie / jedna osoba).
3. Docelowo: 300–600 klatek na klasę regionu (min. ~1000–2000 łącznie).

## 2. Etykietowanie
1. Otwórz `tools/labeler/index.html`.
2. W polu **Sesja / źródło** wpisz identyfikator sesji (np. `demo-2026-12-A`).
3. Wybierz **zdjęcia** (`Wybierz zdjęcia…`, wiele plików) lub **wideo** + **Wyodrębnij klatki (co 2 s)** (do 45 klatek z materiału do 90 s).
4. Dla każdej klatki wybierz:
   - **O1 — region** (klawisze `1`–`6`): `zeby`, `dziasla`, `gardlo`, `twarz`, `tlo`, `inne`,
   - **O2 — orientacja** (klawisze `Q W E R T Y`): `przod`, `bok_lewy`, `bok_prawy`, `gora`, `dol`, `zgryz`.
   Po wybraniu obu etykiet narzędzie samo przechodzi do następnej klatki.
   Klawisze: `→`/`Enter` następne, `←` poprzednie, `Backspace` wyczyść etykiety, `S` pomiń.
5. Postęp: licznik u góry (`x / N · gotowe: k`) i podsumowanie braków w panelu eksportu.
6. **Eksport JSON** (`labels-<sesja>.json`) i **Eksport CSV** (`labels-<sesja>.csv`, średnik/przecinek — kolumny: `file, session, frame_t, region, orientation`). Import JSON pozwala dokończyć etykietowanie na innym komputerze.
7. Dane robocze trzymane są w `localStorage` przeglądarki (limit ~5 MB — przy dużych partiach eksportuj JSON i czyść sesję).

## 3. Jakość etykiet
- **2 etykietujących** niezależnie + **adjudykacja** różnic (trzecia osoba lub ponowny przegląd).
- Klatki nieczytelne → pomiń (`S`) — nie zgaduj.
- Brak twarzy i danych identyfikujących (RODO art. 9 — patrz `docs/consent-rd.md`).

## 4. Podział danych (E3.2)
- **70% trening / 15% walidacja / 15% test — po sesji** (wszystkie klatki z jednej sesji trafiają do jednego zbioru, żeby te same usta nie były w treningu i teście).
- Osobny zbiór testowy „inne telefony / oświetlenie”.
- Pliki wynikowe: `labels-<sesja>.json` (format `{file, frame_t, session, region, orientation}`) — gotowe do konwersji na TFRecord/CSV przy treningu (E3.2, poza produkcją).

## 5. Uwagi
- Narzędzie nie służy do diagnostyki — etykiety dotyczą wyłącznie **ujęcia** (region/orientacja), zgodnie z `docs/engine-e3-plan.md` §1.
- Zero bibliotek zewnętrznych, zero CDN — plik HTML działa offline.
