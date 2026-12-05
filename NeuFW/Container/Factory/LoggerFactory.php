<?php
declare(strict_types=1);

namespace NeuFW\Container\Factory;

use NeuFW\Config\Interfaces\ConfigInterface;
use NeuFW\Logger\Logger;
use Psr\Log\LoggerInterface;
use DateInvalidTimeZoneException;

/**
 * LoggerFactory
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Container/Factory/LoggerFactory
 *
 */
class LoggerFactory {
    /**
     * LoggerFactory::create()
     *
     * Initiate the Logger object for ContainerFactory
     *
     * @access      public
     *
     * @param       ConfigInterface     $config         Configuration object for log settings
     *
     * @throws      DateInvalidTimeZoneException
     *
     * @return      LoggerInterface
     */
    public static function create(ConfigInterface $config): LoggerInterface {
        // Set some necessities for the factory
        $rootPath = $config->get('app.root_path');

        // Return the logger object
        return new Logger(
            $config->get('logs.directory', $rootPath . '/logs'),
            $config->get('logs.channel', 'debug'),
            $config->get('date.timezone', 'America/New_York')
        );
    }
}