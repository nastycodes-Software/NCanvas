<?php

declare(strict_types=1);

namespace NCanvas\Engine\Support;

final class IdGenerator
{
    public function generate(string $prefix): string
    {
        return trim($prefix, '_') . '_' . bin2hex(random_bytes(16));
    }
}
