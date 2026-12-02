<?php

declare(strict_types=1);

use OpenApi\Rector\ComponentsHolderRector;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withSets([
        __DIR__.'/vendor/zircote/swagger-php/rector/set/classic-to-spec.php',
    ])
    ->withConfiguredRule(ComponentsHolderRector::class, [
        ComponentsHolderRector::ROUTE_ATTRIBUTES => [
            Symfony\Component\Routing\Attribute\Route::class,
        ],
    ]);
