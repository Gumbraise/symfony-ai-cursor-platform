<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor;

use Gumbraise\AI\Platform\Bridge\Cursor\Exception\CliNotFoundException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\AI\Platform\Exception\InvalidArgumentException;
use Symfony\AI\Platform\Model;
use Symfony\AI\Platform\ModelClientInterface;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

final class ModelClient implements ModelClientInterface
{
    /**
     * @param string|null           $workspace   Directory the CLI may work in, with the permissions it has there.
     *                                           Null (the default) uses a sandbox where every tool is denied.
     * @param array<string, string> $environment
     */
    public function __construct(
        #[\SensitiveParameter]
        private readonly ?string $apiKey = null,
        private readonly ?string $cliBinary = null,
        private readonly ?string $workspace = null,
        private readonly ?float $timeout = 300,
        private readonly array $environment = [],
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly Sandbox $sandbox = new Sandbox(),
    ) {
    }

    public function supports(Model $model): bool
    {
        return $model instanceof Cursor;
    }

    /**
     * Supported options: "session_id" to resume a conversation and "mode" ("ask", the default, or "plan").
     */
    public function request(Model $model, array|string $payload, array $options = []): RawProcessResult
    {
        if (!empty($options['tools'])) {
            throw new InvalidArgumentException('The Cursor CLI does not support tool calling.');
        }

        if (isset($options['response_format'])) {
            throw new InvalidArgumentException('The Cursor CLI does not support structured output.');
        }

        if (\is_string($payload)) {
            $payload = ['prompt' => $payload];
        }

        if (!\is_string($payload['prompt'] ?? null) || '' === $payload['prompt']) {
            throw new InvalidArgumentException('The Cursor CLI needs a non-empty prompt: pass a string or a MessageBag ending with a user message.');
        }

        $command = $this->buildCommand($model->getName(), $options);
        $cwd = $this->workspace ?? $this->sandbox->prepare();

        $environment = $this->environment;
        if (null !== $this->apiKey && '' !== $this->apiKey) {
            // Not passed as an argument, which other users of the machine could read.
            $environment['CURSOR_API_KEY'] = $this->apiKey;
        }

        $this->logger->info('Spawning Cursor CLI subprocess.', ['command' => implode(' ', $command), 'cwd' => $cwd]);

        // The prompt goes through standard input: it never reaches a shell.
        $process = new Process($command, $cwd, $environment, $this->buildInput($payload, $options), $this->timeout);
        $process->start();

        return new RawProcessResult($process);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return list<string>
     */
    private function buildCommand(string $model, array $options): array
    {
        $mode = $options['mode'] ?? 'ask';
        if (!\in_array($mode, ['ask', 'plan'], true)) {
            throw new InvalidArgumentException('The "mode" option must be "ask" or "plan".');
        }

        // Arguments can go through cmd.exe on Windows, so their characters are restricted.
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*(\[[A-Za-z0-9._=,-]*])?$/D', $model)) {
            throw new InvalidArgumentException(\sprintf('Invalid Cursor model name "%s".', $model));
        }

        $command = [$this->findBinary(), '-p', '--output-format', 'stream-json', '--stream-partial-output', '--trust', '--mode', $mode, '--model', $model];

        if (isset($options['session_id'])) {
            if (!\is_string($options['session_id']) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9-]*$/D', $options['session_id'])) {
                throw new InvalidArgumentException('Invalid "session_id" option.');
            }

            $command[] = '--resume';
            $command[] = $options['session_id'];
        }

        return $command;
    }

    /**
     * @param array<string|int, mixed> $payload
     * @param array<string, mixed>     $options
     */
    private function buildInput(array $payload, array $options): string
    {
        $parts = [];

        if ([] !== ($payload['instructions'] ?? [])) {
            $parts[] = "Instructions:\n".implode("\n", $payload['instructions']);
        }

        // A resumed session already holds its history.
        if (!isset($options['session_id']) && [] !== ($payload['history'] ?? [])) {
            $parts[] = "Previous messages of this conversation:\n".implode("\n", $payload['history']);
        }

        $parts[] = $payload['prompt'];

        return implode("\n\n", $parts);
    }

    private function findBinary(): string
    {
        $home = getenv('HOME') ?: getenv('USERPROFILE');

        return $this->cliBinary
            ?? (new ExecutableFinder())->find('cursor-agent', null, $home ? [$home.'/.local/bin'] : [])
            ?? throw new CliNotFoundException();
    }
}
