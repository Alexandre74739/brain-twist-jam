<?php

namespace App\Tests\E2E;

final class ConnexionTest extends E2ETestCase
{
    public function testUnePageProtegeeRedirigeVersLaConnexion(): void
    {
        $client = $this->navigateur();

        $client->request('GET', '/profil/equipe');

        self::assertStringEndsWith('/connexion', parse_url($client->getCurrentURL(), \PHP_URL_PATH));
        self::assertSelectorExists('input[name="email"]');
    }

    public function testMauvaisMotDePasseResteSurLaConnexion(): void
    {
        $utilisateur = $this->creerUtilisateur();
        $client = $this->navigateur();

        $client->request('GET', '/connexion');
        $client->submitForm('Me connecter', [
            'email' => $utilisateur->getEmail(),
            'mot_de_passe' => 'pas-le-bon',
        ]);
        $client->waitFor('input[name="email"]');

        self::assertStringEndsWith('/connexion', parse_url($client->getCurrentURL(), \PHP_URL_PATH));
        self::assertInputValueSame('email', $utilisateur->getEmail());
    }

    public function testConnexionReussieMeneAuxActus(): void
    {
        $utilisateur = $this->creerUtilisateur();
        $client = $this->navigateur();

        $this->connecter($client, $utilisateur);

        self::assertStringEndsWith('/actus', parse_url($client->getCurrentURL(), \PHP_URL_PATH));
    }
}
