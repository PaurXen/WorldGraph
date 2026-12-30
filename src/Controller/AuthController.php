<?php

declare(strict_types=1);

namespace WorldGraph\Controller;

use SensitiveParameter;
use WorldGraph\Core\Http\Session;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Domain\User\PasswordPolicy;
use WorldGraph\Domain\User\User;
use WorldGraph\Security\AuthGuard;
use WorldGraph\Security\CsrfToken;
use WorldGraph\Service\LoginService;
use WorldGraph\Service\RegistrationService;

final class AuthController extends BaseController
{
    public function __construct(
        private readonly RegistrationService $registration,
        private readonly LoginService $login,
        private readonly AuthGuard $guard,
        ?Translator $translator = null,
    ) {
        parent::__construct($translator);
    }

    private function guestOnly(): bool
    {
        Session::start();
        if ($this->guard->currentUser() !== null) {
            $this->redirect('/library');
            return false;
        }
        return true;
    }

    public function showRegistration(): void
    {
        if ($this->guestOnly()) {
            $this->registrationForm();
        }
    }

    public function register(#[SensitiveParameter] array $post): void
    {
        if (!$this->guestOnly()) {
            return;
        }
        if (!CsrfToken::matches($post['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->registrationForm(message: 'auth.error.csrf');
            return;
        }

        $field = static fn (string $name): string => is_string($post[$name] ?? null) ? $post[$name] : '';
        $name = $field('display_name');
        $email = $field('email');
        $errors = $this->registration->register($name, $email, $field('password'), $field('password_repeat'));
        if ($errors !== []) {
            http_response_code(422);
            $this->registrationForm($name, $email, $errors, 'auth.error.form');
            return;
        }

        $_SESSION['registration_submitted'] = true;
        $this->redirect('/login');
    }

    public function showLogin(): void
    {
        if (!$this->guestOnly()) {
            return;
        }
        $submitted = $_SESSION['registration_submitted'] ?? false;
        $verified = $_SESSION['email_verified'] ?? false;
        $passwordReset = $_SESSION['password_reset'] ?? false;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            unset($_SESSION['registration_submitted'], $_SESSION['email_verified'], $_SESSION['password_reset']);
        }
        $this->loginForm(submitted: $submitted, verified: $verified, passwordReset: $passwordReset);
    }

    public function login(#[SensitiveParameter] array $post): void
    {
        if (!$this->guestOnly()) {
            return;
        }
        if (!CsrfToken::matches($post['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->loginForm(message: 'auth.error.csrf');
            return;
        }

        $email = is_string($post['email'] ?? null) ? $post['email'] : '';
        $password = is_string($post['password'] ?? null) ? $post['password'] : '';
        $result = $this->login->authenticate($email, $password);
        if (!isset($result['userId'])) {
            http_response_code(422);
            $this->loginForm($email, $result['errors'], $result['message']);
            return;
        }

        $destination = $this->guard->loginDestination();
        Session::signIn($result['userId'], $result['sessionVersion']);
        $this->redirect($destination);
    }

    public function logout(#[SensitiveParameter] array $post): void
    {
        Session::start();
        if (Session::userId() === null || !CsrfToken::matches($post['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->loginForm(message: 'auth.error.csrf', user: $this->guard->currentUser());
            return;
        }
        Session::end();
        $this->redirect('/');
    }

    private function loginForm(
        string $email = '',
        array $errors = [],
        ?string $message = null,
        bool $submitted = false,
        bool $verified = false,
        bool $passwordReset = false,
        ?User $user = null,
    ): void {
        $this->render('auth/login-form', [
            'isAuth' => true,
            'currentPath' => '/login',
            'languagePath' => $user === null ? '/login' : '/library',
            'title' => $this->translator->t($user === null ? 'auth.login.title' : 'auth.logout') . ' — WorldGraph',
            'description' => $this->translator->t($user === null ? 'auth.login.description' : 'auth.error.csrf'),
            'submitted' => $submitted,
            'verified' => $verified,
            'passwordReset' => $passwordReset,
            'user' => $user,
            'token' => CsrfToken::current(),
            'email' => $email,
            'errors' => array_map(fn (string $code): string => $this->translator->t('auth.error.' . $code), $errors),
            'message' => $message === null ? null : $this->translator->t($message),
        ], 'layouts/main');
    }

    private function registrationForm(string $name = '', string $email = '', array $errors = [], ?string $message = null): void
    {
        $limits = ['min' => PasswordPolicy::MIN_LENGTH, 'max' => PasswordPolicy::MAX_LENGTH];
        $this->render('auth/register-form', [
            'isAuth' => true,
            'currentPath' => '/register',
            'title' => $this->translator->t('auth.register.title') . ' — WorldGraph',
            'description' => $this->translator->t('auth.register.description'),
            'token' => CsrfToken::current(),
            'name' => $name,
            'email' => $email,
            'help' => $this->translator->t('auth.password.help', $limits),
            'errors' => array_map(fn (string $code): string => $this->translator->t('auth.error.' . $code, $limits), $errors),
            'message' => $message === null ? null : $this->translator->t($message),
        ], 'layouts/main');
    }
}
