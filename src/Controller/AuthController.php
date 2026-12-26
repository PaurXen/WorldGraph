<?php

declare(strict_types=1);

namespace WorldGraph\Controller;

use SensitiveParameter;
use WorldGraph\Core\Http\Session;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Domain\User\PasswordPolicy;
use WorldGraph\Security\CsrfToken;
use WorldGraph\Service\RegistrationService;

final class AuthController extends BaseController
{
    public function __construct(private readonly RegistrationService $registration, ?Translator $translator = null)
    {
        parent::__construct($translator);
    }

    public function showRegistration(): void
    {
        Session::start();
        $this->form();
    }

    public function register(#[SensitiveParameter] array $post): void
    {
        Session::start();
        if (!CsrfToken::matches($post['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->form(message: 'auth.error.csrf');
            return;
        }

        $field = static fn (string $name): string => is_string($post[$name] ?? null) ? $post[$name] : '';
        $name = $field('display_name');
        $email = $field('email');
        $errors = $this->registration->register($name, $email, $field('password'), $field('password_repeat'));
        if ($errors !== []) {
            http_response_code(422);
            $this->form($name, $email, $errors, 'auth.error.form');
            return;
        }

        $_SESSION['registration_submitted'] = true;
        header('Location: ' . $this->translator->url('/login'), true, 303);
    }

    public function login(): void
    {
        Session::start();
        $submitted = $_SESSION['registration_submitted'] ?? false;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            unset($_SESSION['registration_submitted']);
        }
        $this->render('auth/login-pending', [
            'isAuth' => true,
            'currentPath' => '/login',
            'title' => $this->translator->t('auth.login.title') . ' — WorldGraph',
            'description' => $this->translator->t('auth.login.pending'),
            'submitted' => $submitted,
        ], 'layouts/main');
    }

    private function form(string $name = '', string $email = '', array $errors = [], ?string $message = null): void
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
