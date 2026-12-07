<?php

namespace App\Security;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

final readonly class ConnexionGoogle
{
    public function __construct(
        private UtilisateurRepository $utilisateurRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function utilisateurPour(GoogleUser $googleUser): Utilisateur
    {
        if (true !== $googleUser->getEmailVerified() || null === $googleUser->getEmail()) {
            throw new CustomUserMessageAuthenticationException('Ton adresse Google n\'est pas vérifiée. Inscris-toi avec ton e-mail et un mot de passe.');
        }

        $profil = ProfilGoogle::depuis($googleUser);
        $utilisateur = $this->utilisateurRepository->findOneBy(['googleId' => $profil->googleId])
            ?? $this->utilisateurRepository->trouverParEmail($profil->email);

        if (null === $utilisateur) {
            throw new InscriptionGoogleRequise($profil);
        }

        $utilisateur->lierGoogle($profil->googleId, $profil->avatarUrl);
        $utilisateur->marquerVerifie();
        $this->entityManager->flush();

        return $utilisateur;
    }

    public function inscrire(Utilisateur $utilisateur, ProfilGoogle $profil): void
    {
        $utilisateur->setEmail($profil->email);
        $utilisateur->lierGoogle($profil->googleId, $profil->avatarUrl);
        $utilisateur->marquerVerifie();

        $this->entityManager->persist($utilisateur);
        $this->entityManager->flush();
    }
}
