<?php

namespace App\Services;

readonly class TaskTestRunResult
{
    private function __construct(
        public bool $passed,
        public ?string $error,
    ) {}

    public static function success(): self
    {
        return new self(true, null);
    }

    public static function failure(string $message): self
    {
        return new self(false, $message);
    }
}