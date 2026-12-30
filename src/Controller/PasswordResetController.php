<?php

declare(strict_types=1);

namespace WorldGraph\Controller;

use SensitiveParameter;
use WorldGraph\Core\Http\Session;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Domain\User\PasswordPolicy;
use WorldGraph\Security\AccountLinkSession;
use WorldGraph\Security\AuthGuard;
use WorldGraph\Security\CsrfToken;
use WorldGraph\Service\PasswordResetService;

final class PasswordResetController extends BaseController
{
    public function __construct(
        private readonly PasswordResetService $passwords,
        private readonly AuthGuard $guard,
        Translator $translator,
    ) {
        parent::__construct($translator);
    }

    public function showRequest(): void
    {
        if (!$this->start()) {
            return;
        }
        $sent = $_SESSION['reset_requested'] ?? false;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            unset($_SESSION['reset_requested']);
        }
        $this->requestForm(sent: $sent);
    }

    public function request(#[SensitiveParameter] array $post): void
    {
        if (!$this->start()) {
            return;
        }
        if (!CsrfToken::matches($post['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->requestForm(message: 'auth.error.csrf');
            return;
        }
        $email = is_string($post['email'] ?? null) ? $post['email'] : '';
        if (!$this->passwords->request($email)) {
            http_response_code(422);
            $this->requestForm(email: $email, message: 'auth.error.form');
            return;
        }
        $_SESSION['reset_requested'] = true;
        $this->redirect('/forgot-password');
    }

    public function showReset(#[SensitiveParameter] array $query): void
    {
        if (!$this->start()) {
            return;
        }
        $links = AccountLinkSession::PasswordReset;
        if (array_key_exists('token', $query)) {
            $this->redirect('/reset-password?reset=' . $links->remember($query['token']));
            return;
        }
        $this->resetForm($links->handle($query['reset'] ?? null));
    }

    public function reset(#[SensitiveParameter] array $post): void
    {
        if (!$this->start()) {
            return;
        }
        $links = AccountLinkSession::PasswordReset;
        $handle = $links->handle($post['reset'] ?? null);
        if (!CsrfToken::matches($post['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->resetForm($handle, message: 'auth.error.csrf');
            return;
        }
        $digest = $links->digest($handle);
        $errors = $digest === null ? null : $this->passwords->reset(
            $digest,
            is_string($post['new_password'] ?? null) ? $post['new_password'] : '',
            is_string($post['password_repeat'] ?? null) ? $post['password_repeat'] : '',
        );
        if ($errors !== []) {
            http_response_code(422);
            $this->resetForm($handle, $errors ?? [], $errors === null ? null : 'auth.error.form');
            return;
        }
        $links->forget($handle);
        unset($_SESSION['reset_requested'], $_SESSION['registration_submitted'], $_SESSION['email_verified']);
        $_SESSION['password_reset'] = true;
        $this->redirect('/login');
    }

    private function start(): bool
    {
        header('Referrer-Policy: no-referrer');
        Session::start();
        if ($this->guard->currentUser() !== null) {
            $this->redirect('/library');
            return false;
        }
        return true;
    }

    private function requestForm(bool $sent = false, string $email = '', ?string $message = null): void
    {
        $this->render('auth/forgot-password', [
            'isAuth' => true,
            'currentPath' => '/forgot-password',
            'title' => $this->translator->t('auth.forgot.title') . ' — WorldGraph',
            'description' => $this->translator->t('auth.forgot.description'),
            'sent' => $sent,
            'token' => CsrfToken::current(),
            'email' => $email,
            'errors' => $message === 'auth.error.form' ? ['email' => $this->translator->t('auth.error.email')] : [],
            'message' => $message === null ? null : $this->translator->t($message),
        ], 'layouts/main');
    }

    private function resetForm(string $handle, array $errors = [], ?string $message = null): void
    {
        $digest = AccountLinkSession::PasswordReset->digest($handle);
        $state = $digest === null ? 'invalid' : $this->passwords->status($digest);
        $limits = ['min' => PasswordPolicy::MIN_LENGTH, 'max' => PasswordPolicy::MAX_LENGTH];
        $this->render('auth/reset-password', [
            'isAuth' => true,
            'currentPath' => '/reset-password',
            'languagePath' => $state === 'valid' ? '/reset-password?reset=' . $handle : '/reset-password',
            'title' => $this->translator->t('auth.reset.title') . ' — WorldGraph',
            'description' => $this->translator->t('auth.reset.description'),
            'state' => $state,
            'handle' => $handle,
            'token' => CsrfToken::current(),
            'help' => $this->translator->t('auth.password.help', $limits),
            'errors' => array_map(fn (string $code): string => $this->translator->t('auth.error.' . $code, $limits), $errors),
            'message' => $message === null ? null : $this->translator->t($message),
        ], 'layouts/main');
    }
}
