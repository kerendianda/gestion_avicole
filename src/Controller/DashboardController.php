<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Transaction;
use Doctrine\ORM\EntityManagerInterface;

final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(EntityManagerInterface $em): Response
    {
        // 🛑 BLOCAGE STRICT : Si l'utilisateur connecté est un ADMIN, 
        // on le redirige immédiatement vers son espace technique pour préserver la confidentialité.
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        $user = $this->getUser();

        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException('Utilisateur non connecté');
        }

        $company = $user->getCompany();

        $transactions = $em->getRepository(Transaction::class)
            ->findBy(['company' => $company]);

        $totalIncome = 0;
        $totalExpense = 0;

        // Initialisation de nos enveloppes virtuelles cumulées
        $partFonctionnement = 0;
        $partEpargne = 0;
        $partRevenuPersonnel = 0;

        foreach ($transactions as $t) {
            $type = strtoupper($t->getType());
            $amount = $t->getAmount();

            if ($type === 'RECETTE') {
                $totalIncome += $amount;
                // Chaque recette alimente proportionnellement les 3 enveloppes
                $partFonctionnement += $amount * 0.50;
                $partEpargne += $amount * 0.30;
                $partRevenuPersonnel += $amount * 0.20;

            } elseif ($type === 'DEPENSE_FONCTIONNEMENT') {
                $totalExpense += $amount;
                // Touche UNIQUEMENT au fonctionnement
                $partFonctionnement -= $amount;

            } elseif ($type === 'DEPENSE_INVESTISSEMENT') {
                $totalExpense += $amount;
                // Touche UNIQUEMENT à l'épargne/travaux
                $partEpargne -= $amount;

            } elseif ($type === 'RETRAIT_PROPRIETAIRE') {
                $totalExpense += $amount;
                // Touche UNIQUEMENT au revenu personnel
                $partRevenuPersonnel -= $amount;
            }
        }

        $balance = $totalIncome - $totalExpense;

        return $this->render('dashboard/index.html.twig', [
            'income' => $totalIncome,
            'expense' => $totalExpense,
            'balance' => $balance,
            'transactions' => $transactions,
            'part_fonctionnement' => $partFonctionnement,
            'part_epargne' => $partEpargne,
            'part_revenu_personnel' => $partRevenuPersonnel,
        ]);
    }
}