<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Framework\Core\Database;

/** One statement of {@see Connection}: named or positional values, quoted by their PHP type. */
final class Statement
{
    /** @var array<int|string, mixed> */
    private array $bound = [];

    /** @var list<array<string, mixed>> */
    private array $rows = [];

    private int $count = 0;

    public function __construct(private readonly Connection $connection, private readonly string $sql)
    {
    }

    public function bindValue(int|string $param, mixed $value, int $type = Connection::PARAM_STR): bool
    {
        $this->bound[is_string($param) ? ltrim($param, ':') : $param - 1] = $type === Connection::PARAM_INT && $value !== null ? (int) $value : $value;

        return true;
    }

    public function execute(?array $params = null): bool
    {
        $values = $this->bound;
        foreach ($params ?? [] as $key => $value) {
            $values[is_string($key) ? ltrim($key, ':') : $key] = $value;
        }
        [$this->rows, $this->count] = $this->connection->run($this->fill($values));

        return true;
    }

    public function fetch(int $mode = Connection::FETCH_ASSOC): mixed
    {
        $row = array_shift($this->rows);

        return $row === null ? false : ($mode === Connection::FETCH_COLUMN ? reset($row) : $row);
    }

    public function fetchAll(int $mode = Connection::FETCH_ASSOC): array
    {
        $rows = $this->rows;
        $this->rows = [];

        return $mode === Connection::FETCH_COLUMN ? array_map(static fn (array $row): mixed => reset($row), $rows) : $rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        $row = array_shift($this->rows);

        return $row === null ? false : (array_values($row)[$column] ?? null);
    }

    public function rowCount(): int
    {
        return $this->count;
    }

    /** @param array<int|string, mixed> $values */
    private function fill(array $values): string
    {
        $position = 0;

        // Quoted strings are matched first, so a colon or question mark inside one is left alone.
        return (string) preg_replace_callback(
            '/\'(?:[^\'\\\\]|\\\\.|\'\')*\'|"(?:[^"\\\\]|\\\\.)*"|`[^`]*`|:([A-Za-z_]\w*)|\?/s',
            function (array $m) use ($values, &$position): string {
                if (isset($m[1])) {
                    $key = $m[1];
                } elseif ($m[0] === '?') {
                    $key = $position++;
                } else {
                    return $m[0];
                }
                if (!array_key_exists($key, $values)) {
                    throw new DatabaseException("No value given for parameter {$key}.");
                }
                $value = $values[$key];

                return match (true) {
                    $value === null => 'NULL',
                    is_bool($value) => $value ? '1' : '0',
                    is_int($value) => (string) $value,
                    default => $this->connection->quote((string) $value),
                };
            },
            $this->sql,
        );
    }
}
