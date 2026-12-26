# ARCHITECTURE.md — WorldGraph

> Dokument planowanej architektury aplikacji. Dostępny jest punkt wejścia PHP, własny router, przekazywanie tras przez Nginx, kontrolery strony głównej, błędów i podglądów, wspólne renderowanie, layout z fragmentami nagłówka, nawigacji i stopki, komponenty interfejsu, responsywna nawigacja z JavaScript, konfiguracja i dostawca połączenia PDO oraz narzędzia migracji, repozytorium użytkowników i testy w lokalnym środowisku Docker Compose. Interfejs jest renderowany w PL/EN ze słowników PHP. Anonimowa strona główna i podglądy działają bez PDO. Obsługa kont obejmuje rejestrację, logowanie, sesję, dostęp do biblioteki i ustawień oraz wylogowanie.

## Spis treści

- [Zakładany stos](#zakładany-stos)
- [Biblioteka grafowa — ustalenia 0.11](#biblioteka-grafowa--ustalenia-011)
- [Planowany przepływ](#planowany-przepływ)
- [Komponenty interfejsu — 2.2](#komponenty-interfejsu--22)
- [Podglądy i nawigacja — 2.3](#podglądy-i-nawigacja--23)
- [Motywy interfejsu — 2.4](#motywy-interfejsu--24)
- [Tłumaczenia interfejsu — 2.5](#tłumaczenia-interfejsu--25)
- [Stany interfejsu — 2.6](#stany-interfejsu--26)
- [Połączenie PostgreSQL — 3.1](#połączenie-postgresql--31)
- [Migracje i dane demonstracyjne — 3.2](#migracje-i-dane-demonstracyjne--32)
- [Model i repozytorium konta — 3.3](#model-i-repozytorium-konta--33)
- [Rejestracja — 3.4](#rejestracja--34)
- [Logowanie i sesja — 3.5–3.7](#logowanie-i-sesja--3537)
- [Poczta i tokeny konta](#poczta-i-tokeny-konta)
- [Planowany model pojęciowy](#planowany-model-pojęciowy)
  - [Pojęcia](#pojęcia)
  - [Własność i członkostwo](#własność-i-członkostwo)
  - [Powiązania i liczności](#powiązania-i-liczności)
  - [Izolacja i wspólne dane](#izolacja-i-wspólne-dane)
  - [Zatwierdzone decyzje strukturalne — ustalenia 0.8](#zatwierdzone-decyzje-strukturalne--ustalenia-08)
  - [Egzekwowanie uprawnień — ustalenia 0.7](#egzekwowanie-uprawnień--ustalenia-07)
  - [Historia zmian i wersje w podstawowym MVP](#historia-zmian-i-wersje-w-podstawowym-mvp)
  - [Powiązanie z widokami MYRA i zakresem MVP](#powiązanie-z-widokami-myra-i-zakresem-mvp)
  - [Granice ustaleń 0.6–0.8](#granice-ustaleń-0608)
- [Zasady projektowe](#zasady-projektowe)
- [Status](#status)

## Zakładany stos
- PHP (backend obiektowy), PostgreSQL, HTML/CSS, JavaScript.
- Lokalne środowisko Docker Compose: Nginx → PHP 8.5-FPM (`pdo_pgsql`) → PostgreSQL 18.
- Zewnętrzna biblioteka JavaScript do wizualizacji grafu, z własnym modelem danych i backendem; konkretny wybór pozostaje w 7.1.

## Biblioteka grafowa — ustalenia 0.11

Przyjęto **zewnętrzną bibliotekę JavaScript do wizualizacji grafu z własnym modelem i backendem**. Biblioteka działa w przeglądarce i odpowiada za rysowanie, stylowanie, rozmieszczenie elementów oraz interakcje, takie jak zaznaczanie, przesuwanie i przybliżanie. Ten podział pozwala korzystać z gotowego mechanizmu prezentacji przy zachowaniu własnych reguł danych i dostępu. Nie wybrano pisania całego silnika wizualizacji od podstaw; model, backend PHP, SQL, routing, autoryzacja, CRUD, historia zmian i integracja przez Fetch pozostają kodem aplikacji.

Dopuszczalność użycia biblioteki na WdPAI zapisano 2026-11-13 na podstawie oświadczenia autora projektu, że prowadzący ją potwierdził. Źródłem tej informacji jest oświadczenie autora, a nie niezależna weryfikacja u prowadzącego. Decyzja określa dozwolony zakres biblioteki; żadna konkretna biblioteka nie została jeszcze wybrana ani zainstalowana.

Warunki wyboru i wdrożenia w etapie 7:

- Obsługa skierowanych i wzajemnych relacji oraz wielu osobnych wpisów wpływu A→B bez ich scalania. `same_as = 10` jest kodem rodzaju relacji, a nie wagą rysowania lub siłą połączenia.
- Wspólne dane kart i relacji dla widoków Relacje i Lokacje, osobne wpisy Influence dla Losu oraz wydarzenia i ich zależności dla grafu wydarzeń w etapie 9. Renderer nie tworzy kopii tych danych ani nowych reguł fabuły.
- Dane otrzymywane przez Fetch są filtrowane przez backend zgodnie z aktualnym światem i uprawnieniami. Filtrowanie lub ukrywanie elementów w bibliotece jest prezentacją, nie autoryzacją.
- Obsługa urządzeń mobilnych i zachowanie listowej alternatywy dla grafu, dostępnej z klawiatury. Sama biblioteka nie potwierdza spełnienia wymagań dostępności aplikacji.
- W 7.1 należy zapisać nazwę, wersję, źródło dystrybucji, warunki licencji, potrzebne zależności i ograniczenia wybranego rozwiązania. Dodatkowe rozszerzenia wymagają uzasadnienia rzeczywistą potrzebą modułu.

W 0.11 nie wybieramy konkretnej biblioteki, nie instalujemy zależności i nie dodajemy plików renderera. Decyzja dotyczy sposobu realizacji planowanego grafu; nie oznacza działającej implementacji ani zaliczenia kryteriów przedmiotu.

## Planowany przepływ
`Browser → Router → Controller → Service → Repository → PostgreSQL`

- `Controller`: przyjmowanie żądań HTTP i odpowiedzi.
- `Service`: przypadki użycia i autoryzacja operacji.
- `Repository`: pobieranie i zapisywanie danych.
- `Domain`: zasady dotyczące światów, encji, relacji, chronologii i spójności.
- `templates`: widoki HTML.
- `public/assets`: statyczne pliki frontendu.

W zadaniu 1.3 powstał `src/Core/Http/Router.php`, niezależny od superglobalnych zmiennych i wysyłania odpowiedzi. Rejestruje jawne metody oraz ścieżki statyczne lub regex, a wynik dopasowania zawiera funkcję obsługi, osobne parametry ścieżki i query oraz status i dozwolone metody. `public/index.php` odczytuje żądanie, korzysta z definicji w `config/routes.php`, ustawia status i wywołuje wybraną funkcję. Zasady dopasowania i polecenie testów opisuje [README — Routing](README.md#routing).

W 1.4 Nginx przekazuje `/` bezpośrednio do punktu wejścia, a dla pozostałych adresów najpierw obsługuje istniejące pliki i katalogi. Gdy ich brakuje, wykonuje wewnętrzne przekazanie do `index.php` z zachowaniem oryginalnego URI, query i metody HTTP. Dlatego np. `OPTIONS /` rozstrzyga router, a niezarejestrowana trasa bez pliku otrzymuje PHP-owe 404. Ochrona ukrytych ścieżek i sprawdzanie istnienia skryptu PHP pozostają po stronie Nginx. Integrację sprawdza `tests/Integration/RoutingHttpTest.php` bez dodatkowych bibliotek i publicznych tras testowych.

**Wspólne renderowanie PHP w bazowym kontrolerze** z zadań 1.5–1.7 korzysta z `src/Controller/BaseController.php` i `HomeController.php`. Wspólne miejsce wyboru, sprawdzania i buforowania szablonów ogranicza powtarzanie tej obsługi w kolejnych kontrolerach, a layout usuwa potrzebę kopiowania całego dokumentu HTML. Renderer stron pozostaje w `BaseController`; osobny `ComponentRenderer` obsługuje wyłącznie małe fragmenty interfejsu, bez zewnętrznego silnika szablonów.

Trasy strony głównej wskazują `HomeController::index()`, który przekazuje tytuł i opis oraz wywołuje wspólne `render('home', $data, 'layouts/main')`. Renderer bazowego kontrolera wybiera widok i opcjonalny layout wyłącznie z `templates/`, sprawdza obie nazwy i rzeczywiste ścieżki przed wykonaniem oraz przekazuje tablicę `$data` w izolowanym zakresie bez `extract()`. Layout otrzymuje osobno `$content` z treścią widoku. Wynik jest emitowany dopiero po poprawnym wykonaniu obu szablonów; renderer sprząta bufory po wyjątku. PHP szablonów pozostaje zaufanym kodem, a kodowanie niezaufanych danych w HTML jest ich odpowiedzialnością. `templates/layouts/main.php` koduje metadane, zawiera strukturę dokumentu i dołącza stałymi ścieżkami fragmenty z `templates/partials/`. `templates/home.php` zawiera dotychczasowe sekcje strony i graf SVG, bez odczytu dawnego pliku HTML. Obsługę przechwyconych awarii opisuje zakres 1.8. Szczegóły i testy: [README — Kontrolery i widoki](README.md#kontrolery-i-widoki).

**Obsługa błędów w punkcie wejścia ze wspólnym kontrolerem i widokiem** z zadania 1.8 wykorzystuje `ErrorController::show(int $status)` i `templates/errors/http.php` dla 400, 404, 405 oraz 500. Umieszczenie granicy obsługi wyjątków w `public/index.php` obejmuje autoloader, konfigurację tras i kontroler, bez wydzielania osobnej klasy obsługi żądań. Punkt wejścia buforuje wykonanie tych etapów. Wyniki routera bez funkcji obsługi trafiają do kontrolera błędów; 405 zachowuje `Allow`, a `HEAD` nie wysyła ciała. Przechwycony `Throwable` powoduje odrzucenie częściowego wyniku i nagłówków nieudanej odpowiedzi oraz 500 z `Cache-Control: no-store`. Gdy renderowanie błędu również zawiedzie, punkt wejścia zwraca stałą odpowiedź tekstową bez zależności od szablonów. Techniczny log zawiera klasę, nazwę pliku i linię, bez wiadomości wyjątku, stosu i danych żądania. Konfiguracja `docker/php/conf.d/errors.ini` ukrywa diagnostykę w odpowiedzi, włącza logowanie i wyłącza argumenty w stosach wyjątków; jest dołączana podczas budowania istniejącego obrazu PHP. To diagnostyka wykonania, odrębna od historii świata z etapu 4. Awarii uruchamiania PHP lub PHP-FPM nie obejmuje gwarancja wyrenderowania strony; odpowiedzi Nginx pozostają w jego konfiguracji. Polecenia i ograniczenia: [README — Błędy i logi](README.md#błędy-i-logi).

## Komponenty interfejsu — 2.2

[ComponentRenderer](src/Core/View/ComponentRenderer.php) renderuje wyłącznie `button`, `form-field`, `alert` i `card` z `templates/components/`. `BaseController` udostępnia go widokom i layoutowi jako jawną zmienną `$components`; dane strony pozostają w `$data`. Renderer komponentów przyjmuje tablicę `$props`, sprawdza dozwolone parametry i wykonuje szablon w odizolowanym zakresie bez `extract()`. Zwraca kompletny fragment HTML, a przy błędzie sprząta swój bufor. Nie zastępuje istniejącego składania całej strony z layoutem.

Komponenty kodują tekst i atrybuty; nie przyjmują surowych slotów HTML. Nazwy szablonów i warianty są ograniczone do jawnego katalogu, odnośniki do lokalnych ścieżek i fragmentów. Akcje karty są zagnieżdżonymi przyciskami. Komponenty odpowiadają za prezentację, bez HTTP, SQL i reguł autoryzacji; zapis i prawa pozostają w warstwach modułu. Kontrakty, przykłady i polecenie testów opisuje [README — Komponenty interfejsu](README.md#komponenty-interfejsu).

Layout ładuje kolejno `tokens.css` → `components.css` → `navigation.css` → `style.css`, a w podglądach dodatkowo `preview.css`. Strona główna współdzieli przycisk i karty informacyjne, strona błędów przycisk powrotu, a podglądy również pola i komunikaty. Komponenty nie realizują operacji biznesowych.

## Podglądy i nawigacja — 2.3

[PreviewController](src/Controller/PreviewController.php) zawiera stałą mapę 12 adresów `PATHS` oraz katalog `PAGES` wiążący nazwy stron z szablonami. `config/routes.php` rejestruje je jako dosłowne trasy GET, z obsługą HEAD przez router. Każda funkcja obsługi przekazuje do `show()` ustalony klucz strony; parametry żądania i query nie wybierają pliku, świata ani roli. Nieznany klucz kontrolera jest odrzucany. Trasy konta obsługują `AuthController` i `AccountController`.

Kontroler przygotowuje wyłącznie stałe dane demonstracyjne i renderuje widoki przez istniejący `BaseController`. Nie korzysta z bazy i nie wymaga klas Service, Repository ani Domain. Szablony są podzielone na katalogi `preview`, `discover`, `library`, `worlds`, `account` i `auth`. `partials/world-header.php` współdzieli nagłówek, pięć zakładek świata i odnośnik ustawień. Layout dodaje komunikat i `preview.css` tylko przy `isPreview`; pola i przyciski operacji są wyłączone, bez wysyłanych formularzy. Przestrzeń `/preview` umożliwia ocenę przejść przed wdrożeniem modułów, bez sugerowania działania ich backendu.

Na stronach aplikacji wspólny nagłówek uwzględnia stan logowania. Podglądy zachowują własną listę odnośników. `navigation.js`, ładowany przez `defer`, po inicjalizacji włącza zwijanie przy szerokości do 1100 px; bez JS odnośniki pozostają widoczne. Skrypt synchronizuje `hidden`, `aria-expanded` i fokus przy otwieraniu, Escape, wyborze odnośnika i zmianie szerokości. Przewija jedynie pasek zakładek świata: przy wejściu pokazuje aktywną pozycję, a podczas obsługi klawiaturą pierwszeństwo ma zakładka z fokusem. Reguły nagłówka przeniesiono z `style.css` do `navigation.css`; `preview.css` odpowiada za układy nowych stron, przy zachowaniu wspólnych tokenów Sahara. Nie dodano zależności frontendowych.

To prezentacja bez kont, sesji i autoryzacji; ukrywanie nawigacji nie jest kontrolą dostępu. Docelowe reguły produktu z PROJECT.md nadal wymagają egzekwowania w backendzie przy wdrażaniu modułów. Adresy, testy i ręczną weryfikację opisuje [README — Podglądy stron i nawigacja](README.md#podglądy-stron-i-nawigacja).

## Motywy interfejsu — 2.4

[theme.js](public/assets/js/theme.js) jest małym skryptem przeglądarkowym, uruchamianym synchronicznie w `head` przed CSS. Odczytuje tylko poprawne `light`/`dark` z `localStorage` pod kluczem `worldgraph.theme`, a przy braku ręcznego wyboru korzysta z `matchMedia('(prefers-color-scheme: dark)')`. Ustawia `data-theme` na `html` oraz `meta theme-color`; zmiany systemowe uwzględnia do ręcznego wyboru. Po `DOMContentLoaded` podpina natywny przycisk o stałej nazwie „Ciemny motyw”, ustawia `aria-pressed` i ujawnia kontrolkę. Przy odmowie odczytu lub zapisu preferencji nie przerywa działania strony.

Palety i `color-scheme` znajdują się w `tokens.css`. Wspólne fonty, odstępy i zaokrąglenia pozostają niezależne od motywu. CSS korzysta z jasnej palety systemowej tylko przy braku `data-theme`; bez JS nawigacja pozostaje dostępna, a przycisk motywu jest ukryty. Jasny blok powtórzono w klasycznej regule media, aby nie uzależniać obu palet od dodatkowych funkcji CSS. `navigation.js` nadal jest odrębnym skryptem z `defer`.

Preferencja jest lokalnym stanem prezentacji, bez sesji, SQL, endpointu i zmian modelu świata. Wybrano przełącznik dwóch motywów bez trzeciej opcji; powrót do domyślnej preferencji systemowej można sprawdzić po usunięciu wyłącznie tego klucza. Kontrakt, testy i ograniczenia: [README — Motywy Sahara](README.md#motywy-sahara--jasny-i-ciemny).

## Tłumaczenia interfejsu — 2.5

[Translator](src/Core/I18n/Translator.php) odczytuje stałe słowniki [PL](resources/lang/pl.php) i [EN](resources/lang/en.php), po 262 zgodne klucze. `t()` wybiera tekst dla języka żądania, następnie polski odpowiednik, a przy braku obu zwraca klucz. Parametry zastępuje jako zwykły tekst, bez wykonywania HTML; kodowanie odbywa się w miejscu wstawienia do widoku lub w istniejącym komponencie. [BaseController](src/Controller/BaseController.php) przyjmuje tłumacza w konstruktorze i przekazuje go widokom jako osobną zmienną `$translator`, niezależną od `$data`. Kontrolery tłumaczą metadane oraz komunikaty, a szablony pozostałe teksty prezentacji. Komponenty i skrypty JS zachowują dotychczasowe kontrakty.

[LanguagePreference](src/Core/I18n/LanguagePreference.php) rozstrzyga wyłącznie dozwolone `pl` i `en`: poprawne query `lang` ma pierwszeństwo przed cookie `worldgraph_language`, a przy braku obu obowiązuje PL. Nie buduje ścieżki pliku na podstawie niezaufanej wartości. [Punkt wejścia](public/index.php) tworzy tłumacza przed kontrolerami, ustawia `Content-Language` i przekazuje go do konfiguracji tras oraz obsługi błędów. Tylko jawny poprawny wybór w GET zapisuje cookie na rok, z `Path=/`, `HttpOnly`, `SameSite=Lax` i `Secure` przy HTTPS. Nie powstaje sesja, rekord konta ani nowy endpoint.

Nagłówek zawiera zwykłe odnośniki PL/EN w grupie `language-switcher`; layout ustawia odpowiednie `html lang`. Wybór działa bez JS. Przy jawnym języku `Translator::url()` zachowuje go w lokalnych odnośnikach, również bez cookies; odrzuca zewnętrzne adresy i niedozwolone znaki. Przełącznik języka korzysta z bieżącej ścieżki bez innych query; działające filtry i paginacja jeszcze nie istnieją i przy ich wdrażaniu trzeba uwzględnić zachowanie parametrów. Autorskie dane świata pozostają źródłowe.

Odpowiedzi aplikacji 400/404/405/500 korzystają ze słowników. Końcowy awaryjny tekst 500 jest samodzielny i dwujęzyczny, więc nie wymaga sprawnego katalogu ani autoloadera; dotychczasowa obsługa statusów, `Allow`, `HEAD` i odrzucania częściowej odpowiedzi pozostaje zachowana. Klucz `validation.required` oraz test kodowania komunikatu przy polu przygotowują prezentację błędów bez wdrażania reguł biznesowych. Test awarii zawiera kopię nowych zależności w prywatnym fixture. Zasoby, ograniczenia i weryfikacja: [README — Tłumaczenia PL/EN](README.md#tłumaczenia-plen).

## Stany interfejsu — 2.6

Istniejący [katalog podglądów](templates/preview/index.php) zawiera oznaczone, statyczne przykłady pustej listy, ładowania, powodzenia i błędu pod `/preview#interface-states`. Pusta lista i ładowanie wykorzystują `card`, powodzenie i błąd — `alert`. Wskaźnik ładowania jest dekoracją, bez animacji i bez operacji w tle. Teksty pochodzą ze wspólnych słowników, a wygląd z komponentów i tokenów obu motywów.

`alert` przyjmuje dodatkową flagę `announce`: domyślne `true` zachowuje dotychczasowe `role="status"` dla informacji/powodzenia oraz `role="alert"` dla ostrzeżenia/błędu. `false` pomija rolę i ogłaszanie komunikatu, zachowując jego treść, kodowanie i wariant wizualny. Galeria używa `announce=false`, nie dodaje regionów live ani `aria-busy`; nie przedstawia przykładowego powodzenia jako potwierdzenia zapisu.

Nie powstaje nowa trasa, klasa zarządzająca stanem, skrypt JS ani backend. Przy wdrażaniu modułu kontroler i jego przypadek użycia dostarczają rzeczywisty wynik; warstwa prezentacji pokazuje stan odpowiadający temu wynikowi. Pobieranie i zapisy asynchroniczne dopiero wtedy otrzymują obsługę oczekiwania, zakończenia i błędu. Zasady danych, historii i konfliktu rewizji pozostają w PROJECT.md, a szablony nie rozstrzygają autoryzacji. Reguły produktu: [PROJECT — Stany interfejsu](PROJECT.md#stany-interfejsu--26); użycie i weryfikacja: [README — Stany interfejsu](README.md#stany-interfejsu--26).

## Połączenie PostgreSQL — 3.1

[DatabaseConfig](src/Core/Database/DatabaseConfig.php) odczytuje i sprawdza `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` i `DB_PASSWORD`, dostarczane procesowi PHP przez istniejący Compose. `fromEnvironment()` korzysta z `getenv()`, a jawnie podana tablica stanowi pełne, odizolowane źródło konfiguracji. Klasa waliduje obecność i typ danych oraz zakres portu, odrzuca NUL, a w hoście i nazwie bazy również znaki sterujące, średnik i znak równości. Zachowuje hasło bez modyfikacji i ukrywa je w podglądzie diagnostycznym. DSN zawiera cytowany host i nazwę bazy oraz UTF-8; użytkownik i hasło są przekazywani poza DSN.

[ConnectionProvider](src/Core/Database/ConnectionProvider.php) przyjmuje konfigurację w konstruktorze i tworzy nietrwałe PDO przy pierwszym `getConnection()`. Ustawia błędy jako wyjątki, domyślne `FETCH_ASSOC`, natywne przygotowanie zapytań i limit połączenia `PDO::ATTR_TIMEOUT => 5`. Zachowuje PDO w obrębie swojej instancji, bez globalnego Singletona. Nie otwiera transakcji ani nie rozstrzyga reguł biznesowych. Ten podział pozwala testować konfigurację niezależnie od sterownika i bazy, a przyszłym repozytoriom przekazać wspólne PDO przez konstruktor.

Błędy konfiguracji mają postać `InvalidArgumentException` bez wartości ustawień. Błąd otwarcia połączenia jest zamieniany na ogólny `RuntimeException` bez łańcucha pierwotnego wyjątku PDO, aby nie eksponować diagnostyki zawierającej dane konfiguracji. Kod wywołujący zachowuje odpowiedzialność za format odpowiedzi lub wyniku CLI.

Połączenie powinno być pobierane dopiero podczas obsługi operacji wymagającej danych. W 3.1 nie jest włączone do `public/index.php`, konfiguracji tras ani kontrolerów demonstracyjnych. Sama rejestracja tras nie może otwierać połączeń przez przedwczesne tworzenie repozytoriów. Podglądy i strona główna gościa korzystają ze statycznych treści. Po zalogowaniu nagłówek strony głównej pobiera aktualne dane konta. Warstwa połączenia nie dodaje endpointu, tabel, repozytoriów ani migracji; nie zmienia modelu pojęciowego i nie oznacza wdrożenia operacji biznesowych. [README](README.md#połączenie-postgresql--31) opisuje API oraz polecenia testów konfiguracji i rzeczywistego połączenia; wyniki mają własną datę w sekcji weryfikacji.

## Migracje i dane demonstracyjne — 3.2

Punkt 3.2 ustalił ręczne wykonywanie skryptów w CLI. Od 3.3 [migrate](bin/migrate.php) i [seed](bin/seed.php) korzystają z autoloadera i połączenia z 3.1. Uruchomienie przez CLI pozwala aktualizować istniejącą bazę niezależnie od startu kontenera i obsługi HTTP. Przy tym zakresie wystarczają własne polecenia bez zewnętrznej biblioteki.

[DatabaseScripts](src/Core/Database/DatabaseScripts.php) sprawdza nazwy i kolejność plików. Oba polecenia zapisujące zakładają tę samą blokadę doradczą sesji PostgreSQL przed sprawdzeniem stanu. Blokada obejmuje wszystkie transakcje polecenia i jest zwalniana w `finally`. Drugie równoczesne polecenie kończy się błędem. Każdy plik ma własną transakcję. Błąd zatrzymuje serię i wycofuje bieżący plik, zachowując wcześniejsze zatwierdzone kroki. Do CLI trafiają kontrolowane komunikaty, a szczegóły sterownika i sekrety pozostają poza nimi.

[MigrationRunner](src/Core/Database/MigrationRunner.php) wczytuje pliki `database/migrations/NNNN_snake_case.sql` od `0001` bez luk. Przed zapisem sprawdza, czy historia stanowi zgodny początek tej listy według numeru, nazwy i sumy SHA-256. Numer i nazwa są unikalne. Status korzysta z tego samego sprawdzenia bez zapisu. Brak pliku zarejestrowanej migracji jest błędem również przy pustym katalogu. Zmiany wprowadza się w kolejnym pliku.

Transakcja pierwszej migracji tworzy również `schema_migrations`. PostgreSQL wykonuje zawartość pliku przez `EXECUTE` w bloku `DO` wewnątrz transakcji, dzięki czemu plik nie może sam zatwierdzić jej części. Skrypt nie dzieli SQL po średnikach. Każda migracja i wpis z czasem wykonania są zatwierdzane razem. Rejestr opisuje schemat bazy. Przyszłe `ChangeSet` będą przechowywać historię danych i plików świata.

[SeedRunner](src/Core/Database/SeedRunner.php) sprawdza stan migracji i uruchamia zaufane funkcje PHP z `database/seeds/` w kolejności numerów. Pusty katalog seedów nie dodaje danych. W [zestawie kont](database/seeds/0001_demo_users.php) stały klucz rekordu i nazwa zestawu wskazują wygenerowane ID przez `demo_seed_records`. Osobne przypisanie utrzymuje tożsamość po zmianie e-maila bez technicznego pola w profilu użytkownika. Istniejące przypisanie powoduje pominięcie konta, a kolizja adresu z cudzym kontem wycofuje cały zestaw. Hash Argon2id powstaje tylko dla nowego konta, a sekret pochodzi ze środowiska procesu. W kolejnych modułach seedy muszą respektować izolację światów, uprawnienia wykonawcy i wspólny zapis historii z etapu 4, bez odtwarzania wycofanych treści.

## Model i repozytorium konta — 3.3

[User](src/Domain/User/User.php) jest niemutowalnym modelem globalnego konta z liczbowym ID, adresem, nazwą wyświetlaną i czasem utworzenia. Sprawdza format adresu i długości pól niezależnie od PDO i HTTP. [UserRepository](src/Repository/UserRepository.php) dostaje PDO w konstruktorze i używa zapytań z parametrami. Wybrano konkretną klasę, ponieważ projekt ma jedną implementację PostgreSQL. Osobny interfejs repozytorium nie był potrzebny do przetestowania odczytu i zapisu na rzeczywistej bazie.

[Indeks unikalny](database/migrations/0001_create_users.sql) i wyszukiwanie korzystają z tego samego `lower(email)` z porządkiem `C` dla adresów ASCII. Przy tworzeniu konta `ON CONFLICT` obsługuje konflikt tego indeksu w samym zapisie, także gdy dwie operacje próbują założyć konto równocześnie. Brak zwróconego wiersza oznacza `EmailAlreadyUsed`. Repozytorium uczestniczy w transakcji wywołującego. Model i standardowe odczyty konta pomijają skrót hasła. Tylko `findCredentialsByEmail()` zwraca go wraz z ID do weryfikacji logowania. Od 3.4 z `create()` korzysta także serwis rejestracji. Role przynależą do przyszłych członkostw w światach.

[Instrukcja uruchomienia](README.md#migracje-i-dane-demonstracyjne--32), [ERD wdrożonego schematu](README.md#erd-wdrożonego-schematu) i [testy](README.md#sprawdzenie-kont-i-migracji) są w README. Model pojęciowy poniżej obejmuje także planowane moduły.

## Rejestracja — 3.4

Formularz korzysta ze zwykłego POST i odpowiedzi HTML. Dzięki temu działa bez JavaScriptu i korzysta z jednej ścieżki walidacji. Osobny interfejs JSON i wysyłka przez Fetch powielałyby obsługę tego formularza.

1. [Trasy](config/routes.php) wiążą GET i POST `/register` z [AuthController](src/Controller/AuthController.php). [Sesja](src/Core/Http/Session.php) przechowuje token [CSRF](src/Security/CsrfToken.php) i jednorazową informację o zgłoszeniu.
2. Kontroler weryfikuje token przed przetworzeniem formularza. Przekazuje do [RegistrationService](src/Service/RegistrationService.php) cztery pola tekstowe. Brak lub nieprawidłowy typ pola trafia do walidacji jako pusty tekst. [User](src/Domain/User/User.php) sprawdza nazwę i adres, a [PasswordPolicy](src/Domain/User/PasswordPolicy.php) długość hasła w znakach Unicode. Serwis sprawdza powtórzenie hasła. Kontroler tłumaczy błędy w PL/EN, a [formularz](templates/auth/register-form.php) korzysta ze wspólnych komponentów i nie odtwarza haseł.
3. Po walidacji serwis tworzy skrót Argon2id. Dopiero wtedy fabryka repozytorium otwiera PDO. Pojedynczy parametryzowany zapis rozstrzyga konflikt adresu w PostgreSQL. Serwis obsługuje wyłącznie `EmailAlreadyUsed` jako neutralny wynik, dzięki czemu wcześniejsze sprawdzanie zajętości adresu jest zbędne. Pozostałe awarie obsługuje punkt wejścia.
4. W obu przypadkach kontroler odpowiada 303 i kieruje na [formularz logowania](templates/auth/login-form.php). Rejestracja nie loguje automatycznie. [Testy i instrukcja](README.md#rejestracja--34) rozdzielają zapis w izolacji od kontroli tras przez Nginx.

## Logowanie i sesja — 3.5–3.7

- **Logowanie.** `AuthController` sprawdza CSRF przed wywołaniem [LoginService](src/Service/LoginService.php). Nieprawidłowy token oznacza 403. Serwis sprawdza format e-maila i obecność hasła, a potem używa `password_verify()`. Hasło pozostaje niezmienione, także dla starszych kont demo. Nieznany adres uruchamia weryfikację zastępczego skrótu Argon2id, aby uniknąć szybkiego zwrotu. Błędne dane i nieznane konto dają taki sam komunikat i status 422. Brak limitu prób logowania.
- **Sesja.** Po sukcesie [Session](src/Core/Http/Session.php) zmienia identyfikator przed zapisem ID konta. Usuwa przy tym poprzedni CSRF, a nowy token powstaje przy renderowaniu formularza. Sesja przechowuje czas logowania i ostatniej aktywności, bez hasła ani ról w światach. Po 2 godzinach bezczynności lub 24 godzinach od logowania następne żądanie korzystające z sesji rozpoczyna nową sesję anonimową. Cookie `worldgraph_session` obowiązuje dla `/` i bieżącego hosta, ma `HttpOnly`, `SameSite=Lax`, `Secure` przy HTTPS i czas życia sesji przeglądarki. Odpowiedzi korzystające z sesji mają `Cache-Control: no-store`.
- **Dostęp.** [AuthGuard](src/Security/AuthGuard.php) sprawdza, czy konto z sesji nadal istnieje. [AccountController](src/Controller/AccountController.php) wymaga go dla `/library` i `/account/settings`. Niezalogowany otrzymuje 303 do `/login`. Strona główna rozpoznaje sesję opcjonalnie. Podglądy i wspólne strony błędów działają bez odczytu konta. Dostęp do rzeczywistych światów będzie sprawdzany indywidualnie, z uwzględnieniem prywatności i członkostwa.
- **Powrót.** Kontroler przekazuje stałą ścieżkę chronionej strony. Tylko GET zapamiętuje ją w sesji. Cel przetrwa rejestrację i błędne logowanie. Po sukcesie można wrócić do ustawień konta lub domyślnie do biblioteki. Parametry żądania nie wybierają adresu przekierowania. Zalogowany odwiedzający `/login` lub `/register` trafia do biblioteki.
- **Wylogowanie.** Formularz w [menu konta](templates/partials/navigation.php) wysyła POST na `/logout`. Brak sesji użytkownika lub niewłaściwy CSRF daje 403. GET daje 405. Poprawne wylogowanie unieważnia dane sesji na serwerze i wygasza jej cookie, a następnie kieruje do `/` przez 303. Inne sesje konta pozostają aktywne.

[Instrukcja i testy](README.md#logowanie-i-sesja--3537) obejmują rzeczywiste żądania HTTP z odizolowanym schematem PostgreSQL.

## Poczta i tokeny konta

[Zadania 3.11–3.16](TODO.md#3-baza-danych-i-konta) obejmują pocztę już w MVP, ponieważ potwierdzenie adresu i odzyskanie dostępu wymagają wysyłki wiadomości. Odłożenie SMTP do etapu 11 uniemożliwiłoby sprawdzenie obu procesów przy kończeniu modułu kont. [Zaproszenia do świata](TODO.md#11-zaproszenia-i-cron) wykorzystają ten sam serwis wysyłki.

- **Wysyłka.** Kontroler obsłuży żądanie HTTP. Serwis konta zdecyduje o wystawieniu tokenu i zleci wysyłkę po zatwierdzeniu zapisu w PostgreSQL. Wspólny serwis pocztowy pobierze konfigurację SMTP ze środowiska. Lokalnie wiadomości trafią do Mailpit. Awaria SMTP ma pozostawić konto i dotychczasowe hasło bez zmian oraz umożliwić ponowienie wysyłki.
- **Dane konta.** Model będzie rozróżniał adres oczekujący na potwierdzenie i potwierdzony. Repozytorium powiąże skrót losowego tokenu z kontem, przeznaczeniem, terminem ważności i stanem wykorzystania. Link weryfikacyjny potwierdza wyłącznie adres, a link do resetu pozwala wyłącznie ustawić nowe hasło. Model fizyczny, migrację istniejących kont i aktualizację ERD obejmie wdrożenie 3.13–3.15.
- **Użycie linku.** Otwarcie linku wyświetli formularz. Dopiero zatwierdzenie przez POST z ochroną CSRF ma zużyć token i zapisać zmianę w jednej transakcji. Z dwóch równoczesnych prób użycia tego samego tokenu powiedzie się najwyżej jedna. Po potwierdzeniu adresu lub resecie użytkownik loguje się samodzielnie.
- **Ochrona danych.** Żądania ponownej wysyłki i resetu mają ograniczoną częstotliwość i jednakową odpowiedź dla znanych i nieznanych adresów. Hasła, pełne linki z tokenami i dane uwierzytelniające SMTP nie mogą trafiać do logów aplikacji ani serwera WWW. Zalecenia dotyczące [odzyskiwania dostępu](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html) i [potwierdzania adresu](https://cheatsheetseries.owasp.org/cheatsheets/Email_Validation_and_Verification_Cheat_Sheet.html) opisuje OWASP.

W 3.16 testy jednostkowe sprawdzą ważność i przeznaczenie tokenów. Testy integracyjne przejdą przez [ekrany konta](PROJECT.md#mapa-stron) z wiadomościami odebranymi w Mailpit, w tym ponowienie po awarii SMTP i odrzucenie wykorzystanego linku.

## Planowany model pojęciowy

Model pojęciowy określa znaczenie danych i ich powiązania oraz uwzględnia role, trzy poziomy prywatności, komentarze i historię zmian w podstawowym MVP. Kanoniczna macierz ról i katalog uprawnień znajdują się w [PROJECT.md — Role, prywatność i uprawnienia](PROJECT.md#role-prywatność-i-uprawnienia--ustalenia-07), a formaty kart, reguły relacji i wpływu postaci, identyfikacja, przechowywanie treści oraz zachowanie zmian w [PROJECT.md — Dane i zapis](PROJECT.md#dane-i-zapis--ustalenia-08). Te ustalenia z punktów 0.6–0.8 TODO są podstawą późniejszego projektu bazy i klas; nie stanowią schematu SQL ani implementacji backendu.

### Pojęcia

| Pojęcie | Znaczenie i powiązania |
|---|---|
| `User` | Konto osoby korzystającej z aplikacji. Może należeć do wielu światów, z inną rolą w każdym z nich. Nie jest postacią fabularną. |
| `World` | Jeden projekt fikcyjnego świata: jego wprowadzenie, prywatność (`private`, `restricted`, `public`) oraz własne karty, relacje, wpływy postaci, wydarzenia, komentarze i historia zmian. Jest granicą dostępu i izolacji danych. |
| `WorldMember` | Przypisanie istniejącego użytkownika do konkretnego świata z jedną rolą: `creator` (Twórca), `owner` (Właściciel), `editor` (Redaktor), `reader` (Czytelnik) albo `custom` (indywidualny zestaw uprawnień). Gość nie jest przypisaną rolą członkowską. |
| `Entity` | Jedna karta elementu świata, określonego i niezmiennego typu: postać, lokacja, frakcja, rasa/gatunek lub artefakt. Ta sama karta może występować w wielu relacjach, wydarzeniach i widokach. Inny typ oznacza nową kartę i nowe ID, nie konwersję istniejącej karty. |
| `Relationship` | Opisane powiązanie dokładnie dwóch różnych kart tego samego świata. Rodzaj określa znaczenie, dozwolone końce i kierunek lub wzajemność zgodnie z zatwierdzonym katalogiem 0.8. |
| `Influence` | Odrębny zapis kierunkowego wpływu istniejącej karty postaci na inną kartę postaci tego świata. Zachowuje źródło, cel i opis kontekstu; kilka wpływów tej samej pary jest możliwych dla różnych kontekstów. Nie kopiuje kart i nie wymaga wagi liczbowej. |
| `Event` | Wydarzenie świata, odrębne od karty, z opisem, statusem opracowania i informacją o czasie. Może mieć uczestników, miejsca i zależności względem innych wydarzeń. |
| `EventParticipant` | Uczestnictwo łączące jedno wydarzenie z jedną istniejącą kartą oraz opisujące jej rolę w wydarzeniu. Rola uczestnika fabuły jest niezależna od roli użytkownika w `WorldMember`. |
| `EventDependency` | Zależność łącząca dwa wydarzenia tego samego świata: źródłowe i docelowe. Jest podstawą grafu wydarzeń; znaczenia zależności, np. następstwo lub przyczyna, zostaną doprecyzowane w etapie 9. |
| `Comment` | Komentarz przypisany do świata i konta autora, ewentualnie do istniejącej treści tego świata. Dostęp do kontekstu komentarza jest warunkiem dostępu do komentarza. Dodanie komentarza zawsze wymaga zalogowania. |
| `ChangeSet` | Zestaw wszystkich zmian wykonanych w jednej operacji aplikacji, podobny do commita: należy do jednego świata, wskazuje wykonawcę, czas zapisu, poprzednią rewizję oraz zmienione dane i pliki. |
| `ChangeEntry` | Jedna zmiana obiektu lub pliku w `ChangeSet`, zachowująca stan przed i po operacji albo różnicę umożliwiającą ich odtworzenie. Usunięcie bieżącego obiektu nie może zniszczyć jego historycznej wersji. |

Nazwy pojęć, w tym `Influence`, `EventParticipant`, `EventDependency`, `Comment`, `ChangeSet` i `ChangeEntry`, nie przesądzają jeszcze liczby tabel ani klas PHP.

### Własność i członkostwo

- Dla pary użytkownik–świat istnieje najwyżej jedno `WorldMember`, z jedną rolą. Rola dotyczy konkretnego świata; jedno konto może mieć różne role w różnych projektach.
- Każdy istniejący świat ma dokładnie jednego członka z rolą `creator` oraz zero lub więcej członków z rolą `owner`. Przy utworzeniu świata jego inicjator otrzymuje rolę Twórcy. Bieżące role wynikają z `WorldMember`, bez drugiego, niezależnego przypisania właściciela w `World`. Informacja o pierwotnym autorze utworzenia świata pozostaje historyczna i nie zmienia się po przekazaniu roli Twórcy.
- Tylko obecny Twórca może nadać rolę Właściciela, usunąć cały świat (`world.delete`) albo przekazać rolę Twórcy (`creator.transfer`). Te uprawnienia nie są delegowane przez Custom.
- Przekazanie roli Twórcy jest jedną atomową operacją: odbiorcą jest istniejący Właściciel tego świata, odbiorca zostaje Twórcą, a dotychczasowy Twórca — Właścicielem. Nie może powstać stan bez Twórcy ani z dwoma Twórcami.
- Właściciel zarządza pozostałymi członkami w granicach macierzy, lecz nie może zmienić roli, uprawnień ani usunąć Twórcy; nie może też nadać roli Właściciela. Custom nie omija tych ograniczeń. Zmiany uprawnień nie mogą służyć do samodzielnego rozszerzenia własnego dostępu.
- Gościem jest osoba bez przydzielonego członkostwa w danym świecie, również zalogowana. Odczyt publicznego świata i komentowanie po zalogowaniu nie tworzą automatycznie `WorldMember`.
- Nowy świat ma prywatność `private`. `restricted` udostępnia Gościowi wyłącznie „O świecie”, a `public` udostępnia bieżącą zawartość świata do odczytu i pozwala komentować po zalogowaniu. `private` nie daje Gościowi dostępu. Prywatność nie zmienia przypisanych ról ani nie udostępnia automatycznie historii zmian i ustawień projektu.

### Powiązania i liczności

```mermaid
erDiagram
    User ||--o{ WorldMember : "ma przypisania"
    World ||--|{ WorldMember : "ma członków"
    World ||--o{ Entity : "zawiera karty"
    World ||--o{ Relationship : "zawiera relacje"
    Entity ||--o{ Relationship : "jest źródłem"
    Entity ||--o{ Relationship : "jest celem"
    World ||--o{ Influence : "zawiera wpływy"
    Entity ||--o{ Influence : "wywiera wpływ"
    Entity ||--o{ Influence : "podlega wpływowi"
    World ||--o{ Event : "zawiera wydarzenia"
    Event ||--o{ EventParticipant : "ma uczestnictwa"
    Entity ||--o{ EventParticipant : "uczestniczy"
    Event }o..o{ Entity : "odbywa się w lokacjach"
    World ||--o{ EventDependency : "zawiera zależności"
    Event ||--o{ EventDependency : "jest źródłem"
    Event ||--o{ EventDependency : "jest celem"
    World ||--o{ Comment : "zawiera komentarze"
    User ||--o{ Comment : "jest autorem"
    World ||--o{ ChangeSet : "ma rewizje"
    User ||--o{ ChangeSet : "wykonuje zmianę"
    ChangeSet ||--|{ ChangeEntry : "zawiera zmiany"
```

`||` oznacza dokładnie jeden element, `o{` oznacza od zera do wielu, a `|{` — co najmniej jeden. Diagram pokazuje powiązania pojęciowe; dokładnie jednego Twórcę, ograniczenia typów (w tym wyłącznie postacie na końcach wpływu), poprzednią rewizję i kontekst komentarza opisują dodatkowo zasady tekstowe. Diagram nie jest jeszcze ERD wdrożonej bazy.

- Świat może jeszcze nie mieć kart, relacji, wpływów ani wydarzeń, ale zawsze ma Twórcę. Każda karta, relacja, wpływ, wydarzenie, zależność wydarzeń, komentarz i zestaw zmian należy do dokładnie jednego świata; wpis historii dziedziczy tę granicę z zestawu zmian.
- Wydarzenie może być szkicem bez uczestników, znanego miejsca lub daty. Jedna karta może uczestniczyć w wielu wydarzeniach; jedno wydarzenie może mieć wiele kart uczestników. Dla pary wydarzenie–karta istnieje najwyżej jedno uczestnictwo opisujące rolę tego elementu.
- Uczestnikiem może być karta dowolnego z zatwierdzonych typów, jeżeli autor opisuje jej udział lub znaczenie w wydarzeniu. Nie oznacza to, że każda powiązana lokacja automatycznie staje się uczestnikiem.
- Miejsce wydarzenia jest osobnym powiązaniem z kartą typu lokacja. Wydarzenie może mieć zero lub więcej miejsc, a lokacja może być miejscem wielu wydarzeń. Miejsce i uczestnictwo mają różne znaczenie, nawet gdy wskazują tę samą kartę. Diagram nie przesądza technicznego sposobu zapisu miejsc.

### Izolacja i wspólne dane

- Oba końce `Relationship` muszą wskazywać istniejące karty świata, do którego należy relacja.
- Oba końce `Influence` wskazują istniejące, różne karty typu postać w świecie wpływu. Samo prawo do zwykłych relacji nie nadaje praw do wpływu ani nie ujawnia jego treści; obowiązują osobne uprawnienia `influences`.
- Karta uczestnika i każda lokacja wydarzenia muszą należeć do świata tego wydarzenia. Świat uczestnictwa wynika z powiązanego wydarzenia; nie można użyć uczestnictwa do połączenia odizolowanych światów.
- Oba końce `EventDependency` muszą wskazywać istniejące wydarzenia świata, do którego należy zależność.
- Konto użytkownika nie jest automatycznie łączone z kartą postaci. Udział postaci w fabule nie nadaje nikomu dostępu do projektu.
- Lista, szczegóły i graf korzystają z tych samych kart, relacji, wydarzeń i ich powiązań. Widok grafu nie tworzy osobnej kopii karty ani wydarzenia. `CURRENT_EVENT` oznacza opracowywane `Event` i jego status, bez osobnego obiektu bieżącego wydarzenia; jego zmiany podlegają wspólnej historii projektu.
- Kontekst komentarza, zawartość zestawu zmian oraz historyczne wersje danych i plików nie mogą wskazywać elementów innego świata. Historyczne odwołanie musi pozostać czytelne także po usunięciu bieżącego obiektu.
- Weryfikacja świata i uprawnień odbywa się po stronie serwera także przy bezpośrednim żądaniu, a nie tylko podczas budowania interfejsu.

### Zatwierdzone decyzje strukturalne — ustalenia 0.8

- Źródłem danych jest relacyjny PostgreSQL. Karty tworzą jeden zbiór `Entity` z oddzielną informacją o typie; wydarzenia pozostają odrębnym zbiorem. Powiązania wskazują konkretne rekordy zamiast ich kopii. Zatwierdzone formaty i katalog relacji zapisano w PROJECT.md; fizyczne tabele powstaną w etapach implementacji.
- Identyfikator rekordu jest liczbą `BIGINT`, generowaną przez bazę i zabezpieczoną unikalnością w jego zbiorze przy implementacji kluczy. Numeracja kart jest wspólna dla wszystkich ich typów i światów; nie tworzymy osobnych liczników dla postaci, lokacji czy frakcji. Odrębny zbiór wydarzeń może mieć własną numerację, dlatego odwołanie pomiędzy zbiorami określa także rodzaj obiektu. Nie jest to globalna numeracja wszystkich rekordów aplikacji.
- ID nie zmienia się po edycji i nie jest ponownie używane po usunięciu. Nazwa nie identyfikuje rekordu i może się powtarzać. Litera typu z MYRA może być oznaczeniem w interfejsie, a nie częścią liczbowego ID ani drugim obowiązkowym identyfikatorem. Każda rewizja ma własne oznaczenie, ale nie tworzy nowej tożsamości karty.
- Główne opisy są zapisami Markdown przechowywanymi w rekordach bazy. Pliki służą ilustracjom i załącznikom, z metadanymi i odwołaniem do określonej wersji w bazie. Źródłowy Markdown jest wersjonowany razem z pozostałymi danymi. Renderowanie ma zachować kontrolę dostępu i bezpieczne wyjście; surowy HTML i skrypty nie są dopuszczane. Wybór mechanizmu renderowania należy do implementacji, bez dodawania teraz bibliotek.
- Zatwierdzony format karty z MYRA obejmuje systemowe liczbowe ID, świat, niezmienny typ i rewizję oraz wymaganą, nieunikalną nazwę. Opcjonalna treść obejmuje aliasy z kontekstem lub informacją, kto nadał nazwę, charakterystykę i opis w Markdown oraz listę celów w Markdown; dotychczasowe MVP dodaje opcjonalny krótki opis, tagi i wersjonowane ilustracje. Nie dodajemy drugiego unikalnego `fate_name` ani niezatwierdzonych zestawów pól zależnych od typu. Walidacja rozróżnia wartości systemowe i edytowalne, tekst i listy, usuwa zbędne białe znaki przy nazwach oraz odrzuca pustą wymaganą nazwę; szczegóły formatu są w PROJECT.md.
- Typ istniejącej karty jest niezmienny. Gdy autor potrzebuje innego typu reprezentacji, tworzy nową kartę z nowym ID, pozostawiając starą kartę i jej typ. Nowa karta jest łączona z poprzednią symetryczną relacją `same_as` oznaczoną kodem rodzaju `10`. Utworzenie karty i tego powiązania stanowi jeden logiczny zapis z historią. Nie oznacza to automatycznego scalenia rekordów, przeniesienia ich powiązań ani zmiany typu starej karty.
- `10` jest kodem rodzaju relacji `same_as` oznaczającej ten sam byt, nie wagą. Ta reguła aplikacji zastępuje dawną skalę szkicu `myra.txt`, gdzie `0` oznacza tożsamość, a `10` brak znaczącego połączenia; plik szkicu pozostaje niezmieniony. Nie wprowadzamy ogólnej skali wag 0–10 ani nie nadajemy bez potrzeby kodów liczbowych pozostałym rodzajom relacji.
- Początkowe relacje skierowane to: `belongs_to` (postać → frakcja), `is_of_species` (postać → rasa/gatunek), `located_in` (postać lub artefakt → lokacja) i `part_of` (lokacja → lokacja). `allied_with` i `hostile_to` są symetryczne między kartami postaci lub frakcji, a `same_as` jest symetryczne między dowolnymi dwoma różnymi kartami, także różnych typów. Wszystkie końce należą do jednego świata; relacje rekordu do samego siebie są niedozwolone. Dla danego rodzaju, pary i kierunku istnieje najwyżej jedno bieżące powiązanie; odwrócona kolejność symetrycznej relacji nie tworzy nowej relacji. Nie dopisujemy automatycznego scalania rodzajów relacji, rozstrzygania sojuszu i wrogości ani przechodniego domykania `same_as`.
- Wpływ postaci jest odrębnym zapisem `Influence` z istniejącymi kartami postaci jako źródłem i celem oraz opisem kontekstu. Ta sama para może mieć kilka wpływów dotyczących różnych działań lub kontekstów; kierunek A → B nie oznacza wpływu B → A. Nie wprowadzamy obowiązkowej wagi liczbowej. Każda zmiana wpływu podlega jego własnym uprawnieniom i wspólnej historii świata.
- Usunięcie bieżącej relacji usuwa ją z widoku obu końców. Usunięcie karty wycofuje wszystkie jej przychodzące i wychodzące relacje oraz wpływy z bieżących danych, bez usuwania kart po drugiej stronie. Odłącza kartę od uczestnictwa i miejsc wydarzeń, pozostawiając same wydarzenia. Komentarze i ilustracje usuniętego kontekstu przestają występować w bieżących widokach, lecz ich dane i historyczne pliki są zachowane. Operacja wymaga praw do wszystkich swoich skutków; brak potrzebnego uprawnienia oznacza odrzucenie całego zapisu. Stan przed operacją oraz zmiany wszystkich dotkniętych obiektów pozostają w jednym zestawie historii.
- Na razie zachowujemy wszystkie zapisane dane, historyczne wersje i pliki na dyskach, bez terminu automatycznego usunięcia. Usunięcie oznacza wycofanie z bieżącego użycia; nie uruchamia fizycznego czyszczenia archiwum. Usunięty świat nie jest dostępny przez zwykłe widoki i adresy bieżących danych. Zachowana historia i pliki nie stają się publiczne; nadal wymagają `history.read`, właściwych praw do świata i kontekstu oraz administracyjnych ograniczeń wpisów. Zachowanie danych nie wprowadza funkcji przywracania.

Szczegółowy format kart, katalog i reguły relacji oraz odrębny zapis wielokrotnego wpływu postaci określa [PROJECT.md — Dane i zapis](PROJECT.md#dane-i-zapis--ustalenia-08). Ta sekcja opisuje ich znaczenie i zasady egzekwowania; weryfikacja przyszłej implementacji musi objąć wskazane ograniczenia typów, identyfikatorów, relacji i izolacji światów.

### Egzekwowanie uprawnień — ustalenia 0.7

- Uprawnienie ma postać `obszar.operacja`, np. `entities.update`. Efektywny dostęp jest sumą minimum wynikającego z prywatności i przydzielonej roli lub zestawu Custom, z zachowaniem wymagań konkretnej operacji oraz twardych ograniczeń Twórcy i granicy świata. Brak zezwolenia oznacza odmowę.
- Gotowe role są zestawami uprawnień z macierzy w PROJECT.md. Czytelnik odczytuje bieżącą treść i komentuje, Redaktor dodatkowo tworzy, edytuje i usuwa zawartość, również cudzą, oraz edytuje treść „O świecie”. Właściciel i Twórca zarządzają ustawieniami i członkami z opisanymi wyjątkami. Moderacja cudzych komentarzy wymaga odrębnego `comments.delete_any`; prawo Redaktora do usuwania treści świata nie oznacza automatycznie moderacji komentarzy.
- Custom przydziela zezwolenia dla obszarów i operacji całego świata, bez jawnych zakazów i bez uprawnień osobnych kart. Nadający musi mieć odpowiednie prawo zarządzania oraz prawo do delegowania nadawanego zakresu. Nie wolno nadać praw wykraczających poza własny zakres zarządzania ani zastrzeżonych dla Twórcy.
- Zmiana prywatności określa minimum dostępu Gościa. Custom nie odbiera danych dostępnych publicznie, a ustawienie `private` nie odbiera dostępu uprawnionym członkom. Odebranie członkostwa pozostawia jedynie minimum wynikające z bieżącej prywatności; obniżenie roli odbiera wynikające z niej operacje przy kolejnych żądaniach.
- Sprawdzenie wykonywane jest dla aktualnego użytkownika, świata, obiektu i operacji przy każdym żądaniu w Service, także dla Fetch API, żądań bezpośrednich oraz plików. Samo zalogowanie nie daje prawa do edycji, a ukrycie przycisku nie zastępuje autoryzacji. Rola utrwalona w sesji nie może utrzymywać cofniętego dostępu.
- Prawo do zapisu wymaga odpowiedniego odczytu obszaru i dostępu do konkretnego kontekstu. Graf nie ujawnia niedostępnych kart, etykiet ani relacji; ilustracje i komentarze dziedziczą ograniczenia źródłowej treści. W świecie `restricted` Gość nie otrzymuje zawartości pozostałych zakładek przez graf, wyszukiwanie, API, komentarze ani adresy plików. Spójność pozostaje TBI i również respektuje dostęp.
- `comments.create`, `comments.update_own` i `comments.delete_own` wymagają konta; operacje na własnych komentarzach dodatkowo wymagają zgodności autora i bieżącego dostępu do kontekstu. Publiczny Gość po zalogowaniu może komentować bez nadawania członkostwa, ale anonimowy Gość nie może zapisywać komentarzy.

### Historia zmian i wersje w podstawowym MVP

- Każde udane utworzenie, zmiana i usunięcie danych lub plików zarządzanych przez aplikację w obrębie świata jest rejestrowane. Obejmuje to treść „O świecie”, karty, relacje, wpływy postaci, wydarzenia, uczestników, miejsca, zależności, ilustracje, komentarze, prywatność, ustawienia, członkostwo, Custom oraz przekazanie roli Twórcy. Sam odczyt nie tworzy rewizji.
- Jedna operacja użytkownika tworzy jeden `ChangeSet`, obejmujący wszystkie jej zmiany. Zestaw wskazuje świat, identyfikator rewizji, poprzednią rewizję (brak przy pierwszej zmianie), wykonawcę, rzeczywisty czas zapisu w UTC, rodzaj operacji oraz listę zmienionych obiektów i plików. Czas audytu jest niezależny od fikcyjnej chronologii świata.
- Każdy `ChangeEntry` przechowuje stan przed i po albo różnicę pozwalającą odtworzyć oba stany, także dla utworzenia i usunięcia. Dla plików zachowane są poprzednie i nowe wersje zawartości; sama ścieżka, nazwa lub suma kontrolna nie wystarcza. Podmiana ilustracji nie nadpisuje historycznych bajtów pliku.
- Zapis zmiany i jej historii stanowi jedną logiczną operację: błąd zapisu historii nie może pozostawić zatwierdzonej zmiany bez rewizji. Dane i metadane historii wymagają wspólnej transakcji; pliki są przygotowywane przed publikacją jako niezmienne wersje wskazywane przez zapisane dane. Transakcja SQL sama nie cofa operacji na systemie plików, dlatego implementacja musi zapewnić kontrolę publikacji i sprzątanie niezatwierdzonych plików.
- Równoległa edycja tego samego rekordu podlega zasadzie „pierwszy zatwierdzony zapis wygrywa”. Operacja sprawdza rewizję, na której pracował użytkownik; pierwsza poprawna transakcja może ją zmienić, a późniejszy zapis oparty na nieaktualnej rewizji jest odrzucany jako konflikt HTTP 409. Nie nadpisuje zatwierdzonej treści, nie tworzy skutecznej rewizji i nie uruchamia automatycznego scalania. Interfejs zachowuje roboczą treść użytkownika, pozwala pobrać aktualny stan i porównać zmiany, po czym użytkownik może ponowić zapis na aktualnej wersji. „Commit” oznacza tu zatwierdzenie transakcji aplikacji, nie commit Git. Operacje na różnych rekordach mogą zostać kolejno zapisane; dopisanie do wspólnej historii świata zachowuje jeden łańcuch rewizji bez cichej utraty zmian.
- Historia jest dopisywana, bez uprawnień użytkownika do nadpisywania lub usuwania pojedynczych wpisów. W MVP dostępne są lista rewizji, podgląd historycznych stanów i porównanie zmian. Gałęzie, scalanie oraz automatyczne przywracanie wcześniejszego stanu nie są częścią zatwierdzonego zakresu.
- Odczyt wymaga `history.read`: domyślnie mają go Twórca, Właściciel i Redaktor, a Custom może go otrzymać w granicach delegacji. Czytelnik i Gość nie otrzymują go automatycznie. Publikacja bieżącej treści nie publikuje historii, usuniętych danych ani historycznych plików.
- `history.read` nie omija aktualnego dostępu do obszaru i kontekstu. Wpisy o ustawieniach i członkostwie wymagają także odpowiednich aktualnych praw administracyjnego odczytu; Redaktor nie otrzymuje ich przez sam dostęp do historii treści. Listy, różnice i pobieranie historycznych plików podlegają tym samym ograniczeniom, bez ujawniania niedostępnych fragmentów zestawu zmian.
- Historia nie przechowuje haseł, tokenów, cookies, `.env` ani innych sekretów. Dotyczy danych i załączników świata obsługiwanych przez aplikację; kod repozytorium nadal wersjonuje Git, bez dodawania obserwatora wszystkich plików na dysku.
- Usunięcie świata wykonane przez Twórcę również musi zostać zarejestrowane. Zgodnie z ustaleniami 0.8 wszystkie dotychczasowe dane i historyczne wersje plików pozostają na dyskach bez automatycznego terminu czyszczenia. Operacja wycofuje świat z bieżącego dostępu, a nie niszczy historii; kaskada nie może usuwać wpisu usunięcia ani archiwalnych wersji. Odczyt zachowanej historii nadal podlega jej uprawnieniom i nie wynika z dawnej publikacji świata.

### Powiązanie z widokami MYRA i zakresem MVP

| Widok | Dane modelu pojęciowego |
|---|---|
| Relacje — `RELETIONSHIPS_GRAPH` | Istniejące karty i opisane powiązania między nimi. |
| Lokacje — `LOCATIONES_GRAPH` | Karty lokacji i ich powiązania, bez osobnych kopii kart i bez pełnej mapy przestrzennej. |
| Los — `FATE_GRAPH` | Istniejące karty postaci oraz odrębne wpisy `Influence` opisujące kierunkowy wpływ jednej postaci na inne postacie i ich działania. Dopuszczalne są różne konteksty wpływu tej samej pary, bez obowiązkowej wagi liczbowej. Należy do podstawowego MVP i etapu 7. |
| Wydarzenia — `EVENTE_GRAPH` | Istniejące wydarzenia i ich zależności, wspólne z listą wydarzeń i chronologią. Należy do podstawowego MVP i etapu 9. |

Kontrola spójności jest osobnym modułem extended MVP z etapu 10, analizującym już zapisane dane świata. Przyszłe `ConsistencyIssue` oznacza wyjaśnione ostrzeżenie z odniesieniami do analizowanych danych i możliwością uzasadnienia przez autora. Nie należy do podstawowego modelu wdrażanego w etapach 1–9; w tym zakresie zakładka Spójność pozostaje TBI. `FATE_GRAPH` opisuje wpływ postaci i nie jest kontrolą spójności.

### Granice ustaleń 0.6–0.8

- 0.7: zatwierdzone role, prywatność, macierz uprawnień i katalog parametrów w PROJECT.md; powyższe zasady opisują ich przyszłe egzekwowanie i historię zmian w MVP.
- 0.8: zatwierdzono PostgreSQL, liczbowe ID i oddzielny typ, Markdown w rekordach, format kart, niezmienność typu, katalog i reguły relacji, kod `same_as = 10`, odrębny zapis wpływu postaci, skutki usuwania, zachowanie danych i plików oraz zasadę pierwszego zatwierdzonego zapisu. Szczegółowe formaty są zapisane w PROJECT.md.
- Etap 9: szczegóły uczestników, miejsc i zależności wydarzeń; w 9.1 model czasu fikcyjnego, brakujących i niepewnych dat oraz ich porównywania, bez domyślnego kalendarza gregoriańskiego.
- Etapy implementacji: klasy, repozytoria, migracje, ograniczenia bazy i testy egzekwujące opisane zasady. Diagram pojęciowy nie oznacza jeszcze ukończenia kryterium ERD dla rzeczywistej bazy.

Ukończenie 0.6–0.7 oznacza zapisanie i sprawdzenie definicji, powiązań, liczności, zasad i macierzy uprawnień. Nie oznacza utworzenia bazy, działającej autoryzacji, komentarzy ani historii wersji; ich implementację i weryfikację planuje TODO.

Ukończenie 0.8 oznacza zapisanie i sprawdzenie zatwierdzonych formatów i reguł. Decyzje te są dokumentacją przyszłej implementacji, bez utworzenia tabel, formularzy ani backendu.

## Zasady projektowe
- Warunek zaliczenia: rzeczywiście obiektowy backend.
- Dostęp do światów sprawdza serwer, a nie tylko interfejs.
- Relacje nie mogą łączyć encji z różnych światów.
- Daty fikcyjnych światów nie powinny być uzależnione od systemowego `timestamp`.
- Na mobile graf powinien mieć alternatywną listę relacji.

## Status
Konfiguracja kontenerów znajduje się w `compose.yaml` i `docker/`; instrukcja uruchomienia jest w `README.md`. Nginx kieruje trasy aplikacji do `public/index.php`, który podłącza autoloader Composera i router. Definicje w `config/routes.php` kierują GET/HEAD dla `/`, `/index.php` i `/index.html` do `HomeController`, a 12 stałych adresów `/preview` i `/preview/...` do `PreviewController`. Wspólny renderer `BaseController` składa widoki z layoutem `templates/layouts/main.php` oraz fragmentami nagłówka, nawigacji i stopki; małe elementy współdzieli przez `ComponentRenderer`. Dawny `public/index.html` został zastąpiony szablonem `templates/home.php`; jego adres jest aliasem obsługiwanym przez PHP. Nginx udostępnia bezpośrednio CSS i `navigation.js` z `public/assets/`; treść strony głównej i dane podglądów pozostają statyczne. Kontroler błędów i zewnętrzne buforowanie punktu wejścia zapewniają kontrolowane odpowiedzi aplikacji oraz obsługę przechwyconych wyjątków z tekstową odpowiedzią awaryjną. `DatabaseConfig` i `ConnectionProvider` przygotowują jawnie przekazywane, otwierane przy pierwszym użyciu połączenie PDO dla kolejnych modułów. Dostępne są testy konfiguracji bazy i połączenia oraz routera, kontrolerów, komponentów, podglądów, integracji HTTP i odizolowane testy awarii; datowane wyniki i ograniczenia weryfikacji opisuje README. Od 3.3 działają migracje, opcjonalne dane demo oraz zapis i odczyt kont przez repozytorium. Działają rejestracja oraz [logowanie i sesja](#logowanie-i-sesja--3537). API i zapis danych świata pozostają do wdrożenia.
