<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor;

use Symfony\AI\Platform\Capability;
use Symfony\AI\Platform\Exception\InvalidArgumentException;
use Symfony\AI\Platform\Exception\ModelNotFoundException;
use Symfony\AI\Platform\Model;
use Symfony\AI\Platform\ModelCatalog\AbstractModelCatalog;

/**
 * The available models depend on the Cursor account and change often, so any name is accepted:
 * the CLI rejects the ones it does not know.
 */
final class ModelCatalog extends AbstractModelCatalog
{
    private const CAPABILITIES = [
        Capability::INPUT_MESSAGES,
        Capability::INPUT_TEXT,
        Capability::OUTPUT_TEXT,
        Capability::OUTPUT_STREAMING,
        Capability::THINKING,
    ];

    /**
     * @param array<string, array{class: class-string, capabilities: list<Capability>}> $additionalModels
     */
    public function __construct(array $additionalModels = [])
    {
        $model = ['class' => Cursor::class, 'capabilities' => self::CAPABILITIES];

        $this->models = array_merge(['auto' => $model, 'composer-2.5' => $model], $additionalModels);
    }

    public function getModel(string $modelName): Model
    {
        try {
            return parent::getModel($modelName);
        } catch (ModelNotFoundException) {
            $parsed = $this->parseModelName($modelName);

            if ('' === $parsed['name']) {
                throw new InvalidArgumentException('Model name cannot be empty.');
            }

            return new Cursor($parsed['name'], self::CAPABILITIES, $parsed['options']);
        }
    }
}
