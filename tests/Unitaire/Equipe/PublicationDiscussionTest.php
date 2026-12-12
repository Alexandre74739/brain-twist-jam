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

    public function testPublieLeMessageSurLeCanalDeLEquipeAvecUnJetonServeurIdentifie(): void
    {
        $requetes = [];
        $client = new MockHttpClient(function (string $methode, string $url, array $options) use (&$requetes) {
            $requetes[] = [$methode, $url, $options];

            return $this->reponsesAbly($methode, $url);
        });

        $this->publication($client)->publier($this->message(equipeId: 7, auteurId: 3));

        self::assertCount(2, $requetes);

        $demande = json_decode($requetes[0][2]['body'], true);
        self::assertSame('https://rest.ably.io/keys/appli.cle/requestToken', $requetes[0][1]);
        self::assertSame('serveur', $demande['clientId']);
        self::assertSame(['equipe:*' => ['publish']], json_decode($demande['capability'], true));

        [$methode, $url, $options] = $requetes[1];
        self::assertSame('POST', $methode);
        self::assertSame('https://rest.ably.io/channels/equipe%3A7/messages', $url);
        self::assertContains('Authorization: Bearer '.base64_encode('jeton-serveur'), $options['headers']);
        $publication = json_decode($options['body'], true);
        self::assertSame('message', $publication['name']);
        self::assertSame(3, $publication['data']['auteur']);
        self::assertSame('moi:0', $publication['data']['html']);
        self::assertArrayNotHasKey('moi', $publication['data']);
        self::assertArrayNotHasKey('autre', $publication['data']);
    }

    public function testLeJetonServeurEstMisEnCacheEntreLesDiffusions(): void
    {
        $client = new MockHttpClient($this->reponsesAbly(...));

        $publication = $this->publication($client);
        $publication->diffuser('equipe:1', 'actualisation', ['zones' => ['membres']]);
        $publication->diffuser('equipe:2', 'actualisation', ['zones' => ['documents']]);

        self::assertSame(3, $client->getRequestsCount());
    }

    public function testUnRefusDAblyVideLeJetonServeurSansBloquerLEnvoi(): void
    {
        $refus = true;
        $client = new MockHttpClient(function (string $methode, string $url) use (&$refus) {
            if (str_ends_with($url, '/requestToken')) {
                return new JsonMockResponse(['token' => 'jeton-serveur']);
            }
            $statut = $refus ? 401 : 201;
            $refus = false;

            return new MockResponse('{}', ['http_code' => $statut]);
        });

        $publication = $this->publication($client);
        $publication->diffuser('equipe:1', 'actualisation', []);
        $publication->diffuser('equipe:1', 'actualisation', []);

        self::assertSame(4, $client->getRequestsCount());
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
        $client = new MockHttpClient([
            new JsonMockResponse(['token' => 'jeton-serveur']),
            new MockResponse('', ['error' => 'réseau indisponible']),
        ]);

        $this->publication($client)->publier($this->message());

        self::assertSame(2, $client->getRequestsCount());
    }

    public function testJetonSansReponseValideLeveUneException(): void
    {
        $client = new MockHttpClient(new JsonMockResponse(['error' => ['code' => 40100]]));

        $this->expectException(\UnexpectedValueException::class);

        $this->publication($client)->jeton('utilisateur-1', ['equipe:1' => ['subscribe']]);
    }

    private function reponsesAbly(string $methode, string $url): MockResponse
    {
        return str_ends_with($url, '/requestToken')
            ? new JsonMockResponse(['token' => 'jeton-serveur'])
            : new MockResponse('{}', ['http_code' => 201]);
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
