<?php

namespace Rajufix;

/**
 * Simple in-memory / file-based cache with a fluent helper.
 *
 * Usage:
 *   cache()->put('foo', 'bar', 600);
 *   cache()->get('foo');
 *   cache('foo');              // shorthand get
 *   cache('foo', 600, 'bar');  // shorthand put
 */
class Cache
{
    /** @var string Directory where cache files are stored. */
    protected string $storePath;

    /** @var array Local in-memory buffer for the current request. */
    protected array $memory = [];

    public function __construct(string $storePath = __DIR__ . '/cache')
    {
        $this->storePath = rtrim($storePath, '/');

        if (!is_dir($this->storePath)) {
            mkdir($this->storePath, 0755, true);
        }
    }

    /**
     * Store an item in the cache.
     *
     * @param string $key
     * @param mixed  $value
     * @param int    $seconds Time-to-live in seconds
     * @return static
     */
    public function put(string $key, mixed $value, int $seconds): static
    {
        $file = $this->path($key);
        $payload = [
            'expires' => time() + $seconds,
            'value'   => $value,
        ];

        // Keep it in memory for the current request
        $this->memory[$key] = $payload;

        // Persist to disk
        file_put_contents($file, serialize($payload), LOCK_EX);

        return $this;
    }

    /**
     * Retrieve an item from the cache.
     *
     * @param string     $key
     * @param mixed|null $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        // In-memory hit
        if (isset($this->memory[$key])) {
            return $this->memory[$key]['expires'] > time()
                ? $this->memory[$key]['value']
                : $default;
        }

        $file = $this->path($key);

        if (!file_exists($file)) {
            return $default;
        }

        $payload = unserialize(file_get_contents($file));

        // Expired?
        if ($payload['expires'] <= time()) {
            unlink($file);
            return $default;
        }

        // Promote to memory so the next get() in this request is faster
        $this->memory[$key] = $payload;

        return $payload['value'];
    }

    /**
     * Determine if an item exists in the cache and is not expired.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return $this->get($key, $this) !== $this;
    }

    /**
     * Remove an item from the cache.
     *
     * @param string $key
     * @return static
     */
    public function forget(string $key): static
    {
        unset($this->memory[$key]);

        $file = $this->path($key);
        if (file_exists($file)) {
            unlink($file);
        }

        return $this;
    }

    /**
     * Remove all items from the cache.
     *
     * @return static
     */
    public function flush(): static
    {
        $this->memory = [];

        foreach (glob($this->storePath . '/*.cache') as $file) {
            unlink($file);
        }

        return $this;
    }

    /**
     * Generate a safe file path for the given key.
     */
    protected function path(string $key): string
    {
        return $this->storePath . '/' . $this->sanitize($key) . '.cache';
    }

    /**
     * Create a filesystem-safe name from the key.
     */
    protected function sanitize(string $key): string
    {
        return preg_replace('/[^a-zA-Z0-9_-]/', '_', $key);
    }
}

