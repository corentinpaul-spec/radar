<?php

declare(strict_types=1);

namespace App\Exception;

final class NoAnnouncementChannelException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Aucun channel par défaut : déclarez-en un dans l\'onglet Channels.');
    }
}
