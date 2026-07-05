<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\User;
use App\Entity\Transaction;
use Doctrine\ORM\EntityManagerInterface;

class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard')]
    public function index(EntityManagerInterface $em): Response
    {
        // 1. Compter le nombre total d'utilisateurs sur la plateforme
        $totalUsers = $em->getRepository(User::class)->count([]);

        // 2. Compter le nombre total de mouvements enregistrés (toutes entreprises confondues)
        // On compte juste les lignes, on ne regarde pas les montants !
        $totalTransactionsSaved = $em->getRepository(Transaction::class)->count([]);

        // 3. Récupérer le compte de l'éleveur pour voir sa situation (optionnel)
        $eleveur = $em->getRepository(User::class)->findOneBy(['email' => 'racha@gmail.com']);

        return $this->render('admin/index.html.twig', [
            'total_users' => $totalUsers,
            'total_transactions' => $totalTransactionsSaved,
            'eleveur' => $eleveur,
        ]);
    }
}