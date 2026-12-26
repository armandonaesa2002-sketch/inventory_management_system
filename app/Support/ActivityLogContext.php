<?php

namespace App\Support;

use Illuminate\Support\Str;

class ActivityLogContext
{
    private ?string $groupId = null;

    public function start(): string
    {
        $this->groupId = (string) Str::uuid();

        return $this->groupId;
    }

    public function current(): ?string
    {
        return $this->groupId;
    }

    public function end(): void
    {
        $this->groupId = null;
    }
}