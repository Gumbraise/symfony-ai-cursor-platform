<?php

namespace Gumbraise\AI\Platform\Bridge\Cursor\Exception;

use Symfony\AI\Platform\Exception\RuntimeException;

final class CliNotFoundException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The "cursor-agent" CLI binary was not found. Install the Cursor CLI or provide the path to the binary.');
    }
}
