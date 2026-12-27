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
use WorldGraph\Service\AccountSettingsService;

final class AccountController extends BaseController
{
    private const string SETTINGS = '/account/settings';

    public function __construct(
        private readonly AuthGuard $guard,
        private readonly AccountSettingsService $settings,
        ?Translator $translator = null,
    ) {
        parent::__construct($translator);
    }

    public function library(): void
    {
        $user = $this->requireUser('/library');
        if ($user !== null) {
            $this->render('library/index', $this->pageData($user, '/library', 'auth.library'), 'layouts/main');
        }
    }

    public function settings(): void
    {
        $user = $this->requireUser(self::SETTINGS);
        if ($user === null) {
            return;
        }
        $saved = $_SESSION['settings_saved'] ?? null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            unset($_SESSION['settings_saved']);
        }
        $this->settingsForm($user, $saved, success: $saved !== null);
    }

    /** @param 'profile'|'password' $section Selected by the route, never by a form field. */
    public function update(string $section, #[SensitiveParameter] array $post): void
    {
        $user = $this->requireUser(self::SETTINGS);
        if ($user === null) {
            return;
        }
        if (!CsrfToken::matches($post['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->settingsForm($user, $section, message: 'auth.error.csrf');
            return;
        }

        $field = static fn (string $key): string => is_string($post[$key] ?? null) ? $post[$key] : '';
        $result = match ($section) {
            'profile' => $this->settings->changeDisplayName($user, $field('display_name')),
            'password' => $this->settings->changePassword(
                $user, $field('current_password'), $field('new_password'), $field('password_repeat'),
            ),
        };
        if ($result === null) {
            Session::reset();
            $this->redirect('/login');
            return;
        }
        if (isset($result['errors'])) {
            http_response_code(422);
            $name = $section === 'profile' ? $field('display_name') : null;
            $this->settingsForm($user, $section, $name, $result['errors'], 'auth.error.form');
            return;
        }
        if (isset($result['sessionVersion'])) {
            Session::renewAfterPasswordChange($result['sessionVersion']);
        }
        $_SESSION['settings_saved'] = $section;
        $this->redirect(self::SETTINGS);
    }

    private function settingsForm(
        User $user,
        ?string $section,
        ?string $name = null,
        array $errors = [],
        ?string $message = null,
        bool $success = false,
    ): void {
        $limits = ['min' => PasswordPolicy::MIN_LENGTH, 'max' => PasswordPolicy::MAX_LENGTH];
        $this->render('account/overview', $this->pageData($user, self::SETTINGS, 'auth.account') + [
            'section' => $section,
            'name' => $name ?? $user->displayName,
            'help' => $this->translator->t('auth.password.help', $limits),
            'errors' => array_map(fn (string $code): string => $this->translator->t('auth.error.' . $code, $limits), $errors),
            'message' => $message === null ? null : $this->translator->t($message),
            'success' => $success ? $this->translator->t('auth.account.' . $section . '_saved') : null,
        ], 'layouts/main');
    }

    private function requireUser(string $path): ?User
    {
        $user = $this->guard->requireUser($path);
        if ($user === null) {
            $this->redirect('/login');
        }
        return $user;
    }

    private function pageData(User $user, string $path, string $key): array
    {
        return [
            'isAuth' => true,
            'currentPath' => $path,
            'title' => $this->translator->t($key . '.title') . ' — WorldGraph',
            'description' => $this->translator->t($key . '.description'),
            'user' => $user,
            'token' => CsrfToken::current(),
        ];
    }
}
