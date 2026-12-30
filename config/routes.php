<?php

declare(strict_types=1);

use WorldGraph\Controller\AccountController;
use WorldGraph\Controller\AuthController;
use WorldGraph\Controller\EmailVerificationController;
use WorldGraph\Controller\HomeController;
use WorldGraph\Controller\PasswordResetController;
use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Http\Router;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Core\Mail\PhpMailerTransport;
use WorldGraph\Repository\UserRepository;
use WorldGraph\Security\AuthGuard;
use WorldGraph\Service\AccountSettingsService;
use WorldGraph\Service\EmailVerificationService;
use WorldGraph\Service\LoginService;
use WorldGraph\Service\MailService;
use WorldGraph\Service\PasswordResetService;
use WorldGraph\Service\RegistrationService;

return static function (Router $router, ?Translator $translator = null): void {
    $translator ??= new Translator();
    $database = new ConnectionProvider();
    $users = static function () use ($database): UserRepository {
        static $repository;
        return $repository ??= new UserRepository($database->getConnection());
    };
    $guard = new AuthGuard($users);
    $home = new HomeController($translator, $guard);

    $router->add('GET', '/', [$home, 'index']);
    $router->add('GET', '/index.php', [$home, 'index']);
    $router->add('GET', '/index.html', [$home, 'index']);

    $mail = new MailService(new PhpMailerTransport());
    $verification = new EmailVerificationService($database, $mail, $translator);
    $verify = new EmailVerificationController($verification, $guard, $translator);
    $router->add('GET', '/verify-email', static fn (array $params, array $query) => $verify->show($query));
    $router->add('POST', '/verify-email', static fn () => $verify->confirm($_POST));
    $router->add('POST', '/verify-email/resend', static fn () => $verify->resend($_POST));

    $reset = new PasswordResetController(new PasswordResetService($database, $mail, $translator), $guard, $translator);
    $router->add('GET', '/forgot-password', [$reset, 'showRequest']);
    $router->add('POST', '/forgot-password', static fn () => $reset->request($_POST));
    $router->add('GET', '/reset-password', static fn (array $params, array $query) => $reset->showReset($query));
    $router->add('POST', '/reset-password', static fn () => $reset->reset($_POST));

    $auth = new AuthController(new RegistrationService($database, $verification), new LoginService($users), $guard, $translator);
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
