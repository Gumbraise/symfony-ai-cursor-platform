<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Tests;

use Gumbraise\AI\Platform\Bridge\Cursor\Cursor;
use Gumbraise\AI\Platform\Bridge\Cursor\ModelCatalog;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Platform\Capability;

final class ModelCatalogTest extends TestCase
{
    #[TestWith(['auto'])]
    #[TestWith(['gpt-5.3-codex-low'])]
    public function testAcceptsListedAndUnlistedModels(string $name)
    {
        $model = (new ModelCatalog())->getModel($name);

        $this->assertInstanceOf(Cursor::class, $model);
        $this->assertSame($name, $model->getName());
        $this->assertTrue($model->supports(Capability::OUTPUT_STREAMING));
    }
}
