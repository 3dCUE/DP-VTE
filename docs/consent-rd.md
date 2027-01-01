# Zgoda R&D — użycie nagrań/wywiadu do prac nad modelem Edge AI (E3.1)

> **Status:** wzór roboczy (v0.1, 2026-12-29) do weryfikacji prawnej (RODO art. 9). Uzupełnij pola `[ ]`.

**Informacja dla pacjenta**
Chcemy użyć Twojego nagrania i odpowiedzi z wywiadu (bez danych identyfikujących — imię, telefon, e-mail nie są potrzebne) do ulepszenia asystenta wideo DentPilot (rozpoznawanie ujęcia i orientacji w kadrze — np. czy w kadrze są zęby). Nie służy to diagnozie ani leczeniu.

- **Administrator:** `[pełna nazwa]`, kontakt: `[e-mail IOD]`.
- **Zakres danych:** nagranie wideo + metadane techniczne (QC, scenariusz) + odpowiedzi wywiadu (bez pola „opis” jeśli zawiera dane osobowe — `[zaznacz]`).
- **Cel:** trening i walidacja modelu oceny jakości/regionu kadru (Edge AI), wyłącznie w DentPilot.
- **Podstawa prawna:** art. 9 ust. 2 lit. a RODO (Twoja zgoda).
- **Zakres podmiotów:** dane **nie** są przekazywane do gabinetów; przetwarzane lokalnie/na serwerze DentPilot `[w UE]`.
- **Retencja:** do `[30/90]` dni po zakończeniu prac nad modelem, potem trwałe usunięcie (także kopii treningowych).
- **Dobrowolność:** zgoda jest dobrowolna; odmowa nie wpływa na realizację analizy ani przekazanie dossier do gabinetu.
- **Prawa:** dostęp, sprostowanie, usunięcie, ograniczenie, wycofanie zgody w każdej chwili (e-mail `[ ]`), skarga do Prezesa UODO.

**Oświadczenia pacjenta**
- `[ ]` Zapoznałem/am się z informacją i wyrażam zgodę na przetwarzanie mojego nagrania z usta i wywiadu w celu ulepszania modeli wideo DentPilot (R&D).
- `[ ]` Rozumiem, że nagranie może być widoczne dla osób prowadzących prace R&D w DentPilot i że nie będzie udostępniane gabinetom.
- `[ ]` (opcjonalnie) Zgadzam się na kontakt w sprawie dalszych testów (podany e-mail/telefon będzie przetwarzany tylko w tym celu).

Miejscowość, data `[ ]` · Podpis `[ ]`

**Do wdrożenia w E3.1:** osobny checkbox w kroku zgód (tylko gdy pacjent wyrazi zgodę — nagranie trafia do zbioru R&D) lub formularz na stronie; etykietowanie lokalne (narzędzie HTML), podział danych 70/15/15 po sesji pacjenta — wg `docs/engine-e3-plan.md`.
