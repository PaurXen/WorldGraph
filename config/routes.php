<?php

declare(strict_types=1);

use WorldGraph\Controller\AccountController;
use WorldGraph\Controller\AuthController;
use WorldGraph\Controller\HomeController;
use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Database\DatabaseConfig;
use WorldGraph\Core\Http\Router;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Repository\UserRepository;
use WorldGraph\Security\AuthGuard;
use WorldGraph\Service\AccountSettingsService;
use WorldGraph\Service\LoginService;
use WorldGraph\Service\RegistrationService;

return static function (Router $router, ?Translator $translator = null): void {
    $users = static function (): UserRepository {
        static $repository;
        return $repository ??= new UserRepository((new ConnectionProvider(DatabaseConfig::fromEnvironment()))->getConnection());
    };
    $guard = new AuthGuard($users);
    $home = new HomeController($translator, $guard);

    $router->add('GET', '/', [$home, 'index']);
    $router->add('GET', '/index.php', [$home, 'index']);
    $router->add('GET', '/index.html', [$home, 'index']);

    $auth = new AuthController(new RegistrationService($users), new LoginService($users), $guard, $translator);
    $router->add('GET', '/register', [$auth, 'showRegistration']);
    $router->add('POST', '/register', static fn () => $auth->register($_POST));
    $router->add('GET', '/login', [$auth, 'showLogin']);
    $router->add('POST', '/login', static fn () => $auth->login($_POST));
    $router->add('POST', '/logout', static fn () => $auth->logout($_POST));

    $account = new AccountController($guard, new AccountSettingsService($users), $translator);
    $router->add('GET', '/library', [$account, 'library']);
    $router->add('GET', '/account/settings', [$account, 'settings']);
    $router->add('POST', '/account/settings/profile', static fn () => $account->update('profile', $_POST));
    $router->add('POST', '/account/settings/password', static fn () => $account->update('password', $_POST));
};
