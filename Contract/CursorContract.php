<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Contract;

use Symfony\AI\Platform\Contract;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class CursorContract extends Contract
{
    /**
     * @param NormalizerInterface[] $normalizers
     */
    public static function create(array $normalizers = []): Contract
    {
        return parent::create([
            new MessageBagNormalizer(),
            ...$normalizers,
        ]);
    }
}
