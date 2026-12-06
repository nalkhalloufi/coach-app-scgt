<?php

namespace App\Enum;

enum MotifAbsence: string
{
    case MALADE = 'MALADE';
    case BLESSE = 'BLESSE';
    case ECOLE = 'ECOLE';
    case FAMILLE = 'FAMILLE';
    case AUTRE = 'AUTRE';

    public function libelle(): string
    {
        return match ($this) {
            self::MALADE => 'Malade',
            self::BLESSE => 'Blessé',
            self::ECOLE => 'École',
            self::FAMILLE => 'Famille',
            self::AUTRE => 'Autre',
        };
    }
}
