<?php

namespace App\Enum;

enum StatutPresence: string
{
    case PRESENT = 'PRESENT';
    case ABSENT = 'ABSENT';
    case JUSTIFIE = 'JUSTIFIE';

    public function libelle(): string
    {
        return match ($this) {
            self::PRESENT => 'Présent',
            self::ABSENT => 'Absent',
            self::JUSTIFIE => 'Justifié',
        };
    }

    /** Lettre affichée sur les boutons de saisie */
    public function lettre(): string
    {
        return match ($this) {
            self::PRESENT => 'P',
            self::ABSENT => 'A',
            self::JUSTIFIE => 'J',
        };
    }
}
