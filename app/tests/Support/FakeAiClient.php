<?php

namespace Tests\Support;

use App\Services\AI\AiContext;
use App\Services\AI\AiResponse;
use App\Services\AI\Contracts\AiClient;

class FakeAiClient implements AiClient
{
    /** @var array<int, AiResponse> */
    public array $responses = [];

    /** @var array<int, AiContext> */
    public array $calls = [];

    public ?AiResponse $defaultResponse = null;

    public string $providerName = 'fake-ai';

    public ?\Throwable $throwOnNextCall = null;

    public function name(): string
    {
        return $this->providerName;
    }

    public function interpret(AiContext $context): AiResponse
    {
        $this->calls[] = $context;

        if ($this->throwOnNextCall !== null) {
            $throwable = $this->throwOnNextCall;
            $this->throwOnNextCall = null;
            throw $throwable;
        }

        if ($this->responses === []) {
            return $this->defaultResponse ?? AiResponse::ok(
                json_encode(['intent' => 'unclear']),
                ['intent' => 'unclear'],
            );
        }

        return array_shift($this->responses);
    }

    public function queueResponse(AiResponse $response): self
    {
        $this->responses[] = $response;

        return $this;
    }
}
