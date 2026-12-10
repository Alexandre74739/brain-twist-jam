<?php

namespace App\Tests\Unitaire\Entity;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EquipeTest extends TestCase
{
    public static function noms(): iterable
    {
        yield 'deux mots' => ['Les Poulets', 'LP'];
        yield 'un seul mot' => ['Poulets', 'P'];
        yield 'séparateurs variés' => ['brain_twist-jam', 'BT'];
        yield 'accents' => ['équipe étoile', 'ÉÉ'];
        yield 'nom vide' => [null, ''];
    }

    #[DataProvider('noms')]
    public function testInitiales(?string $nom, string $attendu): void
    {
        self::assertSame($attendu, (new Equipe())->setNom($nom)->getInitiales());
    }

    public function testRejoindreAjouteLeMembreUneSeuleFois(): void
    {
        $equipe = new Equipe();
        $joueur = new Utilisateur();

        $joueur->rejoindre($equipe);
        $joueur->rejoindre($equipe);

        self::assertSame($equipe, $joueur->getEquipe());
        self::assertSame(1, $equipe->nombreMembres());
    }

    public function testQuitterEquipeRetireLeMembre(): void
    {
        $equipe = new Equipe();
        $joueur = (new Utilisateur())->rejoindre($equipe);

        $joueur->quitterEquipe();

        self::assertNull($joueur->getEquipe());
        self::assertSame(0, $equipe->nombreMembres());
    }

    public function testEquipeCompleteAuMaximumDeMembres(): void
    {
        $equipe = new Equipe();

        for ($i = 1; $i < Equipe::TAILLE_MAX; ++$i) {
            (new Utilisateur())->rejoindre($equipe);
        }

        self::assertFalse($equipe->estComplete());
        self::assertSame(1, $equipe->placesRestantes());

        (new Utilisateur())->rejoindre($equipe);

        self::assertTrue($equipe->estComplete());
        self::assertSame(0, $equipe->placesRestantes());
    }
}
