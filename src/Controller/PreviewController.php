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
        'index' => ['preview/index', 'preview.pages.index.heading', 'preview.pages.index.description'],
        'discover' => ['discover/index', 'preview.pages.discover.heading', 'preview.pages.discover.description'],
        'library' => ['library/index', 'preview.pages.library.heading', 'preview.pages.library.description'],
        'world-about' => ['worlds/about', 'preview.pages.world-about.heading', 'preview.pages.world-about.description'],
        'world-graph' => ['worlds/graph', 'preview.pages.world-graph.heading', 'preview.pages.world-graph.description'],
        'world-entities' => ['worlds/entities', 'preview.pages.world-entities.heading', 'preview.pages.world-entities.description'],
        'world-events' => ['worlds/events', 'preview.pages.world-events.heading', 'preview.pages.world-events.description'],
        'world-consistency' => ['worlds/consistency', 'preview.pages.world-consistency.heading', 'preview.pages.world-consistency.description'],
        'world-settings' => ['worlds/settings', 'preview.pages.world-settings.heading', 'preview.pages.world-settings.description'],
        'account-settings' => ['account/settings', 'preview.pages.account-settings.heading', 'preview.pages.account-settings.description'],
        'login' => ['auth/login', 'preview.pages.login.heading', 'preview.pages.login.description'],
        'register' => ['auth/register', 'preview.pages.register.heading', 'preview.pages.register.description'],
    ];

    public function show(string $page): void
    {
        [$view, $headingKey, $descriptionKey] = self::PAGES[$page]
            ?? throw new InvalidArgumentException('Unknown preview page.');

        $heading = $this->translator->t($headingKey);
        $description = $this->translator->t($descriptionKey);

        $pages = [];
        foreach (self::PAGES as $key => [, $label, $summary]) {
            if ($key !== 'index') {
                $pages[] = ['label' => $this->translator->t($label), 'path' => self::PATHS[$key], 'description' => $this->translator->t($summary)];
            }
        }

        $this->render($view, [
            'title' => $this->translator->t('preview.meta.title', ['heading' => $heading]),
            'description' => $this->translator->t('preview.meta.description', ['description' => $description]),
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
                ['name' => 'Asteria', 'description' => 'Świat dwóch księżyców i zapomnianych przysiąg.', 'meta' => $this->translator->t('preview.shared.world-meta')],
                ['name' => 'Morze Popiołu', 'description' => 'Archipelag wysp, dawnych szlaków i niedokończonych opowieści.', 'meta' => $this->translator->t('preview.shared.world-meta')],
                ['name' => 'Kroniki Nocy', 'description' => 'Kraina wiecznego zmierzchu, odkryć i nieoczekiwanych sojuszy.', 'meta' => $this->translator->t('preview.shared.world-meta')],
            ],
            'entities' => [
                ['name' => 'Elara', 'type' => $this->translator->t('preview.entity-type.character'), 'summary' => 'Przykładowa bohaterka powiązana ze Srebrnym Zakonem.'],
                ['name' => 'Wieża Świtu', 'type' => $this->translator->t('preview.entity-type.location'), 'summary' => 'Miejsce pojawiające się w historii Elary.'],
                ['name' => 'Kompas Północy', 'type' => $this->translator->t('preview.entity-type.artifact'), 'summary' => 'Przedmiot łączący kilka wątków opowieści.'],
            ],
            'events' => [
                ['name' => 'Noc dwóch księżyców', 'summary' => 'Przykład wydarzenia z udziałem bohaterów Asterii.', 'status' => $this->translator->t('preview.event-status.undated')],
                ['name' => 'Odkrycie Wieży Świtu', 'summary' => 'Przykład kolejnego wpisu do opracowania.', 'status' => $this->translator->t('preview.event-status.unordered')],
            ],
        ], 'layouts/main');
    }
}
