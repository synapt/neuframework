<?php

namespace NeuFW\Cache\Drivers;

use DateInterval;
use JsonException;
use Memcached;
use MemcachedException;
use NeuFW\Cache\Exceptions\CacheException;

/**
 * MemcachedCacheDriver
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Cache/Drivers/MemcachedCacheDriver
 *
 */
class MemcachedCacheDriver extends AbstractCacheDriver {
    /**
     * @access      public
     * @param       Memcached       $memcached
     */
    public function __construct(private readonly Memcached $memcached) {}
    
    /**
     * @see         Cache::get()
     */
    public function get(string $key, mixed $default = null): mixed {
        $this->validateKey($key);

        try {
            $value = $this->memcached->get($key);

            if ($this->memcached->getResultCode() === Memcached::RES_NOTFOUND) {
                return $default;
            }

            if ($this->memcached->getResultCode() !== Memcached::RES_SUCCESS) {
                throw new CacheException(sprintf('Memcached cache failed to fetch key %s, driver said: %s', $key, $this->memcached->getResultMessage()));
            }

            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        }
        catch (MemcachedException|JsonException $e) {
            throw new CacheException(sprintf('Memcached cache failed to fetch key %s, driver said: %s', $key, $e->getMessage()));
        }
    }
    
    /**
     * @see         Cache::getMultiple()
     */
    public function getMultiple(iterable $keys, mixed $default = null): iterable {
        $keyList = is_array($keys) ? $keys : iterator_to_array($keys);
        $this->validateKeys($keyList);

        try {
            $values = $this->memcached->getMulti($keyList);
            
            if ($this->memcached->getResultCode() !== Memcached::RES_SUCCESS && $this->memcached->getResultCode() !== Memcached::RES_NOTFOUND) {
                throw new CacheException('Memcached cache failed to properly getMulti keys, driver said: ' . $this->memcached->getResultMessage());
            }
    
            $results = [];
            foreach ($keyList as $key) {
                $results[$key] = array_key_exists($key, $values) ? json_decode($values[$key], true, 512, JSON_THROW_ON_ERROR) : $default;
            }
    
            return $results;
        }
        catch (MemcachedException|JsonException $e) {
            throw new CacheException('Memcached cache failed to properly getMulti keys, driver said: ' . $e->getMessage());
        }
    }
    
    /**
     * @see         Cache::set()
     */
    public function set(string $key, mixed $value, int|DateInterval|null $ttl = 3600): bool {
        $this->validateKey($key);
        $seconds = $this->ttlToSeconds($ttl);
        $expiration = $seconds > 2592000 ? time() + $seconds : $seconds;

        try {
            if (!$this->memcached->set($key, json_encode($value, JSON_THROW_ON_ERROR), $expiration)) {
                throw new CacheException('Memcached cache failed to properly set entry, driver said: ' . $this->memcached->getResultMessage());
            }

            return true;
        }
        catch (MemcachedException|JsonException $e) {
            throw new CacheException('Memcached cache failed to properly set entry, driver said: ' . $e->getMessage());
        }
    }
    
    /**
     * @see         Cache::setMultiple()
     */
    public function setMultiple(iterable $values, null|int|DateInterval $ttl = null): bool {
        $seconds = $this->ttlToSeconds($ttl);
        $expiration = $seconds > 2592000 ? time() + $seconds : $seconds;

        try {
            $preparedValues = [];
            foreach ($values as $key => $value) {
                $this->validateKey($key);
                $preparedValues[(string)$key] = json_encode($value, JSON_THROW_ON_ERROR);
            }

            if (empty($preparedValues)) {
                return true;
            }

            if (!$this->memcached->setMulti($preparedValues, $expiration)) {
                throw new CacheException('Memcached cache failed when trying to use setMulti, driver said: ' . $this->memcached->getResultMessage());
            }

            return true;
        }
        catch (MemcachedException|JsonException $e) {
            throw new CacheException('Memcached cache failed to properly set entry, driver said: ' . $e->getMessage());
        }
    }
    
    /**
     * @see         Cache::delete()
     */
    public function delete(string $key): bool {
        $this->validateKey($key);
        $this->memcached->delete($key);

        if ($this->memcached->getResultCode() === Memcached::RES_SUCCESS || $this->memcached->getResultCode() === Memcached::RES_NOTFOUND) {
            return true;
        }

        throw new CacheException('Memcached cache failed to properly delete entry, driver said: ' . $this->memcached->getResultMessage());
    }
    
    /**
     * @see         Cache::deleteMultiple()
     */
    public function deleteMultiple(iterable $keys): bool {
        $keyList = is_array($keys) ? $keys : iterator_to_array($keys);
        $this->validateKeys($keyList);

        if (empty($keyList)) {
            return true;
        }

        $statuses = $this->memcached->deleteMulti($keyList);
        foreach ($statuses as $key => $status) {
            if ($status !== true && $status !== Memcached::RES_SUCCESS && $status !== Memcached::RES_NOTFOUND) {
                throw new CacheException(sprintf('Memcached cache failed to delete via deleteMulti for key %s, driver said: %s', $key, $this->memcached->getResultMessage()));
            }
        }

        return true;
    }
    
    /**
     * @see         Cache::clear()
     */
    public function clear(): bool {
        if (!$this->memcached->flush()) {
            throw new CacheException('Memcached cache failed to perform a clear/flush, driver said: ' . $this->memcached->getResultMessage());
        }

        return true;
    }
    
    /**
     * @see         Cache::has()
     */
    public function has(string $key): bool {
        $this->validateKey($key);

        $this->memcached->get($key);
        return $this->memcached->getResultCode() !== Memcached::RES_NOTFOUND;
    }
}