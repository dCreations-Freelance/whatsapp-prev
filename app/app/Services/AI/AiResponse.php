<?php

namespace App\Services\AI;

class AiResponse
{
    /**
     * @param  array<string, mixed>|null  $parsed
     * @param  array<string, mixed>|null  $usage
     */
    public function __construct(
        public readonly ?string $rawContent,
        public readonly ?array $parsed,
        public readonly ?string $error = null,
        public readonly ?array $usage = null,
    ) {}

    public static function ok(?string $rawContent, ?array $parsed, ?array $usage = null): self
    {
        return new self($rawContent, $parsed, null, $usage);
    }

    public static function failure(string $error, ?string $rawContent = null): self
    {
        return new self($rawContent, null, $error, null);
    }

    public function isSuccessful(): bool
    {
        return $this->error === null;
    }
}
