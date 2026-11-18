<?php

namespace App\Support\Launch;

final readonly class LaunchIssue
{
    public function __construct(
        public string $check,
        public string $message,
        public bool $blocking = true,
    ) {}
}
