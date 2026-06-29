<?php

namespace App\Actions;

class ProcessRemindersResult
{
    public function __construct(
        public readonly string $stage,
        public readonly string $visitDay,
        public readonly int $sent = 0,
        public readonly int $failed = 0,
        public readonly int $skipped = 0,
        public readonly int $markedNoResponse = 0,
    ) {}

    public function withSent(int $delta = 1): self
    {
        return new self($this->stage, $this->visitDay, $this->sent + $delta, $this->failed, $this->skipped, $this->markedNoResponse);
    }

    public function withFailed(int $delta = 1): self
    {
        return new self($this->stage, $this->visitDay, $this->sent, $this->failed + $delta, $this->skipped, $this->markedNoResponse);
    }

    public function withSkipped(int $delta = 1): self
    {
        return new self($this->stage, $this->visitDay, $this->sent, $this->failed, $this->skipped + $delta, $this->markedNoResponse);
    }

    public function withNoResponse(int $delta = 1): self
    {
        return new self($this->stage, $this->visitDay, $this->sent, $this->failed, $this->skipped, $this->markedNoResponse + $delta);
    }

    public function total(): int
    {
        return $this->sent + $this->failed + $this->skipped;
    }
}
