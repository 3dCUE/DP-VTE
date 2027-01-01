# 07 — Innowacyjność i stan techniki (pod wniosek PARP)

> `SZKIC v0.1` (2027-01-01) · `[instrument]` · bez deklaracji medycznych poza intended purpose

## 1. Na czym polega innowacyjność
| Obszar | Stan rynkowy (typowo) | DentPilot | Wartość |
|---|---|---|---|
| Kwalifikacja wstępna | formularze, katalogi, wyszukiwarki | **wywiad regułowy + krótkie wideo** + deterministyczne **red flagi** (bez LLM w ścieżce decyzji) | bezpieczeństwo (112/999), brak halucynacji |
| Prowadzenie pacjenta przy nagraniu | brak lub tekstowe instrukcje | **asystent kadru** (MediaPipe Face Landmarker, **lokalnie na telefonie**, głos + wibracja, dwufazowo: twarz → przybliżenie) | jakość materiału bez patrzenia na ekran |
| Analiza obrazu | chmura/black-box | **Edge AI** (plan E3): wstępne obserwacje **region/orientacja** kadru, model ≤ 6 MB, inferencja lokalna | prywatność + koszt 0 zł |
| Przekazanie zgłoszenia | telefon/e-mail | **dossier** (wywiad + wideo + QC + zgody) + **kaskada** do kolejnych gabinetów + strona statusu | kompletny materiał dla lekarza |
| Wycena | „zapytaj gabinet” | orientacyjne widełki regionalne + **ceny/rabaty gabinetu** (deklaracja), uczciwe komunikaty | przewidywalność kosztu |
| Gabinet | brak narzędzi | **panel gabinetu** (dossier) + **panel kliniki** (statystyki, CSV) + **program partnerski** (rabaty per zabieg 3/5/10%) | relacja pacjent–gabinet i przewaga gabinetu |

## 2. Nowość w skali kraju/regionu
- **Połączenie** w jednym procesie: przesiew regułowy + wideo z lokalnym asystentem + Edge AI ujęcia + rabaty partnerskie — brak takiego rozwiązania w katalogach/wyszukiwarkach (Booksy, Znany Lekarz) i w katalogach NFZ.
- **Zero-cost AI:** cała inferencja u pacjenta (przeglądarka), brak kosztów chmury i brak wysyłki obrazu → model możliwy do skalowania w małych gabinetach i w regionie.
- **Bezpieczeństwo:** red flagi przed AI, brak diagnozy (MDR/AI Act human-in-the-loop), pełna ścieżka audytowa (repo, testy, rejestry).

## 3. Poziom gotowości technologicznej (TRL)
| Element | TRL dziś | Docelowo w projekcie |
|---|---|---|
| Silnik triage + wideo + dossier (E1/E2/E2.1) | **7–8** (działa produkcyjnie na dentpilot.pl) | 9 (po certyfikacji) |
| Asystent kadru (E3‑G) | 7 (wdrożony na telefonach) | 8 |
| Model Edge AI region/orientacja (E3.1–E3.3) | **3–4** (dane: narzędzie etykietowania gotowe) | 6–7 |
| Panel kliniki + program partnerski | 7 | 8 |

## 4. Własność intelektualna
- Kod: repo git (autor: DentPilot / `[spółka]`), licencje SOUP zgodne z komercją (WordPress GPL, MediaPipe Apache‑2.0 `[potwierdzić]`, TF.js Apache‑2.0).
- Znak towarowy „DentPilot”: `[zgłoszenie UPRP — plan]`; domena `dentpilot.pl`; dane: rejestry publiczne + wkład własny (`docs/data-sourcing-compliance.md`).

## 5. Komercjalizacja (po certyfikacji)
- **Model B2B2C:** pacjent bezpłatnie; gabinety: abonament partnera (99/199 zł) + rabaty dla pacjentów DentPilot; opcjonalnie usługi premium (raport, priorytet).
- **Skalowanie:** cała Polska (16 województw), eksport (język EN/UA `[plan]`) — dopiero po CE i walidacji klinicznej.
- **Wskaźniki:** liczba gabinetów, wyświetlenia wizytówek, zgłoszenia, umówione wizyty (panel kliniki — dane z v0.14).

## 6. Ryzyka innowacji (skrót — pełne w `03`)
1. Regulacje (MDR/AI Act) → ścieżka klasy IIa, human‑in‑the‑loop, dokumentacja od dziś.
2. Jakość danych AI (mało danych) → zbiór demo 300–600 klatek/klasę + gabinet partnerski (zgody).
3. Adopcja gabinetów → program partnerski z realną korzyścią (pacjent + rabat + panel).
