<?php

declare(strict_types=1);

namespace WorldGraph\Controller;

use SensitiveParameter;
use WorldGraph\Core\Http\Session;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Security\AccountLinkSession;
use WorldGraph\Security\AuthGuard;
use WorldGraph\Security\CsrfToken;
use WorldGraph\Service\EmailVerificationService;

final class EmailVerificationController extends BaseController
{
    public function __construct(
        private readonly EmailVerificationService $verification,
        private readonly AuthGuard $guard,
        Translator $translator,
    ) {
        parent::__construct($translator);
    }

    public function show(#[SensitiveParameter] array $query): void
    {
        if (!$this->start()) {
            return;
        }
        $isGet = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
        if (array_key_exists('token', $query)) {
            $handle = AccountLinkSession::Verification->remember($query['token']);
            $this->redirect('/verify-email?confirmation=' . $handle);
            return;
        }

        if (array_key_exists('confirmation', $query)) {
            $handle = AccountLinkSession::Verification->handle($query['confirmation']);
            $this->form($this->state($handle), $handle);
            return;
        }

        $sent = $_SESSION['verification_requested'] ?? false;
        if ($isGet) {
            unset($_SESSION['verification_requested']);
        }
        $this->form($sent ? 'sent' : 'request');
    }

    public function confirm(#[SensitiveParameter] array $post): void
    {
        if (!$this->start()) {
            return;
        }
        $handle = AccountLinkSession::Verification->handle($post['confirmation'] ?? null);
        if (!CsrfToken::matches($post['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->form($this->state($handle), $handle, message: 'auth.error.csrf');
            return;
        }
        $digest = AccountLinkSession::Verification->digest($handle);
        if ($digest === null || !$this->verification->confirm($digest)) {
            http_response_code(422);
            $this->form($this->state($handle), $handle);
            return;
        }
        AccountLinkSession::Verification->forget($handle);
        unset($_SESSION['registration_submitted'], $_SESSION['verification_requested']);
        $_SESSION['email_verified'] = true;
        $this->redirect('/login');
    }

    public function resend(#[SensitiveParameter] array $post): void
    {
        if (!$this->start()) {
            return;
        }
        if (!CsrfToken::matches($post['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->form('request', message: 'auth.error.csrf');
            return;
        }
        $email = is_string($post['email'] ?? null) ? $post['email'] : '';
        if (!$this->verification->resend($email)) {
            http_response_code(422);
            $this->form('request', email: $email, message: 'auth.error.form');
            return;
        }
        $_SESSION['verification_requested'] = true;
        $this->redirect('/verify-email');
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

    private function state(string $handle): string
    {
        $digest = AccountLinkSession::Verification->digest($handle);
        return $digest === null ? 'invalid' : $this->verification->status($digest);
    }

    private function form(string $state, string $handle = '', string $email = '', ?string $message = null): void
    {
        $this->render('auth/verify-email', [
            'isAuth' => true,
            'currentPath' => '/verify-email',
            'languagePath' => $state === 'valid' ? '/verify-email?confirmation=' . $handle : '/verify-email',
            'title' => $this->translator->t('auth.verify.title') . ' — WorldGraph',
            'description' => $this->translator->t('auth.verify.description'),
            'state' => $state,
            'confirmation' => $handle,
            'token' => CsrfToken::current(),
            'email' => $email,
            'errors' => $message === 'auth.error.form' ? ['email' => $this->translator->t('auth.error.email')] : [],
            'message' => $message === null ? null : $this->translator->t($message),
        ], 'layouts/main');
    }
}
