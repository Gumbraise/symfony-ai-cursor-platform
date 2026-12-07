<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor;

use Symfony\AI\Platform\Platform;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Registers the "ai.platform.cursor" service, usable on its own or by the AI Bundle.
 */
final class CursorBundle extends AbstractBundle
{
    protected string $extensionAlias = 'cursor';

    public function getPath(): string
    {
        // The class sits at the package root: the default would be the parent directory.
        return __DIR__;
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('api_key')->info('Uses the Cloud Agents API. Empty uses the local CLI.')->defaultNull()->end()
                ->scalarNode('binary')->info('Path of the cursor-agent executable.')->defaultNull()->end()
                ->scalarNode('workspace')->info('Directory the CLI may work in. Null denies every tool.')->defaultNull()->end()
                ->floatNode('timeout')->defaultValue(300)->end()
                ->arrayNode('environment')->scalarPrototype()->end()->useAttributeAsKey('name')->normalizeKeys(false)->end()
            ->end()
        ;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->register('ai.platform.model_catalog.cursor', ModelCatalog::class);

        $builder->register('ai.platform.cursor', Platform::class)
            ->setFactory([Factory::class, 'createPlatform'])
            ->setLazy(true)
            ->addTag('proxy', ['interface' => PlatformInterface::class])
            ->addTag('ai.platform', ['name' => 'cursor'])
            ->addTag('monolog.logger', ['channel' => 'ai'])
            ->setArguments([
                $config['api_key'],
                $config['binary'],
                $config['workspace'],
                $config['timeout'],
                $config['environment'],
                new Reference('ai.platform.model_catalog.cursor'),
                null,
                new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE),
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
                'cursor',
                null,
                new Reference('http_client', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]);

        $builder->registerAliasForArgument('ai.platform.cursor', PlatformInterface::class, 'cursor');
    }
}
