<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Custom login form authenticator pour le système de gestion médicale.
 * 
 * Cet authenticateur gère l'authentification par formulaire de connexion.
 * Il valide les identifiants et crée la session utilisateur.
 * 
 * Fonctionnalités:
 * - Authentification email/mot de passe
 * - Protection CSRF
 * - Support "Se souvenir de moi"
 * - Redirection basée sur le rôle utilisateur
 * - Message flash en cas d'échec d'authentification
 */
class LoginFormAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    /**
     * Nom de la route de connexion
     */
    public const LOGIN_ROUTE = 'app_login';

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private EntityManagerInterface $entityManager,
        private RequestStack $requestStack,
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    /**
     * Récupère l'URL de connexion depuis la requête.
     * Cette méthode est appelée pour déterminer où rediriger les utilisateurs pour la connexion.
     */
    public function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }

    /**
     * Authentifie l'utilisateur avec les identifiants du formulaire de connexion.
     * 
     * Cette méthode est appelée lorsque l'utilisateur soumet le formulaire de connexion.
     * Elle valide l'email, le mot de passe et le token CSRF.
     */
    public function authenticate(Request $request): Passport
    {
        // Récupération des données du formulaire
        $email = $request->request->get('email', '');
        $password = $request->request->get('password', '');
        $csrfToken = $request->request->get('_csrf_token', '');

        // Stockage de l'email en session pour pré-remplir le formulaire
        $request->getSession()->set(Security::LAST_USERNAME, $email);

        // Création du passeport avec badges user, password credentials et CSRF
        // Le UserBadge charge simplement l'utilisateur sans vérifier le mot de passe
        // La vérification du mot de passe est faite par PasswordCredentials via Symfony
        $passport = new Passport(
            new UserBadge($email, function ($userIdentifier) {
                // Recherche de l'utilisateur par email
                $user = $this->entityManager
                    ->getRepository(User::class)
                    ->findOneBy(['email' => $userIdentifier]);

                if (!$user) {
                    // Lancer une exception si l'utilisateur n'existe pas
                    throw new CustomUserMessageAuthenticationException(
                        'Email ou mot de passe invalide.'
                    );
                }

                // Vérifier si le compte est actif
                if (!$user->isActive()) {
                    throw new CustomUserMessageAuthenticationException(
                        'Votre compte est désactivé. Veuillez contacter l\'administrateur.'
                    );
                }

                // Vérifier si le compte est vérifié
                if (!$user->isVerified()) {
                    throw new CustomUserMessageAuthenticationException(
                        'Votre compte n\'est pas vérifié. Veuillez contacter l\'administrateur.'
                    );
                }

                return $user;
            }),
            new PasswordCredentials($password),
            [
                // Badge CSRF pour la protection contre les attaques CSRF
                new CsrfTokenBadge('authenticate', $csrfToken),
                // Badge RememberMe pour la fonctionnalité "Se souvenir de moi"
                new RememberMeBadge(),
            ]
        );

        return $passport;
    }

    /**
     * Méthode appelée lors d'une authentification réussie.
     * Redirige l'utilisateur vers la page demandée initialement ou une page par défaut.
     * 
     * La redirection est basée sur le rôle de l'utilisateur :
     * - ROLE_ADMIN -> /admin/dashboard
     * - ROLE_MEDECIN -> /medecin/dashboard
     * - ROLE_SECRETAIRE -> /secretaire/dashboard
     * - ROLE_PATIENT -> /patient/dashboard
     */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?RedirectResponse
    {
        // Récupérer le chemin cible depuis la session (où l'utilisateur voulait aller avant la connexion)
        $targetPath = $this->getTargetPath($request->getSession(), $firewallName);

        if ($targetPath) {
            return new RedirectResponse($targetPath);
        }

        // Déterminer la redirection basée sur le rôle de l'utilisateur
        $user = $token->getUser();
        
        if ($user instanceof UserInterface) {
            // Redirection basée sur le rôle utilisateur
            if (in_array('ROLE_ADMIN', $user->getRoles())) {
                return new RedirectResponse($this->urlGenerator->generate('app_admin_dashboard'));
            }
            if (in_array('ROLE_MEDECIN', $user->getRoles())) {
                return new RedirectResponse($this->urlGenerator->generate('app_medecin_dashboard'));
            }
            if ($this->hasSecretaireAccess($user)) {
                return new RedirectResponse($this->urlGenerator->generate('app_secretaire_dashboard'));
            }
            if (in_array('ROLE_PATIENT', $user->getRoles())) {
                return new RedirectResponse($this->urlGenerator->generate('app_patient_dashboard'));
            }
        }

        // Redirection par défaut vers la page d'accueil
        return new RedirectResponse($this->urlGenerator->generate('app_home'));
    }

    /**
     * Vérifie si l'authentificateur supporte la requête donnée.
     * 
     * Cette méthode retourne true uniquement pour la route de connexion
     * avec la méthode POST.
     */
    public function supports(Request $request): bool
    {
        return self::LOGIN_ROUTE === $request->attributes->get('_route')
            && $request->isMethod('POST');
    }

    /**
     * Vérifie si l'utilisateur a un rôle secrétaire (classique ou variantes de shift).
     */
    private function hasSecretaireAccess(UserInterface $user): bool
    {
        $roles = $user->getRoles();

        return in_array('ROLE_SECRETAIRE', $roles, true)
            || in_array('ROLE_SECRETAIRE_MATIN', $roles, true)
            || in_array('ROLE_SECRETAIRE_NUIT', $roles, true)
            || in_array('ROLE_SECRETAIRE_TEMPSPLEIN', $roles, true);
    }
}
