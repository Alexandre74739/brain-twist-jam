<?php

namespace App\Command;

use App\Entity\CommentaireEquipe;
use App\Entity\Equipe;
use App\Entity\ReactionEquipe;
use App\Jeu\ActualisationJeux;
use App\Jeu\Reaction;
use App\Repository\CommentaireEquipeRepository;
use App\Repository\EquipeRepository;
use App\Repository\UtilisateurRepository;
use App\Security\Role;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\When;

#[When(env: 'dev')]
#[AsCommand(name: 'app:jeux-test', description: 'Donne une page itch.io de démonstration aux équipes de test, met des jeux en avant et ajoute des commentaires du jury et des réactions')]
final readonly class JeuxTestCommand
{
    private const array LIENS = [
        'https://aghoulprince.itch.io/buzzzy-buzzy-beez',
        'https://antonhand.itch.io/its-hard-being-a-meatball',
        'https://baku.itch.io/blomst',
        'https://biggreenpillow.itch.io/slashquest',
        'https://conormccann.itch.io/black-gold',
        'https://fishfacegames.itch.io/room-303',
        'https://geoff-moore.itch.io/moop',
        'https://harrypetch.itch.io/spirit-cleaning',
        'https://jaspers.itch.io/custodial',
        'https://littlebluerobot.itch.io/sojourn',
        'https://robinfield.itch.io/cronus-tomb',
        'https://idanro.itch.io/quetzalcoatl',
        'https://dmullinsgames.itch.io/voir-dire',
        'https://faith-naval.itch.io/para-po',
        'https://goldlocke.itch.io/dottie-dreads-nought',
        'https://icekalt.itch.io/freeclimb-vr',
        'https://jrob774.itch.io/dog',
        'https://nbmachine.itch.io/riba',
        'https://nusan.itch.io/nono-1k',
        'https://owlscribble.itch.io/my-new-tenant',
        'https://renderready.itch.io/paranormal-entities',
        'https://sensepi.itch.io/the-maze-of-horror-jam',
        'https://shibeyfacegames.itch.io/alices-awakening',
        'https://jbodah.itch.io/admin-play',
        'https://ohmaigawd.itch.io/life-the-game',
        'https://dockarl.itch.io/slenderwave-and-the-eight-vibez',
    ];

    private const int MIS_EN_AVANT = 4;

    private const array COMMENTAIRES = [
        'Très belle direction artistique, on rentre tout de suite dans l\'univers. Le deuxième twist est intégré de façon vraiment naturelle.',
        'La prise en main est immédiate. Il manque un peu de retour sonore quand on perd, mais la boucle de jeu est solide.',
        "Gros coup de cœur pour l'ambiance.\nLe niveau final est un peu long, pensez à ajouter un checkpoint.",
        'Idée originale et bien exploitée. Bravo pour une équipe qui n\'avait jamais fait de jam !',
        "On sent que vous avez beaucoup itéré sur les contrôles, et ça paie : le personnage répond au doigt et à l'œil.\n\nPour la suite, travaillez la lisibilité des menus. Plusieurs membres du jury ont cherché comment relancer une partie.",
        'Le twist du joueur qui perd quelque chose pour avancer est la meilleure trouvaille de la jam pour moi.',
    ];

    private const array REPONSES = [
        "Merci beaucoup pour le retour ! On ajoute le checkpoint dans la version d'après jam.",
        'Merci ! Le son de défaite était prévu mais on a manqué de temps, il arrive.',
        'Trop contents que ça vous ait plu, merci au jury pour le temps passé sur notre jeu.',
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EquipeRepository $equipes,
        private UtilisateurRepository $utilisateurs,
        private CommentaireEquipeRepository $commentaires,
        private ActualisationJeux $actualisation,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $equipes = array_values(array_filter(
            $this->equipes->findBy([], ['id' => 'ASC']),
            static fn (Equipe $equipe) => null === $equipe->getLienItch() || !str_contains($equipe->getLienItch(), 'testeurs-fous'),
        ));
        $equipes = \array_slice($equipes, 0, \count(self::LIENS));

        if ([] === $equipes) {
            $io->error('Aucune équipe : lance d\'abord app:comptes-test.');

            return 1;
        }

        $trouves = [];
        foreach ($equipes as $index => $equipe) {
            $equipe->setLienItch(self::LIENS[$index]);
            $etat = $this->actualisation->actualiser($equipe);
            $io->writeln(\sprintf('%-28s %s', $equipe->getNom(), $etat->name));

            if (null !== $equipe->getJeu()) {
                $trouves[] = $equipe;
            }
        }

        $jury = array_merge(
            $this->utilisateurs->listerParRoles([Role::Jury], 3),
            $this->utilisateurs->listerParRoles([Role::Admin], 1),
        );

        $this->entityManager->createQuery(\sprintf('DELETE FROM %s r WHERE r.equipe IN (:equipes)', ReactionEquipe::class))
            ->setParameter('equipes', $equipes)
            ->execute();
        $votants = $this->utilisateurs->findBy([], ['id' => 'ASC'], 24);
        $reactions = Reaction::cases();

        foreach ($trouves as $index => $equipe) {
            $nombreVotants = ($index * 7) % \count($votants) + ($index < self::MIS_EN_AVANT ? 8 : 0);
            foreach (\array_slice($votants, 0, $nombreVotants) as $rang => $votant) {
                $reaction = $reactions[($index + ($rang * $rang) % 5) % \count($reactions)];
                $this->entityManager->persist(new ReactionEquipe($equipe, $votant, $reaction));
            }

            $miseEnAvant = $index < self::MIS_EN_AVANT;
            $equipe->mettreEnAvant($miseEnAvant);

            foreach ($this->commentaires->findBy(['equipe' => $equipe, 'parent' => null]) as $ancien) {
                $this->entityManager->remove($ancien);
            }

            $nombre = $miseEnAvant ? 2 : (0 === $index % 3 ? 1 : 0);
            if ([] === $jury || 0 === $nombre) {
                continue;
            }

            $membre = $equipe->getMembres()->first() ?: null;
            for ($decalage = 0; $decalage < $nombre; ++$decalage) {
                $juge = $jury[($index + $decalage) % \count($jury)];
                $commentaire = new CommentaireEquipe($equipe, $juge, self::COMMENTAIRES[($index + $decalage) % \count(self::COMMENTAIRES)]);
                $this->entityManager->persist($commentaire);

                if (null === $membre || 0 !== $decalage) {
                    continue;
                }

                $reponse = new CommentaireEquipe($equipe, $membre, self::REPONSES[$index % \count(self::REPONSES)], $commentaire);
                $this->entityManager->persist($reponse);

                if (0 === $index % 2) {
                    $this->entityManager->persist(new CommentaireEquipe($equipe, $juge, 'Avec plaisir, hâte de voir la version suivante !', $reponse));
                }
            }
        }

        $this->entityManager->flush();
        $io->success(\sprintf('%d jeux lus sur itch.io, %d mis en avant.', \count($trouves), min(self::MIS_EN_AVANT, \count($trouves))));

        return 0;
    }
}
