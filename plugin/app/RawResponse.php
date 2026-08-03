<?php

declare(strict_types=1);

namespace NCanvas;

/** A REST response that may carry a body which is not JSON. */
final class RawResponse extends \WP_REST_Response
{
    public ?string $raw = null;
}
