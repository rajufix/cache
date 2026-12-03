<?php

if (!function_exists('cache')) {
    /**
     * Global cache helper.
     *
     * @param string|null $key
     * @param int|null    $seconds
     * @param mixed|null  $value
     * @return Cache|mixed
     */
    function cache(string $key = null, int $seconds = null, mixed $value = null): mixed
    {
        static $instance;
        if (!isset($instance)) {
            if (!(\Leaf\Config::getStatic('cache'))) {
                \Leaf\Config::singleton('cache', function () {
                    return new \Rajufix\Cache(\Leaf\Config::getStatic('storage.path'));
                });
            }
            $instance = \Leaf\Config::get('cache');
        }
        // No arguments: return the cache instance
        if (func_num_args() === 0) {
            return $instance;
        }
        // cache('foo', 600, 'bar')
        if (func_num_args() === 3) {
            $instance->put($key, $value, $seconds);
            return $instance;
        }

        // One argument provided: treat as shorthand get
        // cache('foo')
        return $instance->get($key);
    }
}