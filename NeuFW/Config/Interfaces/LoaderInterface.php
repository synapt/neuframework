<?php
declare(strict_types=1);

namespace NeuFW\Config\Interfaces;

use NeuFW\Config\Exceptions\ConfigException;

interface LoaderInterface {
    /**
     * Initializes the config loader with provided options and loads a config file into the data structure
     *
     * @access      public
     *
     * @param       array<string, mixed>   $options    Array of loader options specific to the loader implementation
     *
     * @throws      ConfigException
     *
     * @return      array<string, mixed>
     */
    public function load(array $options = []): array;
}