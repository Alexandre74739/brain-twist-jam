<?php

namespace App\Equipe;

use App\Entity\Equipe;
use App\Entity\MessageEquipe;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Twig\Environment;

final readonly class PublicationDiscussion
{
    private const string API = 'https://rest.ably.io';
    private const string CLIENT_SERVEUR = 'serveur';

    public function __construct(
        private HttpClientInterface $httpClient,
        private Environment $twig,
        private LoggerInterface $logger,
        #[Autowire(env: 'ABLY_API_KEY')]
        private string $cleApi,
    ) {}

    public static function canal(Equipe $equipe): string
    {
        return 'equipe:'.$equipe->getId();
    }

    public function estActive(): bool
    {
        return '' !== $this->cleApi;
    }

    public function publier(MessageEquipe $message): void
    {
        if (!$this->estActive()) {
            return;
        }

        $auteurId = $message->getAuteur()?->getId();

        try {
            $jeton = $this->jeton(self::CLIENT_SERVEUR, [self::canal($message->getEquipe()) => ['publish']]);
            $statut = $this->httpClient->request('POST', self::API.'/channels/'.rawurlencode(self::canal($message->getEquipe())).'/messages', [
                'auth_bearer' => base64_encode($jeton['token']),
                'timeout' => 3,
                'json' => [
                    'name' => 'message',
                    'data' => [
                        'id' => $message->getId(),
                        'auteur' => $auteurId,
                        'moi' => $this->rendre($message, $auteurId),
                        'autre' => $this->rendre($message, 0),
                    ],
                ],
            ])->getStatusCode();

            if ($statut >= 300) {
                $this->logger->warning('Publication Ably refusée : statut {statut}', ['statut' => $statut]);
            }
        } catch (ExceptionInterface|\UnexpectedValueException $erreur) {
            $this->logger->warning('Publication Ably impossible : {erreur}', ['erreur' => $erreur->getMessage()]);
        }
    }

    public function jeton(string $clientId, array $capacites, int $dureeMs = 3_600_000): array
    {
        $nomCle = explode(':', $this->cleApi, 2)[0];

        $donnees = $this->httpClient->request('POST', self::API.'/keys/'.rawurlencode($nomCle).'/requestToken', [
            'auth_basic' => $this->cleApi,
            'timeout' => 3,
            'json' => [
                'keyName' => $nomCle,
                'clientId' => $clientId,
                'capability' => json_encode($capacites, \JSON_THROW_ON_ERROR),
                'ttl' => $dureeMs,
                'timestamp' => (int) (microtime(true) * 1000),
            ],
        ])->toArray();

        if (!isset($donnees['token'])) {
            throw new \UnexpectedValueException('Réponse Ably sans jeton.');
        }

        return $donnees;
    }

    private function rendre(MessageEquipe $message, ?int $lecteurId): string
    {
        return trim($this->twig->render('mon_equipe/_messages.html.twig', [
            'messages' => [$message],
            'lecteur_id' => $lecteurId,
        ]));
    }
}
