<?php

declare(strict_types=1);

namespace NCanvas\Framework\Cache;

/**
 * Cache Contract
 * 
 * PSR-16 inspired cache interface for the NCanvas framework.
 * Supports namespaced stores, TTL, and remember pattern.
 */
interface CacheContract
{
    /**
     * Retrieve a value from the cache
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Store a value in the cache
     *
     * @param string $key Cache key
     * @param mixed $value Value to store
     * @param int|null $ttl Time to live in seconds (null = forever)
     */
    public function set(string $key, mixed $value, ?int $ttl = null): bool;

    /**
     * Remove a value from the cache
     */
    public function delete(string $key): bool;

    /**
     * Check if a key exists in the cache
     */
    public function has(string $key): bool;

    /**
     * Clear the entire cache (or namespaced store)
     */
    public function flush(): bool;

    /**
     * Get or set: retrieve from cache, or compute and store if missing
     */
    public function remember(string $key, int $ttl, callable $callback): mixed;

    /**
     * Get a namespaced cache store
     *
     * @param string $prefix Namespace prefix (e.g., 'module:blog')
     */
    public function store(string $prefix): self;
}
