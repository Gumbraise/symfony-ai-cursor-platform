<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Tests;

use Gumbraise\AI\Platform\Bridge\Cursor\Contract\CursorContract;
use Gumbraise\AI\Platform\Bridge\Cursor\Cursor;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Platform\Exception\InvalidArgumentException;
use Symfony\AI\Platform\Message\Content\ImageUrl;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;

final class MessageBagNormalizerTest extends TestCase
{
    public function testSplitsTheConversation()
    {
        $payload = CursorContract::create()->createRequestPayload(new Cursor('auto'), new MessageBag(
            Message::forSystem('Be brief.'),
            Message::ofUser('Hello'),
            Message::ofAssistant('Hi.'),
            Message::ofUser('Again'),
        ));

        $this->assertSame(['prompt' => 'Again', 'instructions' => ['Be brief.'], 'history' => ['User: Hello', 'Assistant: Hi.']], $payload);
    }

    public function testRejectsNonTextContent()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('only accepts text');

        CursorContract::create()->createRequestPayload(new Cursor('auto'), new MessageBag(
            Message::ofUser('Look', new ImageUrl('https://example.com/a.png')),
        ));
    }
}
