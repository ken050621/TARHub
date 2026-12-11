<?php

declare(strict_types=1);

namespace App\Router;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Route
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        public string $method,
        public string $path,
        public bool $auth = false,
        public array $roles = [],
        public bool $apiKey = false,
        public bool $csrf = false,
    ) {
    }
}
