<?php
declare(strict_types=1);

namespace NeuFW\Container;

use DI\ContainerBuilder;
use Exception;
use NeuFW\Config\Interfaces\ConfigInterface;
use NeuFW\Container\Factory\ConfigFactory;
use NeuFW\Container\Factory\TwigFactory;
use Psr\Container\ContainerInterface;
use Twig\Environment;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseFactoryInterface;
use NeuFW\Container\Factory\LoggerFactory;
use Psr\Log\LoggerInterface;
use NeuFW\Logger\Logger;
use function DI\factory;
use function DI\create;
use function DI\get;

/**
 * ContainerFactory
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Container/ContainerFactory
 *
 */
class ContainerFactory {
    /**
     * ContainerFactory::create()
     *
     * Create the core container factory for overall application dependencies
     *
     * @access      public
     *
     * @param       string      $rootPath         The rootpath of the overall application
     *
     * @throws      Exception
     *
     * @return      ContainerInterface
     */
    public static function create(string $rootPath): ContainerInterface {
        $logger = new Logger($rootPath . '/logs');
        $config = ConfigFactory::create($rootPath, $logger);
        $builder = new ContainerBuilder();

        $env = strtolower((string)$config->get('app.env'));
        if (in_array($env, ['prod', 'production'], true) === true) {
            $builder->enableCompilation($rootPath . '/cache/di');
        }

        $builder->addDefinitions([
            'app.root_path' => $rootPath,
            ConfigInterface::class => factory([ConfigFactory::class, 'create']),
            LoggerInterface::class => factory([LoggerFactory::class, 'create']),
            Environment::class => factory([TwigFactory::class, 'create']),
            Psr17Factory::class => create(Psr17Factory::class),
            ResponseFactoryInterface::class => get(Psr17Factory::class)
        ]);

        $container = $builder->build();

        $container->set(LoggerInterface::class, $logger);
        $container->set(ConfigInterface::class, $config);

        return $container;
    }
}