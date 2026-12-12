<?php

namespace App\Command;

use App\Entity\Equipe;
use App\Entity\DemandeEquipe;
use App\Entity\InvitationEquipe;
use App\Entity\MessageEquipe;
use App\Entity\Utilisateur;
use App\Equipe\Specialite;
use App\Repository\EquipeRepository;
use App\Repository\UtilisateurRepository;
use App\Security\Role;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[When(env: 'dev')]
#[AsCommand(name: 'app:comptes-test', description: 'Crée 10 comptes de test confirmés, un compte jury, un compte partenaire, une équipe de démonstration, une invitation et une demande')]
final readonly class ComptesTestCommand
{
    private const array COMPTES = [
        ['Lucas', 'Martin', 'Grenoble'],
        ['Emma', 'Bernard', 'Échirolles'],
        ['Hugo', 'Petit', 'Saint-Martin-d\'Hères'],
        ['Chloé', 'Durand', 'Meylan'],
        ['Nathan', 'Leroy', 'Voiron'],
        ['Léa', 'Moreau', 'Fontaine'],
        ['Théo', 'Simon', 'Seyssinet-Pariset'],
        ['Manon', 'Laurent', 'Crolles'],
        ['Louis', 'Michel', 'Vizille'],
        ['Inès', 'Garcia', 'Sassenage'],
    ];

    private const array COMPTES_ROLES = [
        ['jury01', 'Camille', 'Roux', Role::Jury],
        ['partenaire01', 'Julien', 'Fournier', Role::Partenaire],
    ];

    private const string NOM_EQUIPE = 'Les Testeurs Fous';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UtilisateurRepository $utilisateurs,
        private EquipeRepository $equipes,
        private UserPasswordHasherInterface $passwordHasher,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Mot de passe des comptes créés')] string $motDePasse = 'BrainTwist2027!',
    ): int {
        $comptes = [];
        $crees = 0;

        foreach (self::COMPTES as $index => [$prenom, $nom, $ville]) {
            $numero = str_pad((string) ($index + 1), 2, '0', \STR_PAD_LEFT);
            $email = \sprintf('testeur%s@example.com', $numero);
            $utilisateur = $this->utilisateurs->trouverParEmail($email);

            if (null === $utilisateur) {
                $utilisateur = (new Utilisateur())
                    ->setEmail($email)
                    ->setPrenom($prenom)
                    ->setNom($nom)
                    ->setPseudo('testeur'.$numero)
                    ->setVille($ville)
                    ->setDateNaissance(new \DateTimeImmutable(\sprintf('-%d years', 18 + $index)))
                    ->marquerVerifie();
                $utilisateur->setPassword($this->passwordHasher->hashPassword($utilisateur, $motDePasse));
                $this->entityManager->persist($utilisateur);
                ++$crees;
            }

            $comptes[] = $utilisateur;
        }

        foreach (self::COMPTES_ROLES as [$pseudo, $prenom, $nom, $role]) {
            $email = $pseudo.'@example.com';
            $utilisateur = $this->utilisateurs->trouverParEmail($email);

            if (null === $utilisateur) {
                $utilisateur = (new Utilisateur())
                    ->setEmail($email)
                    ->setPrenom($prenom)
                    ->setNom($nom)
                    ->setPseudo($pseudo)
                    ->setVille('Grenoble')
                    ->setDateNaissance(new \DateTimeImmutable('-35 years'))
                    ->setRoles([$role->value])
                    ->marquerVerifie();
                $utilisateur->setPassword($this->passwordHasher->hashPassword($utilisateur, $motDePasse));
                $this->entityManager->persist($utilisateur);
                ++$crees;
            }

            $comptes[] = $utilisateur;
        }

        $this->entityManager->flush();

        if (null === $this->equipes->findOneBy(['nom' => self::NOM_EQUIPE])
            && null === $comptes[0]->getEquipe()
            && null === $comptes[1]->getEquipe()
            && null === $comptes[2]->getEquipe()) {
            $this->creerEquipe($comptes);
            $io->note(\sprintf('Équipe « %s » créée avec testeur01, testeur02 et testeur03. testeur04 a reçu une invitation, testeur05 a envoyé une demande.', self::NOM_EQUIPE));
        }

        $io->success(\sprintf('%d compte(s) créé(s), %d déjà présent(s).', $crees, \count($comptes) - $crees));
        $io->table(
            ['E-mail', 'Pseudo', 'Rôle', 'Équipe'],
            array_map(static fn (Utilisateur $utilisateur) => [
                $utilisateur->getEmail(),
                $utilisateur->getPseudo(),
                implode(', ', array_diff($utilisateur->getRoles(), ['ROLE_USER'])) ?: '-',
                $utilisateur->getEquipe()?->getNom() ?? '-',
            ], $comptes),
        );
        $io->text(\sprintf('Mot de passe des nouveaux comptes : %s', $motDePasse));

        return 0;
    }

    private function creerEquipe(array $comptes): void
    {
        $equipe = (new Equipe())
            ->setNom(self::NOM_EQUIPE)
            ->setRecrute(true)
            ->setSpecialitesRecherchees([Specialite::Marketing])
            ->setLienItch('https://testeurs-fous.itch.io/demo');
        $this->entityManager->persist($equipe);

        foreach (\array_slice($comptes, 0, 3) as $membre) {
            $membre->rejoindre($equipe);
        }

        $this->entityManager->persist(new InvitationEquipe($equipe, $comptes[3], $comptes[0]));
        $this->entityManager->persist(new DemandeEquipe($equipe, $comptes[4], 'Salut ! Je fais du marketing et des visuels pour les réseaux, dispo tout le week-end.'));
        $this->entityManager->persist(new MessageEquipe($equipe, $comptes[0], 'Salut l\'équipe ! On se cale un appel ce soir pour choisir le concept ?'));
        $this->entityManager->persist(new MessageEquipe($equipe, $comptes[1], 'Carrément, 20 h ça vous va ? Je prépare un moodboard.'));
        $this->entityManager->persist(new MessageEquipe($equipe, $comptes[2], 'Parfait pour moi. Je regarde le moteur de notre côté.'));

        $this->entityManager->flush();
    }
}
