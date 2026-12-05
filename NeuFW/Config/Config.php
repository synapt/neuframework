<?php
declare(strict_types=1);
/**
 * NeuFW\Config\Config
 *
 * Configuration object designed for multimodel reading (.env, .json configs, http $_ENVs, etc.)
 *
 * @since       v6.0.0
 * @author      Nathan (nate/synapt) Bishop
 * @link        https://github.com/synapt/neuframework Github repo
 * @license     MIT (see LICENSE)
 *
 * @todo        Implement a sensitivity mechanism to allow configuration of sensitive configuration items that won't be returned in getAll() (such as passwords)
 *
 */

namespace NeuFW\Config;

use Dflydev\DotAccessData\Data;
use NeuFW\Config\Interfaces\LoaderInterface;
use NeuFW\Config\Interfaces\ConfigInterface;

/**
 * Config
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Config/Config
 *
 */
class Config implements ConfigInterface {
    /**
     * @access  private
     * @var     Data $settings Data model of settings utilizing dflydev's DotAccessData Data object.
     */
    private Data $settings;

    /**
     * Config::__construct()
     *
     * Model for loading configuration files and access/manipulating configuration items
     *
     * @access      public
     *
     * @param       array              $defaults                Array of default configuration items, optional.
     *
     * @return      void
     */
    public function __construct(array $defaults = []) {
        $this->settings = new Data($defaults);
    }

    /**
     * Config::load()
     *
     * @access      public
     *
     * @param       LoaderInterface     $loader         Loader model to use for loading a configuration file of items (ie; $loader = new DotEnvLoader())
     * @param       array               $options        Array of loader-specific options, see README for more info
     *
     * @return      void
     */
    public function load(LoaderInterface $loader, array $options = []): void {
        $loaded = $loader->load($options);
        $this->settings->import($loaded, Data::REPLACE);
    }

    /**
     * Config::getAll()
     *
     * Get all configuration items currently in the data structure
     *
     * @access      public
     *
     * @return      array       Returns an array of all configuration items
     *
     */
    public function getAll(): array {
        return $this->settings->export();
    }

    /**
     * Config::has()
     *
     * Verify a specific configuration item exists by its key/index name
     *
     * @access      public
     *
     * @param       string  $key    Key/index name of the configuration item
     *
     * @return      bool            Boolean true if item exists, false if it did not
     */
    public function has(string $key): bool {
        return $this->settings->has($key);
    }

    /**
     * Config::get()
     *
     * Get a configuration item's value
     *
     * @access      public
     *
     * @param       string  $key        Key/index name of the configuration item
     * @param       string  $default    Default value to return if the configuration item does not exist
     *
     * @return      mixed
     */
    public function get(string $key, mixed $default = null): mixed {
        return $this->settings->get($key, $default);
    }

    /**
     * Config::set()
     *
     * Create/Update a configuration item and it's value
     *
     * @access      public
     *
     * @param       string  $key    Key/index name of the configuration item
     * @param       string  $value  Value of the item to set/create
     *
     * @return      void
     */
    public function set(string $key, mixed $value): void {
        $this->settings->set($key, $value);
    }

    /**
     * Config::delete()
     *
     * Delete a configuration item from the data list
     *
     * @access      public
     *
     * @param       string  $key    Key/index name of the configuration item
     *
     * @return      void
     */
    public function delete(string $key): void {
        $this->settings->remove($key);
    }
}