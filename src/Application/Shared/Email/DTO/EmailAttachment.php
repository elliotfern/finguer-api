<?php

declare(strict_types=1);

namespace App\Application\Shared\Email\DTO;

final readonly class EmailAttachment
{
    public function __construct(
        public string $path,
        public string $filename,
        public ?string $contentType = null,
    ) {}
}
