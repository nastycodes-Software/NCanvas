<?php

declare(strict_types=1);

namespace NCanvas\Framework\Http;

/**
 * A refusal the person at the screen is meant to read.
 *
 * Services throw it with a dictionary key and parameters instead of an
 * English sentence; the message is written in the request's language when
 * the exception is created (the locale middleware has already set it), and
 * `ExceptionMapper` turns the status and code into the API response. The
 * code stays stable across languages, so a client may still branch on it.
 *
 *   throw new UserFacingException('web.errors.page_not_found', ['id' => $pageId], 404, 'WEB_PAGE_NOT_FOUND');
 *   throw UserFacingException::notFound('web.errors.page_not_found', ['id' => $pageId]);
 *   throw UserFacingException::conflict('web.errors.menu_identifier_taken', ['identifier' => $identifier]);
 *   throw UserFacingException::invalid('web.errors.page_hierarchy_cycle');   // an InvalidArgumentException
 *
 * A runtime refusal (not found, conflict, precondition) is a
 * `RuntimeException`; invalid input is an `InvalidArgumentException`
 * ({@see InvalidInputException}), so what code and tests already expect of
 * the services holds. Contract violations — a malformed payload, an unknown
 * operation type — are not user-facing: they stay plain exceptions with
 * developer wording.
 */
final class UserFacingException extends \RuntimeException implements UserFacingRefusal
{
    use RefusalDetails;

    /** @param array<string, string|int|float> $params */
    public static function badRequest(string $key, array $params = [], ?string $errorCode = null): self
    {
        return new self($key, $params, 400, $errorCode);
    }

    /** @param array<string, string|int|float> $params */
    public static function notFound(string $key, array $params = [], ?string $errorCode = null): self
    {
        return new self($key, $params, 404, $errorCode);
    }

    /** @param array<string, string|int|float> $params */
    public static function conflict(string $key, array $params = [], ?string $errorCode = null): self
    {
        return new self($key, $params, 409, $errorCode);
    }

    /** @param array<string, string|int|float> $params */
    public static function forbidden(string $key, array $params = [], ?string $errorCode = null): self
    {
        return new self($key, $params, 403, $errorCode);
    }

    /**
     * Invalid input (422) — an `InvalidArgumentException` worded for the person.
     *
     * @param array<string, string|int|float> $params
     */
    public static function invalid(string $key, array $params = [], ?string $errorCode = null): InvalidInputException
    {
        return new InvalidInputException($key, $params, 422, $errorCode);
    }
}
