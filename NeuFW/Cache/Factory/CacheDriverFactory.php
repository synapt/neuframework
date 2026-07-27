<?php
/**
 * Cache Driver Factory for the main Cache class
 *
 * @since       v6.0.0
 * @author      Nathan (nate/synapt) Bishop
 * @link        https://github.com/synapt/neuframework Github repo
 * @license     MIT (see LICENSE)
 *
 */

namespace NeuFW\Cache\Factory;

use InvalidArgumentException;
use Memcached;
use NeuFW\Cache\Drivers\RedisCacheDriver;
use NeuFW\Cache\Drivers\MemcachedCacheDriver;
use NeuFW\Cache\Enums\CacheMechanisms;
use Redis;
use RuntimeException;

/**
 * CacheDriverFactory
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Cache/Factory/CacheDriverFactory
 *
 */
readonly class CacheDriverFactory {
    /**
     * @param array $config
     * @return RedisCacheDriver
     */
    /**
     * CacheDriverFactory::createRedisDriver()
     *
     * Get a specific configuration setting
     *
     * @access      private
     *
     * @param       string                  $message                 Message string to write to log
     * @param       string                  $file                    Log type reference (internally handled) or specific file name
     *
     * @return      RedisCacheDriver        Boolean true if wrote to file, false if file access error
     */
    private function createRedisDriver(array $config): RedisCacheDriver {
        // Verify Redis extension exists
        if (!class_exists('Redis')) {
            throw new RuntimeException("Redis caching requires the phpredis extension, predis is not supported at this time.");
        }

        // Verify required configuration options
        if (array_all(['host','port','timeout','prefix'], static fn(string $key) => array_key_exists($key, $config['cache']['drivers']['redis'])) === false) {
            throw new InvalidArgumentException('Redis caching driver requires; Host, Port, Timeout and Prefix as configuration options, please check configuration.');
        }

        // Connect our Redis
        $redis = new Redis();
        if (isset($config['cache']['drivers']['redis']['persistent']) === true && $config['cache']['drivers']['redis']['persistent'] === true) {
            $redis->pconnect($config['cache']['drivers']['redis']['host'], $config['cache']['drivers']['redis']['port'], $config['cache']['drivers']['redis']['timeout']);
        }
        else {
            $redis->connect($config['cache']['drivers']['redis']['host'], $config['cache']['drivers']['redis']['port'], $config['cache']['drivers']['redis']['timeout']);
        }
        
        // Check if we're using a password and apply
        if (isset($config['cache']['drivers']['redis']['password']) === true) {
            $redis->auth($config['cache']['drivers']['redis']['password']);
        }
        
        // And just some standard option settings
        $redis->setOption(Redis::OPT_SERIALIZER, Redis::SERIALIZER_JSON);
        $redis->setOption(Redis::OPT_PREFIX, $config['cache']['drivers']['redis']['prefix'] . ':');

        return new RedisCacheDriver($redis);
    }

    /**
     * @param array $config
     * @return MemcachedCacheDriver
     */
    private function createMemcachedDriver(array $config): MemcachedCacheDriver {
        if (!class_exists('Memcached')) {
            throw new RuntimeException("Memcached caching requires the memcached (not memcache!) extension, please install it.");
        }

        // Verify required configuration options
        if (array_all(['host','port','timeout','prefix'], static fn(string $key) => array_key_exists($key, $config['cache']['drivers']['redis'])) === false) {
            throw new InvalidArgumentException('Memcached caching driver requires; Host, Port, Timeout and Prefix as configuration options, please check configuration.');
        }

        // Connect our Memcached
        if (isset($config['cache']['drivers']['memcached']['persistent']) === true && $config['cache']['drivers']['memcached']['persistent'] === true) {
            $memcached = new Memcached('persistent_pool');
        }
        else {
            $memcached = new Memcached();
            
        }

        // Authentication if it exists
        if (isset($config['cache']['drivers']['memcached']['auth_credentials']) === true && array_all(['user','pass'], static fn(string $key) => array_key_exists($key, $config['cache']['drivers']['memcached']['auth_credentials'])) === true) {
            $memcached->setOption(Memcached::OPT_BINARY_PROTOCOL, true);
            $memcached->setSaslAuthData($config['cache']['drivers']['memcached']['auth_credentials']['user'], $config['cache']['drivers']['memcached']['auth_credentials']['pass']);
        }

        // Memcached extension has an old bug with persistent connections that doesn't verify existing hosts, so we want to check if we already have servers
        if (empty($memcached->getServerList()) === true) {
            $memcached->addServer($config['cache']['drivers']['memcached']['host'], $config['cache']['drivers']['memcached']['port']);
        }

        // Options
        $memcached->setOptions([
            Memcached::OPT_LIBKETAMA_COMPATIBLE => true,
            Memcached::OPT_CONNECT_TIMEOUT => $config['cache']['drivers']['memcached']['timeout'],
            Memcached::OPT_PREFIX_KEY => $config['cache']['drivers']['memcached']['prefix']
        ]);

        return new MemcachedCacheDriver($memcached);
    }
    
    /**
     * @param array $config
     */
    public function __construct(private array $config) {}
    
    /**
     * @param CacheMechanisms $driver
     * @return MemcachedCacheDriver|RedisCacheDriver
     */
    public function connect(CacheMechanisms $driver): MemcachedCacheDriver|RedisCacheDriver {
        if (!isset($this->config['cache']['drivers'][$driver->value])) {
            throw new InvalidArgumentException(sprintf('Cache Driver "%s" does not have configuration options defined.', $driver->value));
        }
        $driverConfig = $this->config['cache']['drivers'][$driver->value];

        return match ($driver->value) {
            'redis' => $this->createRedisDriver($driverConfig),
            'memcached' => $this->createMemcachedDriver($driverConfig)
        };
    }
}