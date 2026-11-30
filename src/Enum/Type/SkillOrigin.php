<?php

declare(strict_types=1);

namespace App\Enum\Type;

/** Qui a tranché si un lien est une skill : la décision d'un membre prime, l'IA ne la touche plus. */
enum SkillOrigin: string
{
    case Ai = 'ai';
    case Member = 'membre';
}
