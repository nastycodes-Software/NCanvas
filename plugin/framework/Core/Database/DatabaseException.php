<?php

declare(strict_types=1);

namespace NCanvas\Framework\Core\Database;

final class DatabaseException extends \RuntimeException
{
    /** @param string $state the SQLSTATE, `23000` for a violated key */
    public function __construct(string $message, public readonly string $state = '')
    {
        parent::__construct($message);
    }
}
