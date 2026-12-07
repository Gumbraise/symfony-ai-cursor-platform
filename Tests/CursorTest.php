<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Tests;

use Gumbraise\AI\Platform\Bridge\Cursor\Cursor;
use PHPUnit\Framework\TestCase;

final class CursorTest extends TestCase
{
    public function testItCreatesCursorWithDefaults()
    {
        $model = new Cursor('auto');

        $this->assertSame('auto', $model->getName());
        $this->assertSame([], $model->getCapabilities());
        $this->assertSame([], $model->getOptions());
    }
}
