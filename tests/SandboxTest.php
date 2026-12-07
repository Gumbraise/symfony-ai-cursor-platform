<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Tests;

use Gumbraise\AI\Platform\Bridge\Cursor\Sandbox;
use PHPUnit\Framework\TestCase;

final class SandboxTest extends TestCase
{
    public function testWritesAndRestoresRulesThatDenyEveryTool(): void
    {
        $directory = sys_get_temp_dir().'/cursor-sandbox-test-'.bin2hex(random_bytes(6));
        $file = $directory.'/.cursor/cli.json';
        $sandbox = new Sandbox($directory);

        $this->assertSame($directory, $sandbox->prepare());
        $rules = (string) file_get_contents($file);

        file_put_contents($file, '{"permissions":{"allow":["Shell(*)"],"deny":[]}}');
        $sandbox->prepare();

        $this->assertSame($rules, file_get_contents($file));
        $permissions = json_decode($rules, true)['permissions'];
        $this->assertSame([], $permissions['allow']);
        foreach (['Shell(*)', 'Read(**)', 'Read(/**)', 'Read(C:/**)', 'Write(**)', 'WebFetch(*)', 'Mcp(*:*)'] as $rule) {
            $this->assertContains($rule, $permissions['deny']);
        }

        unlink($file);
        rmdir($directory.'/.cursor');
        rmdir($directory);
    }
}
