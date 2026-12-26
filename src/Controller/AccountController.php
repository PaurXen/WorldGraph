<?php

declare(strict_types=1);

namespace WorldGraph\Controller;

use WorldGraph\Core\I18n\Translator;
use WorldGraph\Security\AuthGuard;
use WorldGraph\Security\CsrfToken;

final class AccountController extends BaseController
{
    public function __construct(private readonly AuthGuard $guard, ?Translator $translator = null)
    {
        parent::__construct($translator);
    }

    public function library(): void
    {
        $this->show('/library', 'library/placeholder', 'auth.library');
    }

    public function settings(): void
    {
        $this->show('/account/settings', 'account/overview', 'auth.account');
    }

    private function show(string $path, string $view, string $key): void
    {
        $user = $this->guard->requireUser($path);
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $this->render($view, [
            'isAuth' => true,
            'currentPath' => $path,
            'title' => $this->translator->t($key . '.title') . ' — WorldGraph',
            'description' => $this->translator->t($key . '.description'),
            'user' => $user,
            'token' => CsrfToken::current(),
        ], 'layouts/main');
    }
}
