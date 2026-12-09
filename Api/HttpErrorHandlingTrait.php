<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Api;

use Symfony\AI\Platform\Exception\AuthenticationException;
use Symfony\AI\Platform\Exception\RuntimeException;
use Symfony\AI\Platform\Result\HttpStatusErrorHandlingTrait;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * @internal
 */
trait HttpErrorHandlingTrait
{
    use HttpStatusErrorHandlingTrait;

    private function assertSuccessful(ResponseInterface $response): void
    {
        $status = $response->getStatusCode();

        if ($status < 400) {
            return;
        }

        if (403 === $status) {
            throw new AuthenticationException($this->extractErrorMessage($response) ?? 'Forbidden');
        }

        // Here 404 is about an agent or a run, not about a model.
        if (404 !== $status) {
            $this->throwOnHttpError($response);
        }

        throw new RuntimeException(\sprintf('Cursor API returned HTTP %d: "%s"', $status, $this->extractErrorMessage($response) ?? 'no error message'));
    }
}
