<?php

namespace App\Tests\Security;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use App\Security\Voter\CategorieVoter;
use App\Security\Voter\EquipeVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

/**
 * Droits des coachs selon leurs affectations (données de démonstration).
 */
final class VoterTest extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testDroitsSurLesCategories(): void
    {
        self::assertTrue($this->peut('coach.u13@scgt.test', CategorieVoter::GERER, $this->equipe('U13', 'A')->getCategorie()));
        self::assertTrue($this->peut('adjoint.u13@scgt.test', CategorieVoter::GERER, $this->equipe('U13', 'A')->getCategorie()));
        self::assertFalse($this->peut('coach.u13@scgt.test', CategorieVoter::GERER, $this->equipe('U14', 'A')->getCategorie()));
        self::assertTrue($this->peut('admin@scgt.test', CategorieVoter::GERER, $this->equipe('U14', 'A')->getCategorie()));
    }

    public function testDroitsSurLesEquipes(): void
    {
        // Karim est affecté à U13A uniquement, Julie à U13B
        self::assertTrue($this->peut('coach.u13@scgt.test', EquipeVoter::GERER, $this->equipe('U13', 'A')));
        self::assertFalse($this->peut('coach.u13@scgt.test', EquipeVoter::GERER, $this->equipe('U13', 'B')));
        self::assertTrue($this->peut('adjoint.u13@scgt.test', EquipeVoter::GERER, $this->equipe('U13', 'B')));

        // Sophie est affectée à la catégorie U11 sans équipe : pas de gestion des matchs
        self::assertTrue($this->peut('coach.u11@scgt.test', CategorieVoter::GERER, $this->equipe('U11', 'A')->getCategorie()));
        self::assertFalse($this->peut('coach.u11@scgt.test', EquipeVoter::GERER, $this->equipe('U11', 'A')));

        self::assertTrue($this->peut('admin@scgt.test', EquipeVoter::GERER, $this->equipe('U11', 'B')));
    }

    private function peut(string $email, string $attribut, object $sujet): bool
    {
        $utilisateur = $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
        $token = new UsernamePasswordToken($utilisateur, 'main', $utilisateur->getRoles());

        return self::getContainer()->get(AccessDecisionManagerInterface::class)->decide($token, [$attribut], $sujet);
    }

    private function equipe(string $categorie, string $nom): Equipe
    {
        return $this->em->getRepository(Equipe::class)->createQueryBuilder('e')
            ->join('e.categorie', 'c')
            ->join('c.saison', 's')
            ->where('s.active = true')
            ->andWhere('c.nom = :categorie')
            ->andWhere('e.nom = :nom')
            ->setParameter('categorie', $categorie)
            ->setParameter('nom', $nom)
            ->getQuery()
            ->getSingleResult();
    }
}
