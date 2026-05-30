<?php

declare(strict_types=1);

namespace NCanvas\Framework\Http;

/**
 * An exception whose message is meant for the person at the screen.
 *
 * Implemented by {@see UserFacingException} (a runtime refusal: not found,
 * conflict, precondition) and {@see InvalidInputException} (an
 * `InvalidArgumentException`, so code and tests that treat invalid input as
 * such keep working). `ExceptionMapper` and the modules' `apiError()` turn
 * either into the API's `{ error, error_code, details }`.
 */
interface UserFacingRefusal extends \Throwable
{
    /** The dictionary key the message was written from. */
    public function refusalKey(): string;

    /** The HTTP status this refusal stands for. */
    public function refusalStatus(): int;

    /** The stable code a client may branch on, or null for the status's default. */
    public function refusalCode(): ?string;

    /**
     * The parameters as response details — only the scalar ones.
     *
     * @return array<string, string|int|float>
     */
    public function details(): array;
}
