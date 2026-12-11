<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Shared\Email\DTO;

use App\Application\Shared\Email\DTO\EmailAttachment;
use PHPUnit\Framework\TestCase;

final class EmailAttachmentTest extends TestCase
{
    public function testCreatesAttachment(): void
    {
        $attachment = new EmailAttachment(
            path: '/tmp/factura.pdf',
            filename: 'factura.pdf',
            contentType: 'application/pdf',
        );

        self::assertSame('/tmp/factura.pdf', $attachment->path);
        self::assertSame('factura.pdf', $attachment->filename);
        self::assertSame('application/pdf', $attachment->contentType);
    }

    public function testContentTypeCanBeNull(): void
    {
        $attachment = new EmailAttachment(
            path: '/tmp/documento',
            filename: 'documento',
        );

        self::assertNull($attachment->contentType);
    }
}
