# Polityka legalności i pochodzenia danych (Data Sourcing & Compliance Policy)

> **Cel dokumentu:** Określenie w pełni legalnych, zgodnych z prawem oraz wymogami grantowymi (PARP FEPW) metod pozyskiwania danych o placówkach stomatologicznych na potrzeby platformy DentPilot.pl.

## 1. Założenie strategiczne
W celu zapewnienia pełnej zgodności z prawem (RODO, ochrona baz danych, unikanie roszczeń podmiotów trzecich) oraz rygorystycznymi wymaganiami audytowymi w ramach projektów B+R i certyfikacji MDR, **DentPilot.pl całkowicie rezygnuje z masowego scrapowania komercyjnych platform i katalogów zewnętrznych** (takich jak Google Maps, ZnanyLekarz czy dedykowane serwisy rankingowe). 

## 2. Dozwolone, legalne źródła danych (Legal Data Sources)
Baza placówek i gabinetów stomatologicznych budowana jest wyłącznie w oparciu o:
* **Rejestry publiczne i otwarte dane (Open Data):** CEIDG (Centralna Ewidencja i Informacja o Działalności Gospodarczej) dla praktyk lekarskich oraz oficjalne publiczne rejestry podmiotów wykonujących działalność leczniczą.
* **Otwarte dane geolokalizacyjne (OpenStreetMap / Nominatim, licencja ODbL 1.0):** wykorzystywane wyłącznie do wyznaczania współrzędnych geograficznych placówek (lat/lon) na potrzeby filtru odległości. Zasady użycia: limit 1 zapytania/s, poprawny nagłówek `User-Agent`, cache wyników oraz widoczna atrybucja „© OpenStreetMap contributors” w serwisie.
* **Model typu "Opt-In" / Direct Self-Service (B2B):** Samodzielna rejestracja gabinetu i dodanie wizytówki przez właściciela lub menedżera placówki za pomocą bezpiecznego formularza weryfikacyjnego na platformie (z mechanizmem OTP i weryfikacją domeny/e-maila).

## 3. Zgodność z RODO i wymogami grantu PARP
* **Dane B2B:** Informacje o podmiotach gospodarczych i publiczne dane kontaktowe gabinetów pozyskiwane są z jawnych rejestrów publicznych.
* **Prawo do sprostowania i usunięcia:** Każdy gabinet ma zagwarantowany dostęp do modułu zarządzania wizytówką (`/zarzadzaj-gabinetem/`), gdzie może w każdej chwili samodzielnie zaktualizować lub usunąć swoje dane zgodnie z RODO.
* **Bezpieczeństwo prawne:** Eliminacja ryzyka naruszenia regulaminów serwisów zewnętrznych oraz pełna przejrzystość pochodzenia danych na potrzeby audytów PARP.
