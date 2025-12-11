<?php

declare(strict_types=1);

class CacheKey
{
    private string $pool;
    private array $attributes;

    public function __construct(
        string $pool,
        array $attributes
    ) {
        $this->pool = $pool;
        $this->attributes = $attributes;
    }

    public function getPool(): string
    {
        return $this->pool;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }
}
