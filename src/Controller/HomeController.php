<?php

declare(strict_types=1);

namespace WorldGraph\Controller;

use WorldGraph\Core\I18n\Translator;
use WorldGraph\Security\AuthGuard;
use WorldGraph\Security\CsrfToken;

final class HomeController extends BaseController
{
    public function __construct(?Translator $translator = null, private readonly ?AuthGuard $guard = null)
    {
        parent::__construct($translator);
    }

    public function index(array $parameters, array $query): void
    {
        $user = $this->guard?->currentUser();
        $this->render('home', [
            'currentPath' => '/',
            'user' => $user,
            'token' => $user === null ? null : CsrfToken::current(),
            'title' => $this->translator->t('common.home.title'),
            'description' => $this->translator->t('common.home.description'),
        ], 'layouts/main');
    }
}
