<?php

declare(strict_types=1);

namespace App\Exception;

final class InvalidWebhookUrlException extends \InvalidArgumentException
{
    public function __construct()
    {
        parent::__construct(
            'Adresse de webhook Google Chat attendue : https://chat.googleapis.com/v1/spaces/…/messages?key=…&token=…',
        );
    }
}
