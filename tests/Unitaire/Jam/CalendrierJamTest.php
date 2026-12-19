<?php

namespace App\Tests\Unitaire\Jam;

use App\Entity\Edition;
use App\Jam\CalendrierJam;
use App\Repository\EditionRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class CalendrierJamTest extends TestCase
{
    public function testLeRenduParDefautTombeDeuxSemainesApresLeLancement(): void
    {
        $edition = $this->calendrier((new Edition(2027))->setThemeReveleLe(new \DateTimeImmutable('2027-03-29 16:00 UTC')), '2027-01-10')->edition();

        self::assertSame(2027, $edition->annee);
        self::assertSame('2027-03-29 18:00', $edition->lancement->format('Y-m-d H:i'));
        self::assertSame('2027-04-12 18:00', $edition->rendu->format('Y-m-d H:i'));
    }

    public function testLeCompteAReboursViseLeLancementPuisLeRendu(): void
    {
        $edition = (new Edition(2027))
            ->setThemeReveleLe(new \DateTimeImmutable('2027-03-29 16:00 UTC'))
            ->setRenduLe(new \DateTimeImmutable('2027-04-11 20:00 UTC'));

        $avant = $this->calendrier($edition, '2027-03-01')->echeance();
        $pendant = $this->calendrier($edition, '2027-04-01')->echeance();

        self::assertFalse($avant->jamLancee);
        self::assertSame('2027-03-29 18:00', $avant->cible->format('Y-m-d H:i'));
        self::assertTrue($pendant->jamLancee);
        self::assertSame('2027-04-11 22:00', $pendant->cible->format('Y-m-d H:i'));
    }

    public function testSansDateDeLancementIlNYAPasDeCompteARebours(): void
    {
        $calendrier = $this->calendrier(new Edition(2028), '2028-01-01');

        self::assertSame(2028, $calendrier->edition()->annee);
        self::assertNull($calendrier->edition()->lancement);
        self::assertNull($calendrier->echeance());
    }

    public function testSansEditionEnCoursRienNEstAnnonce(): void
    {
        $calendrier = $this->calendrier(null, '2028-01-01');

        self::assertNull($calendrier->edition());
        self::assertNull($calendrier->echeance());
    }

    private function calendrier(?Edition $edition, string $maintenant): CalendrierJam
    {
        $editions = $this->createStub(EditionRepository::class);
        $editions->method('trouverEnCours')->willReturn($edition);

        return new CalendrierJam($editions, new MockClock($maintenant.' 12:00 UTC'), 'Europe/Paris');
    }
}
