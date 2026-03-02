<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur pour le tableau de bord patient.
 */
#[Route('/patient', name: 'app_patient_')]
#[IsGranted('ROLE_PATIENT')]
class PatientController extends AbstractController
{
    /**
     * Tableau de bord patient.
     */
    #[Route('/dashboard', name: 'dashboard')]
    public function index(): Response
    {
        // Récupérer l'utilisateur connecté
        $user = $this->getUser();

        return $this->render('patient/dashboard.html.twig', [
            'user' => $user,
        ]);
    }
}
