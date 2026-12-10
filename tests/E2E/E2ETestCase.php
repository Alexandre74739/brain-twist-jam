<?php

namespace App\Tests\E2E;

use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class E2ETestCase extends PantherTestCase
{
    protected const string MOT_DE_PASSE = 'MotDePasse-E2E-2027';
    private const string PREFIXE = 'e2e';

    private array $emails = [];
    private array $equipes = [];

    public static function setUpBeforeClass(): void
    {
        $pilotes = \dirname(__DIR__, 2).\DIRECTORY_SEPARATOR.'drivers';
        $chemin = getenv('PATH') ?: '';

        if (is_dir($pilotes) && !str_contains($chemin, $pilotes)) {
            putenv('PATH='.$pilotes.\PATH_SEPARATOR.$chemin);
        }

        parent::setUpBeforeClass();
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        return parent::createKernel(['environment' => $_SERVER['PANTHER_APP_ENV'] ?? 'panther'] + $options);
    }

    protected function tearDown(): void
    {
        $entityManager = $this->baseFraiche();

        if ([] !== $this->equipes) {
            $entityManager->createQuery('DELETE FROM '.Equipe::class.' e WHERE e.nom IN (:noms)')
                ->setParameter('noms', $this->equipes)
                ->execute();
        }
        if ([] !== $this->emails) {
            $entityManager->createQuery('DELETE FROM '.Utilisateur::class.' u WHERE u.email IN (:emails)')
                ->setParameter('emails', $this->emails)
                ->execute();
        }

        $this->emails = [];
        $this->equipes = [];

        parent::tearDown();
    }

    protected function navigateur(): Client
    {
        return $this->vierge(static::createPantherClient(['browser' => static::CHROME]));
    }

    protected function autreNavigateur(): Client
    {
        return $this->vierge(static::createAdditionalPantherClient());
    }

    private function vierge(Client $client): Client
    {
        $client->request('GET', '/connexion');
        $client->getCookieJar()->clear();

        return $client;
    }

    protected function creerUtilisateur(?Equipe $equipe = null): Utilisateur
    {
        $suffixe = bin2hex(random_bytes(4));
        $utilisateur = (new Utilisateur())
            ->setEmail(self::PREFIXE.'-'.$suffixe.'@example.test')
            ->setPseudo(self::PREFIXE.'_'.$suffixe)
            ->setPrenom('Testeur')
            ->setNom('E2E')
            ->setVille('Grenoble')
            ->setDateNaissance(new \DateTimeImmutable('-20 years'))
            ->marquerVerifie();

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $utilisateur->setPassword($hasher->hashPassword($utilisateur, self::MOT_DE_PASSE));

        if (null !== $equipe) {
            $utilisateur->rejoindre($equipe);
        }

        $this->entityManager()->persist($utilisateur);
        $this->entityManager()->flush();
        $this->emails[] = $utilisateur->getEmail();

        return $utilisateur;
    }

    protected function creerEquipe(): Equipe
    {
        $equipe = (new Equipe())->setNom('E2E '.bin2hex(random_bytes(3)));

        $this->entityManager()->persist($equipe);
        $this->entityManager()->flush();
        $this->equipes[] = $equipe->getNom();

        return $equipe;
    }

    protected function inviter(Equipe $equipe, Utilisateur $invitePar, Utilisateur $invite): InvitationEquipe
    {
        $invitation = new InvitationEquipe($equipe, $invite, $invitePar);

        $this->entityManager()->persist($invitation);
        $this->entityManager()->flush();

        return $invitation;
    }

    protected function connecter(Client $client, Utilisateur $utilisateur): void
    {
        $client->request('GET', '/connexion');
        $client->submitForm('Me connecter', [
            'email' => $utilisateur->getEmail(),
            'mot_de_passe' => self::MOT_DE_PASSE,
        ]);
        $client->waitFor('body');
    }

    protected function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function baseFraiche(): EntityManagerInterface
    {
        $entityManager = $this->entityManager();
        $entityManager->clear();
        $entityManager->getConnection()->close();

        return $entityManager;
    }
}
