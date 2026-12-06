<?php

namespace App\Enum;

enum RoleAffectation: string
{
    case PRINCIPAL = 'PRINCIPAL';
    case ADJOINT = 'ADJOINT';

    public function libelle(): string
    {
        return match ($this) {
            self::PRINCIPAL => 'Coach principal',
            self::ADJOINT => 'Coach adjoint',
        };
    }
}
