<?php

namespace App\Tests\Unitaire\Planning;

use App\Entity\Edition;
use App\Planning\AgendaPlanning;
use App\Planning\ElementPlanning;
use App\Planning\Planning;
use App\Planning\TypeEvenement;
use PHPUnit\Framework\TestCase;

final class AgendaPlanningTest extends TestCase
{
    public function testLExportEstUnCalendrierValideQuiGardeLesTwistsSecrets(): void
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $planning = new Planning(
            edition: new Edition(2027),
            maintenant: new \DateTimeImmutable('2027-03-01 10:00', $paris),
            lancement: new \DateTimeImmutable('2027-03-04 18:00', $paris),
            resultats: new \DateTimeImmutable('2027-03-25 19:00', $paris),
            phases: [],
            elements: [
                new ElementPlanning('evenement-1', 'Atelier son, musique; bruitages', str_repeat('Une très longue consigne accentuée. ', 5), new \DateTimeImmutable('2027-03-06 18:00', $paris), new \DateTimeImmutable('2027-03-06 20:00', $paris)),
                new ElementPlanning('evenement-2', 'Twist n°1', null, new \DateTimeImmutable('2027-03-09 18:00', $paris), type: TypeEvenement::Twist, masque: true),
            ],
            prochain: null,
            themeVisible: false,
        );

        $ics = (new AgendaPlanning())->exporter($planning, 'https://exemple.test/planning');
        $lignes = explode("\r\n", rtrim($ics, "\r\n"));

        self::assertSame('BEGIN:VCALENDAR', $lignes[0]);
        self::assertSame('END:VCALENDAR', $lignes[\count($lignes) - 1]);
        self::assertSame(2, substr_count($ics, 'BEGIN:VEVENT'));
        self::assertStringContainsString('DTSTART:20270306T170000Z', $ics);
        self::assertStringContainsString('DTEND:20270306T190000Z', $ics);
        self::assertStringContainsString('SUMMARY:Atelier son\, musique\; bruitages', $ics);
        self::assertStringContainsString('Ce twist reste secret', $ics);
        foreach ($lignes as $ligne) {
            self::assertLessThanOrEqual(75, \strlen($ligne));
            self::assertTrue(mb_check_encoding($ligne, 'UTF-8'));
        }
    }
}
