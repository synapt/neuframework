<?php
declare(strict_types=1);

namespace NeuFW\Container\Factory;

use DI\Attribute\Inject;
use NeuFW\Config\Config;
use NeuFW\Config\Interfaces\ConfigInterface;
use NeuFW\Config\Loaders\DotEnvLoader;
use NeuFW\Config\Loaders\JsonLoader;
use NeuFW\Logger\Logger;
use Psr\Log\LoggerInterface;

/**
 * ConfigFactory
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Container/Factory/ConfigFactory
 *
 */
class ConfigFactory {
    /**
     * ConfigFactory::create()
     *
     * Initiate the Configuration object for ContainerFactory
     *
     * @access      public
     *
     * @param       string              $rootPath       The rootpath of the overall application
     * @param       LoggerInterface     $logger         Logger object for logging errors
     *
     * @return      ConfigInterface
     */
    public static function create(#[Inject('app.root_path')] string $rootPath, LoggerInterface $logger): ConfigInterface {
        // Initialize the Config object
        $config = new Config();

        // Load the primary .env if it exists
        if (is_file($rootPath . '/config/.env') === true) {
            $config->load(new DotEnvLoader(), [
                'path' => $rootPath . '/config',
                'preserve_case' => false,
                'expand_dots' => true,
            ]);
        }

        // Load the primary config.json if it exists (this will override anything loaded above)
        $jsonConfig = $rootPath . '/config/config.json';
        if (is_file($jsonConfig) === true) {
            $config->load(new JsonLoader(), [
                'file'          => $jsonConfig,
                'preserve_case' => false,
            ]);
        }

        // Ensure we're using at least some in-app path log directory in case one wasn't set
        $configuredLogDir = $config->get('logs.directory', $rootPath . '/logs/');
        if ($logger instanceof Logger) {
            $logger->setDirectory($configuredLogDir);
        }

        // Return the configuration object
        return $config;
    }
}