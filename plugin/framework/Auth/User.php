<?php

declare(strict_types=1);

namespace NCanvas\Framework\Auth;

/** The signed-in WordPress user, as the engine's controllers ask for it. */
final class User
{
    public function __construct(private readonly \WP_User $user)
    {
    }

    public function getId(): int
    {
        return $this->user->ID;
    }
}
