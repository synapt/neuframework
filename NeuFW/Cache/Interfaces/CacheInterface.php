<?php

namespace NeuFW\Cache\Interfaces;

use DateInterval;
use NeuFW\Cache\Enums\CacheMechanisms;
use Psr\SimpleCache\CacheInterface as Psr16CacheInterface;

/**
 * CacheInterface
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Cache/Interfaces/CacheInterface
 *
 */
interface CacheInterface extends Psr16CacheInterface {
    public function get(string $key, mixed $default = null, ?CacheMechanisms $driverName = null): mixed;
    public function getMultiple(iterable $keys, mixed $default = null, ?CacheMechanisms $driverName = null): iterable;
    public function set(string $key, mixed $value, int|DateInterval|null $ttl = 3600, ?CacheMechanisms $driverName = null): bool;
    public function setMultiple(iterable $values, int|DateInterval|null $ttl = 3600, ?CacheMechanisms $driverName = null): bool;
    public function delete(string $key, ?CacheMechanisms $driverName = null): bool;
    public function deleteMultiple(iterable $keys, ?CacheMechanisms $driverName = null): bool;
    public function clear(): bool;
    public function has(string $key, ?CacheMechanisms $driverName = null): bool;
}