<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        // 1. Si l'utilisateur est ADMIN, on l'envoie sur sa console
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_dashboard'); 
        }

        // 2. Si c'est un éleveur classique, on l'envoie sur son dashboard
        if ($this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_dashboard'); 
        }

        return $this->redirectToRoute('app_login');
    }
}