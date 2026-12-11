<?php

declare(strict_types=1);

use WorldGraph\Controller\HomeController;
use WorldGraph\Controller\PreviewController;
use WorldGraph\Core\Http\Router;
use WorldGraph\Core\I18n\Translator;

return static function (Router $router, ?Translator $translator = null): void {
    $home = new HomeController($translator);

    $router->add('GET', '/', [$home, 'index']);
    $router->add('GET', '/index.php', [$home, 'index']);
    $router->add('GET', '/index.html', [$home, 'index']);

    $preview = new PreviewController($translator);
    foreach (PreviewController::PATHS as $page => $path) {
        $router->add('GET', $path, static fn (array $parameters, array $query) => $preview->show($page));
    }
};
