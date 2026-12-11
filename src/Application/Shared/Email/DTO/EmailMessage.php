<?php

declare(strict_types=1);

namespace App\Application\Shared\Email\DTO;

use App\Domain\Shared\ValueObjects\Email;

final readonly class EmailMessage
{
    /**
     * @param list<Email>           $bcc
     * @param list<EmailAttachment> $attachments
     */
    public function __construct(
        public Email $to,
        public string $toName,
        public string $subject,
        public string $htmlBody,
        public ?string $textBody = null,
        public array $bcc = [],
        public array $attachments = [],
    ) {}
}
