<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Commande pour créer les utilisateurs de test avec des mots de passe correctement hashés.
 * 
 * Cette commande:
 * - Supprime les utilisateurs existants avec les mêmes emails
 * - Crée les utilisateurs admin, médecin et secrétaire
 * - Hash les mots de passe avec bcrypt via UserPasswordHasherInterface
 * 
 * Utilisation: php bin/console app:create-test-users
 */
#[AsCommand(
    name: 'app:create-test-users',
    description: 'Crée les utilisateurs de test pour MedCare Pro'
)]
class CreateTestUsersCommand extends Command
{
    // Nom de la route pour la page d'accueil
    private const HOME_ROUTE = 'app_home';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    /**
     * Configure la commande
     */
    protected function configure(): void
    {
        $this
            ->setHelp('Cette commande crée les utilisateurs de test pour MedCare Pro avec des mots de passe correctement hashés.');
    }

    /**
     * Exécute la commande
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Création des utilisateurs de test pour MedCare Pro');

        // Liste des utilisateurs à créer
        $usersData = [
            [
                'email' => 'admin@medcare.com',
                'password' => 'password123',
                'roles' => ['ROLE_ADMIN'],
                'nom' => 'Administrateur',
                'prenom' => 'Root',
            ],
            [
                'email' => 'doctor@medcare.com',
                'password' => 'password123',
                'roles' => ['ROLE_MEDECIN'],
                'nom' => 'Docteur',
                'prenom' => 'Jean',
            ],
            [
                'email' => 'secretaire@medcare.com',
                'password' => 'password123',
                'roles' => ['ROLE_SECRETAIRE'],
                'nom' => 'Secrétaire',
                'prenom' => 'Marie',
            ],
        ];

        $userRepository = $this->entityManager->getRepository(User::class);

        foreach ($usersData as $userData) {
            // Vérifier si l'utilisateur existe déjà
            $existingUser = $userRepository->findOneBy(['email' => $userData['email']]);

            if ($existingUser) {
                // Supprimer l'utilisateur existant pour le recréer avec le bon hash
                $io->note(sprintf('Suppression de l\'utilisateur existant: %s', $userData['email']));
                $this->entityManager->remove($existingUser);
                $this->entityManager->flush();
            }

            // Créer le nouvel utilisateur
            $user = new User();
            $user->setEmail($userData['email']);
            $user->setNom($userData['nom']);
            $user->setPrenom($userData['prenom']);
            $user->setRoles($userData['roles']);
            $user->setIsVerified(true);  // Compte vérifié
            $user->setIsActive(true);    // Compte actif
            $user->setTelephone('+216 00 000 000');

            // Hasher le mot de passe avec bcrypt
            $hashedPassword = $this->passwordHasher->hashPassword($user, $userData['password']);
            $user->setPassword($hashedPassword);

            // Persister l'utilisateur
            $this->entityManager->persist($user);

            $io->success(sprintf(
                'Utilisateur créé: %s (%s) - Rôle: %s',
                $userData['email'],
                $userData['password'],
                implode(', ', $userData['roles'])
            ));
        }

        // Flush final pour enregistrer tous les utilisateurs
        $this->entityManager->flush();

        $io->success('Tous les utilisateurs de test ont été créés avec succès!');
        $io->info('Comptes disponibles:');
        $io->info('  - admin@medcare.com / password123 (ROLE_ADMIN)');
        $io->info('  - doctor@medcare.com / password123 (ROLE_MEDECIN)');
        $io->info('  - secretaire@medcare.com / password123 (ROLE_SECRETAIRE)');

        return Command::SUCCESS;
    }
}
