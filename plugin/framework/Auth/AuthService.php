<?php

declare(strict_types=1);

namespace NCanvas\Framework\Auth;

use NCanvas\Permissions;

/** Sign-in and rights come from WordPress. */
final class AuthService
{
    public function requireAuth(): User
    {
        return $this->getCurrentUser() ?? throw new AuthenticationException('Not signed in.');
    }

    public function getCurrentUser(): ?User
    {
        $user = wp_get_current_user();

        return $user->exists() ? new User($user) : null;
    }

    public function hasPermission(string $permission): bool
    {
        return Permissions::allows($permission);
    }
}
