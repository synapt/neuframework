<?php
declare(strict_types=1);

namespace NeuFW\Config\Interfaces;

/**
 * ConfigInterface
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Config/Interfaces/ConfigInterface
 *
 */
interface ConfigInterface {
    public function load(LoaderInterface $loader, array $options = []): void;

    public function getAll(): array;

    public function has(string $key): bool;

    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value): void;

    public function delete(string $key): void;
}