<?php

declare(strict_types=1);

namespace WorldGraph\Security;

use Closure;
use WorldGraph\Core\Http\Session;
use WorldGraph\Domain\User\User;
use WorldGraph\Repository\UserRepository;

final readonly class AuthGuard
{
    /** @param Closure(): UserRepository $users */
    public function __construct(private Closure $users)
    {
    }

    public function currentUser(): ?User
    {
        if (!Session::hasCookie() && session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }
        Session::start();
        $id = Session::userId();
        if ($id === null) {
            return null;
        }
        $user = ($this->users)()->findById($id);
        if ($user === null || !$user->canSignIn() || $user->sessionVersion !== Session::version()) {
            Session::reset();
            return null;
        }
        return $user;
    }

    public function requireUser(string $path): ?User
    {
        Session::start();
        $user = $this->currentUser();
        if ($user === null && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            $_SESSION['return_to'] = $path;
        }
        return $user;
    }

    public function loginDestination(): string
    {
        // Only these two pages are available to every signed-in account.
        return match ($_SESSION['return_to'] ?? null) {
            '/account/settings' => '/account/settings',
            default => '/library',
        };
    }
}
