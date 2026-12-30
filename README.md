# WorldGraph

Szkielet repozytorium aplikacji do organizacji i analizy spójności fikcyjnych światów.

**Działające strony** obejmują publiczne [Odkrywaj](#strony-i-nawigacja--23), [rejestrację](#rejestracja--34), [potwierdzenie adresu e-mail](#potwierdzenie-adresu-i-ponowna-wysyłka--313314), [reset hasła](#reset-zapomnianego-hasła--315), [logowanie i wylogowanie](#logowanie-i-sesja--3537), bibliotekę i [ustawienia konta](#ustawienia-konta--38). Odkrywaj i biblioteka pokazują puste listy. Tworzenie i publikowanie światów są zaplanowane w kolejnych etapach.

Interfejs korzysta z szablonów PHP, komponentów Sahara, jasnego i ciemnego motywu oraz tłumaczeń PL/EN. Środowisko Docker Compose łączy Nginx, PHP, PostgreSQL, pgAdmin i lokalną skrzynkę [Mailpit](#lokalna-poczta-smtp-i-mailpit--311).

- [Założenia projektu](PROJECT.md)
- [Plan architektury](ARCHITECTURE.md)
- [Widoki interfejsu w Figma — desktop i mobile](https://www.figma.com/design/uJj1UDCTmQoMBmMxnDGXqg/WorldGraph-%E2%80%94-All-Stitch-Views?node-id=18-42)
- [Koncepcje Sahara light/dark w Stitch](https://stitch.google.com/projects/2785863128548274388) — [źródła i ustalenia stylistyki etapu 2](PROJECT.md#materiały-koncepcyjne-interfejsu--etap-2).
- [Przykładowe repozytorium od prowadzącego](https://github.com/AdrianWii/wdpai-2027)
- [Instrukcje dla agentów](AGENTS.md)
- [Lista 36 kryteriów zaliczenia](docs/REQUIREMENTS.md)
- [Otwórz Odkrywaj](http://localhost:8080/) po uruchomieniu środowiska lokalnego.

Większość katalogów w `src/`, `database/`, `tests/` i pozostałych miejscach wskazuje **planowaną organizację kodu**; działające fragmenty opisano poniżej.

## Spis treści

- [Uruchomienie środowiska lokalnego](#uruchomienie-środowiska-lokalnego)
- [Routing](#routing)
  - [Sprawdzenie routingu](#sprawdzenie-routingu)
- [Kontrolery i widoki](#kontrolery-i-widoki)
- [Tokeny CSS i typografia](#tokeny-css-i-typografia)
- [Motywy Sahara — jasny i ciemny](#motywy-sahara--jasny-i-ciemny)
- [Tłumaczenia PL/EN](#tłumaczenia-plen)
- [Komponenty interfejsu](#komponenty-interfejsu)
- [Stany interfejsu — 2.6](#stany-interfejsu--26)
- [Kontrola dostępności — 2.7](#kontrola-dostępności--27)
- [Strony i nawigacja — 2.3](#strony-i-nawigacja--23)
- [Błędy i logi](#błędy-i-logi)
- [Composer i ładowanie klas PHP](#composer-i-ładowanie-klas-php)
- [Połączenie PostgreSQL — 3.1](#połączenie-postgresql--31)
- [Migracje i dane demonstracyjne — 3.2](#migracje-i-dane-demonstracyjne--32)
- [Konta i schemat bazy — 3.3](#konta-i-schemat-bazy--33)
  - [ERD wdrożonego schematu](#erd-wdrożonego-schematu)
  - [Sprawdzenie kont i migracji](#sprawdzenie-kont-i-migracji)
- [Rejestracja — 3.4](#rejestracja--34)
- [Logowanie i sesja — 3.5–3.7](#logowanie-i-sesja--3537)
- [Ustawienia konta — 3.8](#ustawienia-konta--38)
- [Ochrona formularzy konta — 3.9](#ochrona-formularzy-konta--39)
- [Testy logowania i wylogowania — 3.10](#testy-logowania-i-wylogowania--310)
- [Lokalna poczta SMTP i Mailpit — 3.11](#lokalna-poczta-smtp-i-mailpit--311)
- [Wspólny serwis pocztowy — 3.12](#wspólny-serwis-pocztowy--312)
- [Potwierdzenie adresu i ponowna wysyłka — 3.13–3.14](#potwierdzenie-adresu-i-ponowna-wysyłka--313314)
- [Reset zapomnianego hasła — 3.15](#reset-zapomnianego-hasła--315)
- [Testy końcowe kont — 3.16](#testy-końcowe-kont--316)
- [Kontenery i dane](#kontenery-i-dane)
  - [Lokalny pgAdmin](#lokalny-pgadmin)
- [Przydatne polecenia](#przydatne-polecenia)
- [Weryfikacja konfiguracji](#weryfikacja-konfiguracji)

## Uruchomienie środowiska lokalnego

Wymagania: Docker Desktop uruchomiony w trybie kontenerów Linux, z Docker Compose obsługującym `up --wait` (v2.20 lub nowszy). PHP i PostgreSQL na hoście nie są potrzebne.

1. W katalogu repozytorium przygotuj `.env` tylko wtedy, gdy jeszcze go nie ma.

   ```powershell
   if (-not (Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }
   ```

   W Linux/macOS użyj `test -e .env || cp .env.example .env`.

2. Ustaw własne, niepuste `POSTGRES_PASSWORD` w `.env`. Plik jest ignorowany przez Git. `APP_PORT` domyślnie wynosi `8080`; zmień go, jeśli port jest zajęty.

   Przy pierwszym uruchomieniu utwórz obok `.env` plik `.env.pgadmin-password`, jeśli jeszcze go nie ma. Wpisz w nim tylko silne, osobne hasło do [pgAdmin](#lokalny-pgadmin) w jednej linii. Git ignoruje ten plik. Zachowaj istniejący plik przy kolejnych uruchomieniach.

3. Sprawdź konfigurację, zbuduj obraz PHP i uruchom kontenery:

   ```sh
   docker compose config --quiet
   docker compose up -d --build --wait
   docker compose ps
   ```

   Domyślnie uruchomią się Nginx, PHP, PostgreSQL, [pgAdmin](http://127.0.0.1:5050/) i [Mailpit](http://127.0.0.1:8025/). Jeśli port skrzynki jest zajęty, ustaw wolny port w `MAILPIT_WEB_PORT`. Aby uruchomić samą aplikację z bazą, użyj `docker compose up -d --build --wait nginx`. Compose uruchomi zależne usługi `php` i `db` bez obu paneli.

4. Zainstaluj zależności PHP i wygeneruj autoloading przy pierwszym uruchomieniu oraz po zmianie `composer.lock`.

   ```sh
   docker compose exec php composer install --no-interaction
   ```

5. Zastosuj [migracje](#migracje-i-dane-demonstracyjne--32), żeby przygotować bazę kont. Dane demonstracyjne są opcjonalne.

   ```sh
   docker compose exec -T php php bin/migrate.php
   ```

Otwórz [Odkrywaj](http://localhost:8080/) na porcie z `.env`. Na stronie głównej gość może przejść do [logowania](http://localhost:8080/login) lub [rejestracji](http://localhost:8080/register). Po zalogowaniu otwórz bibliotekę albo wybierz „Ustawienia konta” w nagłówku.

Dla `GET /`, `GET /index.php` i `GET /index.html` router wywołuje `HomeController::index()` bez przekierowania. [Strona główna](templates/home.php) korzysta ze [wspólnego layoutu](templates/layouts/main.php) i fragmentów w `templates/partials/`. Lista działających adresów i zasady dostępu znajdują się w [opisie nawigacji](#strony-i-nawigacja--23).

## Routing

Routing realizuje własna klasa PHP `WorldGraph\Core\Http\Router`, dodana w zadaniu 1.3. `add($method, $path, $handler)` rejestruje ścieżkę dosłowną, a `addRegex($method, $pattern, $handler)` wzorzec PCRE z delimiterami. Router wymaga dopasowania całej ścieżki; nazwane grupy regex stają się parametrami. Nie obsługuje szablonów `{id}`. [Zarejestrowane trasy](config/routes.php) obejmują stronę główną, jej dwa aliasy i operacje konta. Dynamiczne trasy światów występują obecnie tylko w testach routera.

Własna klasa zapewnia wymagane dopasowania metod, ścieżek i parametrów bez instalowania biblioteki routingu ani frameworka. Oddziela wybór operacji od wysyłania odpowiedzi HTTP, co pozwala sprawdzać reguły dopasowania samodzielnymi testami CLI opisanymi niżej.

`resolve($method, $requestTarget)` zwraca status, funkcję obsługi lub `null`, `parameters`, `query` i `allowedMethods`. Punkt wejścia ustawia status HTTP oraz nagłówek `Allow` dla 405, a po dopasowaniu wywołuje funkcję z dwoma osobnymi argumentami: parametrami ścieżki i query. Parametry nie wskazują pliku ani klasy do załadowania.

- Ścieżka jest oddzielana od query przed dopasowaniem. W testowym `/worlds/42?id=99&page=2` parametrem ścieżki pozostaje `id = "42"`, a query zawiera osobne `id = "99"` i `page = "2"`.
- Wzorce porównywane są z zakodowaną ścieżką. Nazwane przechwycenia są dekodowane przez `rawurldecode()` jeden raz; query korzysta z reguł `parse_str()`, także dla list. Końcowy `/` ma znaczenie i nie jest automatycznie usuwany.
- Trasy statyczne mają pierwszeństwo przed regex, również przy niedozwolonej metodzie. Wśród pasujących regex wybierany jest pierwszy obsługujący daną metodę. Powtórna rejestracja tej samej pary metoda–ścieżka lub metoda–wzorzec jest odrzucana.
- Metody rozróżniają wielkość liter. `HEAD` korzysta z jawnej trasy `HEAD` albo z `GET`; funkcja obsługi jest wykonywana, a warstwa HTTP pomija ciało odpowiedzi. `OPTIONS` wymaga jawnej rejestracji i obecnie nie ma takiej trasy.
- Nieprawidłowy format żądania daje wynik 400, brak dopasowania 404, a niedozwolona metoda 405 z listą dozwolonych metod, uwzględniającą `HEAD` przy `GET`. Punkt wejścia kieruje te wyniki do `ErrorController`, zachowuje status i `Allow` przy 405 oraz pomija ciało odpowiedzi na `HEAD`. Obsługę awarii opisuje sekcja [Błędy i logi](#błędy-i-logi).

Przekazywanie tras przez Nginx, dodane w zadaniu 1.4, zachowuje bezpośrednią obsługę istniejących plików i kieruje pozostałe adresy do routera PHP. Osobna reguła `location = /` przekazuje `/` do `index.php` przez wewnętrzne `rewrite`, zachowując metodę i query. Dla innych adresów `try_files` obsługuje istniejący plik lub katalog, a przy ich braku przekazuje żądanie do `/index.php$is_args$args`. Oryginalne `REQUEST_URI`, metoda i query są przekazywane przez FastCGI; adres w przeglądarce pozostaje bez zmian. `OPTIONS /` dociera teraz do PHP i otrzymuje 405 z `Allow: GET, HEAD`.

Ten podział pozwala Nginx udostępniać zasoby statyczne bez wykonywania PHP, a routerowi rozstrzygać adresy aplikacji. Nie przekazuje wszystkich plików przez kontroler PHP ani nie wymaga przekierowania przeglądarki. Połączenie obu warstw sprawdzają opisane niżej testy HTTP.

CSS i JavaScript obsługuje bezpośrednio Nginx. Po przeniesieniu HTML do szablonów adres `/index.html` trafia przez istniejące `try_files` do routera PHP. Ukryte ścieżki, również w katalogach zasobów, są blokowane, a nieistniejące skrypty PHP otrzymują 404 przed PHP-FPM. Pliki spoza `public/`, w tym layout i fragmenty widoków, nie są udostępniane. Dynamiczne dopasowania routera pozostają objęte testami CLI.

Testy routera nie wymagają nowego frameworka:

```sh
docker compose exec -T php php tests/Unit/RouterTest.php
```

Oczekiwany wynik: `Router tests: 22 scenarios passed.` Skrypt zwraca kod 1 przy błędzie. Testy obejmują wybór operacji, regex, parametry, query, kodowanie, pierwszeństwo tras, `HEAD`, błędną konfigurację i wyniki 400/404/405.

Sprawdzenie połączenia Nginx z PHP wykonuje osobny test HTTP:

```sh
docker compose exec -T php php tests/Integration/RoutingHttpTest.php
```

Domyślnym adresem jest `http://nginx` w sieci Compose. Inny adres można przekazać jako pierwszy argument skryptu. Test sprawdza treść strony głównej i jej aliasów, zasoby CSS/JS, komunikaty błędów, metody HTTP, query, język i ochronę plików. Obejmuje także formularze konta, dostęp do tras chronionych i niedostępność wycofanych podglądów. Nie zapisuje kont. Liczbę scenariuszy dla każdej sprawdzonej wersji znajdziesz w [wynikach](#weryfikacja-konfiguracji).

### Sprawdzenie routingu

Zadanie 1.9 zamyka przegląd pokrycia i potwierdzenie istniejących testów szkieletu PHP. Ich zakres obejmuje poniższe zachowania, więc nie wymaga dodawania osobnego testu HTTP parametrów ani nowych tras aplikacji. Datowane wyniki znajdują się w [weryfikacji konfiguracji](#weryfikacja-konfiguracji).

| Wymaganie | Scenariusz i oczekiwany wynik | Test |
|---|---|---|
| Poprawne adresy aplikacji | `GET /`, `/index.php` i `/index.html` zwracają 200 oraz identyczny HTML; CSS zwraca 200 i właściwą treść. | [RoutingHttpTest.php](tests/Integration/RoutingHttpTest.php) |
| Poprawny parametr ścieżki | Testowa trasa `/worlds/42?id=99&page=2` przekazuje `id = "42"` w parametrach ścieżki oraz osobne `id = "99"` w query. | [RouterTest.php](tests/Unit/RouterTest.php), scenariusz `named path parameters and query remain separate` |
| Błędny format identyfikatora | Testowy wzorzec `[1-9][0-9]*` odrzuca `abc`, `0`, `-1` i `01` jako brak dopasowania, ze statusem 404. | [RouterTest.php](tests/Unit/RouterTest.php), scenariusz `regex constraints reject identifiers outside the registered format` |
| Niedozwolona metoda | `POST` dla każdego z trzech adresów strony zwraca 405 i `Allow: GET, HEAD`; testy routera sprawdzają też brak funkcji obsługi przy niedozwolonej metodzie. | [RoutingHttpTest.php](tests/Integration/RoutingHttpTest.php) i [RouterTest.php](tests/Unit/RouterTest.php) |
| Nieznana trasa | Adres bez zarejestrowanej trasy otrzymuje 404; test routera sprawdza także brak funkcji obsługi. | [RoutingHttpTest.php](tests/Integration/RoutingHttpTest.php) i [RouterTest.php](tests/Unit/RouterTest.php), scenariusz `unknown paths report 404 without a handler` |
| Błędny format żądania | Niepoprawne query `/?q=%GG` otrzymuje 400. | [RoutingHttpTest.php](tests/Integration/RoutingHttpTest.php) |
| Odpowiedź na `HEAD` | `HEAD` dla strony oraz błędów 400 i 404 zachowuje właściwy status i zwraca puste ciało. | [RoutingHttpTest.php](tests/Integration/RoutingHttpTest.php) |

Przykładowa trasa regex dla adresów takich jak `/worlds/42` istnieje tylko w izolowanych testach CLI. Nie jest publiczną trasą działającego modułu światów. W [konfiguracji aplikacji](config/routes.php) istnieją trzy adresy strony głównej, `/register`, `/verify-email`, `/verify-email/resend`, `/forgot-password`, `/reset-password`, `/login`, `/logout`, `/library`, `/account/settings` oraz dwie trasy POST do zapisu [ustawień konta](#ustawienia-konta--38). Dlatego HTTP 404 dla `/worlds/42` potwierdza obsługę nieznanej trasy, a nie sprawdzenie istnienia świata. Kontrola formatu w testowym regex nie dowodzi walidacji zakresu `BIGINT`, istnienia rekordu, izolacji światów ani uprawnień. Te kontrole należą do wdrażania modułu światów w etapie 4.

Przegląd obejmuje także regresję renderowania w [ControllerTest.php](tests/Unit/ControllerTest.php) i odpowiedzi awaryjnych w [ErrorHandlingTest.php](tests/Integration/ErrorHandlingTest.php). Polecenia ich uruchomienia opisują sekcje [Kontrolery i widoki](#kontrolery-i-widoki) oraz [Błędy i logi](#błędy-i-logi).

## Kontrolery i widoki

Renderowanie w bazowym kontrolerze, dodane w zadaniach 1.5–1.7, używa `BaseController` ze wspólną chronioną metodą `render(string $view, array $data = [], ?string $layout = null): void` i `HomeController` z akcją `index(array $parameters, array $query): void`. Definicje tras wskazują metodę istniejącego obiektu kontrolera. Router i punkt wejścia zachowują dotychczasowy kontrakt; nie wybierają klasy ani pliku z danych żądania.

Wspólne renderowanie stron pozostaje w bazowym kontrolerze, dzięki czemu kontrolery korzystają z jednego mechanizmu wyboru i buforowania szablonów. Dla małych fragmentów interfejsu działa osobny `ComponentRenderer`; nie zastępuje renderowania stron i nie dodaje zewnętrznego silnika szablonów. Widoki i layout są plikami PHP. Zachowanie mechanizmu sprawdzają testy kontrolerów opisane niżej.

Renderowanie przyjmuje logiczną nazwę widoku, np. `home` lub `account/overview`, oraz opcjonalnie layoutu, np. `layouts/main`. Odpowiadające pliki `.php` są wybierane wyłącznie z `templates/`, poza katalogiem publicznym. Nazwy mogą zawierać litery ASCII, cyfry, `_`, `-` oraz `/` rozdzielający segmenty. Nieprawidłowe nazwy są odrzucane; sprawdzana jest też rzeczywista ścieżka pliku, w tym dowiązania symboliczne, jego typ i dostępność do odczytu. Obie ścieżki są sprawdzane przed wykonaniem widoku.

Widok otrzymuje dane jako tablicę `$data` w statycznej funkcji, bez `extract()` i bez dostępu do obiektu kontrolera przez `$this`. Widok i layout mają ponadto jawne zmienne `$components` z rendererem fragmentów oraz `$translator` z tłumaczem żądania; klucze w `$data` nie zastępują tych zmiennych. Layout otrzymuje `$data` oraz osobną zmienną `$content` z wyrenderowaną treścią widoku; klucz `content` w danych nie zastępuje tej zmiennej. Wartości nie są automatycznie kodowane; szablon koduje niezaufany tekst w miejscu wstawiania do HTML. Wspólny layout koduje tytuł i opis przez `htmlspecialchars()` z UTF-8. `$content` jest HTML-em wygenerowanym przez zaufany widok i trafia do dokumentu jako treść, bez ponownego kodowania.

Widoki PHP są zaufanym kodem projektu i mają zachowywać bufor renderera. Renderer osobno buforuje widok i layout, a wynik emituje dopiero po ich poprawnym wykonaniu. Przy wyjątku lub niezrównoważonych buforach sprząta bufory otwarte podczas tej operacji. Przekazanie `null` jako layoutu zachowuje dotychczasowe renderowanie samego widoku.

Nieprawidłowa nazwa powoduje `InvalidArgumentException`, a brak lub niedostępność widoku albo layoutu `RuntimeException`. Przy żądaniu HTTP nieoczekiwany wyjątek dociera do obsługi awarii w punkcie wejścia; użytkownik otrzymuje ogólną odpowiedź 500, bez szczegółów wyjątku.

Strona główna korzysta z następującego podziału:

| Plik | Odpowiedzialność |
|---|---|
| `templates/layouts/main.php` | Dokument HTML, metadane, CSS, odnośnik „Przejdź do treści” i `main` z treścią widoku. |
| `templates/partials/header.php` | Logo, nagłówek i dołączenie wspólnej nawigacji. |
| `templates/partials/navigation.php` | Odnośniki zależne od stanu sesji, menu konta i formularz wylogowania. |
| `templates/partials/footer.php` | Stopka i powrót na początek bieżącej strony. |
| `templates/home.php` | Odkrywaj z pustą listą publicznych światów i odnośnikami zależnymi od zalogowania. |

Fragmenty są dołączane ze stałych ścieżek projektu. Dla gościa Odkrywaj działa bez zapytań do bazy. Po zalogowaniu kontroler pobiera aktualne dane konta. Lista własnych i udostępnionych światów należy do 4.3, a katalog opublikowanych światów do 8.2.

Testy renderowania uruchamia się bez dodatkowego frameworka:

```sh
docker compose exec -T php php tests/Unit/ControllerTest.php
```

Sprawdzają przekazywanie danych i izolację zmiennych, składanie z layoutem, kodowanie metadanych, odrzucenie nieprawidłowych ścieżek, błędy i buforowanie oraz obsługę strony przez kontroler i trzy istniejące adresy. Tymczasowe szablony powstają w unikalnym podkatalogu `templates/` i są usuwane w `finally`. Test dowiązania jest jawnie pomijany, jeżeli platforma nie umożliwia jego utworzenia; wynik pokazuje liczbę pominiętych scenariuszy.

## Tokeny CSS i typografia

Wartości wyglądu są wydzielone do [tokens.css](public/assets/css/tokens.css), ładowanego przed regułami komponentów, nawigacji i stron przez wspólny layout. Oddzielny arkusz zastępuje definicje na początku pliku reguł, dzięki czemu kolory, typografię, odstępy i zaokrąglenia można zmieniać w jednym miejscu. Reguły komponentów i stron korzystają z tych wartości przez `var(...)`.

Grupy tokenów mają prefiksy `--color-*`, `--font-*`, `--text-*`, `--space-*` oraz `--radius-*`. Odstępy opierają się na skali 4 px zapisanej w `rem`. Szerokości układu i progi zmiany widoku są zdefiniowane w regułach stron i nawigacji.

Dostępne są **Sahara Light** i **Sahara Dark**: ciepłe jasne lub ciemne tło i pomarańczowy akcent. Korzystają z nich Odkrywaj, biblioteka, formularze i strony błędów. Reguły typografii, odstępów i układu są wspólne. Zachowanie przełącznika opisuje poniższa sekcja.

Fonty są udostępniane lokalnie z `public/assets/fonts/` przez `@font-face` z `font-display: swap`. Otwarcie strony nie wymaga połączenia z Google Fonts. Zestaw obejmuje podstawowy alfabet łaciński i rozszerzony z polskimi znakami:

| Rodzina | Zastosowanie i pliki | Licencja |
|---|---|---|
| Manrope | Tekst interfejsu; `manrope-latin.woff2`, `manrope-latin-ext.woff2`, wagi 200–800 | [SIL OFL 1.1](public/assets/fonts/OFL-Manrope.txt) |
| EB Garamond | Nagłówki; `eb-garamond-latin.woff2`, `eb-garamond-latin-ext.woff2` oraz odpowiedniki `eb-garamond-italic-*`, wagi 400–800 | [SIL OFL 1.1](public/assets/fonts/OFL-EB-Garamond.txt) |
| Courier Prime | Drobne informacje pomocnicze; `courier-prime-latin.woff2`, `courier-prime-latin-ext.woff2`, waga 400 | [SIL OFL 1.1](public/assets/fonts/OFL-Courier-Prime.txt) |

Źródłem plików jest [oficjalne API Google Fonts](https://fonts.googleapis.com/css2?family=Courier+Prime&family=EB+Garamond:ital,wght@0,400..800;1,400..800&family=Manrope:wght@200..800&display=swap) i wskazane przez nie zasoby `fonts.gstatic.com`, pobrane 2026-12-02: Manrope v23, EB Garamond v33 i Courier Prime v11. Oryginalne licencje zachowano przy fontach; systemowe fonty zastępcze są zdefiniowane w tokenach.

Weryfikacja ręczna po uruchomieniu środowiska:

1. Otwórz `/` i nieznany adres, np. `/nieistniejaca-strona`, przy szerokościach 320, 390 i 1440 px. Sprawdź nagłówki, polskie znaki, czytelność odnośników i brak poziomego przewijania.
2. W narzędziach przeglądarki sprawdź kolejność `tokens.css` → `components.css` → `navigation.css` → `style.css` (na ekranach konta dodatkowo `auth.css`), odpowiedzi 200 dla arkuszy i fontów oraz faktycznie używane rodziny fontów.
3. Przejdź klawiszem Tab do „Przejdź do treści”, aktywuj Enterem i sprawdź dalszą nawigację. Wyniki wykonanych kontroli są zapisane w [weryfikacji konfiguracji](#weryfikacja-konfiguracji).

## Motywy Sahara — jasny i ciemny

Wspólny nagłówek zawiera dwustanowy przycisk **Ciemny motyw**: wciśnięty oznacza motyw ciemny, wyłączony — jasny. Można go obsłużyć Enterem i spacją. Przy szerokości do 420 px etykieta jest wizualnie ukryta, ale pozostaje dostępna dla czytników ekranu; widoczna jest ikona księżyca. Wybrano prosty przełącznik dwóch motywów, bez osobnej opcji „Systemowy”. Przełącznik działa również przed zalogowaniem.

[theme.js](public/assets/js/theme.js) odczytuje z `localStorage` wyłącznie `light` albo `dark` pod kluczem `worldgraph.theme`. Zapisany ręczny wybór ma pierwszeństwo. Przy braku poprawnej wartości strona korzysta z `prefers-color-scheme` i reaguje na jego zmiany do pierwszego ręcznego przełączenia. Wybrany wygląd ustawia przez `data-theme` na `html`. Preferencja jest lokalna dla przeglądarki i adresu aplikacji, nie jest ustawieniem konta ani danych świata.

Klasyczny skrypt jest ładowany w `head`, przed arkuszami, bez `defer` i `async`. Dzięki temu wybiera motyw przed wyświetleniem treści; obsługę przycisku podpina po zbudowaniu DOM i dopiero wtedy go ujawnia. Aktualizuje również obie deklaracje `meta theme-color`. `navigation.js` nadal korzysta z `defer`. Palety i natywne kontrolki formularzy otrzymują odpowiadający im `color-scheme` w `tokens.css`.

Bez JavaScript przycisk jest ukryty, a CSS wybiera motyw systemowy. Gdy przeglądarka odmawia dostępu do `localStorage`, strona nadal działa, a przełączenie zachowuje efekt w bieżącym dokumencie. Przy odmowie zapisu nowy wybór może nie przetrwać odświeżenia: ponownie odczytywana jest wcześniejsza poprawna preferencja albo system. Błędne wartości zapisu są ignorowane; skrypt nie czyści innych danych przeglądarki.

Jasną paletę oparto na materiałach Sahara z PROJECT.md. Akcent dopasowano z koncepcyjnego `#c2652a` do `#a55221`, a hover do `#91451b`, aby zachować czytelność małego tekstu na wszystkich trzech powierzchniach. Zachowano dotychczasowe kolory ciemnej palety. Pomiary wybranych par i ograniczenia są w [wynikach weryfikacji](#weryfikacja-konfiguracji).

Sprawdzenie ręczne po uruchomieniu środowiska:

1. Otwórz `/`, przełącz „Ciemny motyw”, odśwież stronę i przejdź do `/login`, `/register` oraz nieznanego adresu. Sprawdź również bibliotekę i ustawienia po zalogowaniu. Wybór powinien pozostać spójny.
2. Sprawdź Tab, Enter i spację oraz widoczny fokus. Na telefonie sprawdź ikonę motywu i otwieranie menu; zmiana motywu nie powinna zmieniać bieżącego adresu ani układu stron.
3. Aby powtórzyć pierwszy odczyt systemu, usuń tylko klucz `worldgraph.theme` w narzędziach przeglądarki i odśwież. Zmień preferencję systemową lub jej emulację: bez ręcznego wyboru strona powinna za nią podążać, a po ręcznym wyborze zachować własny motyw.
4. Wyłącz JavaScript i odśwież: motyw powinien wynikać z systemu, przycisk motywu być ukryty, a główna nawigacja pozostać dostępna. Po kontroli włącz JS ponownie.
5. Przy zablokowanym zapisie przeglądarki sprawdź, czy przełączanie nadal działa w bieżącej stronie i nie powoduje błędu skryptu.

Kolejność ładowania skryptu i obecność przycisku sprawdza [test kontrolerów](tests/Unit/ControllerTest.php), a udostępnianie skryptu przez Nginx sprawdza [test HTTP](tests/Integration/RoutingHttpTest.php). Działanie preferencji i pierwsze renderowanie sprawdź także w przeglądarce.

## Tłumaczenia PL/EN

Wspólny nagłówek udostępnia odnośniki **PL** i **EN**, również bez konta i JavaScriptu. PHP renderuje tytuły, opisy, etykiety, teksty dostępności, komunikaty formularzy i strony błędów w wybranym języku. `html lang` i `Content-Language` odpowiadają językowi interfejsu. Nazwa wyświetlana użytkownika pozostaje w oryginalnym brzmieniu.

Kolejność wyboru: poprawne `?lang=pl` lub `?lang=en` → poprawne cookie `worldgraph_language` → domyślny polski. Inne wartości, tablice i próby wskazania pliku są ignorowane. Nie odczytujemy automatycznie języka przeglądarki. Jawny wybór przy żądaniu GET zapisuje cookie na 365 dni, dla ścieżki `/`, z `HttpOnly`, `SameSite=Lax` i `Secure` przy HTTPS; HEAD i pozostałe metody go nie zapisują. Na lokalnym HTTP nie ustawia się `Secure`.

Gdy język został wybrany jawnie, lokalne odnośniki niosą `lang`, więc wybór przetrwa przejścia również bez przesyłania cookie. Przy samym zapisanym cookie adresy pozostają zwykłymi ścieżkami. Fragmenty strony nie powodują przeładowania. Przełącznik PL/EN zachowuje bieżącą ścieżkę, ale usuwa pozostałe parametry query. Przy wdrażaniu filtrów i paginacji trzeba zachować zatwierdzone parametry danego widoku.

Wybrano tłumaczenie po stronie PHP ze słownikami i cookie, aby pełny HTML i błędy były gotowe w wybranym języku bez JS. Tłumaczenie DOM przez JavaScript i zapis wyłącznie w `localStorage` wymagałyby osobnego przekazywania preferencji do PHP. Nie dodano biblioteki, konta, sesji ani endpointu językowego.

| Plik | Odpowiedzialność |
|---|---|
| [pl.php](resources/lang/pl.php), [en.php](resources/lang/en.php) | Wspólny zestaw kluczy zwykłego tekstu, m.in. `common.nav.library`, `auth.account.title` i `errors.404.title`. |
| [Translator.php](src/Core/I18n/Translator.php) | `t($key, $parameters)`, interpolacja `{name}`, fallback do PL, odczyt z ustalonych plików, bezpieczne lokalne linki językowe. |
| [LanguagePreference.php](src/Core/I18n/LanguagePreference.php) | Wybór języka z danych żądania i cookie, bez zapisu nagłówków i danych użytkownika. |
| `public/index.php`, `config/routes.php` | Utworzenie tłumacza dla żądania, nagłówki i cookie, przekazanie do kontrolerów i błędów. |
| `BaseController`, kontrolery i szablony | Wspólny tłumacz w kontrolerze i jawna zmienna `$translator` w widokach; kodowanie tekstu w miejscu wstawiania do HTML. |

Brakujący klucz EN korzysta z polskiego odpowiednika; całkiem nieznany zwraca nazwę klucza. Test zgodności słowników ma wykrywać takie braki przed ukończeniem zmiany. Tłumacz zwraca tekst, a nie HTML; szablony i istniejące komponenty kodują również podstawione parametry. Przy braku autoloadera, katalogu lub renderera błędu awaryjna odpowiedź 500 pozostaje stałym tekstem PL/EN, bez zależności od tłumacza. Zachowano statusy, `Allow`, `Cache-Control: no-store` dla awarii i puste ciało HEAD.

W [rejestracji](#rejestracja--34) komunikaty walidacji są tłumaczone po stronie PHP. Komponent pola koduje wartości i błędy oraz wiąże opisy z polem przez `aria-invalid` i `aria-describedby`.

Test tłumaczeń uruchom poleceniem:

```sh
docker compose exec -T php php tests/Unit/TranslationTest.php
```

Test sprawdza spójność słowników oraz to, czy dostępne nazwy odnośników języka zawierają widoczne skróty PL/EN i pełne nazwy języków. Dodatkowe kontrole obejmują [nawigację](#strony-i-nawigacja--23) i [obsługę błędów](#błędy-i-logi).

Sprawdzenie ręczne:

1. Otwórz `/`, wybierz EN, odśwież stronę, przejdź do logowania i zaloguj się. W bibliotece oraz ustawieniach sprawdź angielskie etykiety i niezmienioną nazwę użytkownika. Wybierz PL i powtórz.
2. Sprawdź Tab i Enter na odnośnikach języka, widoczny fokus, oba motywy oraz szerokości 320, 390 i 1440 px.
3. Wyłącz JavaScript i sprawdź oba odnośniki. Aby sprawdzić przejścia bez zapisanej preferencji, usuń tylko cookie `worldgraph_language`, wejdź z `?lang=en` i używaj odnośników strony.
4. Sprawdź `/nieistniejaca-strona?lang=en` (404), `/?lang=en&q=%GG` (400) oraz `curl.exe -i -X POST http://localhost:8080/?lang=en` (405 i `Allow: GET, HEAD`). Wybór języka nie zmienia statusu ani uprawnień.

## Komponenty interfejsu

[ComponentRenderer](src/Core/View/ComponentRenderer.php) udostępnia `render(string $name, array $props = []): string`. Widoki wywołują go przez `$components`; otrzymany HTML wstawiają do szablonu. Wybrano wspólne fragmenty PHP wraz z [components.css](public/assets/css/components.css), aby współdzielić zarówno strukturę HTML, jak i wygląd. Same wzorce HTML z CSS wymagałyby powtarzania znaczników w kolejnych modułach. Nie powstaje uniwersalny generator formularzy ani nowy renderer stron.

| Nazwa i szablon | Parametry |
|---|---|
| [button](templates/components/button.php) | Wymagany `label`. Opcjonalne `href` (domyślnie `null`, czyli przycisk), `variant`: `primary`/`secondary`/`danger`, `type`: `button`/`submit`/`reset` (domyślnie `button`), `disabled` i tekstowy `icon`. |
| [form-field](templates/components/form-field.php) | Wymagane `id`, `name`, `label`. `type`: `text`/`email`/`password`/`search`/`textarea`/`select`/`checkbox`, domyślnie `text`. Opcjonalne `value`, `help`, `error`, `required`, `disabled`, `placeholder`, `autocomplete` oraz parametry właściwe dla rodzaju pola opisane niżej. |
| [alert](templates/components/alert.php) | Wymagany `message`; opcjonalne `title`, `variant`: `info`/`success`/`warning`/`error` i `announce` typu bool. Domyślne `variant=info`, `announce=true`. Ogłaszane `warning` i `error` mają `role="alert"`, pozostałe `role="status"`. `announce=false` pomija rolę i ogłaszanie, zachowując tekst i wygląd. |
| [card](templates/components/card.php) | Wymagany `title`. Opcjonalne `text`, `meta`, `number`, `symbol`, `variant`: `default`/`feature`, `headingLevel`: liczba 2–6 (domyślnie 3) oraz `actions`: lista parametrów komponentu `button`. |

Przykład użycia w widoku PHP; są to fragmenty prezentacji bez obsługi zapisu formularza:

```php
<?= $components->render('form-field', [
    'id' => 'world-title', 'name' => 'title', 'label' => 'Nazwa świata',
    'help' => 'Wpisz nazwę projektu.', 'required' => true,
]) ?>
<?= $components->render('button', ['label' => 'Zapisz', 'type' => 'submit']) ?>
<?= $components->render('alert', ['title' => 'Informacja', 'message' => 'Przykładowy komunikat.']) ?>
<?= $components->render('card', [
    'title' => 'Przykładowa karta', 'text' => 'Opis elementu interfejsu.',
    'actions' => [['label' => 'Strona główna', 'href' => '/']],
]) ?>
```

Nazwę komponentu wybiera kod widoku z czterech dozwolonych wartości. Parametry mają jawne typy: tekst jest ciągiem znaków, flagi `bool`, a listy tablicami bez kluczy nazwanych. Nieznane nazwy, parametry, typy i warianty powodują `InvalidArgumentException`. Niedostępny szablon powoduje `RuntimeException`. Walidacja parametrów odbywa się przed generowaniem fragmentu; renderer nie wypisuje częściowego wyniku i przy błędzie sprząta swój bufor.

Każdy komponent wykonuje się w odizolowanym zakresie z tablicą `$props`, bez `extract()`. Tekst i atrybuty są kodowane przez `htmlspecialchars()` z `ENT_QUOTES | ENT_SUBSTITUTE` i UTF-8. API nie przyjmuje surowych slotów HTML; akcje karty są renderowane jako zagnieżdżone, zwalidowane przyciski. Komponenty nie wykonują SQL, operacji HTTP ani autoryzacji; prawa i zapis danych pozostają odpowiedzialnością backendu odpowiedniego modułu.

Odnośnik przycisku może wskazywać wyłącznie ścieżkę zaczynającą się od `/` albo fragment `#`. Adresy `//`, znaki sterujące, spacje i ukośniki wsteczne są odrzucane, podobnie jak zewnętrzne adresy i schematy takie jak `javascript:`. Link nie może mieć `type="submit"` ani `type="reset"`. Nieaktywny link nie ma `href`, zachowuje `role="link"`, `aria-disabled="true"` i `tabindex="-1"`; nieaktywny przycisk korzysta z natywnego `disabled`.

Pola formularzy wymagają unikalnego na stronie `id`, zaczynającego się literą ASCII i zawierającego dalej wyłącznie litery ASCII, cyfry, `_` lub `-`. `name` określa nazwę przyszłego parametru formularza. Etykieta wskazuje pole przez `for`; niepuste opisy `help` i `error` otrzymują identyfikatory `{id}-help` i `{id}-error` oraz odwołania `aria-describedby`. Błąd dodaje `aria-invalid="true"`.

- Tylko `textarea` przyjmuje `rows`, liczbę całkowitą 1–20, domyślnie 4; tekst jest kodowany wewnątrz elementu.
- Tylko `select` przyjmuje `options`: listę `['value' => 'wartość', 'label' => 'Etykieta']`. Wartości i etykiety są tekstem; wybór porównuje `value` jako ciąg znaków, również `'0'`.
- Tylko `checkbox` przyjmuje `checked`; domyślna wartość wysyłana to `'1'`, a zaznaczenie wymaga jawnego `true`.
- Pole `password` nie odtwarza wartości. Przekazanie niepustego `value` jest odrzucane.

Formularze konta współdzielą pola, komunikaty i przyciski. Strony błędów korzystają z przycisku powrotu. `card` jest komponentem prezentacji, niezależnym od przyszłego modelu kart świata. Układy stron pozostają w ich szablonach.

Testy kontraktów, kodowania i integracji uruchamia się bez nowego frameworka:

```sh
docker compose exec -T php php tests/Unit/ComponentTest.php
```

Regresję renderowania i obsługi awarii zapewniają istniejące testy opisane w [Kontrolerach i widokach](#kontrolery-i-widoki), [Routingu](#routing) i [Błędach i logach](#błędy-i-logi). Wyniki kontroli mobilnej, desktopowej i klawiatury opisuje [weryfikacja konfiguracji](#weryfikacja-konfiguracji).

## Stany interfejsu — 2.6

[Odkrywaj](templates/home.php) i [biblioteka](templates/library/index.php) pokazują stan pustej listy. Powodzenie i błąd można sprawdzić w [ustawieniach konta](#ustawienia-konta--38). Wzorce z etapu 2.6 pozostają regułami dla kolejnych modułów po usunięciu osobnej galerii.

| Stan | Wzorzec i zasada przyszłego użycia |
|---|---|
| Pusta lista | Karta z wyjaśnieniem braku dodanej zawartości. Brak wyników wyszukiwania ma osobny tekst o zmianie lub wyczyszczeniu filtrów. Brak dostępu i TBI nie są pustą listą. Akcja utworzenia wymaga istniejącej operacji i uprawnienia. |
| Ładowanie | Czytelny tekst oraz dekoracyjny, nieruchomy wskaźnik. W module pokazuj stan tylko podczas rzeczywistej operacji, bez sztucznych opóźnień i wymyślonego procentowego postępu. |
| Powodzenie | Komunikat `success` dopiero po potwierdzonym zakończeniu. Zapis świata wymaga zatwierdzenia danych i historii; samo rozpoczęcie żądania nie potwierdza zapisu. |
| Błąd | Komunikat `error` z bezpiecznym wyjaśnieniem i dostępną dalszą czynnością. Zachowuj roboczą treść przy poprawialnym błędzie i konflikcie 409; ponawiaj tylko istniejącą operację, którą można bezpiecznie powtórzyć. |

Komponent [alert](templates/components/alert.php) używa domyślnie roli `status` dla zwykłej informacji i powodzenia oraz `alert` dla ostrzeżenia i błędu. Tryb `announce=false` jest przeznaczony do tekstu statycznego. Podczas przyszłych operacji asynchronicznych ustawiaj `aria-busy` wyłącznie na aktualizowanym obszarze i usuwaj po zakończeniu operacji.

Sprawdź pustą listę na `/` i po zalogowaniu na `/library`. W ustawieniach konta testowego spróbuj zapisać pustą nazwę, a potem prawidłową. Sprawdź komunikat błędu wraz z etykietą pola i jednorazowe potwierdzenie poprawnego zapisu. Role i kodowanie tekstu sprawdza [test komponentów](tests/Unit/ComponentTest.php), a zachowanie formularzy [test ustawień konta](tests/Integration/AccountSettingsHttpTest.php).

## Kontrola dostępności — 2.7

Sprawdzaj [dostępne strony](#strony-i-nawigacja--23) i widoki błędów w obu językach i motywach Sahara. Wcześniejsze wyniki z 2.7 dotyczą ówczesnego interfejsu. Każdy nowy przepływ wymaga osobnej kontroli.

[Nagłówek](templates/partials/header.php) nadaje odnośnikom nazwy „PL — Polski” i „EN — English”. Nazwa dostępna zachowuje widoczną etykietę oraz wyjaśnia język. Zachowanie fokusu i menu zależy od [nawigacji](public/assets/js/navigation.js) i jej [arkusza CSS](public/assets/css/navigation.css).

Powtórzenie kontroli po [uruchomieniu środowiska](#uruchomienie-środowiska-lokalnego):

1. Otwórz `http://localhost:8080/`, następnie sprawdź formularze logowania i rejestracji oraz po zalogowaniu bibliotekę i ustawienia. Sprawdź PL/EN i oba motywy przy szerokościach 320, 390, 768 i 1440 px.
2. Przejdź interfejs przez Tab i Shift+Tab. Pierwszy skip-link powinien pozwolić ominąć nagłówek i przejść do treści; fokus ma pozostać widoczny, nieobcięty i zgodny z kolejnością elementów. Enter aktywuje odnośniki, Enter i spacja przyciski; Escape zamyka rozwinięte menu i przywraca fokus jego przyciskowi. Sprawdź też odrębny odnośnik do ustawień konta oraz zmianę szerokości z otwartym menu, w tym granicę 1100/1101 px. Fokus nie może pozostać w ukrytym elemencie.
3. Sprawdź nazwy kontrolek w drzewie dostępności przeglądarki: menu, motyw, PL/EN i pola. Etykieta pola powinna wskazywać jego `id`, a opis i błąd mieć prawidłowe powiązanie.
4. Zmierz kontrast rzeczywiście użytych par tekst/tło w obu motywach, także komunikatów i stanów kontrolek. Robocze progi to co najmniej 4,5:1 dla zwykłego tekstu i 3:1 dla dużego tekstu zgodnie z [wyjaśnieniem W3C](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html). Osobno sprawdź widoczność fokusu; dekoracyjnych obramowań i nieaktywnych kontrolek nie oceniaj automatycznie jako zwykłego tekstu.
5. Ustaw rzeczywiste powiększenie przeglądarki do 200%, kontrolując również wartości pośrednie. Sprawdź czytelność, dostępność kontrolek i brak nakładania albo utraty treści. Zmniejszenie samego viewportu lub `transform: scale()` nie zastępuje tej próby.
6. W narzędziach deweloperskich podmień na chwilę tekst nazwy użytkownika i komunikatu na długą nazwę, kilka akapitów oraz ciąg bez spacji. Sprawdź zawijanie i dostęp do pełnej treści. Po odświeżeniu powinny wrócić oryginalne teksty bez zapisu w bazie.
7. Wyłącz JavaScript i sprawdź główne odnośniki, PL/EN, formularze i menu konta. Motyw powinien wynikać z preferencji systemowej. Następnie włącz JavaScript. Sprawdź odpowiedzi 400 dla `/?lang=en&q=%GG`, 404 dla `/nieistniejaca-strona?lang=en` oraz 405 dla `curl.exe -i -X POST http://localhost:8080/?lang=en`. Odpowiedź 500 i jej wariant awaryjny sprawdza [test odizolowanych awarii](#błędy-i-logi).

Zapisuj datę, wersję przeglądarki, strony, języki, motywy, szerokości, poziomy zoomu, wyniki i niewykonane kontrole w [weryfikacji konfiguracji](#weryfikacja-konfiguracji). Testy PHP sprawdzają semantykę i regresję renderowania; nie zastępują kontroli wizualnej, klawiatury ani rzeczywistego zoomu. Podstawą roboczych kontroli są również [widoczny fokus — W3C](https://www.w3.org/WAI/WCAG22/Understanding/focus-visible.html) i [powiększenie tekstu — W3C](https://www.w3.org/WAI/WCAG22/Understanding/resize-text.html). Wersja, poziom i zakres formalnej oceny WCAG nadal wymagają potwierdzenia zgodnie z [kryterium 19](docs/REQUIREMENTS.md#19-zgodność-z-wcag); raport całej gotowej aplikacji przewiduje TODO 12.4.

## Strony i nawigacja — 2.3

Otwórz [Odkrywaj](http://localhost:8080/) po uruchomieniu środowiska. Jeśli w `.env` ustawiono inny `APP_PORT`, zmień port w adresie.

| Widok | Adres | Dostęp i zawartość |
|---|---|---|
| [Odkrywaj](templates/home.php) | `/`, `/index.php`, `/index.html` | Dla każdego. Pusta lista publicznych światów, odnośniki do logowania i rejestracji dla gościa oraz przejście do biblioteki po zalogowaniu. |
| [Logowanie](templates/auth/login-form.php) | `/login` | Formularz dla gościa. Po zalogowaniu użytkownik wraca do dozwolonej strony lub trafia do biblioteki. |
| [Rejestracja](templates/auth/register-form.php) | `/register` | Formularz dla gościa. Po zgłoszeniu otwiera się ekran logowania. |
| [Potwierdzenie adresu](templates/auth/verify-email.php) | `/verify-email` | Z linku w wiadomości można zatwierdzić adres. Bez linku formularz pozwala poprosić o nową wiadomość. |
| [Nie pamiętam hasła](templates/auth/forgot-password.php) | `/forgot-password` | Prośba o link na potwierdzony adres e-mail. |
| [Ustaw nowe hasło](templates/auth/reset-password.php) | `/reset-password` | Formularz dostępny z ważnego linku. Po zapisie użytkownik wraca do logowania. |
| [Biblioteka](templates/library/index.php) | `/library` | Wymaga zalogowania. Pokazuje pustą listę światów użytkownika. |
| [Ustawienia konta](templates/account/overview.php) | `/account/settings` | Wymagają zalogowania. Zmiana własnej nazwy wyświetlanej i hasła. |

[Wspólna nawigacja](templates/partials/navigation.php) prowadzi do Odkrywaj i udostępnia gościom logowanie oraz rejestrację. Po zalogowaniu w nagłówku pojawiają się osobne odnośniki „Biblioteka” i „Ustawienia konta”. Obie strony są dostępne również w rozwijanym menu użytkownika, obok akcji „Wyloguj się”. Wylogowanie wymaga wysłania formularza POST. Zasady dostępu opisuje [obsługa sesji](#logowanie-i-sesja--3537).

Makiety z etapu 2.3 służyły do oceny układu przed wdrożeniem kont. Usunięto je z aplikacji, aby odnośniki prowadziły do działających ekranów. Dawny katalog `/preview` i jego podstrony zwracają 404. [Materiały koncepcyjne Figma i Stitch](PROJECT.md#materiały-koncepcyjne-interfejsu--etap-2) pozostają dostępne do dalszych prac projektowych.

W `templates/worlds/` pozostało pięć pustych szablonów przyszłych zakładek „O świecie”, „Graf”, „Karty”, „Wydarzenia” oraz „Spójność”. Nie są dostępne przez WWW. Adres `/worlds/42` również zwraca 404 do czasu wdrożenia modułu światów.

**Sprawdzenie nawigacji**

1. Wejdź na `/library` bez sesji. Zaloguj się i sprawdź przejście do biblioteki. Otwórz ustawienia z nagłówka i z menu konta. Oba odnośniki powinny prowadzić do `/account/settings`.
2. Przy szerokości 390 px otwórz menu Enterem lub spacją. Przejdź do odnośników klawiszem Tab, zamknij je przez Escape i sprawdź powrót fokusu. Zmień szerokość na 1440 px i z powrotem. Bez JavaScriptu główne odnośniki mają pozostać widoczne.
3. Po wylogowaniu otwórz ponownie `/account/settings`. Aplikacja powinna skierować Cię do logowania. Sprawdź również 404 dla `/preview` i `/preview/login`.

[Test kontrolerów](tests/Unit/ControllerTest.php) sprawdza renderowanie, [test HTTP](tests/Integration/RoutingHttpTest.php) dostępność tras i zasobów, a [test logowania](tests/Integration/LoginHttpTest.php) dostęp do konta przed zalogowaniem, w trakcie sesji i po wylogowaniu. Uruchom je kolejno po przygotowaniu środowiska.

```sh
docker compose exec -T php php tests/Unit/ControllerTest.php
docker compose exec -T php php tests/Integration/RoutingHttpTest.php
docker compose exec -T php php tests/Integration/LoginHttpTest.php
```

## Błędy i logi

Obsługa błędów w punkcie wejścia, dodana w zadaniu 1.8, obejmuje wykonanie żądania w `public/index.php`. Router rozpoznaje żądanie, a `ErrorController::show(int $status)` renderuje stałe komunikaty przez `templates/errors/http.php` i istniejący layout. Kontroler obsługuje wyłącznie 400, 404, 405 i 500; nie tworzy publicznych tras do wywoływania błędów.

Umieszczenie obsługi wyjątków w istniejącym punkcie wejścia pozwala objąć nią także uruchomienie autoloadera i konfiguracji tras. Nie wydzielano osobnej klasy wykonującej żądania HTTP; kontroler błędów odpowiada za status i prezentację komunikatu. Odpowiedzi routera sprawdzają testy HTTP, a awarie i odpowiedź zastępczą opisany niżej test izolowany.

| Status | Znaczenie |
|---|---|
| 400 | Nieprawidłowy format żądania. |
| 404 | Brak pasującej trasy aplikacji. |
| 405 | Trasa istnieje, ale nie obsługuje użytej metody; odpowiedź zachowuje `Allow`. |
| 500 | Nieoczekiwany błąd wykonania aplikacji; użytkownik widzi ogólny komunikat. |

Punkt wejścia buforuje wykonanie autoloadera, konfiguracji tras i kontrolera. Przy przechwyconym `Throwable` usuwa częściową treść i nagłówki nieudanej odpowiedzi, ustawia 500 oraz `Cache-Control: no-store` i próbuje wyrenderować stronę błędu. Jeśli zawiedzie również ten renderer lub jego szablon, zwraca stały komunikat awaryjny jako `text/plain` w UTF-8. `HEAD` zachowuje status i nagłówki, ale nie wysyła ciała także w przypadku błędu.

Komunikaty nie zawierają surowego adresu żądania ani wiadomości wyjątku. Techniczny wpis przechwyconej awarii zawiera klasę błędu, nazwę pliku i linię; nie dopisuje wiadomości wyjątku, stosu, argumentów ani danych żądania. Te logi służą diagnostyce serwera; historia danych świata z etapu 4 pozostaje osobnym, planowanym mechanizmem.

Obraz PHP dołącza `docker/php/conf.d/errors.ini` przez Dockerfile. Konfiguracja ustawia `display_errors=Off`, `display_startup_errors=Off`, `log_errors=On`, `error_reporting=E_ALL`, `error_log=/proc/self/fd/2` i `zend.exception_ignore_args=On`. Po zmianie tego pliku lub Dockerfile przebuduj istniejący obraz PHP poleceniem `docker compose up -d --build --wait`. Logi PHP-FPM można przeglądać przez `docker compose logs --tail=100 php`; wyniki sprawdzenia konfiguracji i kanału logowania zapisano w [weryfikacji konfiguracji](#weryfikacja-konfiguracji).

Kontrola obejmuje błędy aplikacji PHP możliwe do przechwycenia podczas wykonania. Kontrolery i szablony pozostają zaufanym kodem projektu, który musi zachowywać bufory odpowiedzi. `exit` i `die` nie uruchamiają tej obsługi wyjątków. Nie zapewnia ona wyrenderowania szablonu przy każdym błędzie uruchamiania PHP, wyczerpaniu pamięci ani awarii PHP-FPM. Odpowiedzi generowane bezpośrednio przez Nginx, w tym blokowanie ukrytych plików i nieistniejących skryptów PHP, pozostają w jego konfiguracji.

Odizolowane sprawdzenie nieoczekiwanej awarii i odpowiedzi awaryjnej:

```sh
docker compose exec -T php php tests/Integration/ErrorHandlingTest.php
```

Skrypt uruchamia kopię rzeczywistego punktu wejścia na osobnym serwerze PHP dostępnym tylko przez loopback. Tymczasowe pliki powstają w unikalnym podkatalogu `storage/cache/`; proces i pliki są sprzątane w `finally`. Test nie zmienia konfiguracji działającej aplikacji ani nie tworzy w niej publicznej trasy awarii. Wynik i zakres wykonanych scenariuszy opisuje sekcja weryfikacji. Dotychczasowe testy routera, kontrolerów i HTTP pozostają wymagane.

## Composer i ładowanie klas PHP

Composer jest dostępny w kontenerze `php`. [Konfiguracja](composer.json) wymaga PHP `^8.5`, rozszerzeń `pdo` i `pdo_pgsql` oraz biblioteki [PHPMailer](https://github.com/PHPMailer/PHPMailer) do obsługi SMTP i wiadomości wieloczęściowych. Obraz PHP zawiera `unzip`, którego Composer używa do rozpakowania pobranego pakietu.

Autoloading PSR-4 mapuje przestrzeń nazw `WorldGraph\` na katalog `src/`. Klasa routera znajduje się w `src/Core/Http/Router.php`, a `WorldGraph\Controller\HomeController` w `src/Controller/HomeController.php`. Wielkość liter nazw katalogów, plików i klas musi się zgadzać. Kolejne klasy będą dodawane wraz z odpowiednimi modułami.

Polecenie `composer install` generuje `vendor/autoload.php`, podłączany przez `public/index.php`. Katalog `vendor/` jest ignorowany przez Git, a `composer.json` i wygenerowany `composer.lock` należy wersjonować. Dane robocze Composera pozostają w ignorowanym `storage/cache/composer/`.

```sh
docker compose exec php composer --version
docker compose exec php composer validate --strict
docker compose exec php composer check-platform-reqs
docker compose exec php composer dump-autoload
```

`dump-autoload` odświeża mapowanie po zmianie sekcji `autoload`. Dodawanie klas w już zmapowanym `src/` nie wymaga ponownego generowania przy obecnej konfiguracji. Po pobraniu zmian zależności wykonuj `install`; `update` służy do świadomej zmiany ich wersji.

## Połączenie PostgreSQL — 3.1

Kod połączenia rozdzielono na [DatabaseConfig](src/Core/Database/DatabaseConfig.php) i [ConnectionProvider](src/Core/Database/ConnectionProvider.php). Konfigurację można sprawdzać bez uruchamiania bazy, a dostawca połączenia tworzy PDO dopiero przy pierwszym `getConnection()`. Kolejne wywołania tego samego obiektu zwracają to samo PDO; osobne obiekty nie korzystają z globalnego Singletona. Wybrano ten podział zamiast jednej klasy łączącej odczyt środowiska i zarządzanie połączeniem, aby oddzielnie testować oba zachowania.

`DatabaseConfig::fromEnvironment()` odczytuje poniższe zmienne procesu PHP. Compose dostarcza je do kontenera; kod PHP nie parsuje `.env` i nie wymaga dodatkowego pakietu do jego odczytu.

| Zmienna PHP | Źródło w obecnym Compose |
|---|---|
| `DB_HOST` | Nazwa usługi `db`. |
| `DB_PORT` | Wewnętrzny port PostgreSQL `5432`. |
| `DB_NAME` | `POSTGRES_DB` z konfiguracji środowiska. |
| `DB_USER` | `POSTGRES_USER` z konfiguracji środowiska. |
| `DB_PASSWORD` | `POSTGRES_PASSWORD` z konfiguracji środowiska. |

Wszystkie pięć wartości musi być tekstem i być obecne. Port ma zakres 1–65535; pozostałe wymagane dane nie mogą być puste. Hasło jest zachowywane dokładnie, bez przycinania spacji. Niedozwolone są NUL, a w hoście i nazwie bazy również znaki sterujące, średnik i znak równości, ze względu na ograniczenia parametrów DSN. DSN cytuje host i nazwę bazy oraz ustawia UTF-8. Nazwa użytkownika i hasło trafiają do PDO jako osobne argumenty, poza DSN. Diagnostyczny podgląd konfiguracji ukrywa hasło.

Opcjonalna tablica w `fromEnvironment($values)` jest kompletną konfiguracją dla danego wywołania: brakujące klucze nie są uzupełniane ze środowiska procesu. Pozwala to odizolować testy konfiguracji od lokalnych ustawień. Brak lub błąd danych powoduje `InvalidArgumentException` bez ich wartości. Niepowodzenie otwarcia PDO powoduje `RuntimeException` z ogólnym komunikatem `Database connection failed.`, bez dołączenia pierwotnego wyjątku sterownika i jego szczegółów.

Przykład użycia w przyszłej operacji korzystającej z bazy, po podłączeniu autoloadera:

```php
use WorldGraph\Core\Database\DatabaseConfig;
use WorldGraph\Core\Database\ConnectionProvider;

$database = new ConnectionProvider(DatabaseConfig::fromEnvironment());
$pdo = $database->getConnection();
```

Provider tworzy połączenie nietrwałe, ustawia zgłaszanie błędów przez wyjątki, domyślne `FETCH_ASSOC`, natywne przygotowanie zapytań i limit połączenia `PDO::ATTR_TIMEOUT => 5`. Metoda `transaction()` wykonuje operację zleconą przez serwis na jednym połączeniu, zatwierdza zapis lub wycofuje go po wyjątku. Repozytoria otrzymują PDO jawnie, tak aby operacja zapisu mogła używać wspólnej transakcji. Pobranie połączenia należy wykonać dopiero w obsłudze operacji rzeczywiście używającej bazy. Sama rejestracja tras nie otwiera PDO. `HomeController` pobiera dane konta dopiero dla sesji z identyfikatorem użytkownika. 3.1 nie dodaje publicznej trasy sprawdzania bazy, tabel, migracji, kont ani zapisu danych świata. [Punkt 3.2](#migracje-i-dane-demonstracyjne--32) ustala procedurę migracji i danych demonstracyjnych. Narzędzia i model konta dodano w [3.3](#konta-i-schemat-bazy--33).

Sprawdzenie w istniejącym środowisku Docker Compose:

```sh
docker compose exec -T php php tests/Unit/DatabaseConfigTest.php
docker compose exec -T php php tests/Integration/DatabaseConnectionTest.php
```

Oczekiwane wyniki: `Database configuration tests: 13 scenarios passed.` i `Database connection tests: 11 scenarios passed.` Pierwszy skrypt sprawdza poprawne i błędne dane konfiguracji. Drugi korzysta z rzeczywistego PostgreSQL: sprawdza `SELECT 1`, zapytanie z parametrem, współdzielenie PDO w obrębie providera i kontrolowane niepowodzenie połączenia. Test nie tworzy ani nie usuwa tabel i danych. Uruchom go w kontenerze `php`, który otrzymuje pięć zmiennych `DB_*`; brak konfiguracji lub bazy kończy test kodem 1, nie pominięciem. Skrypty nie wyświetlają sekretów. Datowane wyniki znajdują się w [weryfikacji konfiguracji](#weryfikacja-konfiguracji).

## Migracje i dane demonstracyjne — 3.2

W 3.2 ustalono procedurę, a w 3.3 wdrożono dwa ręczne polecenia PHP. [Migracja](database/migrations/0001_create_users.sql) tworzy tabele aplikacji. Opcjonalny [seed](database/seeds/0001_demo_users.php) dodaje przykładowe konta. Uruchomienie kontenera i otwarcie strony nie wykonują żadnej z tych operacji. Dodanie kont demonstracyjnych nie tworzy światów w bibliotece ani w Odkrywaj.

### Konwencja migracji

Po [uruchomieniu środowiska](#uruchomienie-środowiska-lokalnego) i pobraniu zmian projektu wykonaj kolejno w katalogu repozytorium polecenia sprawdzenia stanu, aktualizacji i ponownej kontroli.

```sh
docker compose exec -T php php bin/migrate.php --status
docker compose exec -T php php bin/migrate.php
docker compose exec -T php php bin/migrate.php --status
```

Na nowej bazie `0001_create_users.sql`, `0002_add_session_version.sql`, [0003_email_verification.sql](database/migrations/0003_email_verification.sql) i [0004_password_reset.sql](database/migrations/0004_password_reset.sql) mają status `pending`. Opcja `--status` nie tworzy tabel. Po wykonaniu migracji wszystkie cztery pliki mają status `applied`, a ponowne wykonanie polecenia bez opcji zwróci `0 migration(s) applied.`.

**Przy aktualizacji istniejącej bazy** migracja 0003 zachowuje konta i hasła, unieważnia dotychczasowe sesje zwykłych użytkowników i wymaga [potwierdzenia ich adresów](#potwierdzenie-adresu-i-ponowna-wysyłka--313314). Konta demonstracyjne z zestawu `demo_users` są zwolnione z weryfikacji.

- Umieszczaj pliki SQL w `database/migrations/` w formacie `NNNN_snake_case.sql`, w UTF-8 z zakończeniami LF. [Reguła Git](.gitattributes) utrzymuje te same bajty także na Windows. Numery zaczynają się od `0001` i rosną bez luk. Oba katalogi skryptów pomijają `.gitkeep`.
- Przed wykonaniem [MigrationRunner](src/Core/Database/MigrationRunner.php) sprawdza cały katalog i porównuje zastosowane pliki z `schema_migrations`. Rejestr zawiera numer, nazwę, SHA-256 zawartości i czas wykonania. Brak lub zmiana wykonanego pliku, duplikat numeru albo luka zatrzymują operację. Przywróć zgodną wersję pliku z repozytorium, a poprawkę zapisz w kolejnej migracji. Nie kasuj wpisów rejestru.
- Każdy oczekujący plik i jego wpis w rejestrze trafiają do jednej transakcji. Pierwsza tworzy też sam rejestr. W plikach używaj tylko poleceń dozwolonych w transakcji, bez własnych `BEGIN`, `COMMIT` i `ROLLBACK`. Błąd wycofuje bieżący plik i zatrzymuje dalsze wykonanie. Wcześniejsze zatwierdzone zmiany pozostają.
- Po błędzie sprawdź `--status`, usuń przyczynę i ponów polecenie. Gdy trwa inna migracja lub seed, zaczekaj na zakończenie operacji. Aktualizacja nie wymaga resetowania bazy ani usuwania danych czy wolumenu. Pusty katalog migracji jest poprawny tylko wtedy, gdy nie zarejestrowano wykonanych migracji.

### Zasady danych demonstracyjnych

Po migracjach można dodać dwa fikcyjne konta lokalne, `ada@example.invalid` i `jan@example.invalid`. Oba użyją podanego przez Ciebie hasła demonstracyjnego. Każde otrzyma osobny hash Argon2id. Użyj hasła przeznaczonego wyłącznie do demo. Skrypt nie drukuje hasła ani nie zapisuje go w repozytorium. Przykład PowerShell przekazuje je tylko na czas uruchomienia, bez wpisywania wartości w historię poleceń lub do `.env`.

```powershell
$demoPassword = Read-Host 'Hasło dla nowych kont demo' -AsSecureString
$previousDemoPassword = $env:WORLDGRAPH_DEMO_PASSWORD
try {
    $env:WORLDGRAPH_DEMO_PASSWORD = [System.Net.NetworkCredential]::new('', $demoPassword).Password
    docker compose exec -T -e WORLDGRAPH_DEMO_PASSWORD php php bin/seed.php
} finally {
    $env:WORLDGRAPH_DEMO_PASSWORD = $previousDemoPassword
    $demoPassword.Dispose()
    Remove-Variable demoPassword, previousDemoPassword
}
```

Pierwszy zapis dwóch nowych kont zwróci `0001_demo_users.php - 2 added`. Gdy oba istnieją, można sprawdzić ponowienie bez hasła.

```sh
docker compose exec -T php php bin/seed.php
```

Oczekiwany wynik to `0001_demo_users.php - 0 added`. Brak hasła lub hasło złożone z samych spacji przy tworzeniu nowego konta, niewykonane migracje lub konflikt adresu z obcym kontem kończą operację błędem. Przekazanie nowego hasła nie resetuje starych haseł. Do [logowania](#logowanie-i-sesja--3537) użyj hasła podanego przy utworzeniu kont demo.

[SeedRunner](src/Core/Database/SeedRunner.php) uruchamia numerowane pliki PHP z `database/seeds/` w kolejności od `0001`. Każdy plik zwraca funkcję przyjmującą PDO i zwracającą liczbę nowych rekordów. Zestaw i jego oznaczenia zapisują się w jednej transakcji. Błąd wycofuje bieżący zestaw i zatrzymuje kolejne. Wcześniejsze zatwierdzone zestawy pozostają. Techniczny klucz `(seed_name, record_key)` wskazuje wygenerowane ID. Dzięki temu zmiana adresu, nazwy lub hasła nie powoduje duplikatu ani nadpisania konta.

Polecenia [migrate](bin/migrate.php) i [seed](bin/seed.php) korzystają z [konfiguracji PDO](#połączenie-postgresql--31) i jawnie wybranego katalogu skryptów projektu. Wykonuj wyłącznie zaufane pliki z repozytorium. Kod wyjścia `0` oznacza powodzenie, także gdy nie ma zmian, a `1` oznacza błąd. Wspólna blokada w PostgreSQL odrzuca drugie równoczesne polecenie zapisujące. [Zasady architektury](ARCHITECTURE.md#migracje-i-dane-demonstracyjne--32) opisują granice odpowiedzialności i wymagania dla następnych modułów.

## Konta i schemat bazy — 3.3

[User](src/Domain/User/User.php) reprezentuje globalne konto. E-mail jest przycinany na brzegach, sprawdzany przez `FILTER_VALIDATE_EMAIL` i ograniczony do 254 drukowalnych znaków ASCII bez spacji. Zachowujemy pisownię adresu. Wyszukiwanie i unikalny indeks na `lower(email)` ignorują wielkość liter. Nazwa wyświetlana po przycięciu ma 1–100 znaków Unicode bez znaków sterujących i może się powtarzać. Role będą przypisane do członkostw w światach.

[UserRepository](src/Repository/UserRepository.php) otrzymuje PDO w konstruktorze. `create()` przyjmuje adres, nazwę i gotowy hash, po czym zwraca konto z ID i czasem utworzenia w UTC. Zajęty adres powoduje [EmailAlreadyUsed](src/Domain/User/EmailAlreadyUsed.php). `findById()` i `findByEmail()` zwracają konto lub `null` przy braku dopasowania. Żadna z tych operacji nie zwraca hasha w obiekcie użytkownika. Osobny odczyt `findCredentialsByEmail()` zwraca obiekt konta ze stanem weryfikacji i osobno skrót hasła do logowania. Przy zmianie hasła `passwordHashFor()` odczytuje skrót dla konta i wersji z bieżącej sesji.

### ERD wdrożonego schematu

```mermaid
erDiagram
    users ||..o| demo_seed_records : "ma oznaczenie demo"
    users ||..o{ account_tokens : "otrzymuje"
    users {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        text email "unikalny indeks na lower(email)"
        text display_name
        text password_hash
        timestamptz created_at
        integer session_version "od 1, rośnie przy zmianie hasła"
        timestamptz email_verified_at "NULL do potwierdzenia"
    }
    account_tokens {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        bigint user_id FK "ON DELETE CASCADE"
        text purpose "email_verification lub password_reset"
        text token_hash UK "SHA-256"
        timestamptz created_at
        timestamptz expires_at
        timestamptz used_at "NULL przed użyciem"
        integer issued_session_version "wymagane tylko dla password_reset"
    }
    demo_seed_records {
        text seed_name PK
        text record_key PK
        bigint user_id FK, UK "ON DELETE RESTRICT"
    }
    schema_migrations {
        integer version PK
        text filename UK
        text checksum
        timestamptz applied_at
    }
```

Kolumny `users.email_verified_at` i `account_tokens.used_at` mogą mieć wartość `NULL`. Od migracji 0004 `account_tokens.issued_session_version` ma wartość `NULL` dla weryfikacji e-maila i dodatnią wersję sesji dla resetu hasła. Każdy token należy do jednego konta. Indeks na `(user_id, purpose, created_at)` wspiera kontrolę częstotliwości wysyłki. Konto może mieć najwyżej jedno oznaczenie demo. Para `seed_name` i `record_key` tworzy złożony klucz główny. Rejestr migracji jest niezależny od kont oraz planowanej historii zmian światów.

### Sprawdzenie kont i migracji

Uruchamiaj testy integracyjne kolejno, ponieważ używają tej samej blokady co polecenia zapisujące. [Kod pomocniczy](tests/Integration/DatabaseTestSupport.php) tworzy losowy schemat, wyklucza `public` ze ścieżki wyszukiwania i po teście usuwa tylko własny schemat. Rola lokalna musi mieć uprawnienia do tworzenia schematów. Hasła testowe są generowane w trakcie testów.

```sh
docker compose exec -T php php tests/Unit/UserTest.php
docker compose exec -T php php tests/Integration/UserRepositoryTest.php
docker compose exec -T php php tests/Integration/MigrationTest.php
docker compose exec -T php php tests/Integration/SeedTest.php
```

Sprawdź, czy każdy skrypt kończy się powodzeniem i kodem `0`. Zakres i wyniki opisuje [weryfikacja konfiguracji](#weryfikacja-konfiguracji).

## Rejestracja — 3.4

Po [uruchomieniu środowiska i migracji](#uruchomienie-środowiska-lokalnego) wybierz „Zarejestruj się” na stronie głównej lub otwórz [formularz rejestracji](http://localhost:8080/register). Formularz działa bez JavaScriptu i wymaga cookie sesji.

| Żądanie | Wynik |
|---|---|
| `GET /register` | Formularz PL/EN z tokenem CSRF w anonimowej sesji. |
| `POST /register` bez prawidłowego tokenu | 403, komunikat o sesji i formularz do ponowienia próby. |
| `POST /register` z błędnymi polami | 422, komunikaty przy polach, zachowana nazwa i adres, puste pola haseł. |
| `POST /register` z poprawnymi danymi | 303 do `/login`. Dla nowego adresu powstaje konto oczekujące na potwierdzenie i aplikacja podejmuje próbę wysłania linku. Zajęty adres pozostawia konto bez zmian. Obie odpowiedzi mają ten sam komunikat po przekierowaniu. |
| `GET /login` | Formularz logowania z jednorazową informacją po zgłoszeniu rejestracji. |

Nazwę i adres sprawdza [model konta](#konta-i-schemat-bazy--33). Hasło musi zawierać 15–128 znaków Unicode. Spacje na początku i końcu są częścią hasła. Oba wpisy muszą się zgadzać. W bazie zapisywany jest wyłącznie skrót Argon2id. Rejestracja nie loguje użytkownika. Logowanie na zwykłe konto wymaga [potwierdzenia adresu](#potwierdzenie-adresu-i-ponowna-wysyłka--313314).

**Sprawdzenie bez tworzenia kont w lokalnej bazie**

1. Wyślij pusty formularz. Sprawdź komunikat, fokus i opisy wszystkich czterech pól. Wpisz nazwę i adres, podaj różne hasła i ponów próbę. Pola haseł powinny być puste po błędzie.
2. Sprawdź wersję [angielską](http://localhost:8080/register?lang=en) i oba motywy. Przejdź do `/login` i wróć przez odnośnik rejestracji.
3. Uruchom testy. Poprawne wysłanie formularza w przeglądarce zapisuje rzeczywiste konto. Test integracyjny wykonuje zapis i próbę duplikatu w osobnym schemacie PostgreSQL, który usuwa po zakończeniu.

```powershell
docker compose exec -T php php tests/Unit/PasswordPolicyTest.php
docker compose exec -T php php tests/Integration/RegistrationHttpTest.php
docker compose exec -T php php tests/Integration/RoutingHttpTest.php
```

[Test reguł hasła](tests/Unit/PasswordPolicyTest.php) sprawdza granice długości i UTF-8. [Test rejestracji](tests/Integration/RegistrationHttpTest.php) uruchamia lokalny serwer PHP z osobnym `search_path` i rzeczywistym punktem wejścia aplikacji. [Test routingu](tests/Integration/RoutingHttpTest.php) sprawdza Nginx i PHP-FPM. [Podział odpowiedzialności](ARCHITECTURE.md#rejestracja--34) i [wyniki](#weryfikacja-konfiguracji) opisują zakres kontroli.

## Logowanie i sesja — 3.5–3.7

1. Otwórz [ustawienia konta](http://localhost:8080/account/settings) w prywatnym oknie. Aplikacja powinna skierować Cię do [logowania](http://localhost:8080/login). Możesz przejść przez rejestrację albo użyć istniejącego konta WorldGraph. W przypadku konta oczekującego najpierw potwierdź adres, korzystając z linku w Mailpit.
2. Spróbuj podać błędne hasło. Formularz zachowa e-mail i wyczyści hasło. Nieistniejący adres i niepoprawne hasło powodują taki sam komunikat i status 422. Obecnie liczba prób jest nieograniczona.
3. Zaloguj się poprawnie. Wrócisz do [ustawień konta](#ustawienia-konta--38). Przy zwykłym logowaniu trafisz do [biblioteki](http://localhost:8080/library). Lista światów należy do 4.3.
4. Sprawdź odnośnik „Ustawienia konta” w nagłówku. Następnie wybierz ikonę użytkownika. Symbol sylwetki jest taki sam dla każdego konta. Po otwarciu menu sprawdź nazwę użytkownika oraz odnośniki do biblioteki i ustawień konta. Sprawdź Tab, Enter i Escape oraz działanie na telefonie. Bez JavaScriptu menu rozwija natywny element `details`.
5. Wybierz „Wyloguj się”. Powrócisz do publicznej strony głównej z zachowaniem języka i motywu. Ponowne otwarcie lub odświeżenie biblioteki w tej samej przeglądarce ma wymagać logowania.

Sesja wygasa po 2 godzinach bezczynności lub po 24 godzinach od zalogowania. Wylogowanie kończy tylko bieżącą sesję. [Zasady dostępu i przekierowań](ARCHITECTURE.md#logowanie-i-sesja--3537) dotyczą istniejących tras. Odkrywaj pokazuje pustą listę publicznych światów. Odczyt rzeczywistych publicznych światów bez konta należy do 8.4.

Testy korzystają z odizolowanego schematu PostgreSQL lub lokalnej sesji PHP. Nie wymagają podawania hasła użytkownika.

```sh
docker compose exec -T php php tests/Unit/SessionTest.php
docker compose exec -T php php tests/Integration/LoginHttpTest.php
docker compose exec -T php php tests/Integration/RegistrationHttpTest.php
docker compose exec -T php php tests/Integration/RoutingHttpTest.php
```

## Ustawienia konta — 3.8

Po aktualizacji projektu wykonaj [migracje](#migracje-i-dane-demonstracyjne--32). Migracja [0002](database/migrations/0002_add_session_version.sql) dodaje wersję sesji do istniejących i nowych kont. Zaloguj się i otwórz [Ustawienia konta](http://localhost:8080/account/settings) z nagłówka lub menu użytkownika.

1. W sekcji **Profil** wpisz nazwę wyświetlaną od 1 do 100 znaków i wybierz **Zapisz nazwę**. Sprawdź zmianę w menu konta. E-mail jest tylko do odczytu. Zmiana nazwy nie wymaga hasła.
2. Na koncie testowym zaloguj się dodatkowo w oknie prywatnym. W pierwszym oknie w sekcji **Bezpieczeństwo** podaj obecne hasło i dwukrotnie wpisz inne hasło o długości 15–128 znaków. Spacje w haśle mają znaczenie. Sprawdź też odrzucenie złego obecnego hasła i różnych wartości nowego hasła.
3. Po poprawnej zmianie hasła bieżąca sesja pozostaje aktywna. Odśwież bibliotekę w drugim oknie. Powinno pojawić się logowanie. Sprawdź, że stare hasło jest odrzucane, a nowe pozwala się zalogować.

[Test HTTP ustawień](tests/Integration/AccountSettingsHttpTest.php) przeprowadza te operacje na tymczasowych kontach w osobnym schemacie PostgreSQL. [Mechanizm unieważniania sesji](ARCHITECTURE.md#ustawienia-konta--38) działa także przy próbie wysłania formularza otwartego wcześniej na innym urządzeniu.

```sh
docker compose exec -T php php tests/Integration/AccountSettingsHttpTest.php
docker compose exec -T php php tests/Integration/UserRepositoryTest.php
docker compose exec -T php php tests/Unit/SessionTest.php
```

## Ochrona formularzy konta — 3.9

Dziewięć [tras POST](config/routes.php) korzysta ze wspólnego [tokenu CSRF](src/Security/CsrfToken.php) przypisanego do sesji. [AuthController](src/Controller/AuthController.php), [EmailVerificationController](src/Controller/EmailVerificationController.php), [PasswordResetController](src/Controller/PasswordResetController.php) i [AccountController](src/Controller/AccountController.php) sprawdzają go przed wykonaniem operacji. Obsługa błędu pozostała w tych klasach, ponieważ odpowiedź zależy od formularza i stanu zalogowania.

| Operacja | Oczekiwany wynik po odrzuceniu tokenu | Test |
|---|---|---|
| `/register`, `/login` dla gościa | 403. Odrzucona rejestracja nie tworzy konta, a odrzucone logowanie nie daje dostępu do biblioteki. | [Rejestracja](tests/Integration/RegistrationHttpTest.php), [logowanie](tests/Integration/LoginHttpTest.php) |
| `/verify-email`, `/verify-email/resend` dla gościa | 403. Adres pozostaje niepotwierdzony, a próba ponowienia nie tworzy tokenu. | [Weryfikacja adresu](tests/Integration/EmailVerificationHttpTest.php) |
| `/forgot-password`, `/reset-password` dla gościa | 403. Bez wysłania linku, zużycia tokenu i zmiany hasła. | [Odzyskiwanie dostępu](tests/Integration/PasswordResetHttpTest.php) |
| `/logout` po zalogowaniu | 403. Bieżąca sesja pozostaje aktywna. | [Wylogowanie](tests/Integration/LoginHttpTest.php) |
| `/account/settings/profile`, `/account/settings/password` po zalogowaniu | 403. Nazwa, skrót hasła i wersja sesji pozostają bez zmian. Gość otrzymuje przekierowanie 303 do `/login` przed sprawdzeniem tokenu. | [Ustawienia](tests/Integration/AccountSettingsHttpTest.php) |

Serwer odrzuca żądania bez tokenu, z pustą wartością, z tablicą lub z tokenem innej sesji. Po logowaniu i zmianie hasła poprzedni token traci ważność. Testy porównują też tekst zapisany w bazie z jego zakodowaną postacią w HTML, w tym w atrybutach `value` i `aria-label`.

Przegląd [repozytorium kont](src/Repository/UserRepository.php) objął siedem zapytań. Wszystkie przekazują wartości przez `prepare()` i `execute()`. [Test połączenia](tests/Integration/DatabaseConnectionTest.php) sprawdza wyłączenie emulacji zapytań PDO, a [test repozytorium](tests/Integration/UserRepositoryTest.php) sprawdza m.in. zachowanie apostrofu i cudzysłowu w nazwie po zapisie oraz izolację kont.

Po [uruchomieniu środowiska](#uruchomienie-środowiska-lokalnego) wykonaj pełny zestaw testów. Testy zapisu tworzą tymczasowe schematy PostgreSQL. Pętla kończy się przy pierwszym błędzie.

```sh
docker compose exec -T php sh -c 'set -e; for test in tests/Unit/*Test.php tests/Integration/*Test.php; do php "$test"; done'
```

## Testy logowania i wylogowania — 3.10

Po [uruchomieniu środowiska](#uruchomienie-środowiska-lokalnego) wykonaj oba testy HTTP. Każdy uruchamia osobny serwer PHP i tworzy konta w tymczasowym schemacie PostgreSQL. Testy porównują odpowiedzi serwera ze stanem bazy, ponieważ samo przekierowanie nie potwierdza, że dane pozostały bez zmian.

```sh
docker compose exec -T php php tests/Integration/RegistrationHttpTest.php
docker compose exec -T php php tests/Integration/LoginHttpTest.php
```

- [Rejestracja i duplikat e-maila](tests/Integration/RegistrationHttpTest.php). Ponowna rejestracja tego samego adresu z inną wielkością liter, nazwą i hasłem daje taki sam komunikat jak pierwsza. W bazie pozostaje jedno niezmienione konto. Próba logowania hasłem z drugiego zgłoszenia kończy się odpowiedzią 422. Biblioteka pozostaje niedostępna. Po potwierdzeniu adresu pierwotne hasło pozwala się zalogować i zobaczyć oryginalną nazwę i e-mail w ustawieniach.
- [Logowanie i wylogowanie](tests/Integration/LoginHttpTest.php). Błędne hasło i nieznany adres dają ten sam komunikat i status 422. Poprawne dane konta dopuszczonego do logowania otwierają bibliotekę lub wcześniej wybrane ustawienia. Po wylogowaniu test wysyła formularze zmiany nazwy i hasła z poprzednim cookie i tokenem CSRF. Każda próba kończy się przekierowaniem 303 do logowania i pozostawia dane kont bez zmian. Strona główna pozostaje publiczna, a druga sesja tego samego konta zachowuje dostęp.

## Lokalna poczta SMTP i Mailpit — 3.11

Po [uruchomieniu środowiska](#uruchomienie-środowiska-lokalnego) otwórz [Mailpit](http://127.0.0.1:8025/). Panel i API są dostępne bez logowania tylko na lokalnym interfejsie hosta. Serwer SMTP przyjmuje wiadomości pod `mailpit:1025` w sieci Compose. Skrzynka jest tymczasowa. Zatrzymanie Mailpit usuwa wiadomości. Używaj danych testowych.

[Compose](compose.yaml) dostarcza domyślne wartości również dla istniejącego `.env`. Po zmianie ustawień wykonaj `docker compose up -d --wait`. Sprawdź konfigurację przez `docker compose config --quiet`, aby nie wypisać sekretów.

| Zmienna | Domyślnie | Zastosowanie |
|---|---|---|
| `MAILPIT_WEB_PORT` | `8025` | Port panelu na komputerze. Zmiana tego portu nie wpływa na SMTP. |
| `SMTP_HOST`, `SMTP_PORT` | `mailpit`, `1025` | Adres serwera i port używane przez PHP. |
| `SMTP_TIMEOUT` | `5` | Czas oczekiwania na połączenie i odpowiedzi SMTP w pełnych sekundach od 1 do 60. Cała wysyłka może trwać dłużej. |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | `noreply@worldgraph.test`, `WorldGraph` | Adres i nazwa nadawcy. |
| `SMTP_USERNAME`, `SMTP_PASSWORD` | oba puste | [SmtpConfig](src/Core/Mail/SmtpConfig.php) dopuszcza pełną parę poświadczeń. Dla lokalnego Mailpit oba pola pozostaw puste. |

**Próba odbioru z PHP.** W PowerShell uruchom poniższy blok w katalogu projektu. Wykorzystuje rozszerzenie cURL z kontenera PHP i wysyła jedną wiadomość wyłącznie do lokalnego Mailpit. Próba kończy się przed wysyłką, jeśli zmieniono adres serwera, port SMTP lub włączono uwierzytelnianie.

```powershell
@'
<?php
require 'vendor/autoload.php';
$config = WorldGraph\Core\Mail\SmtpConfig::fromEnvironment();
if ($config->host !== 'mailpit' || $config->port !== 1025 || $config->username() !== null) {
    exit(1);
}
$to = 'inbox@example.invalid';
$subject = 'WorldGraph 3.11 ' . bin2hex(random_bytes(5));
$mail = fopen('php://memory', 'w+');
fwrite($mail, "From: {$config->fromName} <{$config->fromAddress}>\r\nTo: $to\r\nSubject: $subject\r\n\r\nTest SMTP.\r\n");
rewind($mail);
$client = curl_init("smtp://{$config->host}:{$config->port}");
curl_setopt_array($client, [
    CURLOPT_PROXY => '', CURLOPT_TIMEOUT => 10, CURLOPT_MAIL_FROM => $config->fromAddress,
    CURLOPT_MAIL_RCPT => [$to], CURLOPT_UPLOAD => true, CURLOPT_INFILE => $mail,
]);
if (!curl_exec($client)) {
    exit(1);
}
echo $subject, PHP_EOL;
'@ | docker compose exec -T php php
```

W panelu znajdź wypisany temat `WorldGraph 3.11 …` i sprawdź adresata `inbox@example.invalid` oraz treść `Test SMTP.`. Przy problemach sprawdź `docker compose ps mailpit` (oczekiwany stan `healthy`) i uruchom [test konfiguracji](tests/Unit/SmtpConfigTest.php) poleceniem `docker compose exec -T php php tests/Unit/SmtpConfigTest.php`.

## Wspólny serwis pocztowy — 3.12

[MailService](src/Service/MailService.php) przyjmuje adres jednego odbiorcy, temat, treść tekstową i opcjonalnie HTML. [Transport PHPMailer](src/Core/Mail/PhpMailerTransport.php) wysyła wiadomości w UTF-8 tylko do hosta `mailpit` bez uwierzytelniania. Każde wywołanie wykonuje najwyżej jedną próbę. Wynik `true` potwierdza przyjęcie przez SMTP. Przy błędnych danych, błędnej konfiguracji lub awarii serwis zwraca `false` bez szczegółów SMTP. O ponowieniu decyduje kod wywołujący.

Po aktualizacji z 3.11 przebuduj obraz PHP i zainstaluj zależności według [instrukcji uruchomienia](#uruchomienie-środowiska-lokalnego). Przy działających usługach `php` i `mailpit` wykonaj w katalogu projektu trzy testy.

```sh
docker compose exec -T php php tests/Unit/SmtpConfigTest.php
docker compose exec -T php php tests/Unit/MailServiceTest.php
docker compose exec -T php php tests/Integration/MailServiceTest.php
```

[Test integracyjny](tests/Integration/MailServiceTest.php) wymaga lokalnego `mailpit:1025`. Sprawdza błędną konfigurację i niedostępny port, zmieniając ustawienia tylko w procesie testu. Po przywróceniu portu ponawia wysyłkę i sprawdza przez API dokładnie dwie wiadomości z tym samym losowym oznaczeniem. W [Mailpit](http://127.0.0.1:8025/) otwórz „Pierwsza wiadomość …” dla `first@example.invalid` oraz „Druga wiadomość …” dla `second@example.invalid`. Pierwsza zawiera polski tekst, a druga wersje tekstową i HTML.

## Potwierdzenie adresu i ponowna wysyłka — 3.13–3.14

**Masz konto sprzed migracji 0003?** Otwórz [formularz ponownej wysyłki](http://localhost:8080/verify-email) i wpisz dotychczasowy adres. Migracja nie rozsyła wiadomości automatycznie. Hasło pozostaje takie samo. Zwykłe konta, również starsze, wymagają potwierdzenia. Zwolnienie kont demo wynika z ich przypisania w `demo_seed_records`, niezależnie od pisowni adresu.

Po zmianie konfiguracji wykonaj `docker compose up -d --wait` oraz [migracje](#migracje-i-dane-demonstracyjne--32). Domyślna wartość `APP_URL` to `http://localhost` z portem `APP_PORT` (domyślnie 8080). Możesz wskazać własny adres bazowy HTTPS bez ścieżki albo użyć lokalnego HTTP na `localhost` lub `127.0.0.1`. Otwieraj aplikację pod tym samym adresem, aby zachować w przeglądarce cel powrotu po logowaniu. Do testów używaj własnych danych demonstracyjnych. Wszystkie wiadomości odbiera wyłącznie lokalny Mailpit.

1. Załóż konto na [stronie rejestracji](http://localhost:8080/register). Po przekierowaniu na logowanie sprawdź komunikat. Próba logowania poprawnym hasłem przed potwierdzeniem powinna przypomnieć o weryfikacji.
2. Otwórz [Mailpit](http://127.0.0.1:8025/) i znajdź wiadomość dla tego adresu. Otwórz link. Samo wyświetlenie formularza pozostawia konto w stanie oczekiwania.
3. Kliknij „Potwierdź adres e-mail”. Aplikacja przekieruje Cię do logowania. Zaloguj się swoim hasłem. W pierwotnej sesji zachowasz dozwolony cel powrotu. W nowej domyślnym celem jest biblioteka.
4. Po wylogowaniu otwórz wykorzystany link ponownie. Zobaczysz komunikat o nieważnym linku i formularz ponowienia. Potwierdzone konto nie dostanie kolejnej wiadomości.

**Gdy brakuje wiadomości**, sprawdź `docker compose ps mailpit` i użyj odnośnika „Poproś o nowy link weryfikacyjny” na ekranie logowania. Nowy link jest ważny 24 godziny. Wcześniejsze linki działają do własnego terminu ważności lub do pierwszego potwierdzenia konta. Dla jednego konta obowiązuje odstęp 60 sekund i maksymalnie 5 wystawionych linków w ciągu ostatniej godziny. Wlicza się pierwsza rejestracja i próby zakończone awarią SMTP. Ponowienie dla poprawnie sformatowanego adresu zwraca jednakowy komunikat niezależnie od stanu konta, limitu i wyniku wysyłki.

**Testy automatyczne** wykonaj przy działających usługach PHP, PostgreSQL, Nginx i Mailpit.

```sh
docker compose exec -T php php tests/Unit/AccountTokenTest.php
docker compose exec -T php php tests/Integration/EmailVerificationRepositoryTest.php
docker compose exec -T php php tests/Integration/EmailVerificationHttpTest.php
docker compose exec -T php php tests/Integration/RoutingHttpTest.php
```

Testy zapisu używają osobnych schematów PostgreSQL. [Test HTTP](tests/Integration/EmailVerificationHttpTest.php) pozostawia w Mailpit oznaczone losowymi adresami wiadomości z odnośnikami do tymczasowego serwera. Po zakończeniu testu serwer przestaje działać. Do ręcznego sprawdzenia użyj linku z własnego zgłoszenia. [Zasady ochrony tokenów](ARCHITECTURE.md#poczta-i-tokeny-konta) obejmują też konfigurację logów Nginx i PHP-FPM.

## Reset zapomnianego hasła — 3.15

Zalogowany użytkownik może nadal [zmienić hasło w ustawieniach](#ustawienia-konta--38), podając dotychczasowe hasło. Odzyskiwanie dostępu bez starego hasła jest dostępne po wylogowaniu na zwykłym koncie z potwierdzonym adresem. Konta demo są wyłączone. W razie potrzeby najpierw [potwierdź swój adres](#potwierdzenie-adresu-i-ponowna-wysyłka--313314).

Przy aktualizacji działającego środowiska zastosuj [migrację 0004](#migracje-i-dane-demonstracyjne--32), sprawdź konfigurację poleceniem `docker compose exec -T nginx nginx -t` i przeładuj ją przez `docker compose exec -T nginx nginx -s reload`. Migracja zachowuje dotychczasowe konta, hasła i linki do potwierdzenia adresu.

**Sprawdzenie ręczne na własnym koncie testowym**

1. Na [stronie logowania](http://localhost:8080/login) wybierz [Nie pamiętam hasła](http://localhost:8080/forgot-password) i podaj adres konta. Dla każdego poprawnie sformatowanego adresu pojawia się ten sam komunikat.
2. Otwórz [lokalną skrzynkę Mailpit](http://127.0.0.1:8025/). Znajdź wiadomość dla swojego adresu. Wybierz link do ustawienia nowego hasła. Link jest ważny 30 minut. Samo otwarcie go nie zmienia hasła.
3. Wpisz dwukrotnie nowe hasło, różne od poprzedniego, o długości 15–128 znaków. Spacje na początku i końcu są częścią hasła. Po zapisie sprawdź powiadomienie w Mailpit i zaloguj się nowym hasłem.
4. Sprawdź odmowę przy starym haśle, po ponownym otwarciu linku oraz po odświeżeniu biblioteki w innej wcześniej zalogowanej sesji.

**Gdy brakuje wiadomości**, sprawdź stan Mailpit, potwierdzenie adresu i limit ponowień. Link resetujący można wystawić raz na 60 sekund i najwyżej 5 razy w ciągu ostatniej godziny na konto. Limit jest niezależny od potwierdzania adresu. Próby zakończone awarią SMTP także się liczą. Poprzednie linki resetujące działają do wygaśnięcia lub pierwszej zmiany hasła, również przez ustawienia.

**Testy automatyczne** używają odizolowanych schematów PostgreSQL. [Test HTTP](tests/Integration/PasswordResetHttpTest.php) wysyła linki i powiadomienie wyłącznie do Mailpit. Linki prowadzą do tymczasowego serwera, który kończy pracę po teście. [Test repozytorium](tests/Integration/PasswordResetRepositoryTest.php) sprawdza też zgodność z poprzednią migracją i niezależność obu rodzajów tokenów.

```sh
docker compose exec -T php php tests/Integration/PasswordResetRepositoryTest.php
docker compose exec -T php php tests/Integration/PasswordResetHttpTest.php
docker compose exec -T php php tests/Integration/RoutingHttpTest.php
```

## Testy końcowe kont — 3.16

Po [uruchomieniu środowiska](#uruchomienie-środowiska-lokalnego) wykonaj w katalogu projektu cały zestaw testów. Polecenie zatrzymuje się przy pierwszym błędzie. Obejmuje też [rejestrację, logowanie i wylogowanie z 3.10](#testy-logowania-i-wylogowania--310).

```sh
docker compose exec -T php sh -c 'set -e; for test in tests/Unit/*Test.php tests/Integration/*Test.php; do php "$test"; done'
```

Każdy proces można też sprawdzić oddzielnie. Rozszerzenie dwóch istniejących testów HTTP pozwoliło uniknąć powielania kroków rejestracji i logowania w kolejnym skrypcie.

| Scenariusz | Oczekiwany wynik |
|---|---|
| [Weryfikacja adresu](tests/Integration/EmailVerificationHttpTest.php) | Po rejestracji można ponowić wysyłkę. Dopiero potwierdzenie adresu umożliwia logowanie i dostęp do ustawień. Po wylogowaniu poprzednia sesja prowadzi do logowania. |
| [Reset hasła](tests/Integration/PasswordResetHttpTest.php) | Wygaśnięcie linku między otwarciem a wysłaniem formularza blokuje zapis. Poprawny reset unieważnia poprzednie sesje, stare hasło i użyty link. Nowe hasło otwiera bibliotekę. |
| Oba rodzaje linków | Użycie linku do innej operacji wyświetla komunikat o nieważnym linku. POST z poprawnym CSRF zwraca 422. Link nadal działa zgodnie z przeznaczeniem. |
| Limity i awaria SMTP | Do limitu pięciu linków na godzinę wliczają się też próby zakończone błędem SMTP. Kolejne zgłoszenie daje ten sam komunikat bez nowego rekordu i wiadomości. Wysyłka znów działa, gdy najstarsza próba wypada z ostatniej godziny. |

Testy porównują odpowiedzi HTTP z zapisami w tymczasowych schematach PostgreSQL i wiadomościami dla losowych adresów w Mailpit. Upływ czasu symulują przez przesunięcie dat wyłącznie w tych schematach. Awaria SMTP dotyczy osobnego procesu PHP. Pozostałe usługi działają przez cały test.

**Kontrolę logów kontenerów wykonaj oddzielnie.** Dla `/verify-email` i `/reset-password` wyślij GET z losowym znacznikiem testowym w parametrze `token` i nagłówku `Referer`, a następnie POST z tym znacznikiem zamiast prawidłowej wartości `csrf_token`. Użyj wyłącznie sztucznych wartości. Oczekuj odpowiednio 303 i 403. W logach Nginx oraz PHP-FPM z czasu próby sprawdź obecność czterech wpisów w każdej usłudze i brak znacznika. [Wyniki kontroli](#weryfikacja-konfiguracji) obejmują też testy odizolowanych serwerów PHP.

## Kontenery i dane

| Usługa | Przeznaczenie |
|---|---|
| `nginx` | Serwer HTTP, dostępny wyłącznie lokalnie; udostępnia tylko `public/`. |
| `php` | PHP 8.5-FPM z rozszerzeniem `pdo_pgsql`, Composerem 2 i ustawieniami deweloperskimi. Kod jest montowany z repozytorium, więc jego zmiany nie wymagają przebudowy obrazu. |
| `db` | PostgreSQL 18; start PHP czeka na gotowość bazy sprawdzaną przez `pg_isready`. |
| `pgadmin` | Lokalny panel do przeglądania bazy. Startuje domyślnie po uzyskaniu gotowości przez PostgreSQL. |
| `mailpit` | [Lokalny odbiornik SMTP](#lokalna-poczta-smtp-i-mailpit--311) z panelem i API. Działa bez wolumenu i bez przekazywania poczty do zewnętrznych skrzynek. |

PHP otrzymuje zmienne `DB_HOST=db`, `DB_PORT=5432`, `DB_NAME`, `DB_USER` i `DB_PASSWORD`. Nazwa bazy, użytkownik i hasło pochodzą z `POSTGRES_*` w `.env`. PostgreSQL i PHP-FPM są dostępne w sieci Compose, bez publikowania ich portów na hoście.

PostgreSQL inicjalizuje nowy wolumen bez tabel aplikacji. Tworzy je ręcznie uruchamiana migracja, a konta demonstracyjne dodaje osobne polecenie. Dane przechowuje nazwany wolumen `postgres_data`, zamontowany w `/var/lib/postgresql` zgodnie z układem oficjalnego obrazu PostgreSQL 18. `docker compose down` zachowuje wolumen. **Opcja `down --volumes` usuwa także dane bazy.**

Zmienne `POSTGRES_*` inicjalizują bazę tylko przy pierwszym uruchomieniu z pustym wolumenem. Późniejsza zmiana ich wartości w `.env` nie zmienia istniejącego użytkownika, hasła ani bazy — wymaga osobnej operacji w PostgreSQL. Użytkownik tworzony przez obraz jest administratorem lokalnej bazy; konfiguracja służy do pracy deweloperskiej.

### Lokalny pgAdmin

Panel uruchamia się razem z aplikacją, aby po zwykłym `docker compose up` można było od razu przeglądać bazę bez włączania osobnego profilu. Port PostgreSQL pozostaje dostępny tylko wewnątrz sieci Compose.

1. Jeśli panel był zatrzymany, przygotuj [plik hasła](#uruchomienie-środowiska-lokalnego) i wykonaj `docker compose up -d --wait pgadmin`. Pierwszy start może potrwać kilka minut.
2. Sprawdź stan panelu przez `docker compose ps pgadmin`. Po uruchomieniu powinien mieć status `healthy`.
3. Otwórz [pgAdmin](http://127.0.0.1:5050/) i zaloguj się adresem `admin@worldgraph.example.com` oraz hasłem z `.env.pgadmin-password`.
4. Rozwiń **Servers → WorldGraph**. Gdy pgAdmin poprosi o hasło do PostgreSQL, użyj wartości `POSTGRES_PASSWORD` z `.env`. Połączenie z `db:5432` jest już zdefiniowane w [servers.json](docker/pgadmin/servers.json). Jeśli używasz własnych wartości `POSTGRES_DB` lub `POSTGRES_USER`, dostosuj **Maintenance database** i **Username** w **Properties → Connection** serwera.
5. Po [wykonaniu migracji](#migracje-i-dane-demonstracyjne--32) znajdziesz konta w **Databases → worldgraph → Schemas → public → Tables → users**. Aby sprawdzić wynik rejestracji bez wyświetlania skrótów haseł, zaznacz bazę `worldgraph`, otwórz **Query Tool** i wykonaj zapytanie odczytujące dane.

   ```sql
   SELECT id, display_name, email, created_at FROM public.users ORDER BY id;
   ```

Panel zatrzymasz poleceniem `docker compose stop pgadmin`. Wolumen `pgadmin_data` przechowuje konto panelu i ustawienia serwerów. W `.env` możesz zmienić port przez `PGADMIN_PORT` oraz ustawić początkowy adres logowania przez `PGADMIN_DEFAULT_EMAIL`. Konto i wpis serwera powstają przy pierwszym uruchomieniu z pustym wolumenem. Późniejsza zmiana pliku hasła nie resetuje hasła istniejącego konta.

Jeśli po przejściu z profilu `tools` stary kontener panelu zgłasza `network … not found`, sprawdź stan bazy przez `docker compose ps db`. Gdy baza ma status `healthy`, wykonaj `docker compose up -d --wait --no-deps --force-recreate pgadmin`. Polecenie odtwarza tylko kontener panelu i ponownie podłącza jego wolumen.

## Przydatne polecenia

```sh
docker compose logs --tail=100 nginx php db
docker compose exec nginx nginx -t
docker compose exec php php -v
docker compose exec php php -m
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"'
docker compose stop
docker compose down
```

Po zmianie `Dockerfile` uruchom ponownie `docker compose up -d --build --wait`. Po zmianie konfiguracji Nginx wykonaj `docker compose exec nginx nginx -t`, a następnie `docker compose exec nginx nginx -s reload`.

## Weryfikacja konfiguracji

Poniższe wyniki dotyczą wersji z podanych dat. Testy dawnych makiet i grafu demonstracyjnego dokumentują wcześniejsze prace. Bieżące adresy oraz polecenia sprawdzające opisuje sekcja [Strony i nawigacja](#strony-i-nawigacja--23).

Konfigurację infrastruktury zweryfikowano lokalnie 2 listopada 2026, przed dodaniem strony startowej:

- Walidację Compose oraz konfiguracji Nginx i PHP-FPM; odrzucenie pustego hasła bazy.
- Uruchomienie trzech kontenerów i gotowość PostgreSQL (`healthy`).
- Obsługę plików statycznych oraz żądania HTTP przez Nginx → PHP 8.5 → PDO → PostgreSQL 18.6, z zapytaniem `SELECT 1`.
- Brak tabel aplikacji w schemacie `public`.
- HTTP 403 dla pustego katalogu głównego i ukrytych ścieżek oraz HTTP 404 dla pliku spoza `public/` i nieistniejącego skryptu PHP.
- Zachowanie identyfikatora klastra PostgreSQL i działającego połączenia PHP po odtworzeniu kontenera `db` z tym samym wolumenem.

Pliki użyte do sprawdzenia HTTP zostały usunięte po teście. To weryfikacja środowiska, nie funkcjonalności planowanej aplikacji.

Po dodaniu strony startowej sprawdzono odpowiedzi HTTP 200 dla `/` i arkusza CSS, poprawność celów odnośników do sekcji oraz układ w Chrome przy szerokościach 320, 390, 768, 1024 i 1440 px. Nie stwierdzono poziomego przewijania ani elementów wychodzących poza szerokość strony.

16 listopada 2026 zweryfikowano zadanie 1.1 w kontenerze PHP 8.5.12 z Composerem 2.11.2:

- Zbudowano końcowy obraz PHP i uruchomiono istniejące usługi Compose.
- Wykonano `composer install --no-interaction`, wygenerowano `composer.lock` bez zewnętrznych pakietów i ponowiono instalację z tego pliku. Przeszły `composer validate --strict`, `composer check-platform-reqs`, `composer dump-autoload` i kontrola składni `vendor/autoload.php`.
- Sprawdzono mapowanie PSR-4 oraz rzeczywiste załadowanie tymczasowej klasy z `src/Core/`; nieistniejąca klasa poprawnie nie została załadowana. Plik testowy usunięto po sprawdzeniu.
- Strona `/` i `/assets/css/style.css` zwróciły HTTP 200; `/composer.json` i `/vendor/autoload.php` zwróciły HTTP 404.

16 listopada 2026 zweryfikowano zadanie 1.2:

- `docker compose exec -T php php -l public/index.php` nie wykazało błędów składni.
- Wywołanie punktu wejścia w CLI potwierdziło rejestrację autoloadera Composera i zgodność wyniku z istniejącym HTML także przy innym katalogu roboczym.
- `/`, `/index.php`, `/index.html` i `/assets/css/style.css` zwróciły HTTP 200. Odpowiedzi miały właściwy typ treści, a ich bajty odpowiadały istniejącym plikom HTML i CSS; odpowiedzi PHP miały kodowanie UTF-8.
- Nieznana ścieżka zwróciła HTTP 404 z dotychczasowej obsługi Nginx.

17 listopada 2026 zweryfikowano zadanie 1.3 w kontenerze `php`:

- Kontrola składni `php -l` przeszła dla `src/Core/Http/Router.php`, `config/routes.php`, `public/index.php` i `tests/Unit/RouterTest.php`.
- Polecenie testów z sekcji [Routing](#routing) zakończyło się kodem 0 i wynikiem `Router tests: 22 scenarios passed.`
- HTTP GET dla `/`, `/index.php`, `/?q=myra&id=99`, `/index.html` i CSS zwrócił 200, właściwy typ treści oraz bajty zgodne z istniejącymi plikami. HEAD dla `/` i `/index.php` zwrócił 200 z pustym ciałem.
- POST `/`, PUT `/index.php` i OPTIONS `/index.php` zwróciły 405 z `Allow: GET, HEAD`. Nieznany adres zwrócił 404 z Nginx; odnotowano wówczas ograniczenie OPTIONS `/`: 405 z Nginx bez `Allow`, przed zmianą z 1.4.

17 listopada 2026 zweryfikowano zadanie 1.4:

- Uruchomiono istniejące usługi Compose bez przebudowy obrazów i usuwania wolumenów. `nginx -t` zakończył się powodzeniem, a konfigurację przeładowano przez `nginx -s reload`.
- Kontrola składni `tests/Integration/RoutingHttpTest.php` przeszła. Polecenie testów HTTP z sekcji [Routing](#routing) zakończyło się kodem 0 i wynikiem `Routing HTTP tests: 22 scenarios passed.` Ponownie przeszły 22 scenariusze routera CLI.
- GET strony i CSS zwrócił niezmienione bajty, a HEAD puste ciało. POST, PUT, OPTIONS, DELETE i PATCH dla `/` otrzymały routerowe 405 z `Allow: GET, HEAD`, co usuwa ograniczenie odnotowane w 1.3.
- Nieznany adres z query, także przez POST, otrzymał puste PHP-owe 404. Nieprawidłowe query `/?q=%GG` otrzymało puste PHP-owe 400, potwierdzając przekazanie oryginalnego URI z query do routera. Dekodowanie wartości query i parametrów nadal sprawdzają testy CLI.
- Ukryte ścieżki zwróciły 403, a nieistniejący skrypt PHP oraz odwołania do plików poza `public/` zwróciły 404.

17 listopada 2026 zweryfikowano zadanie 1.5 w kontenerze `php`:

- Kontrola składni przeszła dla `BaseController.php`, `HomeController.php`, `templates/home.php`, `config/routes.php` i `tests/Unit/ControllerTest.php`.
- Testy kontrolerów zakończyły się kodem 0: `Controller tests: 19 scenarios passed; 0 skipped.` Sprawdzono również odrzucenie dowiązania wychodzącego poza `templates/`.
- Przeszły ponownie 22 testy routera CLI i 22 testy integracji HTTP. Treść HTML/CSS oraz statusy GET/HEAD i błędnych żądań pozostały zgodne z wcześniejszymi wynikami.
- Sprawdzenie z hosta potwierdziło HTTP 200 dla strony oraz HTTP 404 pod bezpośrednimi adresami `/templates/home.php` i `/src/Controller/HomeController.php`.

17 listopada 2026 zweryfikowano połączone zadania 1.6–1.7. Powyższe wyniki 1.1–1.5 opisują stan sprzed migracji HTML do layoutu.

- Kontrola składni przeszła dla obu kontrolerów, konfiguracji tras, pięciu szablonów PHP oraz skryptów testów kontrolera i HTTP.
- Testy zakończyły się kodem 0: `Controller tests: 34 scenarios passed; 0 skipped.`, `Router tests: 22 scenarios passed.` i `Routing HTTP tests: 30 scenarios passed.` Sprawdzono m.in. składanie widoku z layoutem, kodowanie tytułu i opisu, izolację danych, odrzucenie niedozwolonych ścieżek i dowiązań oraz brak częściowej odpowiedzi po błędzie szablonu.
- GET dla `/`, `/index.php` i `/index.html` zwrócił tę samą stronę HTML w UTF-8, a CSS pozostał dostępny bezpośrednio z Nginx. Testy objęły również HEAD, niedozwolone metody, błędne query i niedostępność plików szablonów przez HTTP.
- Wnętrze `main` porównano z HTML sprzed migracji: pozostało identyczne po ujednoliceniu zakończeń wierszy. Porównanie całego dokumentu potwierdziło zachowanie znaczników po normalizacji białych znaków między nimi oraz uwzględnieniu czterech zmian adresów: logo w nagłówku i stopce prowadzą do `/`, a dwa linki nawigacji do sekcji strony głównej.
- W Edge sprawdzono szerokości 320, 390, 768, 1024 i 1440 px bez poziomego przewijania. Potwierdzono pojedyncze elementy `html`, `head`, `body`, `main`, `header`, `nav` i `footer`, załadowanie CSS z typem `text/css`, widoczny fokus odnośnika „Przejdź do treści”, przejście Enterem do `main` i kolejnym Tabem do odnośnika treści oraz nawigację z `/index.html` do `/#world-preview`. Obejrzano zrzuty dla 390 i 1440 px.

Weryfikacja 1.6–1.7 dotyczyła jednej strony demonstracyjnej i jej migracji do szablonów. Nie była pełnym audytem WCAG ani potwierdzeniem działania planowanych procesów aplikacji; strony błędów i obsługę nieoczekiwanych wyjątków dodano następnie w 1.8.

27 listopada 2026 zweryfikowano zadanie 1.8 po wznowieniu prac:

- Uruchomiono istniejące usługi przez `docker compose up -d --wait`, korzystając z obrazu PHP przygotowanego w poprzedniej części prac. Nie usuwano danych ani wolumenów. `php --ini` potwierdziło wczytanie `worldgraph-errors.ini`.
- Kontrola składni przeszła dla `public/index.php`, `ErrorController.php`, `templates/errors/http.php` oraz trzech zmienionych skryptów testów. Odczyt ustawień procesu PHP potwierdził wyłączone `display_errors` i `display_startup_errors`, włączone `log_errors`, poziom `E_ALL`, `error_log=/proc/self/fd/2` i włączone `zend.exception_ignore_args`.
- Testy zakończyły się kodem 0: `Router tests: 22 scenarios passed.`, `Controller tests: 40 scenarios passed; 0 skipped.`, `Routing HTTP tests: 34 scenarios passed.` oraz `Error handling HTTP tests: 12 scenarios passed.`
- Sprawdzono komunikaty 400/404/405, zachowanie `Allow`, puste ciało odpowiedzi `HEAD`, działającą stronę główną i CSS oraz ochronę plików. Odizolowane testy awarii objęły 500 po wyjątku i obiekcie `Error`, usunięcie częściowego wyniku i nagłówków, awarie autoloadera, konfiguracji tras, widoku i layoutu oraz stałą odpowiedź awaryjną. Sprawdzono również techniczny log bez wiadomości wyjątku i danych żądania.
- Odczyt konfiguracji rzeczywistego PHP-FPM potwierdził wyłączone wyświetlanie diagnostyki, włączone logowanie na `/proc/self/fd/2` i pomijanie argumentów wyjątków. Jednorazowa kontrola przez FastCGI potwierdziła 500 w UTF-8 z `Cache-Control: no-store`, odrzucenie częściowego wyniku oraz nagłówków nieudanej odpowiedzi i puste ciało `HEAD`. `docker compose logs php` zawierało własny niesekretny znacznik i ogólne wpisy przechwyconej awarii bez syntetycznej wiadomości wyjątku. Pliki pomocnicze usunięto; nie dodano publicznego endpointu ani nie zmieniono tras działającej aplikacji.
- W Edge przez CDP sprawdzono strony 400, 404 i 405 przy szerokościach 320, 390, 768 i 1440 px: HTML w UTF-8, CSS z HTTP 200 i typem `text/css`, brak poziomego przewijania i powielonej struktury dokumentu. Przy 390 i 1440 px Tab zaznaczał widoczny odnośnik „Przejdź do treści”, Enter przechodził do `main`, a kolejny Tab do odnośnika powrotu; jego aktywacja otwierała stronę główną. Obejrzano zrzuty mobilny i desktopowy. Odpowiedzi 500 sprawdzano odizolowanymi testami HTTP, bez publicznej trasy awarii.

27 listopada 2026 zamknięto przegląd routingu z zadania 1.9 na gałęzi `PHP-skeleton`, dla kodu PHP i testów z rewizji `5fc2b55`:

- Istniejące testy pokrywają poprawne adresy, błędny format identyfikatora w izolowanej trasie regex oraz niedozwolone metody HTTP, zgodnie z [mapą scenariuszy](#sprawdzenie-routingu). Przegląd nie wykazał luk wymagających dodatkowych testów; kod aplikacji i skrypty testów pozostały bez zmian.
- Wszystkie cztery polecenia zakończyły się kodem 0: `Router tests: 22 scenarios passed.`, `Controller tests: 40 scenarios passed; 0 skipped.`, `Routing HTTP tests: 34 scenarios passed.` oraz `Error handling HTTP tests: 12 scenarios passed.`
- Testy wykonano w istniejącym środowisku Docker Compose z działającymi usługami; kontener bazy miał stan `healthy`. Nie uruchamiano ponownie usług, nie przebudowywano obrazów ani nie zmieniano konfiguracji. Tymczasowe szablony i prywatne pliki testów HTTP zostały posprzątane.
- Zamknięcie 1.9 potwierdza routing szkieletu aplikacji. Nie stanowi dowodu działania przyszłych adresów światów, identyfikatorów rekordów bazy ani chronionych przepływów; po implementacji tych modułów potrzebne będą odpowiednie testy danych i dostępu.

2 grudnia 2026 zweryfikowano zadanie 2.1 — osobny arkusz tokenów i zastosowanie Sahara Dark do istniejących widoków:

- Uruchomiono istniejące środowisko przez `docker compose up -d --wait`, bez przebudowy obrazów, zmiany `.env` ani usuwania danych lub wolumenów.
- Kontrola składni `templates/layouts/main.php` i `templates/home.php` przeszła. Istniejące testy zakończyły się kodem 0: `Controller tests: 40 scenarios passed; 0 skipped.` oraz `Routing HTTP tests: 34 scenarios passed.` Testy HTTP potwierdzono ponownie po ukończeniu CSS; skrypty testów pozostały bez zmian.
- Oba arkusze i osiem plików WOFF2 zwróciły HTTP 200, odpowiednio `text/css` i `font/woff2`, z bajtami zgodnymi z plikami w repozytorium. Wszystkie 66 tokenów jest używanych i nie ma odwołań do niezdefiniowanych zmiennych.
- W odizolowanej, bezokienkowej instancji Edge przez CDP sprawdzono `/`, stronę 404 i żądanie z błędnym query zwracające 400 przy szerokościach 320, 390, 768 i 1440 px. Nie stwierdzono poziomego przewijania. Potwierdzono kolejność arkuszy, wartości palety i załadowanie lokalnych fontów, w tym polskich znaków i kursywy nagłówka. Obejrzano zrzuty mobilne i desktopowe.
- Tab pokazywał widoczny odnośnik „Przejdź do treści”, Enter przechodził do `#main`, a kolejny Tab do odnośnika treści lub powrotu. Kontrola obejmowała wszystkie 12 kombinacji adresu i szerokości.
- Obliczone kontrasty podstawowych par wyniosły: tekst/tło 16,11:1, tekst pomocniczy/tło 8,64:1 i ciemny tekst przycisku/akcent 5,92:1. To kontrola zmienionych kolorów, nie pełny audyt WCAG ani ukończenie 2.7.

Weryfikacja 2.1 dotyczy istniejącej strony demonstracyjnej i wspólnego widoku błędów. Jasny motyw oraz przełączanie i zapamiętywanie jego wyboru pozostają do realizacji w 2.4; kryterium dark/light nie zostało oznaczone jako wykonane.

5 grudnia 2026 zweryfikowano zadanie 2.2 — wspólne komponenty PHP i CSS:

- Kontrola składni dziewięciu plików aplikacji obejmujących renderer, szablony i integrację oraz nowego `ComponentTest.php` przeszła. Testy zakończyły się kodem 0: `Component tests: 33 scenarios passed.`, `Controller tests: 40 scenarios passed; 0 skipped.` i `Routing HTTP tests: 34 scenarios passed.` Sprawdzono kontrakty parametrów, kodowanie tekstu i atrybutów, bezpieczne linki, semantykę pól, zagnieżdżone akcje i zachowanie buforów.
- Fixture `ErrorHandlingTest.php` uzupełniono o nowe zależności renderowania, zachowując istniejące asercje. Pierwszy przebieg zaliczył 11 z 12 scenariuszy: przypadek rzucającego wyjątek widoku błędu otrzymał 404 zamiast 500; dwa kolejne przebiegi przeszły w całości. Osobny prywatny probe potwierdził aktywny OPcache w SAPI `cli-server` mimo `opcache.enable_cli=0`, z `revalidate_freq=2`. Taka konfiguracja mogła utrzymywać poprzednią treść podmienianych szablonów. Ponieważ test zmienia źródła podczas działania, dodano `-d opcache.enable=0` wyłącznie do jego prywatnego serwera. Probe potwierdził wyłączenie cache, a poprawiony test ponownie zaliczył wszystkie 12 scenariuszy. Nie zmieniano konfiguracji aplikacji ani kontenerów i nie dodano ponowień lub opóźnień.
- W Edge przez CDP sprawdzono 16 kombinacji: stronę główną, błędy 400 i 404 oraz roboczy podgląd komponentów przy szerokościach 320, 390, 768 i 1440 px. Nie stwierdzono poziomego przewijania. Potwierdzono odpowiedzi HTTP 200 dla trzech arkuszy oraz fontów, powiązania etykiet i opisów z polami, unikalność identyfikatorów oraz zawijanie długich treści. Ładunek HTML był wyświetlany jako tekst i nie wykonywał się. Obejrzano zrzuty podglądu przy 390 i 1440 px oraz strony głównej przy 390 px.
- Tab pokazywał odnośnik „Przejdź do treści”, Enter przechodził do `#main`, a kolejny Tab do odnośnika treści lub powrotu. Pola zachowały natywne typy; klawisz ArrowUp zmieniał wybór `select`, a spacja przełączała checkbox.
- Obliczony kontrast tekstu przycisku usuwania wyniósł 5,69:1, a tytułów komunikatów na ich tłach 7,75–9,14:1. Kontrole dotyczą nowych elementów; nie są pełnym audytem WCAG ani ukończeniem 2.7.

Zakończenie 2.2 przygotowało wspólne elementy prezentacji do nawigacji z 2.3. Przełączanie motywów, tłumaczenia, przepływy komunikatów i pełna weryfikacja dostępności pozostają w 2.4–2.7, a formularze zapisujące dane w odpowiednich modułach.

5 grudnia 2026 zweryfikowano podglądy stron i nawigację z 2.3 na gałęzi `Interface`, w roboczych zmianach przed commitem:

- Kontrola składni wszystkich 22 nowych i zmienionych plików PHP przeszła. Sześć skryptów zakończyło się kodem 0: `Preview tests: 27 scenarios passed.`, `Controller tests: 40 scenarios passed; 0 skipped.`, `Component tests: 33 scenarios passed.`, `Router tests: 22 scenarios passed.`, `Routing HTTP tests: 73 scenarios passed.` i `Error handling HTTP tests: 12 scenarios passed.`
- Testy HTTP potwierdziły 12 stałych podglądów z odpowiedzią 200, zachowanie strony głównej i jej aliasów, obsługę `HEAD`, odrzucanie niedozwolonych metod, brak możliwości wyboru widoku przez query, niedostępność plików źródłowych oraz 404 docelowych tras modułów. Nowe CSS i JS otrzymały 200, właściwy typ i treść zgodną z plikami.
- W odizolowanym headless Edge przez CDP sprawdzono 56 widoków z JavaScript: stronę główną, 12 podglądów i 404 przy szerokościach 320, 390, 768 i 1440 px. Nie było poziomego przewijania dokumentu, powielonych identyfikatorów ani aktywnych formularzy podglądów. Sprawdzono etykiety, odnośniki ARIA i inicjalizację skryptu; zasoby CSS, JS i fonty zwracały 200.
- Potwierdzono otwieranie menu Enterem i spacją, przejście Tabem do odnośników, zamykanie przez Escape z przywróceniem fokusu oraz rzeczywistą nawigację odnośnikiem. Sprawdzono granicę 1100/1101 px i przenoszenie fokusu przy zmianie szerokości, a także brak fokusu w ukrytym menu po zmodyfikowanym kliknięciu odnośnika. Aktywne zakładki świata pozostawały widoczne po bezpośrednim wejściu i zmianie szerokości, bez pionowego przesuwania dokumentu.
- Bez JavaScript sprawdzono osiem widoków: stronę główną, bibliotekę, Spójność i logowanie przy 320 oraz 1440 px. Nawigacja była widoczna, przycisk zwijania ukryty, bez poziomego przewijania. Obejrzano też zrzuty Odkrywaj, biblioteki, O świecie, ustawień świata i logowania przy 390 oraz 1440 px.

Weryfikacja 2.3 dotyczy podglądów i nawigacji. Nie potwierdza logowania, uprawnień, zapisu danych ani pełnej zgodności z WCAG; nie zamyka oceny prototypu z 0.5 ani kolejnych punktów 2.4–2.7.

9 grudnia 2026 zweryfikowano motywy z 2.4 na gałęzi `Interface`, na bazie `7d1ea87` wraz ze zmianami roboczymi przed commitem:

- Uruchomiono istniejący Docker Desktop i środowisko przez `docker compose up -d --wait`. Usługi osiągnęły stan gotowości. Zachowano `.env` i istniejące dane; nie zmieniano konfiguracji kontenerów ani zależności.
- Kontrola składni layoutu, nagłówka i obu zmienionych testów PHP przeszła. Sześć istniejących poleceń zakończyło się kodem 0: `Controller tests: 42 scenarios passed; 0 skipped.`, `Routing HTTP tests: 74 scenarios passed.`, `Preview tests: 27 scenarios passed.`, `Component tests: 33 scenarios passed.`, `Router tests: 22 scenarios passed.` i `Error handling HTTP tests: 12 scenarios passed.` Nowe scenariusze obejmują wczesny synchroniczny skrypt przed CSS, wspólny natywny przełącznik i poprawne udostępnienie `theme.js` przez Nginx.
- W odizolowanym headless Edge przez CDP sprawdzono 112 kombinacji: stronę główną, 12 podglądów i 404 w obu motywach przy 320, 390, 768 i 1440 px. Potwierdzono poprawne `data-theme`, `color-scheme`, kolor tła, `aria-pressed`, obie wartości `meta theme-color`, przycisk o rozmiarze minimum 44 × 44 px, brak poziomego przewijania dokumentu, nawigację i widoczność aktywnej zakładki świata. Obserwacja dodania pierwszego arkusza potwierdziła, że motyw był już wybrany; test PHP niezależnie sprawdza jego kolejność ładowania.
- Bez zapisanej preferencji emulowane ustawienie systemowe wybierało jasny i ciemny motyw oraz aktualizowało wygląd bez zapisywania ręcznej preferencji. Enter i spacja przełączały motyw, stan przycisku i zapis. Ręczny wybór miał pierwszeństwo przed zmianą systemową i przetrwał przejście do biblioteki oraz odświeżenie. Błędna wartość zapisu była ignorowana. Symulowana odmowa dostępu do `localStorage` i osobna odmowa zapisu nie blokowały przełączania w bieżącym dokumencie. Nie wystąpiły nieprzechwycone błędy JavaScript.
- Sprawdzono rzeczywistą kolejność Tab od skip-linku przez logo do przełącznika przy 390 i 1440 px, Enter, widoczny fokus oraz nazwę „Ciemny motyw” w drzewie dostępności. Menu mobilne zachowało Enter i Escape z przywróceniem fokusu. Dodatkowo sprawdzono nagłówek na granicy 1100/1101 px i po zmianie szerokości na 320 oraz 1440 px.
- Bez JavaScript sprawdzono 16 kombinacji: stronę główną, bibliotekę, Spójność i logowanie przy 320 oraz 1440 px dla obu preferencji systemowych. CSS wybierał odpowiednią paletę, przełącznik pozostawał ukryty, a nawigacja dostępna. Obejrzano zrzuty strony głównej, biblioteki, O świecie, ustawień świata i logowania przy 390 i 1440 px w obu motywach.
- Obliczeniowo sprawdzono 30 wybranych par kolorów na motyw: tekst i akcenty na powierzchniach, przyciski, komunikaty, kolorowe węzły SVG i obramowania `secondary`. Minimalny kontrast tekstu/przycisków/komunikatów wyniósł 4,57:1 dla jasnego i 5,13:1 dla ciemnego motywu; `secondary` względem powierzchni co najmniej 3,66:1 i 5,21:1. Nie jest to pełny audyt WCAG ani kontrola wszystkich kombinacji, w tym przezroczystości wyłączonych elementów.

Weryfikacja obejmuje obecne widoki w Edge i emulację preferencji systemowej. Inne przeglądarki, przyszłe moduły oraz pełna dostępność pozostają do sprawdzenia w odpowiednich etapach; ukończenie 2.4 nie zamyka 2.5–2.7.

9 grudnia 2026 zweryfikowano tłumaczenia z 2.5 na gałęzi `Interface`, na bazie `d1fe900` wraz ze zmianami roboczymi przed commitem:

- Kontrola składni 36 plików PHP obejmujących nowe klasy, kontrolery, szablony, oba słowniki i zmienione testy przeszła. Siedem poleceń zaliczyło 260 scenariuszy: `Translation tests: 18 scenarios passed.`, `Controller tests: 42 scenarios passed; 0 skipped.`, `Preview tests: 27 scenarios passed.`, `Component tests: 33 scenarios passed.`, `Router tests: 22 scenarios passed.`, `Routing HTTP tests: 99 scenarios passed.` i `Error handling HTTP tests: 19 scenarios passed.`
- Testy tłumaczeń potwierdziły zgodność 227 kluczy i parametrów obu słowników, fallback do PL, odrzucanie niepoprawnych języków, interpolację oraz kodowanie parametrów komunikatu pola. Sprawdzono izolację tłumacza od danych widoku, przekazanie go przez rejestrację tras oraz renderowanie wszystkich obecnych stron i błędów w EN bez surowych kluczy. Treści świata i nazwy pozostały źródłowe.
- HTTP potwierdził query → cookie → PL, flagi cookie, brak zapisu preferencji na HEAD/POST, odrzucanie tablic i prób wyboru pliku, poprawne `Content-Language`, 400/404/405 oraz `Allow` i puste ciało HEAD. Test awarii potwierdził EN po wyjątku, odrzucenie częściowego wyniku i nieaktualnych nagłówków oraz dwujęzyczny tekst awaryjny przy niedostępnym autoloaderze, katalogu lub layoucie. Test katalogu poza `public/` sprawdza Nginx-owe 404, bez oczekiwania layoutu lub nagłówków aplikacji. Kontrole ujawnienia prywatnych znaczników i diagnostyki pozostały aktywne.
- W odizolowanym headless Edge przez CDP sprawdzono 224 kombinacje: stronę główną, 12 podglądów i 404 w PL/EN, w obu motywach przy 320, 390, 768 i 1440 px. Potwierdzono poprawny język dokumentu, przetłumaczone etykiety, brak surowych kluczy i parametrów, brak poziomego przewijania, dotykowe odnośniki języka minimum 44 × 44 px oraz aktywne zakładki świata. Formularze podglądów pozostały nieaktywne. Dodatkowo sprawdzono angielski nagłówek na granicy 1100/1101 px.
- Natywne Tab i Enter pozwoliły gościowi wybrać EN z nagłówka; fokus był widoczny. Cookie zachowało język po odświeżeniu i przejściu do biblioteki bez parametru. Po usuwaniu tylko cookie języka między żądaniami przejścia przez zakładki świata i główną nawigację nadal zachowywały EN dzięki jawnemu `lang` w odnośnikach.
- Bez JavaScript sprawdzono 32 kombinacje strony głównej, biblioteki, Spójności i logowania: oba języki, oba motywy systemowe i szerokości 320/1440 px. Przełącznik języka oraz nawigacja pozostały dostępne, a dodatkowy natywny wybór EN na ekranie logowania z wyłączonym JS zadziałał. Nie wystąpiły nieprzechwycone błędy JavaScript. Obejrzano angielską stronę główną, bibliotekę, O świecie, ustawienia świata i logowanie przy 390 oraz 1440 px, a także polską stronę główną przy 390 px.

Weryfikacja dotyczy obecnego interfejsu w Edge. Nie wdraża walidacji biznesowej kont i danych ani pełnego audytu WCAG; tłumaczenia kolejnych modułów trzeba rozwijać wraz z ich funkcjami. Kryterium tłumaczeń całej aplikacji pozostaje częściowe, a 2.6–2.7 i 12.5 pozostają otwarte.

9 grudnia 2026 sprawdzono implementację statycznych wzorców z 2.6 na gałęzi `Interface`, na bazie `5e0a89c` wraz ze zmianami roboczymi:

- Kontrola składni wszystkich siedmiu zmienionych plików PHP przeszła: renderer, szablon alertu, katalog podglądów, oba słowniki i oba testy. Słowniki mają po 243 zgodne klucze, w tym 16 nowych tekstów `states.*`.
- Siedem poleceń zaliczyło 265 scenariuszy: `Component tests: 36 scenarios passed.`, `Preview tests: 29 scenarios passed.`, `Translation tests: 18 scenarios passed.`, `Controller tests: 42 scenarios passed; 0 skipped.`, `Router tests: 22 scenarios passed.`, `Routing HTTP tests: 99 scenarios passed.` i `Error handling HTTP tests: 19 scenarios passed.` Nowe sprawdzenia obejmują ścisły typ flagi `announce`, zachowanie domyślnych ról, statyczny tryb z kodowaniem tekstu oraz cztery oznaczone przykłady PL/EN bez ogłaszania, zajętości i interaktywnych operacji.
- Przegląd kodu potwierdził hierarchię h2–h3–h4, dekoracyjny wskaźnik `aria-hidden`, brak animacji, regionów live i `aria-busy` wewnątrz galerii oraz brak zmian tras, JS i backendu. Nie jest to pełny audyt dostępności.
- 9 grudnia kontrola wizualna nowych przykładów na telefonie i komputerze, w PL/EN i obu motywach, pozostała do uzupełnienia: połączenie z kartami przeglądarki było niedostępne, a żądanie dostępu do Chrome wygasło. Galeria została objęta zakresem [kontroli 2.7](#kontrola-dostępności--27); datowane wyniki uzupełnienia należy odczytywać oddzielnie od powyższych testów PHP/HTTP.

11 grudnia 2026 wykonano kontrolę 2.7 i uzupełniono kontrolę wizualną 2.6 na gałęzi `Interface`, na bazie `03ff5e3` wraz ze zmianami roboczymi. Użyto Edge 158.0.4370.61 w odizolowanych profilach, w trybie headless przez lokalne CDP; nie korzystano z kart ani profilu użytkownika.

- **Poprawki:** próby długich nazw i URL ujawniły rozszerzanie strony. Dziedziczone `overflow-wrap: anywhere`, `minmax(0, 1fr)` i `min-width: 0` sekcji hero usuwają przepełnienie. Przy 390 px zakładka „Spójność” otrzymywała fokus, ale tylko fragment pozostawał widoczny. `navigation.js` przewija teraz pasek po `focusin` i daje pierwszeństwo zakładce z fokusem przed aktywnym adresem. Nazwy dostępne „PL — Polski” i „EN — English” zawierają widoczne skróty. Wybrano poprawki wspólnego CSS i istniejącego skryptu; nie dodano zależności, widoków, tras ani operacji danych. Paleta pozostała bez zmian.
- **Regresja kodu:** składnia nagłówka i testu tłumaczeń oraz `node --check public/assets/js/navigation.js` przeszły. Siedem istniejących poleceń zaliczyło 266 scenariuszy: komponenty 36, podglądy 29, tłumaczenia 19, kontrolery 42 bez pominięć, router 22, HTTP 99 i odizolowane awarie 19. Nowy scenariusz tłumaczeń sprawdza widoczną etykietę i pełną nazwę języka w nazwach dostępnych. Po ostatnich zmianach CSS/JS ponowiono test 99 scenariuszy HTTP; zasoby odpowiadały aktualnym plikom.
- **Zwykły układ:** 224 kombinacje: strona główna, 12 podglądów i 404 × PL/EN × Light/Dark × 320/390/768/1440 px. Nie wykryto poziomego przepełnienia dokumentu, duplikatów ID, nieistniejących referencji ARIA, nieopisanych pól ani dodatnich `tabindex`. Obejrzano reprezentatywne zrzuty galerii na małym i dużym ekranie.
- **Klawiatura i fokus:** 56 przejść przez wszystkie 14 widoków przy 390/1440 px w PL Light i EN Dark oraz 8 kontroli wspólnego nagłówka dla obu języków, motywów i szerokości. Sprawdzono Tab/Shift+Tab, skip-link i następny odnośnik treści, widoczny obrys, pomijanie nieaktywnych pól, Enter/spację przełączników, Escape z powrotem na Menu oraz zmianę szerokości bez pozostawienia fokusu w ukrytym elemencie. Po poprawce wszystkie zakładki wskazane klawiaturą mieszczą się w widocznym pasku; potwierdzono to także przy zoomie 200%.
- **Natywne powiększenie 200%:** 112 kombinacji tych samych 14 widoków, języków i motywów przy fizycznym oknie 1440/800 px. Powiększenie ustawiono wyłącznie w jednorazowym profilu przeglądarki; nie używano CSS `zoom`, `transform` ani emulacji viewportu do zastąpienia zoomu. Potwierdzono DPR 2, `visualViewport.scale=1` oraz szerokości viewportu około 705/385 CSS px. Nie stwierdzono utraty treści ani poziomego przepełnienia dokumentu i badanych kart, paneli, komunikatów i pól. Dodatkowo sprawdzono menu klawiaturą i rzeczywiste strony 400 w obu językach. Odpowiedź 405 zweryfikowano przez HTTP i jej DOM, a 500 wyłącznie w istniejących testach renderowania i odizolowanych awarii.
- **Długie treści:** po poprawce przeszło 8 prób na stronie głównej, w katalogu podglądów, O świecie i Spójności przy 320/1440 px. W bieżącym dokumencie EN Dark podstawiono rozbudowane nazwy i opisy oraz długi URL bez spacji. Dokument nie rozszerzał się poza viewport; odświeżenie przywracało dane demonstracyjne, bez trwałego zapisu.
- **Kontrast:** obliczono 62 pary z rzeczywistych tokenów i reguł CSS. Wszystkie badane aktywne teksty osiągnęły co najmniej 4,5:1; najniższa para to jasny aktywny link nawigacji na podwyższonym tle, 4,5698:1. Tekst przycisku głównego osiąga 5,9202:1 Dark i 5,2812:1 Light, a pomocniczy tekst na podwyższonym tle 7,4854:1 i 5,8146:1. Obramowania `secondary` względem badanych powierzchni mają minimum 5,2145:1 i 3,6639:1. Dekoracyjnych podziałów i przezroczystości wyłączonych kontrolek nie utożsamiano z aktywnym tekstem. Pomiary nie zastępują obejrzenia fokusu i treści.
- **Uzupełnienie 2.6:** galeria zachowała cztery oznaczone przykłady, brak live/busy i aktywnych operacji oraz nieruchomy wskaźnik ukryty dla technologii asystujących. Sprawdzono oba języki i motywy, szerokości mobilne/desktopowe oraz zoom 200%; obejrzano górę i dół galerii, w tym powodzenie i błąd. Dodatkowo przeszło 8 kombinacji galerii bez JS: oba języki, motywy systemowe i 320/1440 px, z dostępną nawigacją. W testowanych przepływach nie wystąpiły nieprzechwycone wyjątki JS.

Kontrola zamyka zakres 2.7 dla obecnego interfejsu oraz brakującą weryfikację prezentacji 2.6. Szerokości mobilne sprawdzono w Edge na komputerze; nie wykonano próby na fizycznym telefonie, w innych przeglądarkach ani z czytnikiem ekranu. Nie sprawdzono jeszcze nieistniejących procesów kont, edycji danych i grafu. Wersja, poziom i zakres formalnej oceny WCAG wymagają potwierdzenia; ten raport nie jest deklaracją pełnej zgodności całej aplikacji. Kontrole należy powtarzać przy nowych modułach, a końcową ocenę przewiduje 12.4.

18 grudnia 2026 zweryfikowano połączenie PostgreSQL z 3.1 na gałęzi `data-base`, na bazie `a2777a3` wraz ze zmianami roboczymi:

- Składnia obu nowych klas i obu skryptów testów PHP przeszła. `composer validate --strict`, `composer check-platform-reqs` i instalacja z locka zakończyły się poprawnie. Composer wymaga teraz także istniejących w obrazie `ext-pdo` i `ext-pdo_pgsql`; nie dodano pakietów zewnętrznych. Odtworzono lokalny autoloader w ignorowanym `vendor/`.
- `Database configuration tests: 13 scenarios passed.`: wymagane wartości i typy, granice portu, niedozwolone składniki DSN, cytowanie, zachowanie danych logowania, redakcja hasła oraz rozdzielenie konfiguracji jawnej od środowiska procesu. Test odtwarza zmienione zmienne procesu w `finally`, bez zmiany `.env`.
- `Database connection tests: 11 scenarios passed.`: rzeczywisty odczyt `SELECT 1`, tekst z parametru zachowany wraz ze znakami polskimi, `FETCH_ASSOC`, to samo PDO w providerze, oddzielne sesje PostgreSQL dla niezależnych providerów, UTF-8, natywne przygotowanie zapytań, połączenia nietrwałe, wyjątek SQL, opóźnione otwarcie, bezpieczne błędy i ponowienie po nieudanej próbie. Sprawdzono również transakcję kontrolowaną przez wywołującego i zamykaną przez `ROLLBACK`; nie wykonywano DDL ani zapisu danych.
- Pierwsze uruchomienie ujawniło rozbieżność hasła istniejącej roli PostgreSQL i aktualnego `POSTGRES_PASSWORD`. Potwierdził ją także klient PostgreSQL niezależnie od PDO. W lokalnym środowisku zsynchronizowano hasło tej roli z konfiguracją bez zmiany `.env`, tabel, danych i wolumenu. Jest to korekta konfiguracji istniejącej bazy, a nie automatyczna czynność providera ani migracja. Dopiero po niej wszystkie dodatnie scenariusze połączenia przeszły.
- Regresja zaliczyła `Routing HTTP tests: 99 scenarios passed.` i `Error handling HTTP tests: 19 scenarios passed.` — także podczas niesprawnego uwierzytelniania bazy. Bieżące strony renderują się bez otwierania PDO. Łącznie cztery skrypty zaliczyły 142 scenariusze, bez pominięć. Nie zmieniano tras, kontrolerów, szablonów, CSS ani JavaScript.

Weryfikacja 3.1 dotyczy infrastruktury połączenia i odczytów testowych. Tabele, migracje, konta i operacje danych świata pozostają do kolejnych punktów; samo połączenie nie zamyka pełnego kryterium PostgreSQL ani obiektowych przypadków biznesowych. Testy połączenia można powtórzyć poleceniami z [sekcji 3.1](#połączenie-postgresql--31).

18 grudnia 2026 zweryfikowano dokumentacyjny zakres 3.2: spójność procedury w README i ARCHITECTURE, lokalne odnośniki i kotwice, rozdzielenie dokumentacji od implementacji w TODO oraz niezmienione statusy 36 kryteriów w REQUIREMENTS. `git diff --check` przeszedł. Zmiany dotyczą wyłącznie czterech dokumentów; nie uruchamiano migracji ani seedów, ponieważ ich skrypty jeszcze nie istnieją. Weryfikacja wykonania narzędzi i operacji bazy należy do 3.3.

22 grudnia 2026 sprawdzono 3.3 na gałęzi `data-base`, na bazie `bed2b63` ze zmianami roboczymi 3.2 i 3.3. Użyto środowiska Compose z PHP 8.5.12 i PostgreSQL 18. [Polecenia testów](#sprawdzenie-kont-i-migracji) zakończyły się kodem `0`.

- Składnia nowych plików PHP była poprawna. [UserTest](tests/Unit/UserTest.php) zaliczył 11 scenariuszy, w tym granice adresu i nazwy, polskie znaki, błędne UTF-8 i niedozwolone ID.
- [UserRepositoryTest](tests/Integration/UserRepositoryTest.php) potwierdził zapis, oba odczyty, brak wyniku, powtarzalność nazw, odrzucenie jawnego hasła i zgodność z transakcją wywołującego. Duplikat adresu różniący się wielkością liter został odrzucony również przez bezpośredni zapis SQL.
- [MigrationTest](tests/Integration/MigrationTest.php) potwierdził obsługę pustych katalogów, nazw, luk i duplikatów, błędów pierwszej i kolejnej migracji, niedozwolonego `COMMIT`, wznowienia z zachowaniem danych, ponowienia oraz zmiany nazwy, treści i usunięcia wykonanego pliku.
- [SeedTest](tests/Integration/SeedTest.php) uruchomił prawdziwe polecenia CLI w osobnych procesach. Potwierdził odczyt stanu bez zapisów, odrzucenie równoległego uruchomienia obu narzędzi, brakujących migracji i hasła, wycofanie całego zestawu przy kolizji drugiego adresu, dwa różne poprawne hashe oraz zachowanie zmian kont przy ponowieniu. PostgreSQL zablokował usunięcie powiązanego konta przez `ON DELETE RESTRICT`.
- Testy integracyjne użyły osobnych schematów i usunęły je po wykonaniu. Następnie zastosowano migrację w lokalnej bazie. Stan zmienił się z `pending` na `applied`. Sprawdzono jeden wpis migracji, zero kont i zero oznaczeń demo. Dane demonstracyjne utworzono wyłącznie w teście. Porównano kolumny, indeksy i klucze z [ERD](#erd-wdrożonego-schematu) i sprawdzono renderowanie trzech tabel i ich powiązania w Mermaid 11.12.2 w odizolowanym Edge.
- Ponownie przeszło 13 scenariuszy konfiguracji, 11 połączenia, 99 routingu HTTP i 19 obsługi awarii. Testy nie obejmowały rejestracji, logowania ani odtwarzania kontenera z danymi użytkowników.

**Rejestracja 3.4, 22 grudnia 2026** — gałąź `data-base`, baza `23bd76f` ze zmianami roboczymi.

- Składnia 19 plików PHP i wszystkie 15 skryptów testowych przeszły w kontenerze PHP. Wśród nich było 8 scenariuszy reguł hasła, 105 routingu HTTP przez Nginx i 19 obsługi awarii. Test kontrolerów nie pominął żadnego scenariusza.
- [Test rejestracji](#rejestracja--34) potwierdził odrzucenie niewłaściwego CSRF i błędnych pól, bezpieczne wyświetlanie danych, kontrolowaną odpowiedź 500 przy braku tabeli, poprawność skrótu Argon2id, zachowanie spacji, identyczną odpowiedź dla nowego i zajętego adresu oraz brak nadpisania konta. Zapis sprawdzono w izolowanym schemacie przez osobny proces PHP, bez tworzenia kont w schemacie aplikacji.
- W Edge 159.0.4402.72 sprawdzono formularz w PL i EN w obu motywach przy 320, 768, 1120 i 1440 px. Nie wystąpiło poziome przewijanie strony. Przy 320 i 1440 px sprawdzono Tab, Enter, fokus po błędzie, powiązania komunikatów z polami oraz wysłanie pustego formularza także bez JS. Kontrola dotyczyła lokalnego HTTP przy domyślnym powiększeniu. Nie obejmowała HTTPS, audytu WCAG ani logowania.

**Logowanie, dostęp i wylogowanie 3.5–3.7, 26 grudnia 2026** — gałąź `data-base`, baza `af41575` ze zmianami roboczymi.

- W PHP 8.5.12 przeszły kontrole składni i wszystkie 17 skryptów testowych, w tym 112 scenariuszy HTTP przez Nginx i 19 scenariuszy błędów. Sprawdzono składnię `navigation.js`.
- [Test HTTP logowania](tests/Integration/LoginHttpTest.php) uruchomiony na osobnym serwerze PHP z izolowanym schematem PostgreSQL potwierdził poprawną i błędną próbę logowania, obsługę kont demo, ochronę CSRF, zmianę identyfikatora i tokenu, bezpieczny powrót przez rejestrację, odrzucenie starego cookie i dalszy dostęp z drugiej sesji tego samego konta. [Test sesji](tests/Unit/SessionTest.php) symuluje upływ czasu i ustawienie HTTPS. Ruch przeglądarki sprawdzono na lokalnym HTTP.
- W odizolowanym Edge sprawdzono 64 kombinacje szerokości 320, 390, 768 i 1440 px, PL/EN oraz obu motywów na formularzu logowania, stronie głównej, w bibliotece i ustawieniach konta. Sprawdzono również fokus po błędzie, menu z klawiatury, przycisk Wstecz po wylogowaniu i zachowanie preferencji. Dwie dodatkowe kontrole przy 390 px objęły logowanie i korzystanie z menu bez skryptów strony. Dane testowe pozostały w osobnym schemacie na czas próby.
- Zwykłe `docker compose up -d --wait` uruchomiło cztery usługi. Kontrola `/misc/ping` zwróciła `PING`, a strona logowania pgAdmin zwróciła HTTP 200. Nie testowano logowania do panelu pgAdmin.

**Ustawienia konta 3.8, 26 grudnia 2026** — gałąź `data-base`, baza `f837e4f` ze zmianami roboczymi.

- Przed zastosowaniem migracji 0002 w lokalnej bazie sprawdzono w odizolowanym schemacie, że wcześniejsze konto zachowuje wszystkie pola i otrzymuje wersję sesji 1. Po migracji lokalne `bin/migrate.php --status` potwierdziło oba pliki jako `applied`.
- Przeszły kontrole składni 17 zmienionych lub nowych plików PHP i wszystkie 18 skryptów testowych, w tym 118 scenariuszy routingu. [Test ustawień](tests/Integration/AccountSettingsHttpTest.php) objął dwa konta, kilka sesji, próby zmiany cudzego konta, błędne dane i CSRF, jednorazowe potwierdzenia oraz logowanie starym i nowym hasłem. [Test repozytorium](tests/Integration/UserRepositoryTest.php) sprawdził odrzucenie obu rodzajów zapisu z nieaktualną wersją.
- W osobnym profilu Edge sprawdzono ustawienia na lokalnym serwerze PHP z tymczasowym kontem i oddzielnym schematem PostgreSQL. Przy 320, 390, 768, 1024 i 1440 px sprawdzono układ, etykiety i kolejność przechodzenia klawiszem Tab. Próby objęły PL i EN oraz oba motywy. Sprawdzono wysłanie obu formularzy klawiszem Enter, błędy, fokus i zapis. Widoki mobilne sprawdzono przez zmianę szerokości ekranu w Edge na komputerze.

**Nawigacja po wycofaniu podglądów, 27 grudnia 2026**

- Przeszło dziewięć skryptów testowych. [Test routingu](tests/Integration/RoutingHttpTest.php) objął 104 scenariusze HTTP, w tym odpowiedzi 404 dla wszystkich 12 dawnych adresów podglądów. [Test logowania](tests/Integration/LoginHttpTest.php) sprawdził dostęp do ustawień z nagłówka i menu konta.
- W osobnym profilu Edge na komputerze sprawdzono widoki gościa i zalogowanego użytkownika przy szerokościach od 320 do 1440 px, w PL i EN oraz w obu motywach. Sprawdzono obsługę klawiaturą, fokus po zmianie szerokości okna i oba odnośniki do ustawień. Przy 390 i 1440 px zweryfikowano też nawigację bez skryptów aplikacji.

**Ochrona formularzy konta 3.9, 27 grudnia 2026** — gałąź `data-base`, baza `379ffc4` ze zmianami roboczymi.

- Kontrola składni trzech zmienionych plików PHP zakończyła się pomyślnie. W Dockerze przeszło 17 skryptów testowych, w tym 104 scenariusze routingu HTTP. [Opis sprawdzeń i polecenie do ich powtórzenia](#ochrona-formularzy-konta--39).

**Testy logowania i wylogowania 3.10, 28 grudnia 2026** — gałąź `data-base`, baza `5bd3a81` ze zmianami roboczymi.

- Oba [rozszerzone testy HTTP](#testy-logowania-i-wylogowania--310) przeszły kontrolę składni i zakończyły się powodzeniem. Łącznie w Dockerze przeszło 17 skryptów testowych, w tym 104 scenariusze routingu HTTP.

**Lokalna poczta SMTP 3.11, 28 grudnia 2026** — gałąź `data-base`, baza `5bd3a81` ze zmianami roboczymi.

- `docker compose config --quiet` potwierdziło poprawność konfiguracji. Przed uruchomieniem Mailpit polecenie `docker compose up -d --wait nginx` uruchomiło PHP i Nginx z bazą. Strony `/` i `/login` zwróciły HTTP 200.
- Po `docker compose up -d --wait` działało pięć usług. Mailpit v1.35.1 osiągnął stan `healthy`. Z jego portów na hoście opublikowany był tylko `127.0.0.1:8025`. Panel zwrócił HTTP 200. [Próba z PHP](#lokalna-poczta-smtp-i-mailpit--311) dostarczyła wiadomość przez SMTP. Lokalne API potwierdziło unikalny temat, nadawcę, adresata oraz treść.
- Oba nowe pliki PHP przeszły kontrolę składni. W Dockerze przeszło 18 skryptów testowych, w tym 9 scenariuszy konfiguracji SMTP i 104 scenariusze routingu HTTP. Sprawdzenie dotyczyło lokalnej skrzynki. Wysyłka z procesów konta pozostaje do wdrożenia.

**Wspólny serwis pocztowy 3.12, 29 grudnia 2026** — gałąź `data-base`, baza `95d1b7b` ze zmianami roboczymi.

- Po sprawdzeniu konfiguracji Compose i przebudowaniu obrazu PHP 8.5.14 Composer zainstalował PHPMailer 7.5.3 z `composer.lock`. Przeszły `composer validate --strict` i `composer check-platform-reqs`. W dniu kontroli `composer audit` nie zgłosił znanych podatności.
- Przeszły kontrole składni ośmiu plików PHP i wszystkie 20 skryptów testowych. [Testy poczty](#wspólny-serwis-pocztowy--312) objęły 10 scenariuszy konfiguracji, 4 scenariusze serwisu i próbę integracyjną z Mailpit. Błędne ustawienia i niedostępny port zwróciły `false` bez wypisania diagnostyki. Po ponowieniu API potwierdziło treść, nadawcę i rozdzielenie odbiorców obu wiadomości.

**Potwierdzenie adresu i ponowna wysyłka 3.13–3.14, 30 grudnia 2026** — gałąź `data-base`, baza `5b2e28f` ze zmianami roboczymi.

- Po sprawdzeniu migracji w izolacji wykonano `bin/migrate.php` w lokalnej bazie. Wszystkie trzy migracje mają status `applied`. W PostgreSQL porównano 21 kolumn czterech tabel, pola opcjonalne, klucze i indeksy z [ERD](#erd-wdrożonego-schematu). Diagram wyrenderowano w odizolowanym Edge za pomocą Mermaid 11.12.2.
- Przeszły kontrole składni PHP, Compose, Nginx i PHP-FPM oraz 23 skrypty testowe, w tym 113 scenariuszy routingu. [Test rejestracji](tests/Integration/RegistrationHttpTest.php) sprawdził także wycofanie nowego konta przy błędzie zapisu tokenu. [Test PostgreSQL](tests/Integration/EmailVerificationRepositoryTest.php) objął starsze konta, wyjątek demo, wygaśnięcie, oba limity, wycofanie potwierdzenia i rywalizację dwóch połączeń o blokadę konta.
- [Test HTTP z Mailpit](tests/Integration/EmailVerificationHttpTest.php) sprawdził odmowę przed potwierdzeniem, odbiór obu wersji wiadomości, oddzielne sesje, ochronę CSRF, zachowanie danych po awarii SMTP, ponowienie, nieważne linki, ręczne logowanie i powrót do ustawień. Dodatkowe żądanie z syntetycznym znacznikiem w adresie i nagłówku odsyłającym zwróciło 303. Znacznik nie pojawił się w logach Nginx ani PHP-FPM.
- W Edge przy 320, 390 i 1440 px sprawdzono logowanie, formularz ponowienia, przejście klawiszem Tab, wysłanie klawiszem Enter, fokus po błędzie, neutralny komunikat i obsługę nieprawidłowego linku. W tych samych rozmiarach sprawdzono też układ formularzy potwierdzenia PL i EN wyrenderowanych przez odizolowany serwer testowy. Widoki mieściły się na szerokość ekranu.

**Reset zapomnianego hasła 3.15, 30 grudnia 2026** — gałąź `data-base`, baza `5b2e28f` ze zmianami roboczymi.

- [Test repozytorium](tests/Integration/PasswordResetRepositoryTest.php) sprawdził migrację z istniejącym linkiem weryfikacyjnym, rozdzielenie przeznaczeń, limit, wygaśnięcie, blokadę konta przy konkurencyjnych próbach i unieważnienie linków po zmianie hasła w ustawieniach. Następnie w lokalnym PostgreSQL zastosowano migrację 0004. Kolejne uruchomienie nie wykryło oczekujących migracji. Porównano 22 kolumny czterech tabel, klucze i indeksy z [ERD](#erd-wdrożonego-schematu) i sprawdzono renderowanie w Mermaid 11.12.2.
- Przeszła kontrola składni PHP, `nginx -t` i 25 skryptów testowych, w tym 124 scenariusze routingu. [Test HTTP resetu](tests/Integration/PasswordResetHttpTest.php) potwierdził neutralny komunikat, bezpieczeństwo przy awarii SMTP, wysyłkę przez Mailpit, ważność linku po błędzie zapisu, odrzucenie poprzedniego hasła i utratę dostępu w dwóch wcześniejszych sesjach. Powiadomienie o zmianie nie zawierało haseł ani tokenu.
- Przy żądaniu `/reset-password` z syntetycznym znacznikiem w zapytaniu i nagłówku odsyłającym potwierdzono 303 i brak znacznika w logach Nginx oraz PHP-FPM.
- W Edge przy szerokościach 320, 390 i 1440 px sprawdzono link z logowania, formularz zgłoszenia, nawigację klawiaturą, fokus po błędzie, neutralny komunikat i obsługę nieważnego linku. Na formularzu ustawienia hasła wygenerowanym przez odizolowany serwer sprawdzono układ PL/EN oraz przejście klawiszem Tab przez oba pola i przycisk. Widoki mieściły się na szerokość ekranu.

**Testy końcowe kont 3.16, 30 grudnia 2026** — gałąź `data-base`, baza `2d74d89` ze zmianami roboczymi. Środowisko lokalne Docker Compose z PHP 8.5.14, PostgreSQL 18.6, Nginx i Mailpit 1.35.1.

- Kontrola składni PHP i `nginx -t` zakończyły się powodzeniem. Przeszedł [pełny zestaw](#testy-końcowe-kont--316) 11 skryptów jednostkowych i 14 integracyjnych, w tym 124 scenariusze routingu. Powtórzono [testy z 3.10](#testy-logowania-i-wylogowania--310). Duplikat rejestracji nie zmienił konta. Błędne hasło i brak konta dały ten sam komunikat. Po zalogowaniu działał powrót do chronionych ustawień, a zewnętrzny adres powrotu został zignorowany. Wylogowanie odebrało dostęp w tej sesji.
- Oba scenariusze z [3.16](#testy-końcowe-kont--316) dały oczekiwane wyniki. Próby zamiany przeznaczenia linków i zapis po wygaśnięciu zwróciły 422. Przy szóstej próbie w godzinie PostgreSQL nadal zawierał po pięć tokenów dla danego konta i operacji. Po dwóch błędach SMTP przy weryfikacji i jednym przy resecie w Mailpit pozostały odpowiednio trzy i cztery wiadomości. Po zwolnieniu miejsca w limicie oba procesy dostarczyły kolejny link. Błąd zapisu hasła wycofał zużycie linku, a udany reset odebrał dostęp dwóm wcześniejszym sesjom.
- W próbie przez Nginx obie trasy zwróciły 303 na GET i 403 na POST z błędnym CSRF. Potwierdzono po cztery wpisy w logach Nginx i PHP-FPM. Znacznik testowy z parametrów, nagłówka odsyłającego i formularza nie trafił do odpowiedzi ani do tych logów. Testy poczty obejmowały wyłącznie lokalny Mailpit.

Dokumentacja użytych mechanizmów: [kolejność uruchamiania Compose](https://docs.docker.com/compose/how-tos/startup-order/), [oficjalny obraz PHP](https://hub.docker.com/_/php), [oficjalny obraz PostgreSQL i wolumeny](https://hub.docker.com/_/postgres), [preferencja motywu systemowego](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/At-rules/@media/prefers-color-scheme), [localStorage i odmowa dostępu](https://developer.mozilla.org/en-US/docs/Web/API/Window/localStorage), [cookie w PHP](https://www.php.net/manual/en/function.setcookie.php), [PDO PostgreSQL DSN](https://www.php.net/manual/en/ref.pdo-pgsql.connection.php).
