<?php

namespace NeuFW\Cache\Drivers;

use DateInterval;
use JsonException;
use NeuFW\Cache\Exceptions\CacheException;
use Redis;
use RedisException;

/**
 * RedisCacheDriver
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Cache/Drivers/RedisCacheDriver
 *
 */
class RedisCacheDriver extends AbstractCacheDriver {
    /**
     * @access      public
     * @param       Redis           $redis
     */
    public function __construct(private readonly Redis $redis) {}

    /**
     * @see         Cache::get()
     */
    public function get(string $key, mixed $default = null): mixed {
        $this->validateKey($key);

        try {
            $value = $this->redis->get($key);
            return $value !== false ? json_decode($value, true, 512, JSON_THROW_ON_ERROR) : $default;
        }
        catch (JsonException $e) {
            throw new CacheException(sprintf('Redis cache failed to fetch key %s, driver said: %s', $key, $e->getMessage()));
        }
    }

    /**
     * @see         Cache::getMultiple()
     */
    public function getMultiple(iterable $keys, mixed $default = null): iterable {
        $keyList = is_array($keys) ? $keys : iterator_to_array($keys);
        $this->validateKeys($keyList);

        try {
            $values = $this->redis->mget($keyList);
            $results = [];

            foreach ($keyList as $index => $key) {
                $raw = $values[$index] ?? false;
                $results[$key] = ($raw !== false && $raw !== null) ? json_decode($raw, true, 512, JSON_THROW_ON_ERROR) : $default;
            }

            return $results;
        }
        catch (RedisException|JsonException $e) {
            throw new CacheException('Redis cache failed to properly mget keys, driver said: ' . $e->getMessage());
        }
    }

    /**
     * @see         Cache::set()
     */
    public function set(string $key, mixed $value, int|DateInterval|null $ttl = 3600): bool {
        $this->validateKey($key);
        $ttl = $this->ttlToSeconds($ttl);

        try {
            return $this->redis->setex($key, $ttl, json_encode($value, JSON_THROW_ON_ERROR));
        }
        catch (RedisException|JsonException $e) {
            throw new CacheException('Redis cache failed to properly setex entry, driver said: ' . $e->getMessage());
        }
    }

    /**
     * @see         Cache::setMultiple()
     */
    public function setMultiple(iterable $values, DateInterval|int|null $ttl = 3600): bool {
        $ttl = $this->ttlToSeconds($ttl);

        try {
            $pipe = $this->redis->multi(Redis::PIPELINE);
            foreach ($values as $key => $value) {
                $this->validateKey($key);

                $pipe->setex($key, $ttl, json_encode($value, JSON_THROW_ON_ERROR));
            }
            $pipe->exec();

            return true;
        }
        catch (RedisException|JsonException $e) {
            throw new CacheException('Redis cache failed to properly multi-setex entries, driver said: ' . $e->getMessage());
        }
    }

    /**
     * @see         Cache::delete()
     */
    public function delete(string $key): bool {
        $this->validateKey($key);

        try {
            return (bool)$this->redis->del($key);
        }
        catch (RedisException $e) {
            throw new CacheException(sprintf('Redis cache failed to delete key %s, driver said: %s', $key, $e->getMessage()));
        }
    }
    
    /**
     * @see         Cache::deleteMultiple()
     */
    public function deleteMultiple(iterable $keys): bool {
        $keyList = is_array($keys) ? $keys : iterator_to_array($keys);
        $this->validateKeys($keyList);

        try {
            return (bool)$this->redis->del($keyList);
        }
        catch (RedisException $e) {
            throw new CacheException('Redis cache failed to delete a group key request, driver said: %s' . $e->getMessage());
        }
    }
    
    /**
     * @see         Cache::clear()
     */
    public function clear(): bool {
        try {
            // The true parameter makes this asynchronous to prevent blocking
            return $this->redis->flushDb(true);
        }
        catch (RedisException $e) {
            throw new CacheException('Redis cache failed to perform a flushDb, driver said: ' . $e->getMessage());
        }
    }

    /**
     * @see         Cache::has()
     */
    public function has(string $key): bool {
        $this->validateKey($key);

        try {
            return (bool) $this->redis->exists($key);
        }
        catch (RedisException $e) {
            throw new CacheException('Redis cache failed to verify key existence, driver said: ' . $e->getMessage());
        }
    }
}