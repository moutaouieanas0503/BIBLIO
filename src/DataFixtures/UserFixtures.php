<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // ADMIN
        $admin = new User();
        $admin->setEmail('admin@emsi.ma');
        $admin->setNom('Admin');
        $admin->setPrenom('Bibliotheque');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, 'admin123')
        );
        $manager->persist($admin);

        // ETUDIANT
        $etudiant = new User();
        $etudiant->setEmail('etudiant@emsi.ma');
        $etudiant->setNom('Etudiant');
        $etudiant->setPrenom('Test');
        $etudiant->setFiliere('Informatique');
        $etudiant->setRoles(['ROLE_ETUDIANT']);
        $etudiant->setPassword(
            $this->passwordHasher->hashPassword($etudiant, 'etudiant123')
        );
        $manager->persist($etudiant);

        $manager->flush();
    }
}
