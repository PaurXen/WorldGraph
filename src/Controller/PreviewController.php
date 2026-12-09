<?php

declare(strict_types=1);

namespace WorldGraph\Controller;

use InvalidArgumentException;

final class PreviewController extends BaseController
{
    public const array PATHS = [
        'index' => '/preview',
        'discover' => '/preview/discover',
        'library' => '/preview/library',
        'world-about' => '/preview/world',
        'world-graph' => '/preview/world/graph',
        'world-entities' => '/preview/world/entities',
        'world-events' => '/preview/world/events',
        'world-consistency' => '/preview/world/consistency',
        'world-settings' => '/preview/world/settings',
        'account-settings' => '/preview/account/settings',
        'login' => '/preview/login',
        'register' => '/preview/register',
    ];

    private const array PAGES = [
        'index' => ['preview/index', 'Podglądy interfejsu', 'Przegląd układów stron i przejść między nimi.'],
        'discover' => ['discover/index', 'Odkrywaj', 'Układ katalogu przykładowych światów.'],
        'library' => ['library/index', 'Biblioteka', 'Układ własnych i udostępnionych projektów.'],
        'world-about' => ['worlds/about', 'O świecie', 'Wprowadzenie do przykładowego świata Asteria.'],
        'world-graph' => ['worlds/graph', 'Graf', 'Miejsce na przyszłe widoki powiązań świata.'],
        'world-entities' => ['worlds/entities', 'Karty', 'Układ listy elementów świata.'],
        'world-events' => ['worlds/events', 'Wydarzenia', 'Układ listy wydarzeń bez założenia konkretnego kalendarza.'],
        'world-consistency' => ['worlds/consistency', 'Spójność', 'TBI — kontrola spójności w extended MVP.'],
        'world-settings' => ['worlds/settings', 'Ustawienia świata', 'Układ informacji i ustawień projektu.'],
        'account-settings' => ['account/settings', 'Ustawienia konta', 'Układ ustawień przykładowego konta.'],
        'login' => ['auth/login', 'Logowanie', 'Układ ekranu logowania.'],
        'register' => ['auth/register', 'Rejestracja', 'Układ ekranu tworzenia konta.'],
    ];

    public function show(string $page): void
    {
        [$view, $heading, $description] = self::PAGES[$page]
            ?? throw new InvalidArgumentException('Unknown preview page.');

        $pages = [];
        foreach (self::PAGES as $key => [, $label, $summary]) {
            if ($key !== 'index') {
                $pages[] = ['label' => $label, 'path' => self::PATHS[$key], 'description' => $summary];
            }
        }

        $this->render($view, [
            'title' => $heading . ' — Podgląd | WorldGraph',
            'description' => $description . ' Dane demonstracyjne, bez operacji zapisu.',
            'heading' => $heading,
            'isPreview' => true,
            'currentPath' => self::PATHS[$page],
            'worldTab' => match ($page) {
                'world-about' => 'about',
                'world-graph' => 'graph',
                'world-entities' => 'entities',
                'world-events' => 'events',
                'world-consistency' => 'consistency',
                default => null,
            },
            'links' => self::PATHS,
            'pages' => $pages,
            'world' => [
                'name' => 'Asteria',
                'summary' => 'Świat dwóch księżyców, zapomnianych przysiąg i historii, które splatają się ze sobą.',
                'author' => 'Autor przykładowy',
            ],
            'worlds' => [
                ['name' => 'Asteria', 'description' => 'Świat dwóch księżyców i zapomnianych przysiąg.', 'meta' => 'Projekt przykładowy'],
                ['name' => 'Morze Popiołu', 'description' => 'Archipelag wysp, dawnych szlaków i niedokończonych opowieści.', 'meta' => 'Projekt przykładowy'],
                ['name' => 'Kroniki Nocy', 'description' => 'Kraina wiecznego zmierzchu, odkryć i nieoczekiwanych sojuszy.', 'meta' => 'Projekt przykładowy'],
            ],
            'entities' => [
                ['name' => 'Elara', 'type' => 'Postać', 'summary' => 'Przykładowa bohaterka powiązana ze Srebrnym Zakonem.'],
                ['name' => 'Wieża Świtu', 'type' => 'Lokacja', 'summary' => 'Miejsce pojawiające się w historii Elary.'],
                ['name' => 'Kompas Północy', 'type' => 'Artefakt', 'summary' => 'Przedmiot łączący kilka wątków opowieści.'],
            ],
            'events' => [
                ['name' => 'Noc dwóch księżyców', 'summary' => 'Przykład wydarzenia z udziałem bohaterów Asterii.', 'status' => 'Szkic · data nieustalona'],
                ['name' => 'Odkrycie Wieży Świtu', 'summary' => 'Przykład kolejnego wpisu do opracowania.', 'status' => 'Szkic · kolejność nieustalona'],
            ],
        ], 'layouts/main');
    }
}
