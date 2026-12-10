<?php

declare(strict_types=1);

namespace App\Router;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class Path
{
    public function __construct(public string $path)
    {
    }
}
