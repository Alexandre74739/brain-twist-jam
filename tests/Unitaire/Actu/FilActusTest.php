<?php

namespace App\Tests\Unitaire\Actu;

use App\Actu\FilActus;
use App\Entity\Actu;
use App\Entity\Edition;
use App\Planning\ElementPlanning;
use App\Planning\Planning;
use App\Planning\TypeEvenement;
use App\Repository\ActuRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class FilActusTest extends TestCase
{
    public function testLeFilMelangeActusEtPlanningDuPlusRecentAuPlusAncien(): void
    {
        $maintenant = new \DateTimeImmutable('2027-03-10 12:00 UTC');
        $actu = (new Actu(null, new \DateTimeImmutable('2027-03-06 08:00 UTC')))
            ->setTitre('Bienvenue')
            ->setContenu('Bonne jam à toutes les équipes.')
            ->setPublieeLe(new \DateTimeImmutable('2027-03-06 09:00 UTC'))
            ->publier();

        $fil = $this->filActus($maintenant)->assembler([$actu], [
            new ElementPlanning('theme', 'Révélation du thème', 'Miroirs', new \DateTimeImmutable('2027-03-04 17:00 UTC'), type: TypeEvenement::Annonce),
            new ElementPlanning('evenement-1', 'Atelier son', null, new \DateTimeImmutable('2027-03-08 18:00 UTC')),
            new ElementPlanning('evenement-2', 'Twist du milieu', 'Plus de couleurs', new \DateTimeImmutable('2027-03-09 17:00 UTC'), type: TypeEvenement::Twist),
            new ElementPlanning('evenement-3', 'Twist secret', null, new \DateTimeImmutable('2027-03-12 17:00 UTC'), type: TypeEvenement::Twist, masque: true),
            new ElementPlanning('evenement-4', 'Résultats', null, new \DateTimeImmutable('2027-03-25 19:00 UTC'), type: TypeEvenement::Resultats),
        ], $maintenant);

        self::assertSame(['Twist du milieu', 'Bienvenue', 'Révélation du thème'], array_map(static fn ($element) => $element->titre, $fil));
        self::assertSame($actu, $fil[1]->actu);
        self::assertSame(TypeEvenement::Twist, $fil[0]->type);
        self::assertSame(2, $fil[0]->evenement);
        self::assertNull($fil[2]->evenement);
        self::assertSame(['actu', 'twist'], [$fil[1]->categorie(), $fil[0]->categorie()]);
    }

    public function testUneActuValideeApresSaDateSortTout(): void
    {
        $maintenant = new \DateTimeImmutable('2027-03-10 12:00 UTC');
        $passee = (new Actu())->setPublieeLe(new \DateTimeImmutable('2027-03-08 09:00 UTC'))->valider($maintenant);
        $future = (new Actu())->setPublieeLe(new \DateTimeImmutable('2027-03-12 09:00 UTC'))->valider($maintenant);

        self::assertEquals($maintenant, $passee->getPublieeLe());
        self::assertTrue($future->estProgrammeeA($maintenant));
    }

    public function testSeulsLesTroisPremiersTwistsRevelesSontAffiches(): void
    {
        $maintenant = new \DateTimeImmutable('2027-03-20 12:00 UTC');
        $twist = static fn (int $n, string $jour, bool $masque = false) => new ElementPlanning('evenement-'.$n, 'Twist '.$n, null, new \DateTimeImmutable($jour), type: TypeEvenement::Twist, masque: $masque);

        $reveles = $this->filActus($maintenant)->twistsReveles(new Planning(
            new Edition(2027), $maintenant, null, null, [], [
                $twist(1, '2027-03-08 17:00 UTC'),
                new ElementPlanning('evenement-9', 'Atelier', null, new \DateTimeImmutable('2027-03-09 17:00 UTC')),
                $twist(2, '2027-03-12 17:00 UTC'),
                $twist(3, '2027-03-15 17:00 UTC'),
                $twist(4, '2027-03-18 17:00 UTC'),
                $twist(5, '2027-03-22 17:00 UTC', true),
            ], null, true,
        ));

        self::assertSame(['Twist 1', 'Twist 2', 'Twist 3'], array_map(static fn ($element) => $element->titre, $reveles));
    }

    private function filActus(\DateTimeImmutable $maintenant): FilActus
    {
        return new FilActus(
            $this->createStub(ActuRepository::class),
            new MockClock($maintenant),
        );
    }
}
