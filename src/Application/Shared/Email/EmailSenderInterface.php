<?php

declare(strict_types=1);

namespace App\Application\Shared\Email;

use App\Application\Shared\Email\DTO\EmailMessage;

interface EmailSenderInterface
{
    public function send(EmailMessage $message): void;
}
