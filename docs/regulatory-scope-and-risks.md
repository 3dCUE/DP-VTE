# Zakres regulacyjny, RODO, AI Act i rejestr ryzyk (DP-VTE)

- **Etap 1 (MVP – obecny):** Oprogramowanie informacyjno-organizacyjne (niebędące wyrobem medycznym w rozumieniu MDR 2017/745). Brak diagnozy medycznej, deterministyczne czerwone flagi z przekierowaniem na SOR/pogotowie.
- **Etap 2 (B+R / PARP FEPW):** Modele głębokiego uczenia dla oceny asymetrii twarzy i zmian wewnątrzustnych; docelowa ścieżka ISO 13485, IEC 62304, ISO 14971, CER oraz AI Act (wysokie ryzyko, human-in-the-loop).
- **RODO / AI Act:** Wyraźna zgoda z art. 9 ust. 2 lit. a, szyfrowany Storage z retencją i anonimizacją pod B+R, obsługa sprostowania/usunięcia danych gabinetów przez `/zarzadzaj-gabinetem/`.

## Rejestr ryzyk (start)
| ID | Ryzyko | Wpływ | Mitygacja w MVP |
|---|---|---|---|
| R-01 | Błędne odczytanie pilnego stanu jako zwykłego bólu | Wysoki | Deterministyczne czerwone flagi przed AI i wyceną |
| R-02 | Wyciek lub nadretencja zdjęć pacjentów | Wysoki | Szyfrowany Storage, brak PII w logach, TTL |
| R-03 | Halucynacja LLM w wywiadzie | Średni | LLM tylko do ekstrakcji parametrów pod JSON |
