<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;

/** Engine events are WordPress actions: `web.page.published` fires `ncanvas_page_published`. */
final class EventBus implements EventBusContract
{
    public function emit(string $name, array $payload = [], ?EventContext $context = null): void
    {
        do_action('ncanvas_' . str_replace('.', '_', substr($name, 4)), $payload);
    }
}
