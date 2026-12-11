<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Shared\Email\DTO;

use App\Application\Shared\Email\DTO\EmailAttachment;
use App\Application\Shared\Email\DTO\EmailMessage;
use App\Domain\Shared\ValueObjects\Email;
use PHPUnit\Framework\TestCase;

final class EmailMessageTest extends TestCase
{
    public function testCreatesMessageWithDefaultOptionalValues(): void
    {
        $message = new EmailMessage(
            to: Email::fromString('cliente@example.com'),
            toName: 'Cliente',
            subject: 'Confirmación',
            htmlBody: '<p>Reserva confirmada</p>',
        );

        self::assertSame('cliente@example.com', $message->to->value());
        self::assertSame('Cliente', $message->toName);
        self::assertSame('Confirmación', $message->subject);
        self::assertSame('<p>Reserva confirmada</p>', $message->htmlBody);
        self::assertNull($message->textBody);
        self::assertSame([], $message->bcc);
        self::assertSame([], $message->attachments);
    }

    public function testCreatesMessageWithBccAndAttachments(): void
    {
        $attachment = new EmailAttachment(
            path: '/tmp/factura.pdf',
            filename: 'factura.pdf',
            contentType: 'application/pdf',
        );

        $message = new EmailMessage(
            to: Email::fromString('cliente@example.com'),
            toName: 'Cliente',
            subject: 'Factura',
            htmlBody: '<p>Adjuntamos su factura</p>',
            textBody: 'Adjuntamos su factura',
            bcc: [
                Email::fromString('hello@finguer.com'),
                Email::fromString('elliot@hispantic.com'),
            ],
            attachments: [$attachment],
        );

        self::assertCount(2, $message->bcc);
        self::assertCount(1, $message->attachments);
        self::assertSame($attachment, $message->attachments[0]);
    }
}
