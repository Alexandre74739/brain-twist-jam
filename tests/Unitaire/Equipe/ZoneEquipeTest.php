<?php

namespace App\Tests\Unitaire\Equipe;

use App\Equipe\ZoneEquipe;
use PHPUnit\Framework\TestCase;

final class ZoneEquipeTest extends TestCase
{
    public function testLaListeIgnoreLesZonesInconnuesEtLesDoublons(): void
    {
        self::assertSame(
            [ZoneEquipe::Membres, ZoneEquipe::Documents],
            ZoneEquipe::depuisListe(' membres,documents,../../config,membres,, '),
        );
    }

    public function testUneListeVideNeDonneAucuneZone(): void
    {
        self::assertSame([], ZoneEquipe::depuisListe(''));
    }

    public function testChaqueZoneAUnGabaritPartiel(): void
    {
        foreach (ZoneEquipe::cases() as $zone) {
            self::assertMatchesRegularExpression('#^mon_equipe/_[a-z_]+\.html\.twig$#', $zone->gabarit());
            self::assertFileExists(\dirname(__DIR__, 3).'/templates/'.$zone->gabarit());
        }
    }
}
