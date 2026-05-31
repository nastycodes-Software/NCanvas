<?php

declare(strict_types=1);

namespace NCanvas\Framework\Actions\Security;

/**
 * A URL the guard will not let an automated request reach.
 */
final class UrlBlockedException extends \RuntimeException
{
}
