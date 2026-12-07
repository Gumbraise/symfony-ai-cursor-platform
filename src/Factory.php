<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor;

use Gumbraise\AI\Platform\Bridge\Cursor\Contract\MessageBagNormalizer;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\AI\Platform\Contract;
use Symfony\AI\Platform\ModelCatalog\ModelCatalogInterface;
use Symfony\AI\Platform\ModelRouter\CatalogBasedModelRouter;
use Symfony\AI\Platform\ModelRouterInterface;
use Symfony\AI\Platform\Platform;
use Symfony\AI\Platform\Provider;
use Symfony\AI\Platform\ProviderInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class Factory
{
    /**
     * @param string|null           $apiKey      Cursor API key, null to use the session of "cursor-agent login"
     * @param string|null           $workspace   Directory the CLI may work in; null denies every tool
     * @param array<string, string> $environment
     * @param non-empty-string      $name
     */
    public static function createProvider(
        #[\SensitiveParameter]
        ?string $apiKey = null,
        ?string $cliBinary = null,
        ?string $workspace = null,
        ?float $timeout = 300,
        array $environment = [],
        ModelCatalogInterface $modelCatalog = new ModelCatalog(),
        ?Contract $contract = null,
        ?EventDispatcherInterface $eventDispatcher = null,
        LoggerInterface $logger = new NullLogger(),
        string $name = 'cursor',
    ): ProviderInterface {
        return new Provider(
            $name,
            [new ModelClient($apiKey, $cliBinary, $workspace, $timeout, $environment, $logger)],
            [new ResultConverter()],
            $modelCatalog,
            $contract ?? Contract::create([new MessageBagNormalizer()]),
            $eventDispatcher,
        );
    }

    /**
     * @param string|null           $apiKey      Cursor API key, null to use the session of "cursor-agent login"
     * @param string|null           $workspace   Directory the CLI may work in; null denies every tool
     * @param array<string, string> $environment
     * @param non-empty-string      $name
     */
    public static function createPlatform(
        #[\SensitiveParameter]
        ?string $apiKey = null,
        ?string $cliBinary = null,
        ?string $workspace = null,
        ?float $timeout = 300,
        array $environment = [],
        ModelCatalogInterface $modelCatalog = new ModelCatalog(),
        ?Contract $contract = null,
        ?EventDispatcherInterface $eventDispatcher = null,
        LoggerInterface $logger = new NullLogger(),
        string $name = 'cursor',
        ?ModelRouterInterface $modelRouter = null,
    ): Platform {
        return new Platform(
            [self::createProvider($apiKey, $cliBinary, $workspace, $timeout, $environment, $modelCatalog, $contract, $eventDispatcher, $logger, $name)],
            $modelRouter ?? new CatalogBasedModelRouter(),
            $eventDispatcher,
        );
    }
}
