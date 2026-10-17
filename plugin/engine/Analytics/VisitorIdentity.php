<?php

declare(strict_types=1);

namespace NCanvas\Engine\Analytics;

use NCanvas\Framework\Core\Database\Connection;

/**
 * Who a visitor is, without knowing who they are.
 *
 * A visitor id is `HMAC(salt_of_the_day, site | address | user agent |
 * language)`: the same person is the same visitor for a day and nobody
 * the next, and the address never leaves this function. The salt is
 * random, generated on first use of a day, and deleted with the day's
 * events — there is nothing to reverse the hash with afterwards.
 *
 * A visitor who opted in to analytics storage may send a random id the
 * runtime keeps for them; it replaces the hash, so their visits join up
 * across days. It is still random and still says nothing about them.
 */
final class VisitorIdentity
{
    private ?string $todaySalt = null;
    private ?string $todayDay = null;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function visitorId(string $websiteId, string $address, string $userAgent, string $language, ?string $persistentId, string $day): string
    {
        if ($persistentId !== null && preg_match('/^[A-Za-z0-9_\-]{16,64}$/', $persistentId) === 1) {
            return 'v_' . substr(hash('sha256', $websiteId . '|' . $persistentId), 0, 40);
        }

        return 'h_' . substr(hash_hmac('sha256', $websiteId . '|' . $address . '|' . $userAgent . '|' . $language, $this->salt($day)), 0, 40);
    }

    public function salt(string $day): string
    {
        if ($this->todayDay === $day && $this->todaySalt !== null) {
            return $this->todaySalt;
        }
        $statement = $this->pdo->prepare('SELECT salt FROM web_analytics_salts WHERE day = :day');
        $statement->execute(['day' => $day]);
        $salt = $statement->fetchColumn();
        if (!is_string($salt) || $salt === '') {
            $salt = bin2hex(random_bytes(32));
            try {
                $this->pdo->prepare('INSERT INTO web_analytics_salts (day, salt, created_at) VALUES (:day, :salt, :now)')
                    ->execute(['day' => $day, 'salt' => $salt, 'now' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM)]);
            } catch (\NCanvas\Framework\Core\Database\DatabaseException) {
                $statement->execute(['day' => $day]);
                $salt = (string) $statement->fetchColumn();
            }
        }
        $this->todayDay = $day;
        $this->todaySalt = $salt;

        return $salt;
    }

    /** Salts of days whose events are gone have no purpose left. */
    public function pruneSalts(string $keepFromDay): int
    {
        $statement = $this->pdo->prepare('DELETE FROM web_analytics_salts WHERE day < :day');
        $statement->execute(['day' => $keepFromDay]);

        return $statement->rowCount();
    }
}
