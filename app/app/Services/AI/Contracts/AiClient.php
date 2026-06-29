<?php

namespace App\Services\AI\Contracts;

use App\Services\AI\AiContext;
use App\Services\AI\AiResponse;

interface AiClient
{
    public function interpret(AiContext $context): AiResponse;

    public function name(): string;
}
