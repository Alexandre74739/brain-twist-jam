<?php

namespace App\Command;

use App\Entity\Edition;
use App\Entity\EvenementPlanning;
use App\Planning\TypeEvenement;
use App\Repository\EditionRepository;
use App\Repository\EvenementPlanningRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\When;

#[When(env: 'dev')]
#[AsCommand(name: 'app:planning-test', description: 'Remplit le planning de l\'édition en cours avec des événements de démonstration')]
final readonly class PlanningTestCommand
{
    private const array EVENEMENTS = [
        [-10, '23:59', null, TypeEvenement::Annonce, 'Fin des préinscriptions', 'Dernier jour pour réserver ta place. Après minuit, les inscriptions ferment.'],
        [0, '20:00', '21:00', TypeEvenement::Evenement, 'Live de lancement', "On se retrouve sur le Discord pour lancer la jam ensemble.\nQuestions, conseils et premières idées autour du thème."],
        [2, '18:00', '20:00', TypeEvenement::Evenement, 'Atelier game design', 'Une heure pour transformer ton idée en boucle de jeu simple, avec un game designer de My Digital School.'],
        [3, '18:00', null, TypeEvenement::Twist, 'Twist n°1', 'Ton jeu doit pouvoir se jouer avec une seule main.'],
        [5, '12:00', null, TypeEvenement::Annonce, 'Point d\'étape', 'Poste une capture de ton prototype sur le Discord : le jury passe voir les projets.'],
        [7, '18:00', null, TypeEvenement::Twist, 'Twist n°2', 'Le joueur doit perdre quelque chose pour avancer.'],
        [9, '14:00', '17:00', TypeEvenement::Evenement, 'Permanence à l\'école', 'My Digital School Grenoble t\'ouvre ses portes pour travailler sur place, avec des mentors disponibles.'],
        [11, '18:00', null, TypeEvenement::Twist, 'Twist n°3', 'Un élément du décor doit changer de rôle en cours de partie.'],
        [14, 'rendu', null, TypeEvenement::Evenement, 'Date limite de rendu', 'Dépose ton jeu et sa page de présentation sur itch.io avant l\'heure limite. Vérifie qu\'il se lance bien.'],
        [15, '10:00', null, TypeEvenement::Resultats, 'Ouverture des votes du jury', 'Le jury commence à jouer à tous les jeux rendus et à les noter.'],
        [21, 'resultats', '20:30', TypeEvenement::Resultats, 'Annonce du podium', 'Live de clôture : les trois meilleurs jeux et leurs récompenses.'],
    ];

    private const array ANNONCE_JURY = [18, '18:00', 'Coups de cœur du jury', 'Le jury partage ses premiers coups de cœur, sans dévoiler le classement.'];

    private \DateTimeZone $fuseau;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EditionRepository $editions,
        private EvenementPlanningRepository $evenements,
        private UtilisateurRepository $utilisateurs,
        #[Autowire('%app.fuseau_horaire%')] string $fuseau,
    ) {
        $this->fuseau = new \DateTimeZone($fuseau);
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $edition = $this->editions->trouverEnCours();

        if (null === $edition) {
            $edition = $this->editions->find((int) date('Y') + 1) ?? new Edition((int) date('Y') + 1);
            $this->entityManager->persist($edition);
            $this->editions->definirEnCours($edition);
        }

        $lancement = $edition->getThemeReveleLe()?->setTimezone($this->fuseau)
            ?? new \DateTimeImmutable('today 18:00', $this->fuseau);

        $edition
            ->setTheme($edition->getTheme() ?? 'Miroirs')
            ->setThemeReveleLe($edition->getThemeReveleLe() ?? $this->utc($lancement))
            ->setRenduLe($edition->getRenduLe() ?? $this->utc($lancement->modify('+14 days')))
            ->setResultatsLe($edition->getResultatsLe() ?? $this->utc($lancement->modify('+21 days')));

        $existants = array_map(static fn (EvenementPlanning $evenement) => $evenement->getTitre(), $this->evenements->findBy(['edition' => $edition]));
        $crees = 0;

        foreach (self::EVENEMENTS as [$jour, $debut, $fin, $type, $titre, $description]) {
            if (\in_array($titre, $existants, true)) {
                continue;
            }

            $date = match ($debut) {
                'rendu' => $edition->getRenduLe()->setTimezone($this->fuseau),
                'resultats' => $edition->getResultatsLe()->setTimezone($this->fuseau),
                default => $this->moment($lancement, $jour, $debut),
            };

            $this->entityManager->persist((new EvenementPlanning($edition))
                ->setType($type)
                ->setTitre($titre)
                ->setDescription($description)
                ->setDebutLe($this->utc($date))
                ->setFinLe(null === $fin ? null : $this->utc($this->moment($date, 0, $fin))));
            ++$crees;
        }

        [$jour, $heure, $titre, $description] = self::ANNONCE_JURY;
        $jury = $this->utilisateurs->trouverParEmail('jury01@example.com');

        if (null !== $jury && !\in_array($titre, $existants, true)) {
            $this->entityManager->persist((new EvenementPlanning($edition))
                ->setType(TypeEvenement::Annonce)
                ->setTitre($titre)
                ->setDescription($description)
                ->setDebutLe($this->utc($this->moment($lancement, $jour, $heure)))
                ->setValide(false)
                ->setProposePar($jury));
            ++$crees;
        }

        $this->entityManager->flush();

        $io->success(\sprintf('Édition %d : %d événement(s) ajouté(s) au planning.', $edition->getAnnee(), $crees));

        if (null === $jury) {
            $io->note('Lance app:comptes-test pour créer le compte jury01 et sa proposition d\'annonce.');
        }

        return 0;
    }

    private function utc(\DateTimeImmutable $instant): \DateTimeImmutable
    {
        return $instant->setTimezone(new \DateTimeZone('UTC'));
    }

    private function moment(\DateTimeImmutable $reference, int $jours, string $heure): \DateTimeImmutable
    {
        [$h, $m] = array_map('intval', explode(':', $heure));

        return $reference->setTimezone($this->fuseau)->modify(\sprintf('%+d days', $jours))->setTime($h, $m);
    }
}
