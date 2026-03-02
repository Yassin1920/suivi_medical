<?php

namespace App\Controller;

use App\Entity\ContactMessage;
use App\Security\LoginFormAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Security controller for handling login and logout.
 * 
 * This controller provides:
 * - Homepage (public)
 * - Login page (GET)
 * - Login form processing (POST via authenticator)
 * - Logout (handled by Symfony security)
 */ 
class SecurityController extends AbstractController
{
    /**
     * Display the public homepage.
     * Redirects authenticated users to their dashboard.
     * 
     * @return Response Homepage or redirect to dashboard
     */
    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        $user = $this->getUser();
        
        if ($user instanceof \App\Entity\User) {
            // Redirect based on user role
            if (in_array('ROLE_ADMIN', $user->getRoles())) {
                return $this->redirectToRoute('app_admin_dashboard');
            }
            if (in_array('ROLE_MEDECIN', $user->getRoles())) {
                return $this->redirectToRoute('app_medecin_dashboard');
            }
            if ($this->hasSecretaireAccess($user->getRoles())) {
                return $this->redirectToRoute('app_secretaire_dashboard');
            }
            if (in_array('ROLE_PATIENT', $user->getRoles())) {
                return $this->redirectToRoute('app_patient_dashboard');
            }
        }
        
        return $this->render('homepage.html.twig');
    }

    /**
     * Display and process contact page form.
     */
    #[Route('/contact', name: 'app_contact')]
    public function contact(Request $request, EntityManagerInterface $entityManager): Response
    {
        $formData = [
            'full_name' => '',
            'phone' => '',
            'message' => '',
        ];

        $errors = [];

        if ($request->isMethod('POST')) {
            $fullName = trim((string) $request->request->get('full_name'));
            $phone = trim((string) $request->request->get('phone'));
            $message = trim((string) $request->request->get('message'));

            $formData = [
                'full_name' => $fullName,
                'phone' => $phone,
                'message' => $message,
            ];

            if ($fullName === '') {
                $errors['full_name'] = 'Le nom complet est obligatoire.';
            } elseif (mb_strlen($fullName) < 4 || mb_strlen($fullName) > 150) {
                $errors['full_name'] = 'Le nom complet doit contenir entre 4 et 150 caractères.';
            } elseif (!preg_match('/^[\p{L}\s\-\']+$/u', $fullName)) {
                $errors['full_name'] = 'Le nom complet ne doit contenir que des lettres, espaces, tirets et apostrophes.';
            }

            if ($phone === '') {
                $errors['phone'] = 'Le numéro de téléphone est obligatoire.';
            } elseif (!preg_match('/^(\+216|00216)?[0-9\s\-]{8,15}$/', $phone)) {
                $errors['phone'] = 'Veuillez saisir un numéro de téléphone valide (ex: +216 98 123 456).';
            }

            if ($message === '') {
                $errors['message'] = 'Le message est obligatoire.';
            } elseif (mb_strlen($message) < 10 || mb_strlen($message) > 500) {
                $errors['message'] = 'Le message doit contenir entre 10 et 500 caractères.';
            }

            if ($errors === []) {
                try {
                    $contactMessage = new ContactMessage();
                    $contactMessage
                        ->setFullName($fullName)
                        ->setPhone($phone)
                        ->setMessage($message);

                    $entityManager->persist($contactMessage);
                    $entityManager->flush();

                    $this->addFlash('success', 'Votre message a été envoyé avec succès. Notre équipe vous répondra rapidement.');

                    return $this->redirectToRoute('app_contact');
                } catch (\Throwable $exception) {
                    $this->addFlash('danger', 'Une erreur est survenue lors de l\'envoi du message. Veuillez réessayer.');

                    return $this->redirectToRoute('app_contact');
                }
            }

            $this->addFlash('danger', 'Veuillez corriger les champs en erreur puis réessayer.');
        }

        return $this->render('contact.html.twig', [
            'form_data' => $formData,
            'errors' => $errors,
        ]);
    }

    /**
     * Display opening hours page.
     */
    #[Route('/horaires', name: 'app_horaires')]
    public function horaires(): Response
    {
        return $this->render('horaires.html.twig');
    }

    /**
     * Display services page.
     */
    #[Route('/services', name: 'app_services')]
    public function services(): Response
    {
        return $this->render('services.html.twig');
    }

    /**
     * Display the login form.
     * Redirect authenticated users to their dashboard.
     * 
     * @param AuthenticationUtils $authenticationUtils Helper to get authentication errors
     * 
     * @return Response The login page rendered or redirect to dashboard
     */
    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // If user is already authenticated, redirect to their dashboard
        $user = $this->getUser();
        
        if ($user instanceof \App\Entity\User) {
            // Redirect based on user role
            if (in_array('ROLE_ADMIN', $user->getRoles())) {
                return $this->redirectToRoute('app_admin_dashboard');
            }
            if (in_array('ROLE_MEDECIN', $user->getRoles())) {
                return $this->redirectToRoute('app_medecin_dashboard');
            }
            if ($this->hasSecretaireAccess($user->getRoles())) {
                return $this->redirectToRoute('app_secretaire_dashboard');
            }
            if (in_array('ROLE_PATIENT', $user->getRoles())) {
                return $this->redirectToRoute('app_patient_dashboard');
            }
        }

        // Get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();

        // Last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    /**
     * Logout action.
     * 
     * This route is handled by Symfony's security system.
     * The actual logout is configured in security.yaml.
     * 
     * This method should never be executed - it's just for the route definition.
     */
    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        // This method will never be executed
        // Logout is handled by Symfony's security system
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    /**
     * @param string[] $roles
     */
    private function hasSecretaireAccess(array $roles): bool
    {
        return in_array('ROLE_SECRETAIRE', $roles, true)
            || in_array('ROLE_SECRETAIRE_MATIN', $roles, true)
            || in_array('ROLE_SECRETAIRE_NUIT', $roles, true)
            || in_array('ROLE_SECRETAIRE_TEMPSPLEIN', $roles, true);
    }
}
