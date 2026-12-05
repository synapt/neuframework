<?php
declare(strict_types=1);

namespace NeuFW\Config\Normalizer;

/**
 * KeyValueNormalizer
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Config/Normalizer/KeyValueNormalizer
 *
 */
class KeyValueNormalizer {
    /**
     * KeyValueNormalizer::normalize()
     *
     * Process and normalize configuration items with the following options;
     *
     * @access      public
     *
     * @param       array<string, mixed>    $rawItems       An array of original unprocessed configuration items
     * @param       array<string, mixed>    $options {
     *      Optional configuration options for normalization processing.
     *
     *      @type bool      $preserve_case  Preserve the original case sensitivity of key names (not values), default false.
     *      @type bool      $expand_dots    Convert key names like app.title into a nested array like $config['app']['title'], default true.
     *      @type bool      $cast_types     Convert string values like 'true', 'false', 'null' to literal types as well as convert string numerical values like '100' into integers, default true
     * }
     *
     * @return      array<string, mixed>
     */
    public function normalize(array $rawItems, array $options = []): array {
        $preserveCase = (bool) ($options['preserve_case'] ?? false);
        $expandDots = (bool) ($options['expand_dots'] ?? true);
        $castTypes = (bool) ($options['cast_types'] ?? true);

        $normalized = [];
        foreach ($rawItems as $key => $value) {
            $processedKey = $preserveCase ? $key : strtolower($key);

            if (is_array($value) === true) {
                $processedValue = $this->normalize($value, $options);
            }
            else {
                $processedValue = $castTypes ? $this->castLiteral($value) : $value;
            }

            if ($expandDots === true && str_contains($processedKey, '.') === true) {
                $this->assignNested($normalized, $processedKey, $processedValue);
            }
            else {
                $normalized[$processedKey] = $processedValue;
            }
        }

        return $normalized;
    }

    /**
     * KeyValueNormalizer::castLiteral()
     *
     * Convert string value equivalent types into literal types
     *
     * @access      private
     *
     * @param       mixed    $value     A configuration item value to check for conversion
     *
     * @return      mixed               Original or converted value dependent on processing
     */
    private function castLiteral(mixed $value): mixed {
        // If it's not a string, then we don't need to worry about it
        if (is_string($value) === false) {
            return $value;
        }

        $trimmedValue = trim($value);
        return match (strtolower($trimmedValue)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => is_numeric($trimmedValue) ? $trimmedValue + 0 : $value,
        };
    }

    /**
     * KeyValueNormalizer::assignNested()
     *
     * Convert dot-structured configuration strings (ie; app.name) into a nested array
     *
     * @access      private
     *
     * @param       mixed   $target
     * @param       string  $dotKey
     * @param       mixed   $value
     *
     * @return      void
     */
    private function assignNested(array &$target, string $dotKey, mixed $value): void {
        $segments = explode('.', $dotKey);
        $current = &$target;

        foreach ($segments as $segment) {
            if (isset($current[$segment]) === false || is_array($current[$segment]) === false) {
                $current[$segment] = [];
            }
            $current = &$current[$segment];
        }

        $current = $value;
    }
}