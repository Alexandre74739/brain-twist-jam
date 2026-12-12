<?php

namespace App\Tests\Unitaire\Planning;

use App\Entity\Edition;
use App\Entity\EvenementPlanning;
use App\Planning\Calendrier;
use App\Planning\JourPlanning;
use App\Planning\Planning;
use App\Planning\TypeEvenement;
use App\Repository\EditionRepository;
use App\Repository\EvenementPlanningRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class CalendrierTest extends TestCase
{
    private const string MAINTENANT = '2027-03-10 09:00:00 UTC';

    public function testLesPhasesSuiventLesDatesDeLEdition(): void
    {
        $edition = (new Edition(2027))
            ->setTheme('Miroirs')
            ->setThemeReveleLe(new \DateTimeImmutable('2027-03-04 17:00 UTC'))
            ->setRenduLe(new \DateTimeImmutable('2027-03-18 17:00 UTC'))
            ->setResultatsLe(new \DateTimeImmutable('2027-03-25 19:00 UTC'));
        $planning = $this->assembler([
            $this->evenement(1, 'Fin des préinscriptions', '2027-02-20 23:00'),
            $this->evenement(2, 'Atelier son', '2027-03-11 18:00'),
            $this->evenement(3, 'Délibération', '2027-03-22 18:00'),
        ], $edition);

        self::assertSame(['avant', 'creation', 'votes', 'resultats'], array_map(static fn ($phase) => $phase->cle, $planning->phases));
        self::assertSame(['Fin des préinscriptions'], $this->titres($planning, 'avant'));
        self::assertSame(['Révélation du thème', 'Atelier son'], $this->titres($planning, 'creation'));
        self::assertSame(['Délibération'], $this->titres($planning, 'votes'));
        self::assertSame(22, $planning->duree());
        self::assertSame(7, $planning->jourCourant());
        self::assertSame('creation', $planning->phaseCourante()?->cle);
    }

    public function testSansDatesLaJamDureDeuxSemainesPuisUneSemaineDeVotes(): void
    {
        $edition = (new Edition(2027))->setThemeReveleLe(new \DateTimeImmutable('2027-03-04 17:00 UTC'));
        $planning = $this->assembler([], $edition);

        self::assertSame(['creation', 'votes', 'resultats'], array_map(static fn ($phase) => $phase->cle, $planning->phases));
        self::assertSame('2027-03-18', $planning->phases[1]->debut?->format('Y-m-d'));
        self::assertSame('2027-03-25', $planning->phases[2]->debut?->format('Y-m-d'));
    }

    public function testAujourdHuiApparaitMemeSansEvenement(): void
    {
        $edition = (new Edition(2027))->setThemeReveleLe(new \DateTimeImmutable('2027-03-04 17:00 UTC'));
        $planning = $this->assembler([], $edition);

        $jours = $planning->phases[0]->jours;

        self::assertCount(2, $jours);
        self::assertTrue($jours[1]->aujourdHui);
        self::assertSame([], $jours[1]->elements);
    }

    public function testUnEvenementEstRangeAuJourDeParis(): void
    {
        $planning = $this->assembler([
            $this->evenement(1, 'Apéro de lancement', '2027-03-04 23:30 UTC'),
        ]);

        self::assertSame('2027-03-05', $planning->phases[0]->jours[0]->date->format('Y-m-d'));
    }

    public function testUnTwistResteSecretJusquASaRevelation(): void
    {
        $planning = $this->assembler([
            $this->evenement(1, 'Twist n°1', '2027-03-09 18:00', null, TypeEvenement::Twist, 'Ton jeu se joue à une main.'),
            $this->evenement(2, 'Twist n°2', '2027-03-12 18:00', null, TypeEvenement::Twist, 'Tout est à l\'envers.'),
        ]);

        self::assertFalse($planning->elements[0]->masque);
        self::assertSame('Ton jeu se joue à une main.', $planning->elements[0]->description);
        self::assertTrue($planning->elements[1]->masque);
        self::assertNull($planning->elements[1]->description);
        self::assertSame('Twist n°2', $planning->prochain?->titre);
    }

    public function testLaRevelationDuThemeNeDevoilePasLeThemeAvantLHeure(): void
    {
        $edition = (new Edition(2027))->setTheme('Miroirs')->setThemeReveleLe(new \DateTimeImmutable('2027-03-12 17:00 UTC'));
        $planning = $this->assembler([], $edition);

        self::assertSame(TypeEvenement::Annonce, $planning->elements[0]->type);
        self::assertStringNotContainsString('Miroirs', (string) $planning->elements[0]->description);
        self::assertFalse($planning->aCommence());
        self::assertSame(2, $planning->joursAvantLancement());
    }

    public function testSansThemeNiEvenementLePlanningEstVide(): void
    {
        self::assertTrue($this->assembler([])->estVide());
    }

    private function titres(Planning $planning, string $cle): array
    {
        foreach ($planning->phases as $phase) {
            if ($cle === $phase->cle) {
                return array_merge(...array_map(static fn (JourPlanning $jour) => array_map(static fn ($element) => $element->titre, $jour->elements), $phase->jours));
            }
        }

        return [];
    }

    private function assembler(array $evenements, ?Edition $edition = null): Planning
    {
        $calendrier = new Calendrier(
            $this->createStub(EditionRepository::class),
            $this->createStub(EvenementPlanningRepository::class),
            new MockClock(self::MAINTENANT),
            'Europe/Paris',
        );

        return $calendrier->assembler($edition ?? new Edition(2027), $evenements, new \DateTimeImmutable(self::MAINTENANT));
    }

    private function evenement(int $id, string $titre, string $debut, ?string $fin = null, TypeEvenement $type = TypeEvenement::Evenement, ?string $description = null): EvenementPlanning
    {
        $evenement = (new EvenementPlanning(new Edition(2027)))
            ->setType($type)
            ->setTitre($titre)
            ->setDescription($description)
            ->setDebutLe(new \DateTimeImmutable($debut, new \DateTimeZone('Europe/Paris')))
            ->setFinLe(null === $fin ? null : new \DateTimeImmutable($fin, new \DateTimeZone('Europe/Paris')));
        (new \ReflectionProperty(EvenementPlanning::class, 'id'))->setValue($evenement, $id);

        return $evenement;
    }
}
