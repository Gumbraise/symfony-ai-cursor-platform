<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Tests;

use Gumbraise\AI\Platform\Bridge\Cursor\CursorBundle;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class CursorBundleTest extends TestCase
{
    public function testItsPathIsThePackageRoot(): void
    {
        $this->assertSame(\dirname(__DIR__), (new CursorBundle())->getPath());
    }

    public function testRegistersThePlatformWithoutAnyConfiguration(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());

        $extension = (new CursorBundle())->getContainerExtension();
        $this->assertNotNull($extension);
        $extension->load([[]], $container);

        $this->assertSame([['name' => 'cursor']], $container->getDefinition('ai.platform.cursor')->getTag('ai.platform'));

        $container->getDefinition('ai.platform.cursor')->setPublic(true);
        $container->compile();

        $platform = $container->get('ai.platform.cursor');
        $this->assertInstanceOf(PlatformInterface::class, $platform);
        $this->assertArrayHasKey('auto', $platform->getModelCatalog()->getModels());
    }
}
