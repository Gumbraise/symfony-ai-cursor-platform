<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Tests;

use Gumbraise\AI\Platform\Bridge\Cursor\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Platform\Exception\InvalidArgumentException;
use Symfony\AI\Platform\Exception\ModelNotFoundException;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\AI\Platform\Result\Stream\Delta\TextDelta;
use Symfony\AI\Platform\Result\Stream\Delta\ThinkingDelta;
use Symfony\AI\Platform\TokenUsage\TokenUsageInterface;

/**
 * Runs the bridge against a fake CLI that prints events shaped like those of cursor-agent 2026.11.22.
 */
final class PlatformTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/cursor-bridge-test-'.bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory.'/*') ?: []);
        rmdir($this->directory);
    }

    public function testReturnsTheResultWithItsSessionAndUsage(): void
    {
        $result = $this->platform()->invoke('auto', 'Hi');

        $this->assertSame('Let me look.Done.', $result->asText());
        $this->assertSame('session-1', $result->getMetadata()->get('session_id'));

        $usage = $result->getMetadata()->get('token_usage');
        $this->assertInstanceOf(TokenUsageInterface::class, $usage);
        $this->assertSame(10, $usage->getPromptTokens());
        $this->assertSame(4, $usage->getCompletionTokens());
    }

    public function testStreamsEachTextOnce(): void
    {
        $result = $this->platform()->invoke('auto', 'Hi', ['stream' => true]);

        $text = [];
        $thinking = '';
        foreach ($result->asStream() as $delta) {
            if ($delta instanceof TextDelta) {
                $text[] = $delta->getText();
            } elseif ($delta instanceof ThinkingDelta) {
                $thinking .= $delta->getThinking();
            }
        }

        $this->assertSame(['Let me ', 'look.', 'Done.'], $text);
        $this->assertSame('Hmm', $thinking);
        $this->assertSame('session-1', $result->getMetadata()->get('session_id'));
        $this->assertInstanceOf(TokenUsageInterface::class, $result->getMetadata()->get('token_usage'));
    }

    public function testRunsInAskModeAndSendsTheConversationThroughStandardInput(): void
    {
        $this->platform()->invoke('composer-2.5', new MessageBag(
            Message::forSystem('Be brief.'),
            Message::ofUser('Hello'),
            Message::ofAssistant('Hi.'),
            Message::ofUser('Say "a & b" | c'),
        ))->asText();

        $this->assertSame(['-p', '--output-format', 'stream-json', '--stream-partial-output', '--trust', '--mode', 'ask', '--model', 'composer-2.5'], $this->arguments());
        $this->assertSame(
            "Instructions:\nBe brief.\n\nPrevious messages of this conversation:\nUser: Hello\nAssistant: Hi.\n\nSay \"a & b\" | c",
            file_get_contents($this->directory.'/stdin'),
        );
    }

    public function testResumesASessionWithoutResendingItsHistory(): void
    {
        $this->platform()->invoke('auto', new MessageBag(
            Message::ofUser('Hello'),
            Message::ofAssistant('Hi.'),
            Message::ofUser('Again'),
        ), ['session_id' => 'session-1'])->asText();

        $this->assertSame(['--resume', 'session-1'], \array_slice($this->arguments(), -2));
        $this->assertSame('Again', file_get_contents($this->directory.'/stdin'));
    }

    public function testReportsAnUnknownModel(): void
    {
        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('Cannot use this model');

        $this->platform()->invoke('unknown', 'Hi')->asText();
    }

    public function testReportsAFailureWhileStreaming(): void
    {
        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('Cannot use this model');

        iterator_to_array($this->platform()->invoke('unknown', 'Hi', ['stream' => true])->asStream());
    }

    public function testRejectsTools(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('tool calling');

        $this->platform()->invoke('auto', 'Hi', ['tools' => [['name' => 'clock']]]);
    }

    public function testRejectsArgumentsAShellCouldInterpret(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->platform()->invoke('auto', 'Hi', ['session_id' => 'a & calc']);
    }

    public function testRefusesAModeThatCouldEditFiles(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->platform()->invoke('auto', 'Hi', ['mode' => 'agent']);
    }

    private function platform(): PlatformInterface
    {
        $script = $this->directory.'/fake.php';
        file_put_contents($script, <<<'PHP'
            <?php
            $arguments = array_slice($argv, 1);
            file_put_contents(__DIR__.'/arguments', implode("\n", $arguments));
            file_put_contents(__DIR__.'/stdin', stream_get_contents(STDIN));

            if ('unknown' === $arguments[array_search('--model', $arguments) + 1]) {
                fwrite(STDERR, 'Cannot use this model: unknown.');
                exit(1);
            }

            $assistant = static fn (string $text, array $extra = []) => ['type' => 'assistant', 'message' => ['role' => 'assistant', 'content' => [['type' => 'text', 'text' => $text]]]] + $extra;

            foreach ([
                ['type' => 'system', 'subtype' => 'init'],
                ['type' => 'user'],
                ['type' => 'thinking', 'subtype' => 'delta', 'text' => 'Hmm', 'timestamp_ms' => 1],
                ['type' => 'thinking', 'subtype' => 'completed', 'timestamp_ms' => 2],
                $assistant('Let me ', ['timestamp_ms' => 3]),
                $assistant('look.', ['timestamp_ms' => 4]),
                $assistant('Let me look.', ['timestamp_ms' => 5, 'model_call_id' => 'call']),
                ['type' => 'tool_call', 'subtype' => 'started'],
                $assistant('Done.', ['timestamp_ms' => 6]),
                $assistant('Done.'),
                ['type' => 'result', 'subtype' => 'success', 'is_error' => false, 'result' => 'Let me look.Done.', 'session_id' => 'session-1', 'usage' => ['inputTokens' => 10, 'outputTokens' => 4]],
            ] as $event) {
                echo json_encode($event), "\n";
            }
            PHP);

        if ('\\' === \DIRECTORY_SEPARATOR) {
            $binary = $this->directory.'/fake.cmd';
            file_put_contents($binary, \sprintf("@\"%s\" \"%s\" %%*\r\n", \PHP_BINARY, $script));
        } else {
            $binary = $this->directory.'/fake';
            file_put_contents($binary, \sprintf("#!/bin/sh\nexec '%s' '%s' \"\$@\"\n", \PHP_BINARY, $script));
            chmod($binary, 0700);
        }

        return Factory::createPlatform(cliBinary: $binary, workspace: $this->directory);
    }

    /**
     * @return list<string>
     */
    private function arguments(): array
    {
        return explode("\n", (string) file_get_contents($this->directory.'/arguments'));
    }
}
