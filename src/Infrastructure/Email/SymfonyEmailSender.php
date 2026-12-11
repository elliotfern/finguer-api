<?php

declare(strict_types=1);

namespace App\Infrastructure\Email;

use App\Application\Shared\Email\DTO\EmailMessage;
use App\Application\Shared\Email\EmailSenderInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email as SymfonyEmail;

final readonly class SymfonyEmailSender implements EmailSenderInterface
{
    public function __construct(
        private MailerInterface $mailer,
        private string $fromEmail,
        private string $fromName,
    ) {}

    public function send(EmailMessage $message): void
    {
        $email = (new SymfonyEmail())
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to(new Address($message->to->value(), $message->toName))
            ->subject($message->subject)
            ->html($message->htmlBody);

        if (null !== $message->textBody) {
            $email->text($message->textBody);
        }

        foreach ($message->bcc as $bcc) {
            $email->addBcc(new Address($bcc->value()));
        }

        foreach ($message->attachments as $attachment) {
            $email->attachFromPath(
                $attachment->path,
                $attachment->filename,
                $attachment->contentType,
            );
        }

        $this->mailer->send($email);
    }
}
