<?php
declare(strict_types=1);

namespace NeuFW\Config\Loaders;

use NeuFW\Config\Exceptions\ConfigException;
use JsonException;

/**
 * JsonLoader
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Config/Loaders/JsonLoader
 *
 */
class JsonLoader extends AbstractLoader {
    /**
     * {@inheritdoc}
     *
     * Specifically in this case, loads and processes the given .json file referenced as 'file' in $options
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
        $file = $options['file'] ?? null;
        $required = $options['required'] ?? [];
        $preserveCase = (bool) ($options['preserve_case'] ?? false);

        if (empty($file) === true || is_file($file) === false || is_readable($file) === false) {
            $message = sprintf('JSON configuration file not found or unreadable: "%s"', (string) $file);
            $this->logger->error($message);
            throw new ConfigException($message);
        }

        try {
            $contents = file_get_contents($file);
            if ($contents === false) {
                throw new ConfigException(sprintf('Failed to read JSON file: "%s"', $file));
            }

            $raw = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        }
        catch (JsonException $e) {
            $message = sprintf('Malformed JSON in "%s": %s', $file, $e->getMessage());
            $this->logger->error($message);
            throw new ConfigException($message, 0, $e);
        }

        if (is_array($raw) === false) {
            throw new ConfigException(sprintf('JSON configuration in "%s" must decode to an associative array.', $file));
        }

        $normalized = $this->normalizer->normalize($raw, $options);
        $this->assertRequiredKeys($normalized, $required, $preserveCase);

        return $normalized;
    }
}