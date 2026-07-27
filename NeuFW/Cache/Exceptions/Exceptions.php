<?php

namespace NeuFW\Cache\Exceptions;

use Psr\SimpleCache\CacheException as PsrCacheException;
use Psr\SimpleCache\InvalidArgumentException as PsrInvalidArgumentException;

class CacheException extends \RuntimeException implements PsrCacheException {}
class InvalidArgumentException extends \InvalidArgumentException implements PsrInvalidArgumentException {}