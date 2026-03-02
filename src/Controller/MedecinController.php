<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur pour le tableau de bord médecin.
 */
#[Route('/medecin', name: 'app_medecin_')]
#[IsGranted('ROLE_MEDECIN')]
class MedecinController extends AbstractController
{
    /**
     * Tableau de bord médecin.
     */
    #[Route('/dashboard', name: 'dashboard')]
    public function index(): Response
    {
        // Récupérer l'utilisateur connecté
        $user = $this->getUser();

        return $this->render('medecin/dashboard.html.twig', [
            'user' => $user,
        ]);
    }
}
