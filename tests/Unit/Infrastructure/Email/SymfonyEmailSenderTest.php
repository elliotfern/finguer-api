<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Email;

use App\Application\Shared\Email\DTO\EmailAttachment;
use App\Application\Shared\Email\DTO\EmailMessage;
use App\Domain\Shared\ValueObjects\Email;
use App\Infrastructure\Email\SymfonyEmailSender;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email as SymfonyEmail;

final class SymfonyEmailSenderTest extends TestCase
{
    public function testSendsEmailWithBccAndAttachment(): void
    {
        $attachmentPath = tempnam(sys_get_temp_dir(), 'finguer-email-');

        self::assertNotFalse($attachmentPath);

        try {
            file_put_contents($attachmentPath, 'PDF test content');

            $mailer = $this->createMock(MailerInterface::class);

            $mailer
                ->expects(self::once())
                ->method('send')
                ->with(self::callback(
                    static function (object $message): bool {
                        self::assertInstanceOf(SymfonyEmail::class, $message);

                        self::assertSame(
                            'web@finguer.com',
                            $message->getFrom()[0]->getAddress(),
                        );

                        self::assertSame(
                            'Finguer.com',
                            $message->getFrom()[0]->getName(),
                        );

                        self::assertSame(
                            'cliente@example.com',
                            $message->getTo()[0]->getAddress(),
                        );

                        self::assertSame(
                            'Cliente',
                            $message->getTo()[0]->getName(),
                        );

                        self::assertSame(
                            'Confirmación de reserva',
                            $message->getSubject(),
                        );

                        self::assertSame(
                            '<h1>Reserva confirmada</h1>',
                            $message->getHtmlBody(),
                        );

                        self::assertSame(
                            'Reserva confirmada',
                            $message->getTextBody(),
                        );

                        self::assertSame(
                            [
                                'hello@finguer.com',
                                'elliot@hispantic.com',
                            ],
                            array_map(
                                static fn ($address): string => $address->getAddress(),
                                $message->getBcc(),
                            ),
                        );

                        self::assertCount(1, $message->getAttachments());

                        self::assertSame(
                            'factura.pdf',
                            $message->getAttachments()[0]->getFilename(),
                        );

                        return true;
                    },
                ));

            $sender = new SymfonyEmailSender(
                mailer: $mailer,
                fromEmail: 'web@finguer.com',
                fromName: 'Finguer.com',
            );

            $sender->send(new EmailMessage(
                to: Email::fromString('cliente@example.com'),
                toName: 'Cliente',
                subject: 'Confirmación de reserva',
                htmlBody: '<h1>Reserva confirmada</h1>',
                textBody: 'Reserva confirmada',
                bcc: [
                    Email::fromString('hello@finguer.com'),
                    Email::fromString('elliot@hispantic.com'),
                ],
                attachments: [
                    new EmailAttachment(
                        path: $attachmentPath,
                        filename: 'factura.pdf',
                        contentType: 'application/pdf',
                    ),
                ],
            ));
        } finally {
            if (file_exists($attachmentPath)) {
                unlink($attachmentPath);
            }
        }
    }

    public function testPropagatesMailerException(): void
    {
        $mailer = $this->createMock(MailerInterface::class);

        $mailer
            ->expects(self::once())
            ->method('send')
            ->willThrowException(new \RuntimeException('SMTP unavailable'));

        $sender = new SymfonyEmailSender(
            mailer: $mailer,
            fromEmail: 'web@finguer.com',
            fromName: 'Finguer.com',
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('SMTP unavailable');

        $sender->send(new EmailMessage(
            to: Email::fromString('cliente@example.com'),
            toName: 'Cliente',
            subject: 'Prueba',
            htmlBody: '<p>Prueba</p>',
        ));
    }
}
