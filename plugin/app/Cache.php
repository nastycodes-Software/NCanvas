<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Framework\Cache\CacheContract;

/** The engine's cache on WordPress transients, so a persistent object cache is used when there is one. */
final class Cache implements CacheContract
{
    public function __construct(private readonly string $prefix = '')
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = get_transient($this->key($key));

        return $value === false ? $default : $value[0];
    }

    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        // Wrapped, because a transient cannot tell a stored false from a missing one.
        return set_transient($this->key($key), [$value], $ttl ?? DAY_IN_SECONDS);
    }

    public function delete(string $key): bool
    {
        return delete_transient($this->key($key));
    }

    public function has(string $key): bool
    {
        return get_transient($this->key($key)) !== false;
    }

    public function flush(): bool
    {
        return false;
    }

    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        if ($this->has($key)) {
            return $this->get($key);
        }
        $value = $callback();
        $this->set($key, $value, $ttl);

        return $value;
    }

    public function store(string $prefix): self
    {
        return new self($this->prefix . $prefix . ':');
    }

    private function key(string $key): string
    {
        return 'ncanvas_' . md5($this->prefix . $key);
    }
}
