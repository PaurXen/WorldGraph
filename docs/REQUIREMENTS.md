# REQUIREMENTS — kryteria WDPAI

**Warunek krytyczny:** obiektowy backend PHP. Punktacja według otrzymanej listy: maksymalnie 36 pkt; 5.0 od 34 pkt. Status w tej checkliście nie jest przyznaniem punktów ani oceną.

## Spis treści

- [Zasady statusów i dowodów](#zasady-statusów-i-dowodów)
- [Tabela zbiorcza](#tabela-zbiorcza)
- [Szczegóły kryteriów](#szczegóły-kryteriów)
  - [1. Dokumentacja w README.md](#1-dokumentacja-w-readmemd)
  - [2. Docker](#2-docker)
  - [3. Architektura aplikacji](#3-architektura-aplikacji)
  - [4. Routing](#4-routing)
  - [5. Obiektowy backend](#5-obiektowy-backend)
  - [6. Diagram ERD w Mermaid](#6-diagram-erd-w-mermaid)
  - [7. Git](#7-git)
  - [8. Realizacja tematu](#8-realizacja-tematu)
  - [9. HTML](#9-html)
  - [10. PostgreSQL](#10-postgresql)
  - [11. Złożoność bazy danych](#11-złożoność-bazy-danych)
  - [12. Eksport bazy do pliku .sql](#12-eksport-bazy-do-pliku-sql)
  - [13. PHP](#13-php)
  - [14. JavaScript](#14-javascript)
  - [15. Fetch API (AJAX)](#15-fetch-api-ajax)
  - [16. Design](#16-design)
  - [17. Responsywność](#17-responsywność)
  - [18. Tryb dark/light mode](#18-tryb-darklight-mode)
  - [19. Zgodność z WCAG](#19-zgodność-z-wcag)
  - [20. Logowanie](#20-logowanie)
  - [21. Sesja użytkownika](#21-sesja-użytkownika)
  - [22. Uprawnienia użytkowników](#22-uprawnienia-użytkowników)
  - [23. Role użytkowników](#23-role-użytkowników)
  - [24. Wylogowywanie](#24-wylogowywanie)
  - [25. Widoki, wyzwalacze, funkcje lub transakcje](#25-widoki-wyzwalacze-funkcje-lub-transakcje)
  - [26. Akcje na referencjach](#26-akcje-na-referencjach)
  - [27. Security Bingo](#27-security-bingo)
  - [28. Brak replikacji kodu](#28-brak-replikacji-kodu)
  - [29. Czystość i przejrzystość kodu](#29-czystość-i-przejrzystość-kodu)
  - [30. Tłumaczenia](#30-tłumaczenia)
  - [31. Testy jednostkowe](#31-testy-jednostkowe)
  - [32. CRON](#32-cron)
  - [33. PHP Mailer](#33-php-mailer)
  - [34. Upload zdjęcia](#34-upload-zdjęcia)
  - [35. Zmienne w .env lub Key Vault](#35-zmienne-w-env-lub-key-vault)
  - [36. Deploy](#36-deploy)
- [Źródła i kwestie do doprecyzowania](#źródła-i-kwestie-do-doprecyzowania)

## Zasady statusów i dowodów

Przegląd dokumentacyjny: **2026-11-13**.

Aktualizacja opisów implementacji dotyczących TODO 1.3–1.9: **2026-11-27**. Datowane wyniki 1.3–1.5 dotyczą stanu sprzed migracji do layoutu; wyniki kolejnych weryfikacji opisuje [README](../README.md#weryfikacja-konfiguracji).

Aktualizacja opisów TODO 2.1: **2026-12-05**, na podstawie weryfikacji tokenów i widoków z 2026-12-02. Statusy kryteriów design i dark/light pozostają odpowiednio „Częściowo” i „TODO”.

Aktualizacja dowodów HTML, designu, współdzielenia i testów po TODO 2.2: **2026-12-05**. Komponenty prezentacji oraz ich testy nie zmieniają statusów kryteriów całej aplikacji; zakres i ograniczenia sprawdzeń opisuje [README](../README.md#weryfikacja-konfiguracji).

Aktualizacja po TODO 2.3: **2026-12-05**. Dodano dowody dla podglądów stron, routingu i nawigacji mobilnej/desktopowej. JavaScript zmienia status z „TODO” na „Częściowo” na podstawie sprawdzonych interakcji menu i zakładek; pozostałe statusy pozostają bez zmian. [Wyniki i ograniczenia](../README.md#weryfikacja-konfiguracji) dotyczą podglądów, bez backendu modułów.

Aktualizacja po TODO 2.4: **2026-12-09**, gałąź `Interface`, baza `7d1ea87` wraz ze zmianami roboczymi motywów. Kryterium 18 zweryfikowano dla obecnego wspólnego interfejsu w Edge: dwa motywy, wybór przed CSS, zapis, preferencja systemowa i scenariusze odmowy zapisu. [Wyniki i instrukcja powtórzenia](../README.md#motywy-sahara--jasny-i-ciemny) nie stanowią audytu WCAG ani przyznania punktów; kolejne moduły wymagają regresji obu motywów.

Aktualizacja po TODO 2.5: **2026-12-09**, gałąź `Interface`, baza `d1fe900` wraz ze zmianami roboczymi tłumaczeń. Istniejący interfejs i błędy są renderowane w PL/EN ze słowników PHP; wybór jest dostępny bez konta i JS. Kryterium 30 zmienia status z „TODO” na „Częściowo”: przeszły testy mechanizmu i odpowiedzi, ale rzeczywiste formularze oraz ich walidacje powstaną w kolejnych modułach. [Opis i polecenia weryfikacji](../README.md#tłumaczenia-plen) rozróżniają tłumaczenie prezentacji od wdrożenia operacji biznesowych.

Aktualizacja zakresu TODO 2.6: **2026-12-09**, gałąź `Interface`, baza `5e0a89c` wraz ze zmianami roboczymi wzorców stanów. [Statyczne przykłady](../README.md#stany-interfejsu--26) służyły ocenie prezentacji pustej listy, ładowania, powodzenia i błędu w wycofanym katalogu podglądów. Nie dowodzą działania Fetch, zapisu, kont ani autoryzacji; statusy kryteriów pozostają bez zmian. Wyniki sprawdzeń należy odczytywać z [README](../README.md#weryfikacja-konfiguracji).

Aktualizacja kontroli TODO 2.7: **2026-12-11**, gałąź `Interface`, baza `03ff5e3` wraz z poprawkami interfejsu. Sprawdzono obecne ekrany i uzupełniono kontrolę wizualną galerii 2.6. Poprawiono zawijanie długich treści, widoczność zakładki świata z fokusem oraz nazwy przełącznika języka. [Instrukcja](../README.md#kontrola-dostępności--27) i [datowane wyniki](../README.md#weryfikacja-konfiguracji) podają zakres, dowody i ograniczenia. Statusy kryteriów całej aplikacji pozostają bez zmian; formalny zakres oceny WCAG nadal wymaga potwierdzenia.

Aktualizacja połączenia z bazą z TODO 3.1: **2026-12-18**, gałąź `data-base`, baza `a2777a3` wraz ze zmianami roboczymi. Powstały [konfiguracja](../src/Core/Database/DatabaseConfig.php), [dostawca PDO](../src/Core/Database/ConnectionProvider.php) oraz testy walidacji i rzeczywistego połączenia. [Polecenia i wyniki](../README.md#połączenie-postgresql--31) obejmują opóźnione otwarcie, zapytania z parametrami i bezpieczne błędy. Statusy kryteriów całej aplikacji pozostają bez zmian; 3.1 nie wdraża tabel, migracji, kont ani operacji na danych świata.

Aktualizacja procedury z TODO 3.2: **2026-12-18**. [Migracje i dane demonstracyjne](../README.md#migracje-i-dane-demonstracyjne--32) mają ustalone zasady numeracji, rejestru wykonania, transakcji, obsługi błędów i bezpiecznego ponawiania. Na tym etapie powstała wyłącznie dokumentacja. Wdrożenie i testy zaplanowano na 3.3. Statusy kryteriów pozostają bez zmian, a dokumentacja nie jest dowodem działania migracji, zapisu danych ani eksportu bazy.

Aktualizacja po TODO 3.3 z **2026-12-22**, gałąź `data-base`, baza `bed2b63` ze zmianami roboczymi 3.2 i 3.3. [Wyniki](../README.md#weryfikacja-konfiguracji) obejmują migrację, dane demonstracyjne w odizolowanym schemacie, model, repozytorium i ERD. Zweryfikowano diagram obecnych tabel. Kryteria 5, 26 i 31 mają częściowe pokrycie. Nadal brakuje procesów kont w HTTP, relacji światów i sprawdzenia trwałości danych kont po odtworzeniu kontenera.

| Status | Znaczenie |
|---|---|
| TODO | Brak implementacji potrzebnej do sprawdzenia warunku. |
| Częściowo | Istnieje konkretny fragment lub artefakt, ale nie cały wymagany rezultat. |
| Do weryfikacji | Istnieje przygotowana implementacja lub konfiguracja wymagająca aktualnego sprawdzenia. Sam plan nie wystarcza. |
| Zweryfikowane | Pełny warunek został sprawdzony, z dowodem, datą, zakresem i rewizją. |
| Do doprecyzowania | Brakuje dokładnej rubryki lub zakresu potrzebnego do oceny; brak nie oznacza zwolnienia z kryterium. |

- Dowód istniejący jest wskazany odnośnikiem lub opisem rzeczywistego odczytu. „Docelowo” i „Do uzupełnienia” opisują brakujący dowód, nie wykonaną pracę; nie tworzymy linków do nieistniejących testów lub raportów.
- [README — Weryfikacja konfiguracji](../README.md#weryfikacja-konfiguracji) zawiera historyczne sprawdzenia infrastruktury z 2 listopada 2026 oraz późniejsze sprawdzenia strony głównej, błędów, komponentów i podglądów. Nie zastępują one aktualnych testów całej aplikacji.
- Zmieniając status na „Zweryfikowane”, zapisz datę, rewizję, środowisko, scenariusz lub polecenie, oczekiwany i rzeczywisty wynik oraz ograniczenia. Wynik powinien pozwalać powtórzyć sprawdzenie, bez ujawniania haseł, tokenów i danych prywatnych.
- Folder, plan, sam plik albo deklaracja w dokumentacji nie dowodzą wykonania całego kryterium. Zmiana kodu dotyczącego warunku wymaga ponownego sprawdzenia aktualności dowodu.
- Podstawowe MVP obejmuje etapy 1–9. W [etapie 3](../TODO.md#3-baza-danych-i-konta) poczta do weryfikacji adresu i resetu hasła korzysta z PHPMailera. Kontrola spójności pozostaje w etapie 10, zaproszenia i CRON w etapie 11, a wdrożenie w etapie 12.
- Przygotowanie i odhaczenie TODO 0.10 oznacza rozszerzenie tej checklisty. Nie oznacza ukończenia 36 kryteriów ani uruchomienia opisanych scenariuszy.

## Tabela zbiorcza

| # | Kryterium | Status | Istniejący dowód lub brak |
|---:|---|---|---|
| 1 | [Dokumentacja w README.md](#1-dokumentacja-w-readmemd) | Częściowo | [README](../README.md) opisuje środowisko, widoki, migracje, ERD i opcjonalne dane demo. |
| 2 | [Docker](#2-docker) | Do weryfikacji | [Pięć usług Compose](../README.md#weryfikacja-konfiguracji) działa lokalnie. Trwałość danych po odtworzeniu kontenera bazy wymaga osobnego sprawdzenia. |
| 3 | [Architektura aplikacji](#3-architektura-aplikacji) | Częściowo | [Rejestracja](../ARCHITECTURE.md#rejestracja--34) łączy kontroler, serwis, domenę i repozytorium PostgreSQL. |
| 4 | [Routing](#4-routing) | Częściowo | [124 scenariusze HTTP](../README.md#weryfikacja-konfiguracji) obejmują także trasy konta. Rzeczywiste adresy światów pozostają do wdrożenia. |
| 5 | [Obiektowy backend](#5-obiektowy-backend) | Częściowo | [Repozytorium](../src/Repository/UserRepository.php) tworzy obiekty [User](../src/Domain/User/User.php). Zapis koordynuje [RegistrationService](../src/Service/RegistrationService.php). |
| 6 | [Diagram ERD w Mermaid](#6-diagram-erd-w-mermaid) | Zweryfikowane | [ERD czterech wdrożonych tabel](../README.md#erd-wdrożonego-schematu) porównany z PostgreSQL i wyrenderowany 2026-12-30. |
| 7 | [Git](#7-git) | Częściowo | Repozytorium i historia istnieją; [zasady Git](../AGENTS.md#git-i-ochrona-zmian). |
| 8 | [Realizacja tematu](#8-realizacja-tematu) | Częściowo | [Zakres produktu](../PROJECT.md) i demonstracja, bez funkcji aplikacji. |
| 9 | [HTML](#9-html) | Częściowo | [Layout PHP](../templates/layouts/main.php), [nawigacja](../README.md#strony-i-nawigacja--23) i [komponenty pól](../templates/components/form-field.php) z etykietami w [formularzu rejestracji](../templates/auth/register-form.php). |
| 10 | [PostgreSQL](#10-postgresql) | Częściowo | [Migracje i seedy](../README.md#migracje-i-dane-demonstracyjne--32), zapis i odczyt kont. Do sprawdzenia trwałość danych po odtworzeniu kontenera. |
| 11 | [Złożoność bazy danych](#11-złożoność-bazy-danych) | Do doprecyzowania | Jest schemat kont. Brak szczegółowego progu prowadzącego i tabel światów. |
| 12 | [Eksport bazy do pliku .sql](#12-eksport-bazy-do-pliku-sql) | TODO | Brak eksportu bazy aplikacji. |
| 13 | [PHP](#13-php) | Częściowo | Istnieją [punkt wejścia PHP](../public/index.php), [router](../src/Core/Http/Router.php), [kontroler](../src/Controller/HomeController.php), [renderowanie widoków](../src/Controller/BaseController.php) i [obsługa rejestracji](../src/Controller/AuthController.php). |
| 14 | [JavaScript](#14-javascript) | Częściowo | [Nawigacja JS](../public/assets/js/navigation.js) i [motywy](../public/assets/js/theme.js): menu, fokus, zakładki oraz zapamiętywanie wyglądu; [wyniki kontroli](../README.md#weryfikacja-konfiguracji). Kryterium 14 oznacza JavaScript. |
| 15 | [Fetch API (AJAX)](#15-fetch-api-ajax) | TODO | Brak działającego Fetch i endpointów aplikacji. |
| 16 | [Design](#16-design) | Częściowo | [Działające widoki](../README.md#strony-i-nawigacja--23), wspólne komponenty i [tokeny obu motywów Sahara](../public/assets/css/tokens.css); status prototypu w TODO 0.5 to `[?]`. |
| 17 | [Responsywność](#17-responsywność) | Częściowo | [Menu](../public/assets/css/navigation.css), [układ strony głównej i biblioteki](../public/assets/css/style.css) i sprawdzenia przy 320–1440 px, również bez JS; [wyniki](../README.md#weryfikacja-konfiguracji). |
| 18 | [Tryb dark/light mode](#18-tryb-darklight-mode) | Zweryfikowane | [Oba motywy Sahara](../README.md#motywy-sahara--jasny-i-ciemny), dwustanowy przełącznik, zapis i preferencja systemowa. Edge, 2026-12-09, baza `7d1ea87` + zmiany robocze 2.4; [wyniki](../README.md#weryfikacja-konfiguracji). |
| 19 | [Zgodność z WCAG](#19-zgodność-z-wcag) | Do doprecyzowania | Są elementy dostępności; brak określonej wersji i poziomu oceny. |
| 20 | [Logowanie](#20-logowanie) | Zweryfikowane | [Testy końcowe kont](../README.md#testy-końcowe-kont--316) z 2026-12-30 potwierdziły logowanie, neutralne odmowy, bezpieczny powrót oraz dostęp po weryfikacji i resecie. |
| 21 | [Sesja użytkownika](#21-sesja-użytkownika) | Częściowo | [Sesja](../src/Core/Http/Session.php) utrzymuje tożsamość i wygasa. Do sprawdzenia pozostaje zmiana uprawnień w świecie. |
| 22 | [Uprawnienia użytkowników](#22-uprawnienia-użytkowników) | TODO | [Macierz uprawnień](../PROJECT.md#role-prywatność-i-uprawnienia--ustalenia-07) jest planem. |
| 23 | [Role użytkowników](#23-role-użytkowników) | TODO | Role są zatwierdzone, lecz niezaimplementowane. |
| 24 | [Wylogowywanie](#24-wylogowywanie) | Częściowo | [Test HTTP](../tests/Integration/LoginHttpTest.php) potwierdza utratę dostępu do chronionych stron. Brakuje jeszcze rzeczywistych światów i operacji zapisu na nich. |
| 25 | [Widoki, wyzwalacze, funkcje lub transakcje](#25-widoki-wyzwalacze-funkcje-lub-transakcje) | Częściowo | [Testy transakcji kont](#25-widoki-wyzwalacze-funkcje-lub-transakcje) obejmują rejestrację i reset hasła. Zapis danych świata wraz z historią pozostaje do sprawdzenia. |
| 26 | [Akcje na referencjach](#26-akcje-na-referencjach) | Częściowo | [Test](../tests/Integration/SeedTest.php) potwierdza ochronę referencji do konta demo. Relacje świata pozostają do wdrożenia. |
| 27 | [Security Bingo](#27-security-bingo) | Do doprecyzowania | Brak dokładnej karty Bingo od prowadzącego. |
| 28 | [Brak replikacji kodu](#28-brak-replikacji-kodu) | Częściowo | [BaseController](../src/Controller/BaseController.php) składa widok ze [wspólnym layoutem](../templates/layouts/main.php); [ComponentRenderer](../src/Core/View/ComponentRenderer.php) współdzieli przyciski i karty. Brak pozostałych modułów aplikacji. |
| 29 | [Czystość i przejrzystość kodu](#29-czystość-i-przejrzystość-kodu) | Częściowo | Istnieją typowane [router](../src/Core/Http/Router.php) i [kontrolery](../src/Controller/BaseController.php), osobna konfiguracja tras, pliki statyczne i [zasady warstw](../AGENTS.md#granice-warstw). |
| 30 | [Tłumaczenia](#30-tłumaczenia) | Częściowo | [Słowniki PHP i wybór PL/EN](../README.md#tłumaczenia-plen) obejmują też pola i błędy rejestracji. |
| 31 | [Testy jednostkowe](#31-testy-jednostkowe) | Częściowo | [UserTest](../tests/Unit/UserTest.php) i [PasswordPolicyTest](../tests/Unit/PasswordPolicyTest.php) sprawdzają reguły konta. Kolejne moduły będą wymagać własnych testów domenowych. |
| 32 | [CRON](#32-cron) | TODO | Brak zadania i potwierdzonego harmonogramu. |
| 33 | [PHP Mailer](#33-php-mailer) | Częściowo | [Weryfikacja adresu i reset hasła](../README.md#testy-końcowe-kont--316) sprawdzone z Mailpit, w tym awaria SMTP i ponowienie. Zaproszenia pozostają w etapie 11. |
| 34 | [Upload zdjęcia](#34-upload-zdjęcia) | TODO | Brak formularza i obsługi uploadu ilustracji. |
| 35 | [Zmienne w .env lub Key Vault](#35-zmienne-w-env-lub-key-vault) | Częściowo | [Compose](../compose.yaml) dostarcza konfigurację bazy i SMTP. [DatabaseConfig](../src/Core/Database/DatabaseConfig.php) i [SmtpConfig](../src/Core/Mail/SmtpConfig.php) walidują zmienne procesu PHP. Pozostałe moduły wymagają weryfikacji. |
| 36 | [Deploy](#36-deploy) | TODO | Brak wskazanego wdrożenia aplikacji. |

## Szczegóły kryteriów

### 1. Dokumentacja w README.md

- **Warunek akceptacji:** README pozwala uruchomić aktualny projekt z czystego klonu i opisuje funkcje, ograniczenia, konfigurację, architekturę, routing, weryfikację i bezpieczne dane demonstracyjne; docelowo zawiera ERD oraz wymagane zrzuty widoków.
- **Weryfikacja:** Przejść instrukcję z czystego klonu i porównać opis z rzeczywistym zachowaniem oraz zawartością repozytorium.
- **Dowód:** Istnieje [README](../README.md) z uruchomieniem oraz opisem routingu, kontrolerów, layoutu i szablonów aplikacji. W 3.3 doszły instrukcje uruchamiania migracji, opcjonalnych danych demo i testów oraz ERD. Brak kompletnej dokumentacji działającej aplikacji. Docelowo: uzupełniony README oraz zapis wyniku odtworzenia środowiska z datą i rewizją.
- **TODO:** 12.6, 12.8, 12.9, 12.12; aktualizacje na bieżąco.

### 2. Docker

- **Warunek akceptacji:** Środowisko Nginx, PHP i PostgreSQL uruchamia się według README, aplikacja jest osiągalna przez HTTP, usługi mają właściwą gotowość, a odtworzenie kontenera nie niszczy danych wolumenu.
- **Weryfikacja:** Wykonać polecenia uruchomienia i sprawdzenia z README, ocenić stan usług i połączenie aplikacji z bazą. Nie usuwać danych ani wolumenów w celu testu.
- **Dowód:** Istnieją [compose.yaml](../compose.yaml), [Dockerfile PHP](../docker/php/Dockerfile), [konfiguracja Nginx](../docker/nginx/default.conf) i [historyczny opis weryfikacji](../README.md#weryfikacja-konfiguracji). Nie uruchamiano środowiska ponownie w 0.10. Docelowo: aktualne wyniki uruchomienia, HTTP i trwałości danych z datą i rewizją.
- **Aktualizacja 3.11.** [Weryfikacja Compose](../README.md#weryfikacja-konfiguracji) objęła uruchomienie aplikacji bez Mailpit, start pięciu usług, dostęp do panelu na lokalnym interfejsie oraz odbiór SMTP w sieci Compose.
- **TODO:** 3.11, 3.16, 12.10, 12.12. Bieżące polecenia zawiera README.

### 3. Architektura aplikacji

- **Warunek akceptacji:** Kod realizuje podział Controller, Service, Repository i Domain zgodnie z AGENTS oraz ARCHITECTURE; HTTP, reguły domenowe, autoryzacja i SQL mają przypisane odpowiedzialności.
- **Weryfikacja:** Prześledzić rzeczywiste żądanie od routera do bazy i odpowiedzi oraz sprawdzić granice warstw w zmienionych modułach.
- **Dowód:** Istnieją [plan architektury](../ARCHITECTURE.md#planowany-przepływ), [instrukcje warstw](../AGENTS.md#granice-warstw), [router](../src/Core/Http/Router.php) i [punkt wejścia PHP](../public/index.php). [Konfiguracja tras](../config/routes.php) wskazuje metodę `HomeController::index()`, która korzysta z `BaseController::render()` i składa [widok strony](../templates/home.php) ze [wspólnym layoutem](../templates/layouts/main.php). Nagłówek, nawigacja i stopka są osobnymi fragmentami. Przepływ opisuje [README — Kontrolery i widoki](../README.md#kontrolery-i-widoki). Zapis konta łączy [repozytorium](../src/Repository/UserRepository.php) z [modelem](../src/Domain/User/User.php). Od 3.4 [AuthController](../src/Controller/AuthController.php) wywołuje [RegistrationService](../src/Service/RegistrationService.php). [Test HTTP z PostgreSQL](../tests/Integration/RegistrationHttpTest.php) sprawdza wynik zapisu oraz odrzucenie błędnego formularza.
- **TODO:** 1.1–1.7, 0.9, 12.13; implementacja modułów 3–11.

### 4. Routing

- **Warunek akceptacji:** Poprawne trasy i metody uruchamiają właściwe operacje; parametry są walidowane, a nieznana trasa i niedozwolona metoda zwracają odpowiednio 404 i 405. Przekierowanie po logowaniu pozostaje wewnątrz aplikacji.
- **Weryfikacja:** Sprawdzić poprawne adresy, błędne parametry, nieistniejące trasy i metody oraz chronione strony przez bezpośrednie żądania HTTP.
- **Dowód:** Istnieją [router](../src/Core/Http/Router.php), [definicje tras](../config/routes.php) oraz integracja w [punkcie wejścia](../public/index.php). [Nginx](../docker/nginx/default.conf) przekazuje trasy aplikacji do PHP z metodą i query; `/`, `/index.php` i `/index.html` wskazują `HomeController`. Wyniki 400/404/405 otrzymują treść z [kontrolera błędów](../src/Controller/ErrorController.php) i [wspólnego widoku](../templates/errors/http.php); punkt wejścia obsługuje przechwycone awarie jako 500, zachowuje `Allow` przy 405 i pomija ciało przy `HEAD`. 27 listopada 2026 przegląd 1.9 potwierdził istniejące pokrycie poprawnych tras, błędnego formatu ID w izolowanej trasie regex i niedozwolonych metod. Przeszły 22 scenariusze routera, 40 kontrolerów bez pominięć, 34 HTTP i 12 odizolowanych awarii. [Mapa scenariuszy](../README.md#sprawdzenie-routingu) i [wyniki z rewizją](../README.md#weryfikacja-konfiguracji) rozróżniają testowy format ID od walidacji rekordów bazy. W 3.6 dodano ochronę biblioteki i ustawień konta. Sprawdzenie adresów i uprawnień dotyczących danych światów wymaga ich implementacji.
- **Aktualizacja 2.3 — 2026-12-05:** Dodano 12 adresów ówczesnego katalogu podglądów, wyłącznie GET/HEAD. Przeszły 73 scenariusze [HTTP](../tests/Integration/RoutingHttpTest.php), obejmujące podglądy, zasoby CSS/JS, ignorowanie query przy wyborze widoku i odrzucanie metod. Wtedy docelowe adresy modułów zwracały 404. [Wyniki](../README.md#weryfikacja-konfiguracji) nie potwierdzają autoryzacji przyszłych modułów.
- **Aktualizacja 3.4.** [Test Nginx i PHP-FPM](../tests/Integration/RoutingHttpTest.php) obejmuje GET i HEAD dla obu tras kont, odrzucenie POST bez CSRF i niedozwolonych metod. [Test rejestracji](../tests/Integration/RegistrationHttpTest.php) sprawdza m.in. odpowiedzi 303, 403, 422 i 500.
- **Aktualizacja 3.13–3.14.** [113 scenariuszy routingu](../tests/Integration/RoutingHttpTest.php) obejmuje formularz `/verify-email`, POST do potwierdzenia i POST `/verify-email/resend`, niedozwolone metody i odmowę przy braku CSRF.
- **Aktualizacja 3.15.** [Test routingu](../tests/Integration/RoutingHttpTest.php) obejmuje 124 scenariusze, w tym obie trasy odzyskiwania dostępu, odrzucanie niedozwolonych metod i zgłoszeń bez CSRF.
- **Aktualizacja 3.16.** [Ponowne uruchomienie](../README.md#weryfikacja-konfiguracji) potwierdziło 124 scenariusze. Dodatkowo bezpośredni POST z poprawnym CSRF i linkiem do innej operacji zwrócił 422 na obu trasach.
- **TODO:** 1.2–1.7, 1.8–1.9, 2.3, 3.6, 3.13–3.16.

### 5. Obiektowy backend

- **Warunek akceptacji:** Działające operacje aplikacji są realizowane przez współpracujące obiekty odpowiednich warstw; kod domenowy i przypadki użycia nie są zbiorem skryptów proceduralnych w szablonach.
- **Weryfikacja:** Przejść rzeczywisty przypadek użycia, wskazać odpowiedzialności obiektów oraz testy jego reguł.
- **Dowód:** [Router](../src/Core/Http/Router.php) dopasowuje trasę, a [punkt wejścia](../public/index.php) wywołuje metodę obiektu [HomeController](../src/Controller/HomeController.php), który dziedziczy wspólne renderowanie z [BaseController](../src/Controller/BaseController.php). To rzeczywisty przepływ strony głównej, opisany w [README — Kontrolery i widoki](../README.md#kontrolery-i-widoki). W 3.3 [seed](../database/seeds/0001_demo_users.php) korzysta z repozytorium i modelu konta. W 3.4 [serwis rejestracji](../src/Service/RegistrationService.php) wywołuje reguły domenowe i zleca zapis konta. [Testy](../README.md#rejestracja--34) dotyczą tego przypadku użycia. Ocena całego backendu pozostaje otwarta.
- **TODO:** 1.1–1.7, moduły 3–11, 12.13.

### 6. Diagram ERD w Mermaid

- **Warunek akceptacji:** ERD w Mermaid odzwierciedla rzeczywiście zaimplementowane tabele, klucze i liczności powiązań; aktualna wersja znajduje się bezpośrednio w README.
- **Weryfikacja:** Porównać diagram z migracjami i schematem działającej bazy oraz sprawdzić jego renderowanie.
- **Dowód:** 22 grudnia 2026 na bazie `bed2b63` ze zmianami roboczymi porównano [ERD w README](../README.md#erd-wdrożonego-schematu) z [migracją](../database/migrations/0001_create_users.sql), [rejestrem migracji](../src/Core/Database/MigrationRunner.php) i metadanymi PostgreSQL 18. [Weryfikacja](../README.md#weryfikacja-konfiguracji) potwierdziła zgodność trzech tabel, kluczy, indeksu e-maila i opcjonalnego powiązania konta z oznaczeniem demo oraz renderowanie w Mermaid. Po każdej zmianie schematu powtórzyć porównanie. [Model pojęciowy](../ARCHITECTURE.md#powiązania-i-liczności) obejmuje też przyszłe moduły.
- **Aktualizacja 3.13–3.14.** Po [migracji 0003](../database/migrations/0003_email_verification.sql) porównano [ERD](../README.md#erd-wdrożonego-schematu) z metadanymi PostgreSQL. [Wynik z 30 grudnia 2026](../README.md#weryfikacja-konfiguracji) obejmuje 21 kolumn, cztery tabele, powiązania, indeksy i renderowanie w Mermaid.
- **Aktualizacja 3.15.** Po [migracji 0004](../database/migrations/0004_password_reset.sql) porównano 22 kolumny czterech tabel, klucze i indeksy w PostgreSQL. [Diagram](../README.md#erd-wdrożonego-schematu) uwzględnia `issued_session_version` i oba rodzaje tokenów. Sprawdzono jego renderowanie w Mermaid.
- **TODO:** 3.13–3.15, 4.1, 12.6. ERD aktualizujemy przy zmianach modelu.

### 7. Git

- **Warunek akceptacji:** Historia przedstawia małe, logiczne zmiany, zachowuje pracę użytkownika i kończy się uzgodnionym połączeniem z main przez merge commit bez squashowania.
- **Weryfikacja:** Przejrzeć historię i diffy oraz sprawdzić końcowy sposób połączenia gałęzi; status repozytorium sam nie potwierdza całego kryterium.
- **Dowód:** Odczyt repozytorium potwierdza istniejącą historię; [AGENTS](../AGENTS.md#git-i-ochrona-zmian) opisuje sposób pracy. Docelowo: przegląd historii i identyfikator końcowego merge commita. Aktualny zakaz commitów i push pozostaje w mocy; 0.10 nie upoważnia do zmiany historii.
- **TODO:** 0.9, 12.11; praca zgodnie z autoryzacją użytkownika.

### 8. Realizacja tematu

- **Warunek akceptacji:** Działa zatwierdzony proces WorldGraph: konto, świat, współpraca i komentarze, karty, relacje i wpływy, grafy, prywatność, wydarzenia i historia zmian, zgodnie z PROJECT. Dalsze etapy pozostają w planie końcowej wersji.
- **Weryfikacja:** Przejść scenariusze MVP na różnych rolach i trzech poziomach prywatności, z rzeczywistym zapisem danych, historią i odrzuceniem nieaktualnej rewizji.
- **Dowód.** [Ustalenia produktu](../PROJECT.md) opisują docelowe procesy. Działają już [Odkrywaj](../templates/home.php) z pustym stanem listy i [obsługa kont](../README.md#ustawienia-konta--38). Weryfikacja pełnego procesu wymaga działających światów.
- **TODO:** 0.2–0.8, etapy 1–9, 12.1; rozszerzenia w etapach 10–11.

### 9. HTML

- **Warunek akceptacji:** Strony aplikacji mają poprawną semantyczną strukturę, nawigację i formularze z etykietami; dane dynamiczne są bezpiecznie umieszczane w HTML.
- **Weryfikacja:** Sprawdzić wygenerowany HTML, powiązania etykiet i pól, strukturę nagłówków oraz scenariusze z danymi użytkownika.
- **Dowód:** [Layout](../templates/layouts/main.php) zawiera strukturę dokumentu i `main`, a [nagłówek](../templates/partials/header.php), [nawigacja](../templates/partials/navigation.php) i [stopka](../templates/partials/footer.php) są współdzielonymi fragmentami. [Widok home.php](../templates/home.php) zawiera nagłówek strony, działania zależne od stanu sesji i informację o braku publicznych światów. Tytuł oraz opis są kodowane w layoucie przy wstawianiu do HTML. W 2.2 dodano [komponent pola](../templates/components/form-field.php) z etykietami i opisami ARIA oraz [testy kodowania i semantyki komponentów](../tests/Unit/ComponentTest.php); pola sprawdzono w usuwanym roboczym podglądzie, bez formularzy biznesowych i danych użytkowników. Kontrakty opisuje [README — Komponenty interfejsu](../README.md#komponenty-interfejsu), a wyniki [weryfikacja](../README.md#weryfikacja-konfiguracji). Docelowo: pozostałe widoki oraz wyniki walidacji wygenerowanych stron.
- **Aktualizacja 2.3 — 2026-12-05:** W 12 podglądach użyto wspólnego layoutu, pól z etykietami i nawigacji z `aria-current`. Kontrola przeglądarki objęła unikalność ID, jedną główną strukturę nagłówka i powiązania etykiet/ARIA; [wyniki](../README.md#weryfikacja-konfiguracji). Wyłączone pola nie tworzą działających formularzy biznesowych.
- **Aktualizacja 3.4.** [Aktywny formularz](../templates/auth/register-form.php) zawiera etykiety, powiązane komunikaty błędów i przycisk wysłania. [Sprawdzenia](../README.md#weryfikacja-konfiguracji) obejmują obsługę klawiaturą i działanie bez JavaScriptu.
- **Aktualizacja 3.8.** [Ustawienia konta](../templates/account/overview.php) mają osobne formularze profilu i hasła. [Test HTTP](../tests/Integration/AccountSettingsHttpTest.php) sprawdza m.in. kodowanie nazwy, walidację, ochronę CSRF i puste pola haseł w odpowiedziach. [Kontrola w Edge](../README.md#weryfikacja-konfiguracji) objęła etykiety, klawiaturę i fokus po wysłaniu formularza.
- **TODO:** 1.5–1.7, 2.2–2.3, 3.4–3.8, 3.13–3.15, 12.3.

### 10. PostgreSQL

- **Warunek akceptacji:** Aplikacja zapisuje i odczytuje rzeczywiste dane PostgreSQL, uruchamia migracje, korzysta z parametrów zapytań i zachowuje dane po odtworzeniu kontenera.
- **Weryfikacja:** Sprawdzić połączenie przez aplikację, migracje i scenariusze zapisu/odczytu oraz trwałość bez usuwania wolumenu.
- **Dowód:** Istnieją [konfiguracja PostgreSQL](../compose.yaml), [DatabaseConfig](../src/Core/Database/DatabaseConfig.php) i [ConnectionProvider](../src/Core/Database/ConnectionProvider.php). 18 grudnia 2026 przeszło 13 scenariuszy konfiguracji i 11 [rzeczywistego połączenia](../tests/Integration/DatabaseConnectionTest.php), obejmujących `SELECT 1`, wiązanie parametrów, UTF-8, natywne przygotowanie zapytań, współdzielenie PDO oraz bezpieczne błędy. [Wyniki](../README.md#weryfikacja-konfiguracji) obejmują także 118 scenariuszy regresji HTTP. W 3.3 [testy](../README.md#sprawdzenie-kont-i-migracji) potwierdziły migracje, zapis i odczyt kont oraz bezpieczne ponawianie seedów. Wyświetlenie Odkrywaj bez sesji nie wymaga PDO. W 3.4 [test HTTP](../tests/Integration/RegistrationHttpTest.php) potwierdził zapis konta i brak nadpisania przy duplikacie. Trwałość po odtworzeniu kontenera pozostaje do sprawdzenia.
- **TODO:** 3.1–3.3, 3.13–3.16, 4.1–4.2, 5.1, 6.2, 12.12.

### 11. Złożoność bazy danych

- **Warunek akceptacji:** Roboczo dla WorldGraph: model obejmuje powiązane dane świata, członkostwo, karty, relacje, wpływy, wydarzenia i historię, z właściwymi kluczami i ograniczeniami. Oficjalne minimum złożoności trzeba potwierdzić; nie ustalamy własnej wymaganej liczby tabel.
- **Weryfikacja:** Po uzyskaniu dokładnej rubryki porównać ją z ERD, migracjami i zapytaniami; sprawdzić ograniczenia izolacji i przypadki niepoprawnych powiązań.
- **Dowód:** Istnieje [model pojęciowy](../ARCHITECTURE.md#planowany-model-pojęciowy) i [pierwsze tabele](../README.md#erd-wdrożonego-schematu). Do uzupełnienia: dokładny warunek prowadzącego, schemat światów oraz wyniki sprawdzeń.
- **TODO:** 0.6–0.8, 4.1, 6.6, 9.3, 12.6.

### 12. Eksport bazy do pliku .sql

- **Warunek akceptacji:** Eksport SQL zawiera aktualny schemat i bezpieczne dane demonstracyjne; można go zaimportować do pustej bazy i uruchomić uzgodnione scenariusze.
- **Weryfikacja:** Wykonać eksport i próbny import w odizolowanej bazie testowej, bez nadpisania danych użytkownika; sprawdzić zgodność z migracjami i brak sekretów.
- **Dowód:** Brak pliku eksportu i wyniku importu. Docelowo: eksport SQL, instrukcja oraz wynik odtworzenia z datą i rewizją; sam pusty plik nie jest dowodem.
- **TODO:** 12.7.

### 13. PHP

- **Warunek akceptacji:** PHP obsługuje rzeczywiste żądania, walidację, operacje aplikacji i odpowiedzi, zgodnie z obiektową architekturą.
- **Weryfikacja:** Sprawdzić składnię oraz rzeczywiste żądania i testy zmienionych przypadków użycia; wykazać wykonanie kodu PHP aplikacji.
- **Dowód:** Istnieją [obraz PHP z pdo_pgsql](../docker/php/Dockerfile), [punkt wejścia](../public/index.php), [router](../src/Core/Http/Router.php) i [konfiguracja tras](../config/routes.php). [HomeController](../src/Controller/HomeController.php) składa [widok strony](../templates/home.php) z [layoutem](../templates/layouts/main.php) przez [wspólne renderowanie](../src/Controller/BaseController.php). [ErrorController](../src/Controller/ErrorController.php) obsługuje 400/404/405/500, a punkt wejścia przechwytuje nieoczekiwane wyjątki i zapewnia tekstową odpowiedź awaryjną. [Konfiguracja błędów PHP](../docker/php/conf.d/errors.ini) ukrywa diagnostykę przed użytkownikiem. Polecenia, datowane wyniki i ograniczenia opisują [README — Routing](../README.md#routing), [Błędy i logi](../README.md#błędy-i-logi) i [Weryfikacja konfiguracji](../README.md#weryfikacja-konfiguracji). [Rejestracja](../ARCHITECTURE.md#rejestracja--34) wykonuje walidację, hashowanie hasła i zapis w oddzielnych warstwach.
- **TODO:** 1.1–1.9, 3.1–3.16, kolejne moduły.

### 14. JavaScript

- **Warunek akceptacji:** JavaScript realizuje rzeczywiste interakcje aplikacji, np. motyw, aktualizację danych lub obsługę grafów, z czytelną obsługą błędów i stanów interfejsu.
- **Weryfikacja:** Sprawdzić interakcje w przeglądarce, błędy konsoli i scenariusze niepowodzenia; nie traktować samej obecności pliku JS jako dowodu.
- **Dowód:** [navigation.js](../public/assets/js/navigation.js), dołączany przez [layout](../templates/layouts/main.php), obsługuje zwijane menu, `aria-expanded`, fokus i menu konta. 5 grudnia 2026 w Edge sprawdzono 56 widoków z JS i osiem bez niego, w tym klawiaturę, Escape, zmianę szerokości i bezpośrednie wejścia na zakładki; [wyniki](../README.md#weryfikacja-konfiguracji). Bez JS główne odnośniki są dostępne. W 2.4 dodano [theme.js](../public/assets/js/theme.js) i sprawdzono przełączanie motywów, zapis preferencji oraz zachowanie przy odmowie zapisu; szczegóły w [kryterium 18](#18-tryb-darklight-mode). Interakcje danych i grafów pozostają do implementacji. Zachowano uzgodnioną interpretację Python → JavaScript; istniejąca nawigacja i motywy uzasadniają status częściowy.
- **TODO:** 0.1, 2.3–2.4, 6.7, 7.3–7.8.

### 15. Fetch API (AJAX)

- **Warunek akceptacji:** Co najmniej uzgodniony przepływ pobierania i zapisu relacji korzysta z Fetch GET i POST oraz JSON bez przeładowania strony, z obsługą statusów, ładowania, powodzenia i błędu.
- **Weryfikacja:** Sprawdzić żądania w narzędziach przeglądarki: poprawny zapis, walidację, odmowę dostępu i błąd połączenia; wynik w interfejsie musi odpowiadać stanowi serwera.
- **Dowód.** Brak implementacji Fetch. Kryterium wymaga rzeczywistej interakcji z serwerem i weryfikacji jej wyniku.
- **TODO:** 6.7, 7.2, 4.10.

### 16. Design

- **Warunek akceptacji:** Zatwierdzony prototyp obejmuje minimum pięć istotnych ekranów w wariancie mobilnym i desktopowym, a wdrożony interfejs stosuje spójne elementy i stany zgodnie z PROJECT i TODO.
- **Weryfikacja:** Ocenić prototyp z użytkownikiem i porównać z działającymi widokami, w tym stanami pustymi, błędami oraz uprawnieniami.
- **Dowód:** Istnieje [widok Odkrywaj](../templates/home.php), [wspólny layout](../templates/layouts/main.php), [tokeny Sahara Dark](../public/assets/css/tokens.css) i [arkusz CSS](../public/assets/css/style.css). W 2.1 zastosowano paletę, typografię, odstępy i zaokrąglenia do istniejących widoków; [opis](../README.md#tokeny-css-i-typografia). W 2.2 dodano [wspólne reguły komponentów](../public/assets/css/components.css) i szablony PHP; istniejące widoki używają tych samych przycisków i kart. Kontrakty i ograniczenia opisuje [README — Komponenty interfejsu](../README.md#komponenty-interfejsu), a kontrolę mobilną i desktopową [wyniki](../README.md#weryfikacja-konfiguracji). TODO 0.5 ma status `[?]`, więc nie uznajemy kompletnego prototypu za zatwierdzony. Docelowo: odnośnik do zaakceptowanych widoków i porównanie z implementacją; PDF nie jest obecnie wymagany przez 0.5.
- **Aktualizacja 2.3 — 2026-12-05:** Ówczesne podglądy stron współdzieliły Sahara Dark i nawigację. Obejrzano Odkrywaj, bibliotekę, O świecie, ustawienia świata i logowanie przy 390 oraz 1440 px; [wyniki](../README.md#weryfikacja-konfiguracji). Nie zamyka to oceny i zatwierdzenia prototypu w 0.5.
- **Zakres 2.6.** [Zasady prezentacji stanów](../PROJECT.md#stany-interfejsu--26) dotyczą m.in. pustej [biblioteki](../templates/library/index.php) i komunikatów w [ustawieniach konta](../templates/account/overview.php). Wycofano statyczną galerię przykładów.
- **TODO:** 0.5, 2.1–2.3, 2.6, 12.3, 12.8.

### 17. Responsywność

- **Warunek akceptacji:** Istotne widoki aplikacji działają na telefonie, tablecie i desktopie bez utraty treści i funkcji; grafy mają użyteczną alternatywę listową.
- **Weryfikacja:** Sprawdzić minimum pięć istotnych widoków na małych i dużych ekranach, długie treści, formularze, nawigację oraz graf/listę.
- **Dowód:** Istnieją [reguły responsywne CSS](../public/assets/css/style.css). 17 listopada 2026 po migracji do layoutu sprawdzono stronę startową w Edge przy 320, 390, 768, 1024 i 1440 px. 27 listopada 2026 dodatkowo sprawdzono strony błędów 400, 404 i 405 przy 320, 390, 768 i 1440 px bez poziomego przewijania oraz obejrzano zrzuty 390 i 1440 px; [wyniki](../README.md#weryfikacja-konfiguracji). Nie dowodzi to responsywności przyszłej aplikacji. Docelowo: wyniki i zrzuty istotnych widoków jej procesów.
- **Aktualizacja 2.3 — 2026-12-05:** Sprawdzono stronę główną, 12 podglądów i 404 przy 320, 390, 768 i 1440 px (56 widoków), menu na granicy 1100/1101 px oraz osiem widoków bez JS. Potwierdzono brak poziomego przewijania dokumentu, klawiaturę, fokus i widoczność aktywnej zakładki świata; [wyniki](../README.md#weryfikacja-konfiguracji). Nie sprawdzono jeszcze przyszłych działających procesów ani interaktywnego grafu.
- **TODO:** 2.3, 2.7, 7.7, 12.3, 12.8.

### 18. Tryb dark/light mode

- **Warunek akceptacji:** Działają oba motywy, przełączanie przez data-theme, zapamiętanie wyboru i uwzględnienie preferencji systemowej; wybrany motyw jest ustawiany przed renderowaniem.
- **Weryfikacja:** Sprawdzić oba motywy, odświeżenie, przejścia między stronami, pierwszy odczyt preferencji systemowej i czytelność stanów interfejsu.
- **Dowód:** [Tokeny CSS](../public/assets/css/tokens.css) definiują oba motywy Sahara i `color-scheme`. [theme.js](../public/assets/js/theme.js), dołączony przez [layout](../templates/layouts/main.php) przed CSS, ustawia `data-theme` z poprawnej wartości `worldgraph.theme` lub preferencji systemowej. [Nagłówek](../templates/partials/header.php) zawiera natywny przełącznik z `aria-pressed`. 9 grudnia 2026 na gałęzi `Interface`, baza `7d1ea87` + zmiany robocze 2.4, w headless Edge przez CDP przeszły 112 kombinacji widok/motyw/szerokość i 16 bez JS. Potwierdzono wybór przed arkuszami, odświeżenie, przejścia między stronami, system jasny/ciemny, pierwszeństwo wyboru użytkownika, błędny zapis, odmowę odczytu i zapisu oraz natywne Tab, Enter, spację, fokus i dostępną nazwę kontrolki. Testy integracji zaliczyły 42 scenariusze kontrolerów i 74 HTTP. [Instrukcja](../README.md#motywy-sahara--jasny-i-ciemny) i [datowane wyniki](../README.md#weryfikacja-konfiguracji) pozwalają powtórzyć sprawdzenie. Zakres obejmuje istniejący interfejs w Edge z emulacją preferencji systemowej; nie obejmuje innych przeglądarek, przyszłych modułów ani pełnego audytu WCAG.
- **TODO:** 2.4, 2.7, 12.4.

### 19. Zgodność z WCAG

- **Warunek akceptacji:** Po potwierdzeniu wymaganej wersji, poziomu i zakresu WCAG istotne przepływy spełniają uzgodnione kryteria. Robocze kontrole projektu obejmują klawiaturę, fokus, etykiety, kontrast, powiększenie i alternatywę dla grafu; nie są same w sobie deklaracją pełnej zgodności.
- **Weryfikacja:** Wykonać audyt według potwierdzonego zakresu, łącząc sprawdzenia ręczne z odpowiednimi narzędziami; zapisać wyniki, ograniczenia i poprawki.
- **Dowód:** [Layout](../templates/layouts/main.php) zawiera skip-link, [widok](../templates/home.php) ukrywa dekoracyjne SVG przed czytnikami ekranu, a [CSS](../public/assets/css/style.css) fokus i reduced-motion. Po migracji sprawdzono w Edge widoczny fokus oraz przejście klawiaturą do treści. 27 listopada 2026 sprawdzono też fokus, skip-link i aktywację odnośnika powrotu na stronach błędów przy szerokościach 390 i 1440 px; [wyniki](../README.md#weryfikacja-konfiguracji). Nie przeprowadzono pełnego audytu WCAG. Do uzupełnienia: wymagany poziom/wersja oraz raport z datą, zakresem i wynikami.
- **Kontrola obecnego interfejsu — 2026-12-11:** W ramach 2.7 sprawdzono PL/EN, oba motywy, klawiaturę i fokus, powiązania etykiet, 62 pary kontrastu, natywny zoom 200% oraz długie treści. Naprawiono przepełnienie tekstów i częściowo ukrytą zakładkę wskazaną klawiaturą; dostępne nazwy PL/EN zawierają widoczne skróty. Przeszło 266 scenariuszy PHP/HTTP, 224 kombinacje zwykłych widoków i 112 przy zoomie 200%. [Raport](../README.md#weryfikacja-konfiguracji) dotyczy obecnych ekranów w Edge z emulacją szerokości, bez próby na fizycznym telefonie i bez testu czytnika ekranu. Nie zastępuje formalnej oceny całej aplikacji z 12.4 ani sprawdzenia przyszłego grafu i procesów formularzy.
- **TODO:** 2.7, 7.7, 12.4.

### 20. Logowanie

- **Warunek akceptacji:** Poprawne dane logują użytkownika, błędne są odrzucane z bezpiecznym komunikatem, a hasła są weryfikowane na podstawie bezpiecznych skrótów. Powrót po logowaniu prowadzi tylko do dozwolonego adresu wewnętrznego.
- **Weryfikacja:** Sprawdzić poprawne i błędne dane, nieistniejące konto, powrót do chronionej strony oraz bezpieczne komunikaty bez ujawniania haseł i szczegółów serwera. Po potwierdzeniu adresu sprawdzić logowanie, a po resecie hasła sprawdzić przyjęcie nowego i odrzucenie starego hasła.
- **Dowód.** [Formularz logowania](../templates/auth/login-form.php) i [LoginService](../src/Service/LoginService.php) obsługują konta z rejestracji oraz dane demo. [Test HTTP](../tests/Integration/LoginHttpTest.php) sprawdza m.in. neutralny komunikat, CSRF, zachowanie spacji w haśle, dozwolony powrót przez rejestrację oraz odrzucenie obcych celów. [Wyniki z 26 grudnia 2026](../README.md#weryfikacja-konfiguracji) nie obejmują potwierdzenia adresu ani resetu hasła.
- **Aktualizacja 3.10.** [Test rejestracji](../tests/Integration/RegistrationHttpTest.php) sprawdza logowanie po ponownym zgłoszeniu tego samego adresu. Serwer odrzuca hasło z drugiego zgłoszenia, a pierwotne hasło pozwala otworzyć ustawienia właściwego konta.
- **Aktualizacja 3.13–3.14.** [Test migracji](../tests/Integration/EmailVerificationRepositoryTest.php) sprawdza odebranie dostępu zwykłym kontom do czasu potwierdzenia i wyjątek dla kont demo. [Test HTTP](../tests/Integration/EmailVerificationHttpTest.php) obejmuje weryfikację, samodzielne logowanie i powrót na poprzednią chronioną stronę.
- **Aktualizacja 3.15.** [Test resetu](../tests/Integration/PasswordResetHttpTest.php) sprawdza ręczne logowanie nowym hasłem, odrzucenie starego hasła oraz utratę dostępu na dwóch wcześniej zalogowanych urządzeniach.
- **Weryfikacja 3.16, 2026-12-30.** Na podstawie `2d74d89` ze zmianami roboczymi w lokalnym Docker Compose [testy HTTP](../README.md#testy-końcowe-kont--316) potwierdziły logowanie po weryfikacji adresu i po resecie, odrzucenie błędnego i starego hasła, neutralną odmowę dla nieznanego konta oraz powrót tylko do dozwolonego widoku. [Rejestracja](../tests/Integration/RegistrationHttpTest.php) i [reset](../tests/Integration/PasswordResetHttpTest.php) sprawdziły skróty Argon2id w PostgreSQL. [Wyniki i środowisko](../README.md#weryfikacja-konfiguracji) dotyczą kont lokalnych.
- **TODO:** 3.4–3.6, 3.10, 3.13–3.16.

### 21. Sesja użytkownika

- **Warunek akceptacji:** Sesja utrzymuje tożsamość po logowaniu, identyfikator jest regenerowany, cookie ma odpowiednie ustawienia, a aktualne prawa do świata nie są zastępowane nieaktualną rolą z sesji.
- **Weryfikacja:** Sprawdzić zmianę identyfikatora po logowaniu, zachowanie między żądaniami, ustawienia cookie i utratę uprawnień po zmianie roli lub wylogowaniu, bez publikowania wartości cookie.
- **Dowód.** [Test sesji](../tests/Unit/SessionTest.php) sprawdza wygaśnięcie po 2 godzinach bezczynności i 24 godzinach od logowania oraz ustawienia cookie przy symulowanym HTTPS. [Test HTTP](../tests/Integration/LoginHttpTest.php) potwierdza zmianę identyfikatora i CSRF, utrzymanie tożsamości oraz izolację sesji. Zmiany uprawnień wymagają wdrożenia członkostw w światach.
- **Aktualizacja 3.8.** [Test ustawień](../tests/Integration/AccountSettingsHttpTest.php) potwierdza odnowienie bieżącej sesji i CSRF po zmianie hasła, odrzucenie zapisu z drugiej sesji oraz zachowanie dostępu innego konta.
- **Aktualizacja 3.10.** [Test HTTP](../tests/Integration/LoginHttpTest.php) potwierdza, że po wylogowaniu poprzednie cookie i token CSRF nie przywracają dostępu, a druga sesja tego samego konta pozostaje aktywna.
- **TODO:** 3.4–3.8, 3.10, 4.8, 4.15.

### 22. Uprawnienia użytkowników

- **Warunek akceptacji:** Backend egzekwuje aktualne prawa obszar–operacja, prywatność, dostęp do kontekstu i izolację świata przy każdym żądaniu, także dla grafów, komentarzy, ilustracji i historii; brak zezwolenia oznacza odmowę.
- **Weryfikacja:** Wykonać scenariusze dozwolonych i zabronionych operacji, bezpośrednie żądania oraz zmianę/odebranie praw, w tym Custom i trzy poziomy prywatności. Sprawdzić brak dostępu do danych innego świata.
- **Dowód:** Istnieją [zatwierdzone zasady](../PROJECT.md#role-prywatność-i-uprawnienia--ustalenia-07), lecz brak autoryzacji aplikacji. Docelowo: implementacja i wyniki scenariuszy dla danych bieżących oraz historycznych.
- **TODO:** 4.6, 4.8, 4.11–4.12, 4.15, 5.8, 6.6, 8.4–8.6, 9.10.

### 23. Role użytkowników

- **Warunek akceptacji:** W świecie działa dokładnie jeden Twórca, zero lub więcej Właścicieli, Redaktor, Czytelnik i Custom. Tylko Twórca nadaje owner, usuwa świat i przekazuje rolę Twórcy; transfer jest atomowy. Gość nie jest członkostwem.
- **Weryfikacja:** Sprawdzić oddzielne konta i role w różnych światach, ochronę Twórcy, nadanie owner, transfer do istniejącego Właściciela oraz próby samodzielnego zwiększania praw.
- **Dowód:** Istnieje [model ról](../PROJECT.md#role-w-świecie), bez zapisu członkostwa i działających operacji. Docelowo: kod i wyniki scenariuszy zgodne z aktualną macierzą.
- **TODO:** 4.1–4.2, 4.6, 4.8, 4.12–4.13, 12.1.

### 24. Wylogowywanie

- **Warunek akceptacji:** Wylogowanie unieważnia sesję i cookie, prowadzi do Odkrywaj oraz odbiera dostęp wymagający zalogowania; publiczny odczyt nadal wynika z prywatności świata.
- **Weryfikacja:** Po wylogowaniu ponowić chronione żądanie i próbę zapisu, także z wcześniej otwartą stroną; sprawdzić zakończenie sesji bez ujawniania identyfikatorów.
- **Dowód.** [Wylogowanie](../src/Controller/AuthController.php) wymaga POST i CSRF. [Test HTTP](../tests/Integration/LoginHttpTest.php) sprawdza wygaśnięcie cookie, przekierowanie do `/`, odmowę ponownego użycia sesji i dalsze działanie drugiej sesji konta. [Wyniki](../README.md#weryfikacja-konfiguracji) obejmują również powrót w przeglądarce.
- **Aktualizacja 3.10.** [Próby zapisu po wylogowaniu](../README.md#testy-logowania-i-wylogowania--310) potwierdzają przekierowanie do logowania i brak zmian w bazie po wysłaniu wcześniej otwartych formularzy profilu i hasła. Po wdrożeniu światów trzeba osobno sprawdzić publiczny odczyt świata oraz odmowę zmiany jego danych po wylogowaniu.
- **Aktualizacja 3.16.** [Test weryfikacji adresu](../tests/Integration/EmailVerificationHttpTest.php) prowadzi to samo konto od rejestracji do wylogowania. Ponowne otwarcie ustawień z poprzednim cookie zwróciło 303 do logowania.
- **TODO:** 3.7, 3.10, 3.16, 12.1.

### 25. Widoki, wyzwalacze, funkcje lub transakcje

- **Warunek akceptacji:** Mechanizm z wymienionego w kryterium zestawu jest używany w rzeczywistym przypadku użycia. W WorldGraph planowane transakcje obejmują m.in. utworzenie świata z Twórcą i historią oraz zapis kompletu zmian wydarzenia.
- **Weryfikacja:** Sprawdzić pomyślny zapis i błąd w trakcie operacji: wynik jest kompletny albo zmiana jest wycofana, a historia nie gubi części operacji. Dla plików ocenić również kontrolę publikacji, poza samą transakcją SQL.
- **Dowód 3.16.** [Rejestracja](../src/Service/RegistrationService.php) zapisuje konto i token we wspólnej transakcji. Przy błędzie zapisu tokenu [test rejestracji](../tests/Integration/RegistrationHttpTest.php) potwierdził brak nowego konta. [Reset hasła](../src/Service/PasswordResetService.php) łączy zużycie tokenu i zmianę hasła. Po wymuszonym błędzie zapisu [test resetu](../tests/Integration/PasswordResetHttpTest.php) potwierdził zachowanie poprzednich danych i możliwość ponowienia operacji tym samym linkiem. [Wyniki](../README.md#weryfikacja-konfiguracji) dotyczą modułu kont.
- **TODO:** 3.13, 3.15–3.16, 4.2, 4.9–4.10, 4.13, 5.8, 9.3.

### 26. Akcje na referencjach

- **Warunek akceptacji:** Referencje i reguły ich aktualizacji lub usuwania odpowiadają zatwierdzonemu modelowi; nie powstają niedozwolone powiązania światów ani fizyczne kaskady niszczące zachowaną historię. Wycofanie karty usuwa bieżące powiązania z obu końców bez usuwania innych kart i wydarzeń.
- **Weryfikacja:** Sprawdzić nieistniejące referencje, próbę połączenia światów oraz wycofanie karty, relacji i wydarzenia; porównać stan bieżący i zachowane wersje. Oddzielić działanie ograniczeń SQL od logicznego wycofania przez aplikację.
- **Dowód:** Jest [zatwierdzona polityka usuwania](../PROJECT.md#usuwanie-bieżącej-treści-i-zachowanie-historii). [Pierwsza migracja](../database/migrations/0001_create_users.sql) chroni referencję do konta demo przez `ON DELETE RESTRICT`. [Test](../tests/Integration/SeedTest.php) potwierdził odrzucenie próby usunięcia. Brakuje jeszcze referencji w danych światów. Do ich oceny potrzebne będą ograniczenia bazy, kod operacji i wyniki scenariuszy.
- **TODO:** 0.8, 4.7, 5.6, 5.10, 6.5–6.6, 6.8, 9.2–9.3.

### 27. Security Bingo

- **Warunek akceptacji:** Każda pozycja właściwej karty Security Bingo ma odpowiednią implementację i dowód. Zakres trzeba porównać z materiałem prowadzącego; przykładowe zabezpieczenia projektu nie są samodzielnie odtworzoną oficjalną kartą.
- **Weryfikacja:** Po uzyskaniu karty przypisać jej punkty do kodu i testów. Sprawdzić właściwe dla projektu przypadki, m.in. autoryzację, izolację, CSRF, XSS, SQL Injection, sesje, Markdown i uploady. Dla kont sprawdzić jednorazowość, przeznaczenie i ważność tokenów, limity wysyłki, neutralne odpowiedzi i brak sekretów w logach.
- **Dowód:** Istnieją [reguły bezpieczeństwa pracy](../AGENTS.md), ochrona plików w [Nginx](../docker/nginx/default.conf) oraz [obsługa błędów aplikacji](../public/index.php) z ogólnym komunikatem 500 i [konfiguracją ukrywającą diagnostykę PHP](../docker/php/conf.d/errors.ini). Zakres i weryfikację opisują [README — Błędy i logi](../README.md#błędy-i-logi). Brak źródłowej karty Bingo i kompletnego raportu. Do uzupełnienia: karta oraz przypisanie implementacji i dowodów jej punktom; te zabezpieczenia nie potwierdzają całego kryterium.
- **Aktualizacja 3.4.** [Test rejestracji](../tests/Integration/RegistrationHttpTest.php) sprawdza odrzucenie obcego lub brakującego tokenu CSRF, kodowanie danych formularza, bezpieczną obsługę duplikatu i weryfikację skrótu Argon2id.
- **Aktualizacja 3.9.** [Weryfikacja pięciu formularzy konta](../README.md#ochrona-formularzy-konta--39) obejmuje odrzucenie nieprawidłowego tokenu CSRF, zachowanie danych i sesji po odmowie oraz kodowanie tekstu i atrybutów HTML. Pełna ocena wymaga karty prowadzącego.
- **Aktualizacja 3.12.** [Test serwisu](../tests/Unit/MailServiceTest.php) sprawdza odrzucanie niepoprawnych nagłówków, ukrycie treści wiadomości w diagnostyce obiektu i brak szczegółów transportu na wyjściu przy błędzie.
- **Aktualizacja 3.13–3.14.** [Testy tokenów i blokad](../tests/Integration/EmailVerificationRepositoryTest.php) oraz [scenariusze HTTP](../tests/Integration/EmailVerificationHttpTest.php) obejmują jednorazowość, wygaśnięcie, CSRF, izolację sesji, limity ponownych wysyłek i neutralne komunikaty. [Kontrola logów](../README.md#weryfikacja-konfiguracji) objęła Nginx i PHP-FPM.
- **Aktualizacja 3.15.** [Testy tokenów resetujących](../tests/Integration/PasswordResetRepositoryTest.php) sprawdzają termin ważności, rozdzielenie przeznaczeń, ograniczenia wysyłki, współbieżność i unieważnienie linków po zmianie hasła. [Kontrola logów](../README.md#weryfikacja-konfiguracji) objęła również trasę resetu.
- **Aktualizacja 3.16.** [Testy HTTP](../README.md#testy-końcowe-kont--316) potwierdziły odrzucenie zamienionych, błędnych, wygasłych i wykorzystanych linków oraz neutralne odpowiedzi po przekroczeniu limitu. [Próba przez Nginx](../README.md#weryfikacja-konfiguracji) potwierdziła brak znacznika testowego w odpowiedziach oraz logach Nginx i PHP-FPM dla obu tras.
- **TODO:** 3.9, 3.12–3.16, 4.8, 5.7–5.8, 5.12, 6.6–6.8, 8.6, 12.2, 12.9.

### 28. Brak replikacji kodu

- **Warunek akceptacji:** Powtarzalna nawigacja, renderowanie, walidacja i operacje mają wspólne miejsca odpowiednie dla warstw; nie ma niezależnych kopii tej samej reguły ani osobnych kopii kart dla każdego grafu.
- **Weryfikacja:** Przejrzeć zmienione moduły i prześledzić wspólny fragment używany w kilku widokach lub operacjach, bez budowania abstrakcji na zapas.
- **Dowód:** [BaseController::render()](../src/Controller/BaseController.php) jest wspólnym miejscem wyboru, walidacji i buforowanego wykonania widoku oraz opcjonalnego layoutu; korzystają z niego [HomeController](../src/Controller/HomeController.php) i [ErrorController](../src/Controller/ErrorController.php). [Treść home.php](../templates/home.php) jest składana ze [wspólnym layoutem](../templates/layouts/main.php) oraz fragmentami [nagłówka](../templates/partials/header.php), [nawigacji](../templates/partials/navigation.php) i [stopki](../templates/partials/footer.php). Dawny plik HTML został zastąpiony szablonami, a jego adres wskazuje ten sam kontroler. [ComponentRenderer](../src/Core/View/ComponentRenderer.php) współdzieli [przycisk](../templates/components/button.php) między stroną główną i błędami oraz [kartę](../templates/components/card.php) między Odkrywaj i biblioteką; [opis](../README.md#komponenty-interfejsu). Brak pozostałych modułów i dowodu współdzielenia ich reguł oraz operacji. Infrastruktura nie potwierdza całego kryterium.
- **Aktualizacja 3.9.** [AuthController](../src/Controller/AuthController.php) i [AccountController](../src/Controller/AccountController.php) korzystają ze wspólnego [CsrfToken](../src/Security/CsrfToken.php). [Formularze](../templates/auth/fields.php) i [ustawienia konta](../templates/account/overview.php) współdzielą [komponent pola](../templates/components/form-field.php), który koduje wartości.
- **TODO:** 1.5–1.8, 2.2–2.3, 12.13; przegląd kolejnych modułów.

### 29. Czystość i przejrzystość kodu

- **Warunek akceptacji:** Kod ma jasne odpowiedzialności i nazwy, typowanie PHP, parametryzowane zapytania oraz kontrolowaną obsługę błędów, zgodnie z AGENTS. Opis dokumentacji odpowiada działającemu kodowi.
- **Weryfikacja:** Wykonać przegląd zmienionych modułów, kontrolę składni i odpowiednie testy; sprawdzić diff pod kątem niezwiązanych zmian i sekretów.
- **Dowód:** Istnieją [widok](../templates/home.php), [layout](../templates/layouts/main.php), [CSS](../public/assets/css/style.css), instrukcje pracy oraz typowane [router](../src/Core/Http/Router.php) i [kontrolery](../src/Controller/BaseController.php) z osobną [konfiguracją tras](../config/routes.php). `HomeController` wybiera widok i layout; `BaseController` sprawdza nazwy i rzeczywiste ścieżki w stałym katalogu `templates/`, przekazuje dane jako tablicę `$data` w odizolowanym zakresie i buforuje wynik obu szablonów. Punkt wejścia obsługuje również przechwycone wyjątki, usuwa częściową odpowiedź i korzysta z kontrolera błędów lub stałego komunikatu awaryjnego. Zakres weryfikacji opisują [README — Routing](../README.md#routing) i [README — Kontrolery i widoki](../README.md#kontrolery-i-widoki) oraz [Błędy i logi](../README.md#błędy-i-logi). Przegląd i sprawdzenia kolejnych modułów należy wykonywać wraz z ich implementacją.
- **Aktualizacja 3.9.** Przegląd siedmiu zapytań [UserRepository](../src/Repository/UserRepository.php) potwierdził parametryzację wartości. [Test połączenia](../tests/Integration/DatabaseConnectionTest.php) sprawdza natywne przygotowanie zapytań PDO, a [test repozytorium](../tests/Integration/UserRepositoryTest.php) potwierdza zachowanie znaków specjalnych po zmianie nazwy i brak zmian na drugim koncie.
- **TODO:** 0.9, 1.1–1.9, 12.13; weryfikacja na bieżąco.

### 30. Tłumaczenia

- **Warunek akceptacji:** Interfejs PL/EN obejmuje nawigację, formularze, walidację i komunikaty błędów; wybór języka zachowuje się spójnie między stronami. Nie wymaga automatycznego tłumaczenia autorskiej treści świata.
- **Weryfikacja:** Przejść istotne przepływy w obu językach, także błędne dane i puste stany; sprawdzić brak brakujących kluczy i problemów z dłuższymi etykietami.
- **Dowód:** Istnieją słowniki [PL](../resources/lang/pl.php) i [EN](../resources/lang/en.php), z tym samym zestawem kluczy, [Translator](../src/Core/I18n/Translator.php), [wybór języka](../src/Core/I18n/LanguagePreference.php) oraz [layout](../templates/layouts/main.php) z dynamicznym `lang`. Nagłówek udostępnia PL/EN bez konta i JS. Poprawne query `lang` ma pierwszeństwo przed cookie, a domyślny język to PL; jawny język jest zachowany w lokalnych linkach. Tłumaczone są metadane, teksty interfejsu, etykiety, opisy dostępności i błędy 400/404/405/500; awaryjny tekst 500 pozostaje samodzielny i dwujęzyczny. Nazwy i treści świata nie są tłumaczone. Klucz `validation.required` i test przekazania zakodowanego błędu do pola przygotowują prezentację walidacji, bez reguł biznesowych. 9 grudnia 2026 na bazie `d1fe900` + zmiany robocze 2.5 przeszło 18 scenariuszy [TranslationTest](../tests/Unit/TranslationTest.php), 42 kontrolerów bez pominięć, 27 podglądów, 33 komponentów, 22 routera, 99 HTTP i 19 odizolowanych awarii — łącznie 260. [Opis i polecenia](../README.md#tłumaczenia-plen) obejmują kompletność słowników, interpolację i kodowanie, niedozwolony język, preferencję query/cookie, odpowiedzi obu języków oraz awarię katalogu/autoloadera. W 3.4 [test rejestracji](../tests/Integration/RegistrationHttpTest.php) potwierdził formularz i walidację w obu językach. Pozostałe moduły wymagają osobnych kontroli.
- **TODO:** 2.5, 3.13–3.16, 12.5.

### 31. Testy jednostkowe

- **Warunek akceptacji:** Istnieją izolowane testy rzeczywistych reguł domenowych, obejmujące przypadki poprawne, błędne i graniczne. Są powtarzalne i nie opierają wyniku na danych użytkownika.
- **Weryfikacja:** Uruchomić udokumentowane polecenie testów i zachować wynik; sprawdzić, jakie zachowanie badają i czy odróżniają błąd od poprawnej realizacji.
- **Dowód:** Istnieją samodzielne skrypty testów [routera](../tests/Unit/RouterTest.php), [kontrolera/renderowania](../tests/Unit/ControllerTest.php) i [komponentów](../tests/Unit/ComponentTest.php), uruchamiane przez PHP CLI bez nowego frameworka. Polecenia i zakres opisują [README — Routing](../README.md#routing), [Kontrolery i widoki](../README.md#kontrolery-i-widoki) oraz [Komponenty interfejsu](../README.md#komponenty-interfejsu), a datowane wyniki [README — Weryfikacja konfiguracji](../README.md#weryfikacja-konfiguracji). 27 listopada 2026 po dodaniu obsługi błędów przeszły 22 scenariusze routera i 40 scenariuszy kontrolera/renderowania bez pominięć. W 2.2, 5 grudnia 2026, przeszły 33 scenariusze komponentów obejmujące kontrakty, kodowanie, semantykę pól, zagnieżdżanie i zachowanie buforów; regresja nadal zaliczyła 40 scenariuszy kontrolera. W 3.3 [UserTest](../tests/Unit/UserTest.php) zaliczył 11 izolowanych scenariuszy poprawnych, błędnych i granicznych dla ID, adresu i nazwy. [Polecenia](../README.md#sprawdzenie-kont-i-migracji) rozdzielają test modelu od integracji z PostgreSQL. Reguły światów pozostają do przetestowania wraz z ich wdrożeniem.
- **Aktualizacja 2.3 — 2026-12-05:** Przeszło także 27 scenariuszy ówczesnych podglądów, z regresją kontrolerów, komponentów i routera. [Wyniki historyczne](../README.md#weryfikacja-konfiguracji) dotyczą prezentacji i infrastruktury, więc nie zamykają kryterium testów domenowych.
- **Aktualizacja 3.4.** [Test reguł hasła](../tests/Unit/PasswordPolicyTest.php) obejmuje osiem scenariuszy, w tym długości graniczne, spacje, wielobajtowe znaki i błędne UTF-8.
- **Aktualizacja 3.16.** [Test tokenu konta](../tests/Unit/AccountTokenTest.php) sprawdził format, odtworzenie skrótu z linku, odrzucenie błędnych typów, długości i znaków oraz ukrycie wartości w diagnostyce. Termin ważności i jednorazowe wykorzystanie sprawdzają osobne [testy integracyjne](../README.md#testy-końcowe-kont--316).
- **TODO:** 3.16, 10.4, 12.12. Testy reguł powstają wraz z implementacją modułów.

### 32. CRON

- **Warunek akceptacji:** Zadanie usuwające wygasłe zaproszenia wykonuje się zgodnie z udokumentowanym harmonogramem, jest idempotentne i zapisuje bezpieczny wynik; nie czyści zachowanej historii świata ani plików.
- **Weryfikacja:** Sprawdzić uruchomienie ręczne, ponowne uruchomienie i rzeczywiste wywołanie przez harmonogram na danych testowych.
- **Dowód:** Brak skryptu i harmonogramu. Docelowo: kod, konfiguracja harmonogramu oraz wyniki wykonania z czasem; samo ręczne uruchomienie nie potwierdza harmonogramu.
- **TODO:** 11.5–11.7, 12.9.

### 33. PHP Mailer

- **Warunek akceptacji:** PHP wysyła wiadomości do potwierdzenia adresu i resetu hasła przez [wspólny serwis pocztowy](../ARCHITECTURE.md#poczta-i-tokeny-konta). Błędy transportu nie ujawniają sekretów ani nie powodują utraty danych. Dopuszczalna jest dowolna biblioteka pocztowa PHP.
- **Weryfikacja:** W etapie 3 odebrać w Mailpit wiadomości weryfikacyjne, w tym ponownie wysłaną, oraz wiadomość do resetu hasła. Sprawdzić działanie linków, awarię SMTP i ponowienie próby. W etapie 11 powtórzyć test wysyłki dla zaproszenia do świata.
- **Dowód 3.11.** [Próba SMTP z PHP](../README.md#lokalna-poczta-smtp-i-mailpit--311) potwierdziła dostarczenie wiadomości do lokalnego Mailpit. [Wyniki](../README.md#weryfikacja-konfiguracji) obejmują porównanie treści i adresów przez API.
- **Dowód 3.12.** [MailService](../src/Service/MailService.php) korzysta z [transportu PHPMailer](../src/Core/Mail/PhpMailerTransport.php). [Test integracyjny](../tests/Integration/MailServiceTest.php) potwierdził bezpieczny wynik błędu konfiguracji i połączenia, ponowienie wysyłki oraz odbiór tekstu i HTML przez Mailpit. [Wyniki](../README.md#weryfikacja-konfiguracji) dotyczą serwisu.
- **Dowód 3.13–3.14.** [Test HTTP z Mailpit](../tests/Integration/EmailVerificationHttpTest.php) potwierdził odbiór wiadomości z linkiem po rejestracji i ponowieniu, działanie linków oraz zachowanie konta i hasła po awarii SMTP. [Instrukcja i wyniki](../README.md#potwierdzenie-adresu-i-ponowna-wysyłka--313314) dotyczą lokalnej skrzynki.
- **Dowód 3.15.** [Test HTTP z Mailpit](../tests/Integration/PasswordResetHttpTest.php) potwierdził odbiór linku, powiadomienie po zapisie bez hasła i tokenu, zachowanie danych podczas awarii SMTP i wycofanie zużycia linku przy nieudanej aktualizacji hasła. [Instrukcja](../README.md#reset-zapomnianego-hasła--315) opisuje lokalne odzyskiwanie dostępu.
- **Dowód 3.16.** [Oba testy HTTP](../README.md#testy-końcowe-kont--316) porównały liczbę tokenów w PostgreSQL z wiadomościami w Mailpit. Próby zakończone błędem SMTP wliczały się do limitu. Szósta próba nie wystawiła linku, a po zwolnieniu miejsca wiadomość dotarła. [Wyniki](../README.md#weryfikacja-konfiguracji) obejmują wyłącznie lokalny transport poczty.
- **TODO:** 3.11–3.16, 11.1–11.4, 11.7, 12.9.

### 34. Upload zdjęcia

- **Warunek akceptacji:** Upload ilustracji i okładki sprawdza rozmiar, rzeczywisty MIME i dozwolone rozszerzenie, nadaje bezpieczną unikalną nazwę oraz respektuje świat i uprawnienia. Podmiana lub wycofanie zachowuje historyczne bajty pliku.
- **Weryfikacja:** Sprawdzić poprawny plik, niedozwolony typ, przekroczenie limitu, brak uprawnień, dostęp bezpośrednim adresem oraz podmianę i awarię zapisu wraz z historią.
- **Dowód:** Brak kodu uploadu i jego testów; sam katalog storage/uploads nie jest dowodem. Docelowo: formularz, walidacja serwerowa i wyniki scenariuszy dla bieżących oraz historycznych plików.
- **TODO:** 5.7–5.10, 8.6.

### 35. Zmienne w .env lub Key Vault

- **Warunek akceptacji:** Konfiguracja i sekrety są dostarczane przez środowisko lub uzgodniony magazyn, bez wartości zaszytych w kodzie lub historii zmian świata. .env nie jest śledzony, a przykład konfiguracji nie zawiera prawdziwych sekretów.
- **Weryfikacja:** Sprawdzić nazwy wymaganych zmiennych i ich odczyt przez aplikację, działanie bez wymaganej konfiguracji oraz ignorowanie .env. Nie wyświetlać wartości sekretów ani nie nadpisywać istniejącego pliku.
- **Dowód:** Istnieją [.env.example](../.env.example), [odwołania do zmiennych w Compose](../compose.yaml) oraz [DatabaseConfig](../src/Core/Database/DatabaseConfig.php), odczytujący pięć `DB_*` ze środowiska procesu. W 3.1 sprawdzono wymagane wartości, typy, port, separację danych logowania od DSN, redakcję hasła w `var_dump` i błędy bez wartości konfiguracji; [wyniki](../README.md#weryfikacja-konfiguracji). `.env` pozostaje ignorowany, nie jest parsowany przez PHP ani zmieniany przez testy.
- **Aktualizacja 3.11.** [Testy SmtpConfig](../tests/Unit/SmtpConfigTest.php) sprawdzają odczyt zmiennych, brak wymaganych ustawień, nieprawidłowe wartości, opcjonalne uwierzytelnianie i ochronę poświadczeń w diagnostyce. W [próbie odbioru](../README.md#lokalna-poczta-smtp-i-mailpit--311) użyto wartości dostarczonych przez Compose bez modyfikacji istniejącego `.env`.
- **Aktualizacja 3.12.** [Test konfiguracji SMTP](../tests/Unit/SmtpConfigTest.php) potwierdził domyślny limit 5 sekund, odczyt `SMTP_TIMEOUT` z procesu i walidację zakresu 1–60 sekund.
- **TODO:** 3.1, 3.11–3.12, 3.16, 12.10.

### 36. Deploy

- **Warunek akceptacji:** Aplikacja działa pod udokumentowanym publicznym adresem, odpowiada uzgodnionej wersji main i ma właściwą konfigurację produkcyjną oraz trwały zapis danych i plików.
- **Weryfikacja:** Odtworzyć środowisko według README i sprawdzić kluczowe przepływy pod adresem wdrożenia, HTTP oraz zapis i trwałość danych.
- **Dowód:** Brak adresu i wyniku wdrożenia. Docelowo: adres aplikacji, identyfikator wdrożonej rewizji i wyniki scenariuszy. Lokalny adres localhost i adres repozytorium nie są dowodem deployu.
- **TODO:** 12.10–12.12.

## Źródła i kwestie do doprecyzowania

- Lista obejmuje 36 kryteriów z nazwami, numeracją i punktacją zachowanymi w tym dokumencie. Źródłem wymagań przedmiotu są [materiały prowadzącego](https://ii.pk.edu.pl/~awidlak/subject/16), uzupełnione [odnośnikami w TODO](../TODO.md#źródła). Przegląd dokumentacyjny z 2026-11-13 nie obejmował pełnego odczytu oficjalnej rubryki. Dlatego warunki akceptacji WorldGraph służą planowaniu i weryfikacji projektu, a nie ustalaniu własnych oficjalnych progów ani potwierdzeniu punktów.
- Przed oceną #11 potwierdzić dokładny próg złożoności bazy; przed #19 wersję, poziom i zakres WCAG; przed #27 właściwą kartę Security Bingo. Robocze warunki WorldGraph są jawnie oznaczone i nie zastępują tych materiałów.
- Zgodnie z informacją autora projektu z 29 grudnia 2026 prowadzący dopuszcza w [kryterium 33](#33-php-mailer) dowolną bibliotekę pocztową PHP. W WorldGraph wybrano [PHPMailer](../composer.json) ze względu na obsługę SMTP i wiadomości zawierających wersję tekstową oraz HTML.
- Dla grafów przyjęto [zewnętrzną bibliotekę JavaScript wyłącznie do wizualizacji i interakcji](../ARCHITECTURE.md#biblioteka-grafowa--ustalenia-011), z własnym modelem, backendem i integracją Fetch. Informację o zgodzie prowadzącego odnotowano na podstawie oświadczenia autora projektu z 2026-11-13, bez niezależnej weryfikacji tej zgody. Konkretna biblioteka nadal wymaga wyboru i sprawdzenia w TODO 7.1; samo dopuszczenie biblioteki nie potwierdza implementacji ani spełnienia kryterium JavaScript, Fetch lub grafów.
- Zakres produktu i aktualne role, prywatność, formaty, usuwanie oraz historia: [PROJECT.md](../PROJECT.md). Model i odpowiedzialności: [ARCHITECTURE.md](../ARCHITECTURE.md). Sposób pracy i weryfikacji: [AGENTS.md](../AGENTS.md).
