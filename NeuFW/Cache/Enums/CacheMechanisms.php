<?php

namespace NeuFW\Cache\Enums;

/**
 * CacheDriverFactory
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Cache\Factory\CacheDriverFactory
 *
 */
enum CacheMechanisms: string {
    case Redis = 'redis';
    case Memcached = 'memcached';
}
