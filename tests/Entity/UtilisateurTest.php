<?php

namespace App\Tests\Entity;

use App\Entity\Utilisateur;
use PHPUnit\Framework\TestCase;

final class UtilisateurTest extends TestCase
{
    public function testToutUtilisateurEstCoach(): void
    {
        self::assertSame([Utilisateur::ROLE_COACH], (new Utilisateur())->getRoles());
    }

    public function testActiverEtRetirerLeRoleAdmin(): void
    {
        $utilisateur = (new Utilisateur())->setAdmin(true);
        self::assertTrue($utilisateur->isAdmin());
        self::assertContains(Utilisateur::ROLE_ADMIN, $utilisateur->getRoles());

        $utilisateur->setAdmin(false);
        self::assertFalse($utilisateur->isAdmin());
        self::assertSame([Utilisateur::ROLE_COACH], $utilisateur->getRoles());
    }

    public function testLEmailEstNormalise(): void
    {
        self::assertSame('coach@scgt.fr', (new Utilisateur())->setEmail('  Coach@SCGT.fr ')->getEmail());
    }
}
