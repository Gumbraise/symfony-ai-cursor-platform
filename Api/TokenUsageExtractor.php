<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Api;

use Gumbraise\AI\Platform\Bridge\Cursor\TokenUsageExtractor as CliTokenUsageExtractor;
use Symfony\AI\Platform\Result\RawResultInterface;
use Symfony\AI\Platform\TokenUsage\TokenUsageExtractorInterface;
use Symfony\AI\Platform\TokenUsage\TokenUsageInterface;

/**
 * The API reports the usage of a run on a separate endpoint.
 */
final class TokenUsageExtractor implements TokenUsageExtractorInterface
{
    public function extract(RawResultInterface $rawResult, array $options = []): ?TokenUsageInterface
    {
        // When streaming, the usage is yielded at the end of the stream.
        if (($options['stream'] ?? false) || !$rawResult instanceof RawApiResult) {
            return null;
        }

        $usage = $rawResult->getUsage();

        return [] === $usage ? null : CliTokenUsageExtractor::fromUsage($usage);
    }
}
