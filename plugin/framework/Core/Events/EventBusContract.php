<?php

declare(strict_types=1);

namespace NCanvas\Framework\Core\Events;

interface EventBusContract
{
    /** @param array<string, mixed> $payload */
    public function emit(string $name, array $payload = [], ?EventContext $context = null): void;
}
