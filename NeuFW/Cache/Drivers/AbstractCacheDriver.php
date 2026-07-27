<?php
/**
 * AbstractCacheDriver
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Cache/Drivers/AbstractCacheDriver
 *
 */

namespace NeuFW\Cache\Drivers;

use DateInterval;
use DateTime;
use NeuFW\Cache\Exceptions\InvalidArgumentException;
use Psr\SimpleCache\CacheInterface as Psr16CacheInterface;

abstract class AbstractCacheDriver implements Psr16CacheInterface {
    protected function validateKey(mixed $key): void {
        // Check that it's a valid key and not empty
        if (!is_string($key) || $key === '') {
            throw new InvalidArgumentException("Cache key must be a non-empty string.");
        }
        
        // PSR-16 has limitations on key characters, so let's check them
        if (preg_match('#[{}()/\\\\@:]#', $key)) {
            throw new InvalidArgumentException(sprintf('Cache key %s contains forbidden characters.', $key));
        }
    }
    
    protected function validateKeys(iterable $keys): void {
        if (count(iterator_to_array($keys)) === 0) {
            throw new InvalidArgumentException('Found 0 keys in a getMultiple cache request, must provide at least one');
        }

        // Process a group of keys through validate keys
        foreach ($keys as $key) {
            $this->validateKey($key);
        }
    }
    
    protected function ttlToSeconds(null|int|DateInterval $ttl): int {
        // Some time conversion
        if ($ttl instanceof DateInterval) {
            return new DateTime()->add($ttl)->getTimestamp() - time();
        }
        return $ttl ?? 3600;
    }
}