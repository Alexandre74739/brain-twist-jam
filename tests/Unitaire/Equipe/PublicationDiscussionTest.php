<?php

namespace App\Tests\Unitaire\Equipe;

use App\Entity\Equipe;
use App\Entity\MessageEquipe;
use App\Entity\Utilisateur;
use App\Equipe\PublicationDiscussion;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class PublicationDiscussionTest extends TestCase
{
    private const string CLE = 'appli.cle:secret';

    public function testSansCleRienNEstEnvoye(): void
    {
        $client = new MockHttpClient(static fn () => self::fail('Aucune requête attendue.'));

        $publication = $this->publication($client, '');
        $publication->publier($this->message());

        self::assertFalse($publication->estActive());
        self::assertSame(0, $client->getRequestsCount());
    }

    public function testPublieSurLeCanalDeLEquipeAvecUnJetonServeur(): void
    {
        $requetes = [];
        $client = new MockHttpClient(static function (string $methode, string $url, array $options) use (&$requetes) {
            $requetes[] = [$methode, $url, $options];

            return 1 === \count($requetes)
                ? new JsonMockResponse(['token' => 'jeton-serveur', 'capability' => '{}'])
                : new MockResponse('{}', ['http_code' => 201]);
        });

        $this->publication($client)->publier($this->message(equipeId: 7, auteurId: 3));

        self::assertCount(2, $requetes);

        [$methode, $url, $options] = $requetes[0];
        self::assertSame('POST', $methode);
        self::assertSame('https://rest.ably.io/keys/appli.cle/requestToken', $url);
        $demande = json_decode($options['body'], true);
        self::assertSame('serveur', $demande['clientId']);
        self::assertSame(['equipe:*' => ['publish']], json_decode($demande['capability'], true));

        [$methode, $url, $options] = $requetes[1];
        self::assertSame('https://rest.ably.io/channels/equipe%3A7/messages', $url);
        self::assertContains('Authorization: Bearer '.base64_encode('jeton-serveur'), $options['headers']);
        $publication = json_decode($options['body'], true);
        self::assertSame('message', $publication['name']);
        self::assertSame(3, $publication['data']['auteur']);
        self::assertSame('moi:3', $publication['data']['moi']);
        self::assertSame('moi:0', $publication['data']['autre']);
    }

    public function testLeJetonServeurEstReutiliseEntreDeuxPublications(): void
    {
        $demandesDeJeton = 0;
        $client = new MockHttpClient(static function (string $methode, string $url) use (&$demandesDeJeton) {
            if (str_ends_with($url, '/requestToken')) {
                ++$demandesDeJeton;

                return new JsonMockResponse(['token' => 'jeton-serveur']);
            }

            return new MockResponse('{}', ['http_code' => 201]);
        });

        $publication = $this->publication($client);
        $publication->diffuser('equipe:1', 'actualisation', ['zones' => ['membres']]);
        $publication->diffuser('equipe:2', 'actualisation', ['zones' => ['documents']]);

        self::assertSame(1, $demandesDeJeton);
        self::assertSame(3, $client->getRequestsCount());
    }

    public function testUnJetonServeurRefuseEstOublie(): void
    {
        $demandesDeJeton = 0;
        $client = new MockHttpClient(static function (string $methode, string $url) use (&$demandesDeJeton) {
            if (str_ends_with($url, '/requestToken')) {
                ++$demandesDeJeton;

                return new JsonMockResponse(['token' => 'jeton-'.$demandesDeJeton]);
            }

            return new MockResponse('{}', ['http_code' => 1 === $demandesDeJeton ? 401 : 201]);
        });

        $publication = $this->publication($client);
        $publication->diffuser('equipe:1', 'actualisation', []);
        $publication->diffuser('equipe:1', 'actualisation', []);

        self::assertSame(2, $demandesDeJeton);
    }

    public function testLeJetonDAbonnementEstRestreintEtMisEnCache(): void
    {
        $demandes = [];
        $client = new MockHttpClient(static function (string $methode, string $url, array $options) use (&$demandes) {
            $demandes[] = json_decode($options['body'], true);

            return new JsonMockResponse(['token' => 'jeton-'.\count($demandes)]);
        });

        $publication = $this->publication($client);
        $premier = $publication->jetonAbonnement('utilisateur-4', 'equipe:9');
        $second = $publication->jetonAbonnement('utilisateur-4', 'equipe:9');
        $autreEquipe = $publication->jetonAbonnement('utilisateur-4', 'equipe:10');

        self::assertSame('jeton-1', $premier['token']);
        self::assertSame($premier, $second);
        self::assertSame('jeton-2', $autreEquipe['token']);
        self::assertCount(2, $demandes);
        self::assertSame('utilisateur-4', $demandes[0]['clientId']);
        self::assertSame(['equipe:9' => ['subscribe']], json_decode($demandes[0]['capability'], true));
    }

    public function testUneErreurAblyNeBloquePasLEnvoi(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['error' => 'réseau indisponible']));

        $this->publication($client)->publier($this->message());

        self::assertSame(1, $client->getRequestsCount());
    }

    public function testJetonSansReponseValideLeveUneException(): void
    {
        $client = new MockHttpClient(new JsonMockResponse(['error' => ['code' => 40100]]));

        $this->expectException(\UnexpectedValueException::class);

        $this->publication($client)->jeton('utilisateur-1', ['equipe:1' => ['subscribe']]);
    }

    private function publication(MockHttpClient $client, string $cle = self::CLE): PublicationDiscussion
    {
        $twig = new Environment(new ArrayLoader([
            'mon_equipe/_messages.html.twig' => 'moi:{{ lecteur_id }}',
        ]));

        return new PublicationDiscussion($client, $twig, new NullLogger(), new ArrayAdapter(), $cle);
    }

    private function message(int $equipeId = 1, int $auteurId = 1): MessageEquipe
    {
        $equipe = new Equipe();
        $auteur = new Utilisateur();
        (new \ReflectionProperty(Equipe::class, 'id'))->setValue($equipe, $equipeId);
        (new \ReflectionProperty(Utilisateur::class, 'id'))->setValue($auteur, $auteurId);

        $message = new MessageEquipe($equipe, $auteur, 'Salut');
        (new \ReflectionProperty(MessageEquipe::class, 'id'))->setValue($message, 1);

        return $message;
    }
}
