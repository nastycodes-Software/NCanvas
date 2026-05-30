<?php

declare(strict_types=1);

namespace NCanvas\Framework\Http;

/**
 * A refusal of what the person entered, worded for them (422).
 *
 * An `InvalidArgumentException`, so the services' existing contract — and
 * every test that expects one for bad input — holds; created through
 * {@see UserFacingException::invalid()}.
 */
final class InvalidInputException extends \InvalidArgumentException implements UserFacingRefusal
{
    use RefusalDetails;
}
