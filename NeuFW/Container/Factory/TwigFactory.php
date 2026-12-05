<?php
declare(strict_types=1);

namespace NeuFW\Container\Factory;

use NeuFW\Config\Interfaces\ConfigInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;
use Twig\Extra\Intl\IntlExtension;

/**
 * TwigFactory
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Container/Factory/TwigFactory
 *
 */
class TwigFactory {
    /**
     * TwigFactory::create()
     *
     * Initiate the Twig object for ContainerFactory
     *
     * @access      public
     *
     * @param       ConfigInterface     $config         Configuration object for twig settings
     *
     * @return      Environment
     */
    public static function create(ConfigInterface $config): Environment {
        // Set some necessities for the factory
        $rootPath = $config->get('app.root_path');
        $isDebug = $config->get('app.debug', false);

        // Build the Twig environment object
        $twig = new Environment(new FilesystemLoader($rootPath . '/templates'), [
            'cache' => $isDebug ? false : $config->get('twig.cache'),
            'auto_reload' => $isDebug,
            'debug' => $isDebug,
        ]);

        // For commonly used twig features
        $twig->addExtension(new IntlExtension());

        // For accessing config details inside of twig templates
        $twig->addFunction(new TwigFunction('config', [$config, 'get']));

        return $twig;
    }
}