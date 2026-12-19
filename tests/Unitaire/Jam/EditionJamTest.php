<?php

namespace App\Tests\Unitaire\Jam;

use App\Jam\EditionJam;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EditionJamTest extends TestCase
{
    public static function editions(): iterable
    {
        yield 'sur deux mois' => ['2027-03-29 18:00', '2027-04-12 18:00', 'mars et avril 2027', 'du 29 mars au 12 avril 2027'];
        yield 'dans le même mois' => ['2028-06-05 18:00', '2028-06-19 18:00', 'juin 2028', 'du 5 au 19 juin 2028'];
        yield 'à cheval sur deux années' => ['2028-12-20 18:00', '2029-01-03 18:00', 'décembre 2028 et janvier 2029', 'du 20 décembre 2028 au 3 janvier 2029'];
        yield 'un premier du mois' => ['2029-02-01 18:00', '2029-02-15 18:00', 'février 2029', 'du 1er au 15 février 2029'];
    }

    #[DataProvider('editions')]
    public function testLaPeriodeEtLesDatesSuiventLEdition(string $lancement, string $rendu, string $periode, string $dates): void
    {
        $edition = new EditionJam(2027, new \DateTimeImmutable($lancement), new \DateTimeImmutable($rendu));

        self::assertSame($periode, $edition->periode());
        self::assertSame($dates, $edition->dates());
    }

    public function testSansDateDeLancementRienNEstAnnonce(): void
    {
        $edition = new EditionJam(2028);

        self::assertNull($edition->periode());
        self::assertNull($edition->dates());
    }
}
