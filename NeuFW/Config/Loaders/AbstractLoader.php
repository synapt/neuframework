<?php
declare(strict_types=1);

namespace NeuFW\Config\Loaders;

use NeuFW\Config\Exceptions\ConfigException;
use NeuFW\Config\Normalizer\KeyValueNormalizer;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use NeuFW\Config\Interfaces\LoaderInterface;

/**
 * AbstractLoader
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Config/Loaders/AbstractLoader
 *
 */
abstract class AbstractLoader implements LoaderInterface {
    /**
     * @var     KeyValueNormalizer
     */
    protected KeyValueNormalizer $normalizer;
    /**
     * @var     LoggerInterface|NullLogger
     */
    protected LoggerInterface|NullLogger $logger;

    /**
     * AbstractLoader
     *
     * Abstract methods utilized across all Loader models
     *
     * @access      public
     *
     * @param       KeyValueNormalizer|null     $normalizer     Normalizer model for normalizing configuration items
     * @param       LoggerInterface|null        $logger         Logger object for logging errors
     *
     */
    public function __construct(?KeyValueNormalizer $normalizer = null, ?LoggerInterface $logger = null) {
        $this->normalizer = $normalizer ?? new KeyValueNormalizer();
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * AbstractLoader::assertRequiredKeys()
     *
     * Verify required configuration items by key name exist in the overall loaded configuration
     *
     * @access      protected
     *
     * @param       array<string, mixed>    $data           The array of configuration items
     * @param       array<string, mixed>    $requiredKeys   An array of configuration items required for this app to run
     * @param       bool                    $preserveCase   Boolean true if you want to match by case sensitivity, otherwise case insensitive (default)
     *
     * @throws      ConfigException
     *
     * @return      void
     */
    protected function assertRequiredKeys(array $data, array $requiredKeys, bool $preserveCase = false): void {
        if (empty($requiredKeys) === true) {
            return;
        }

        $missing = [];
        foreach ($requiredKeys as $reqKey) {
            $lookupKey = $preserveCase ? $reqKey : strtolower($reqKey);

            if ($this->hasNestedKey($data, $lookupKey) === false) {
                $missing[] = $reqKey;
            }
        }

        if (empty($missing) === false) {
            $message = 'Missing required configuration keys: ' . implode(', ', $missing);
            $this->logger->error($message);
            throw new ConfigException($message);
        }
    }

    /**
     * AbstractLoader::hasNestedKey()
     *
     * Verify required configuration items by key name exist in the overall loaded configuration
     *
     * @access      private
     *
     * @param       array<string, mixed>    $data           The array of configuration items
     * @param       string                  $dotKey         Convert certain configuration formats (ie; app.name) to an array for a nested key structure
     *
     * @return      bool                                    Returns true if a key matched, false if not.
     */
    private function hasNestedKey(array $data, string $dotKey): bool {
        if (array_key_exists($dotKey, $data) === true) {
            return true;
        }

        $current = $data;
        foreach (explode('.', $dotKey) as $segment) {
            if (is_array($current) === false || array_key_exists($segment, $current) === false) {
                return false;
            }
            $current = $current[$segment];
        }

        return true;
    }
}