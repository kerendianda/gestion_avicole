<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Transaction;
use App\Form\TransactionType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

final class TransactionController extends AbstractController
{
    #[Route('/transaction', name: 'app_transaction')]
    public function index(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException('Utilisateur non connecté');
        }

        // Récupération des transactions de l'entreprise pour l'historique
        $transactions = $em->getRepository(Transaction::class)->findBy([
            'company' => $user->getCompany()
        ]);

        return $this->render('transaction/index.html.twig', [
            'transactions' => $transactions,
        ]);
    }

    #[Route('/transaction/new', name: 'app_transaction_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $transaction = new Transaction();
        $form = $this->createForm(TransactionType::class, $transaction);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->getUser();
            
            // 🔒 SÉCURITÉ : On dit explicitement à VS Code que $user est ton Entité User
            if (!$user instanceof \App\Entity\User) {
                throw $this->createAccessDeniedException('Utilisateur non connecté');
            }

            $company = $user->getCompany();
            
            if (!$company) {
                $this->addFlash('error', '⚠️ Compte non lié à une entreprise.');
                return $this->redirectToRoute('app_dashboard');
            }

            $type = strtoupper($transaction->getType());
            $amountRequested = $transaction->getAmount();

            // Si c'est une dépense ou un retrait, on va calculer l'état de l'enveloppe ciblée
            if ($type !== 'RECETTE') {
                $allTransactions = $em->getRepository(Transaction::class)->findBy(['company' => $company]);
                
                $availableFonctionnement = 0;
                $availableEpargne = 0;
                $availableRevenu = 0;

                foreach ($allTransactions as $t) {
                    $tType = strtoupper($t->getType());
                    $tAmount = $t->getAmount();

                    if ($tType === 'RECETTE') {
                        $availableFonctionnement += $tAmount * 0.50;
                        $availableEpargne += $tAmount * 0.30;
                        $availableRevenu += $tAmount * 0.20;
                    } elseif ($tType === 'DEPENSE_FONCTIONNEMENT') {
                        $availableFonctionnement -= $tAmount;
                    } elseif ($tType === 'DEPENSE_INVESTISSEMENT') {
                        $availableEpargne -= $tAmount;
                    } elseif ($tType === 'RETRAIT_PROPRIETAIRE') {
                        $availableRevenu -= $tAmount;
                    }
                }

                // Vérification au cas par cas
                if ($type === 'DEPENSE_FONCTIONNEMENT' && $amountRequested > $availableFonctionnement) {
                    $this->addFlash('error', "❌ Solde Fonctionnement insuffisant ! Dispo : " . number_format($availableFonctionnement, 0, ',', ' ') . " FCFA");
                    return $this->render('transaction/new.html.twig', ['form' => $form->createView()]);
                }
                
                if ($type === 'DEPENSE_INVESTISSEMENT' && $amountRequested > $availableEpargne) {
                    $this->addFlash('error', "❌ Budget Épargne/Investissement insuffisant pour ces travaux ! Dispo : " . number_format($availableEpargne, 0, ',', ' ') . " FCFA");
                    return $this->render('transaction/new.html.twig', ['form' => $form->createView()]);
                }

                if ($type === 'RETRAIT_PROPRIETAIRE' && $amountRequested > $availableRevenu) {
                    $this->addFlash('error', "❌ Votre enveloppe personnelle est insuffisante ! Dispo : " . number_format($availableRevenu, 0, ',', ' ') . " FCFA");
                    return $this->render('transaction/new.html.twig', ['form' => $form->createView()]);
                }
            }

            $transaction->setCompany($company);
            $transaction->setUser($user);
            $em->persist($transaction);
            $em->flush();

            $this->addFlash('success', 'Transaction enregistrée avec succès !');
            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('transaction/new.html.twig', ['form' => $form->createView()]);
    }
    #[Route('/transaction/{id}/edit', name: 'app_transaction_edit', methods: ['GET', 'POST'])]
public function edit(Request $request, Transaction $transaction, EntityManagerInterface $em): Response
{
    $user = $this->getUser();
    if (!$user instanceof \App\Entity\User || $transaction->getCompany() !== $user->getCompany()) {
        throw $this->createAccessDeniedException('Accès non autorisé.');
    }

    $form = $this->createForm(TransactionType::class, $transaction);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        // Le recalcul automatique global se fera sur le Dashboard à la lecture,
        // on a juste à mettre à jour les données de cette transaction.
        $em->flush();

        $this->addFlash('success', 'Transaction modifiée avec succès !');
        return $this->redirectToRoute('app_transaction');
    }

    return $this->render('transaction/edit.html.twig', [
        'form' => $form->createView(),
        'transaction' => $transaction,
    ]);
}
}