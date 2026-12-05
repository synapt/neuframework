<?php
declare(strict_types=1);

namespace NeuFW\Config\Loaders;

use Dotenv\Dotenv;
use Dotenv\Exception\InvalidPathException;
use Dotenv\Exception\ValidationException;
use NeuFW\Config\Exceptions\ConfigException;

/**
 * DotEnvLoader
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Config/Loaders/DotEnvLoader
 *
 */
class DotEnvLoader extends AbstractLoader {
    /**
     * {@inheritdoc}
     *
     * Specifically in this case, loads and processes .env files at minimum in the given 'path' in $options
     *
     * @access      public
     *
     * @param       array<string, mixed>   $options    Array of loader options specific to the DotEnv Loader
     *
     * @throws      ConfigException
     *
     * @return      array<string, mixed>
     */
    public function load(array $options = []): array {
        $path = $options['path'] ?? null;
        $files = $options['files'] ?? null;
        $required = $options['required'] ?? [];
        $preserveCase = (bool) ($options['preserve_case'] ?? false);

        if (empty($path) === true || is_dir($path) === false) {
            throw new ConfigException(sprintf('Invalid or missing .env directory path: "%s"', (string) $path));
        }

        try {
            $dotenv = Dotenv::createArrayBacked($path, $files);
            $raw = $dotenv->safeLoad();

            if (empty($required) === false) {
                $dotenv->required($required);
            }
        }
        catch (InvalidPathException|ValidationException $e) {
            $this->logger->error($e->getMessage());
            throw new ConfigException($e->getMessage(), 0, $e);
        }

        $normalized = $this->normalizer->normalize($raw, $options);
        $this->assertRequiredKeys($normalized, $required, $preserveCase);

        return $normalized;
    }
}