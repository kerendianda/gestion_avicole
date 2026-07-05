<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:make-admin',
    description: 'Passe le compte adminracha@gmail.com en ROLE_ADMIN directement sur Aiven',
)]
class MakeAdminCommand extends Command
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // On cherche ton compte dans la base Aiven
        $user = $this->userRepository->findOneBy(['email' => 'adminracha@gmail.com']);

        if (!$user) {
            $io->error("L'utilisateur adminracha@gmail.com n'a pas été trouvé dans la base de données.");
            return Command::FAILURE;
        }

        // On lui attribue le rôle ADMIN
        $user->setRoles(['ROLE_ADMIN']);
        
        // On envoie la modification sur le cloud Aiven
        $this->entityManager->flush();

        $io->success("Succès ! Le compte adminracha@gmail.com est maintenant ROLE_ADMIN.");

        return Command::SUCCESS;
    }
}