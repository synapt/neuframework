<?php
/**
 * NeuFW\Cache\Cache
 *
 * PSR-16 style caching model with a driver-selection design
 *
 * @since       v6.0.0
 * @author      Nathan (nate/synapt) Bishop
 * @link        https://github.com/synapt/neuframework Github repo
 * @license     MIT (see LICENSE)
 *
 * @todo        Implement some better failure handling (ie; at least return found records instead of throwing a full exception)
 * @todo        Implement logging once the Logger refactor is completed
 *
 */

namespace NeuFW\Cache;

use DateInterval;
use NeuFW\Cache\Enums\CacheMechanisms;
use NeuFW\Cache\Exceptions\CacheException;
use NeuFW\Cache\Factory\CacheDriverFactory;
use NeuFW\Cache\Interfaces\CacheInterface;
use NeuFW\Logger\Logger;
use Psr\SimpleCache\InvalidArgumentException;

/**
 * Cache
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Cache/Cache
 *
 */
class Cache implements CacheInterface {
    /**
     * @access  private
     * @var     array                   $activeDrivers      Array of active drivers (for multi-cache instancing)
     */
    private array $activeDrivers;
    
    /**
     * @access  private
     * @var     CacheDriverFactory      $factory            The Cache Driver factory
     */
    private CacheDriverFactory $factory;
    
    /**
     * @access  private
     * @var     CacheMechanisms         $defaultDriver      Default cache mechanism if not set, currently set to Redis
     */
    private CacheMechanisms $defaultDriver = CacheMechanisms::Redis;

    /**
     * Cache::driver()
     *
     * Open and instance a cache driver connection
     *
     * @access      protected
     *
     * @param       CacheMechanisms|null            $driverName             Name of the specific cache driver to use
     *
     * @return      CacheInterface
     */
    protected function driver(?CacheMechanisms $driverName): CacheInterface {
        $driver = $driverName ?? $this->defaultDriver;
    
        // If our driver doesn't already exist, let's create/connect to it
        if (!isset($this->activeDrivers[$driver->name])) {
            $this->activeDrivers[$driver->name] = $this->factory->connect($driver);
        }
        return $this->activeDrivers[$driver->name];
    }

    /**
     * Cache::__construct()
     *
     * @access      public
     *
     * @param       CacheDriverFactory              $factory                Factory driver instance
     *
     * @return      void
     */
    public function __construct(CacheDriverFactory $factory) {}
    
    /**
     * Cache::get()
     *
     * Get a single cached item by key name
     *
     * @access      public
     *
     * @param       string                          $key                    Key name to search cache for
     * @param       mixed                           $default                Default value to assign to any items not found in cache
     * @param       CacheMechanisms|null            $driverName             Name of the specific cache driver to use
     *
     * @return      mixed                                                   The value of the found cache item matching key name
     */
    public function get(string $key, mixed $default = null, ?CacheMechanisms $driverName = null): mixed {
        try {
            return $this->driver($driverName)->get($key);
        }
        catch (InvalidArgumentException|CacheException $e) {
            
            return null;
        }
    }
    
    /**
     * Cache::getMultiple()
     *
     * Get multiple cached items by multiple key names
     *
     * @access      public
     *
     * @param       iterable                        $keys                   Iterable/Array of key names to search cache for
     * @param       mixed                           $default                Default value to assign to any items not found in cache
     * @param       CacheMechanisms|null            $driverName             Name of the specific cache driver to use
     *
     * @return      iterable                                                Iterable/Array of all requested cached items
     */
    public function getMultiple(iterable $keys, mixed $default = null, ?CacheMechanisms $driverName = null): iterable {
        try {
            return $this->driver($driverName)->getMultiple($keys, $default);
        }
        catch (InvalidArgumentException|CacheException $e) {
        
        
        }
    }

    /**
     * Cache::set()
     *
     * Save a single cache item
     *
     * @access      public
     *
     * @param       string                          $key                    Key name of the cache item
     * @param       int|DateInterval|null           $ttl                    Time until item expires automatically
     * @param       CacheMechanisms|null            $driverName             Name of the specific cache driver to use
     *
     * @return      bool                                                    Boolean true if successfully set, else false
     */
    public function set(string $key, mixed $value, int|DateInterval|null $ttl = 3600, ?CacheMechanisms $driverName = null): bool {
        try {
            return $this->driver($driverName)->set($key, $value, $ttl);
        }
        catch (InvalidArgumentException|CacheException $e) {
        
        
        }
    }
    
    /**
     * Cache::setMultiple()
     *
     * Save multiple cache items at once
     *
     * @access      public
     *
     * @param       iterable                        $values                 Iterable/Array of key=>value items to cache
     * @param       int|DateInterval|null           $ttl                    Time until item expires automatically
     * @param       CacheMechanisms|null            $driverName             Name of the specific cache driver to use
     *
     * @return      bool                                                    Boolean true if all successfully set, else false
     */
    public function setMultiple(iterable $values, int|DateInterval|null $ttl = 3600, ?CacheMechanisms $driverName = null): bool {
        try {
            return $this->driver($driverName)->setMultiple($values, $ttl);
        }
        catch (InvalidArgumentException|CacheException $e) {
        
        
        }
    }
    
    /**
     * Cache::delete()
     *
     * Delete a single cache item by key name
     *
     * @access      public
     *
     * @param       string                          $key                    Key name of the cache item
     * @param       CacheMechanisms|null            $driverName             Name of the specific cache driver to use
     *
     * @return      bool                                                    Boolean true if successfully deleted, else false
     */
    public function delete(string $key, ?CacheMechanisms $driverName = null): bool {
        try {
            return $this->driver($driverName)->delete($key);
        }
        catch (InvalidArgumentException|CacheException $e) {

            return false;
        }
    }
    
    /**
     * Cache::deleteMultiple()
     *
     * Delete multiple cached items by multiple key names
     *
     * @access      public
     *
     * @param       iterable                        $keys                   Iterable/Array of cache item key names to delete
     * @param       CacheMechanisms|null            $driverName             Name of the specific cache driver to use
     *
     * @return      bool                                                    Boolean true if all successfully deleted, else false
     */
    public function deleteMultiple(iterable $keys, ?CacheMechanisms $driverName = null): bool {
        try {
            return $this->driver($driverName)->deleteMultiple($keys);
        }
        catch (InvalidArgumentException|CacheException $e) {

            return false;
        }
    }

    /**
     * Cache::clear()
     *
     * Clear / Flush the full cache pool
     *
     * @access      public
     *
     * @param       CacheMechanisms|null            $driverName             Name of the specific cache driver to use
     *
     * @return      bool                                                    Boolean true if cache flushed, else false
     */
    public function clear(?CacheMechanisms $driverName = null): bool {
        try {
            return $this->driver($driverName)->clear();
        }
        catch (InvalidArgumentException|CacheException $e) {

            return false;
        }
    }

    /**
     * Cache::has()
     *
     * Check if a cache item exists by its key name
     *
     * @access      public
     *
     * @param       string                          $key                    Key name of the cache item
     * @param       CacheMechanisms|null            $driverName             Name of the specific cache driver to use
     *
     * @return      bool                                                    Boolean true if key name exists, else false
     */
    public function has(string $key, ?CacheMechanisms $driverName = null): bool {
        try {
            return $this->driver($driverName)->has($key);
        }
        catch (InvalidArgumentException|CacheException $e) {

            return false;
        }
    }
}