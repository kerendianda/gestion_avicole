<?php

namespace App\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:clear-transactions',
    description: 'Supprime toutes les transactions de la base de données',
)]
class ClearTransactionsCommand extends Command
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // Remplace 'Transaction' par le nom exact de ton entité si besoin (ex: Mouvement, Flux...)
        $connection = $this->entityManager->getConnection();
        $platform   = $connection->getDatabasePlatform();
        
        // Commande SQL pour vider la table (on désactive temporairement les clés étrangères)
        $connection->executeStatement($platform->getDummySelectSQL());
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0;');
        $connection->executeStatement('TRUNCATE TABLE transaction;'); // Vérifie le nom de ta table SQL
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1;');

        $io->success('Toutes les transactions ont été supprimées avec succès !');

        return Command::SUCCESS;
    }
}