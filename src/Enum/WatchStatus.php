<?php

namespace App\Enum;

/**
 * État d'un film dans la liste personnelle d'un membre.
 */
enum WatchStatus: string
{
    case ToWatch = 'to_watch';
    case Watched = 'watched';

    public function label(): string
    {
        return match ($this) {
            self::ToWatch => 'À voir',
            self::Watched => 'Déjà vu',
        };
    }
}
