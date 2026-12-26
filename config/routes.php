<?php

declare(strict_types=1);

use WorldGraph\Controller\AuthController;
use WorldGraph\Controller\HomeController;
use WorldGraph\Controller\PreviewController;
use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Database\DatabaseConfig;
use WorldGraph\Core\Http\Router;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Repository\UserRepository;
use WorldGraph\Service\RegistrationService;

return static function (Router $router, ?Translator $translator = null): void {
    $home = new HomeController($translator);

    $router->add('GET', '/', [$home, 'index']);
    $router->add('GET', '/index.php', [$home, 'index']);
    $router->add('GET', '/index.html', [$home, 'index']);

    $registration = new RegistrationService(static function (): UserRepository {
        $provider = new ConnectionProvider(DatabaseConfig::fromEnvironment());
        return new UserRepository($provider->getConnection());
    });
    $auth = new AuthController($registration, $translator);
    $router->add('GET', '/register', [$auth, 'showRegistration']);
    $router->add('POST', '/register', static fn () => $auth->register($_POST));
    $router->add('GET', '/login', [$auth, 'login']);

    $preview = new PreviewController($translator);
    foreach (PreviewController::PATHS as $page => $path) {
        $router->add('GET', $path, static fn (array $parameters, array $query) => $preview->show($page));
    }
};
