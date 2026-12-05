<?php
declare(strict_types=1);

namespace NeuFW\Config\Loaders;

use NeuFW\Config\Exceptions\ConfigException;

/**
 * EnvLoader
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Config/Loaders/EnvLoader
 *
 */
class EnvLoader extends AbstractLoader {
    /**
     * {@inheritdoc}
     *
     * Specifically in this case, looks for any getenv() items, preferably identified by a 'prefix' defined in $options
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
        $prefix = $options['prefix'] ?? null;
        $required = $options['required'] ?? [];
        $preserveCase = (bool) ($options['preserve_case'] ?? false);

        $raw = getenv();
        if ($prefix !== null && $prefix !== '') {
            $raw = array_filter($raw, static fn(string $key): bool => str_starts_with($key, $prefix), ARRAY_FILTER_USE_KEY);
        }

        $normalized = $this->normalizer->normalize($raw, $options);
        $this->assertRequiredKeys($normalized, $required, $preserveCase);

        return $normalized;
    }
}