<?php

namespace App\Enum;

enum Poste: string
{
    case GARDIEN = 'GARDIEN';
    case DEFENSEUR = 'DEFENSEUR';
    case MILIEU = 'MILIEU';
    case ATTAQUANT = 'ATTAQUANT';

    public function libelle(): string
    {
        return match ($this) {
            self::GARDIEN => 'Gardien',
            self::DEFENSEUR => 'Défenseur',
            self::MILIEU => 'Milieu',
            self::ATTAQUANT => 'Attaquant',
        };
    }

    /** Abréviation affichée sur les cartes et les listes compactes */
    public function abreviation(): string
    {
        return match ($this) {
            self::GARDIEN => 'GB',
            self::DEFENSEUR => 'DEF',
            self::MILIEU => 'MIL',
            self::ATTAQUANT => 'ATT',
        };
    }
}
