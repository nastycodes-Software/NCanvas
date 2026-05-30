<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Framework\Core\Database;

/**
 * Prepared statements and transactions on `$wpdb`.
 *
 * The engine's repositories expect the calls they know from PDO. Going through
 * `$wpdb` keeps engine rows and WordPress posts in the same transaction.
 */
final class Connection
{
    public const FETCH_ASSOC = 2;
    public const FETCH_COLUMN = 7;
    public const PARAM_INT = 1;
    public const PARAM_STR = 2;

    private bool $transaction = false;

    public function __construct(private readonly \wpdb $wpdb)
    {
    }

    public function prepare(string $query): Statement
    {
        return new Statement($this, $this->tables($query));
    }

    public function query(string $query): Statement
    {
        $statement = $this->prepare($query);
        $statement->execute();

        return $statement;
    }

    public function beginTransaction(): bool
    {
        if ($this->transaction) {
            throw new DatabaseException('There is already an active transaction');
        }
        $this->run('START TRANSACTION');

        return $this->transaction = true;
    }

    public function commit(): bool
    {
        $this->run('COMMIT');
        $this->transaction = false;

        return true;
    }

    public function rollBack(): bool
    {
        $this->run('ROLLBACK');
        $this->transaction = false;
        // Posts, terms and options written in the transaction are cached already.
        wp_cache_flush();

        return true;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }

    public function quote(string $string): string
    {
        return "'" . esc_sql($string) . "'";
    }

    /** @return array{0: list<array<string, mixed>>, 1: int} rows and matched or returned row count */
    public function run(string $sql): array
    {
        $silent = $this->wpdb->suppress_errors();
        // phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB -- Statement::fill() has quoted every value; the tables are NCanvas' own.
        $result = $this->wpdb->query($sql);
        $this->wpdb->suppress_errors($silent);
        if ($result === false) {
            throw new DatabaseException($this->wpdb->last_error, (string) ($this->wpdb->dbh->sqlstate ?? ''));
        }
        if (!$this->wpdb->result instanceof \mysqli_result) {
            // MySQL counts changed rows; the engine expects matched ones.
            $matched = preg_match('/^Rows matched: (\d+)/', (string) ($this->wpdb->dbh->info ?? ''), $m) === 1 ? (int) $m[1] : (int) $result;

            return [[], $matched];
        }
        // $wpdb returns every value as text.
        $types = array_filter(array_map(static fn (int $type): ?string => match ($type) {
            MYSQLI_TYPE_TINY, MYSQLI_TYPE_SHORT, MYSQLI_TYPE_INT24, MYSQLI_TYPE_LONG, MYSQLI_TYPE_LONGLONG => 'int',
            MYSQLI_TYPE_FLOAT, MYSQLI_TYPE_DOUBLE => 'float',
            default => null,
        }, array_combine($this->wpdb->get_col_info('name'), $this->wpdb->get_col_info('type'))));
        $rows = [];
        foreach ($this->wpdb->last_result as $row) {
            $row = (array) $row;
            foreach ($types as $name => $type) {
                if ($row[$name] !== null) {
                    settype($row[$name], $type);
                }
            }
            $rows[] = $row;
        }
        $this->wpdb->flush();

        return [$rows, count($rows)];
    }

    /** Engine tables carry the site's prefix; column and index names never start with web_. */
    private function tables(string $sql): string
    {
        return (string) preg_replace('/(?<![\w:.\'"%-])web_(?=[a-z])/', $this->wpdb->prefix . 'ncanvas_', $sql);
    }
}
