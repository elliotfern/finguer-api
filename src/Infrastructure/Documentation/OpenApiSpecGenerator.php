<?php

declare(strict_types=1);

namespace App\Infrastructure\Documentation;

use OpenApi\Builder;
use OpenApi\Builder\Result;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class OpenApiSpecGenerator
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {}

    public function generate(): Result
    {
        return (new Builder())
            ->addSource($this->projectDir.'/src')
            ->build();
    }
}
