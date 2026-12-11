<?php

namespace App\Equipe;

use AsyncAws\Core\Credentials\ConfigurationProvider;
use AsyncAws\Core\Exception\Http\ClientException;
use AsyncAws\S3\Input\GetObjectRequest;
use AsyncAws\S3\Input\PutObjectRequest;
use AsyncAws\S3\S3Client;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class StockageDocuments
{
    public const string DUREE_DEPOT = '+15 minutes';
    public const string DUREE_TELECHARGEMENT = '+5 minutes';

    private S3Client $client;
    private bool $actif;

    public function __construct(
        HttpClientInterface $httpClient,
        #[Autowire(env: 'STOCKAGE_ENDPOINT')]
        string $endpoint,
        #[Autowire(env: 'STOCKAGE_REGION')]
        string $region,
        #[Autowire(env: 'STOCKAGE_CLE_ACCES')]
        string $cleAcces,
        #[Autowire(env: 'STOCKAGE_CLE_SECRETE')]
        string $cleSecrete,
        #[Autowire(env: 'STOCKAGE_BUCKET')]
        private string $bucket,
    ) {
        $this->client = new S3Client([
            'endpoint' => '' === $endpoint ? 'https://stockage.invalid' : $endpoint,
            'region' => '' === $region ? 'auto' : $region,
            'accessKeyId' => $cleAcces,
            'accessKeySecret' => $cleSecrete,
            'pathStyleEndpoint' => 'true',
            'sendChunkedBody' => 'false',
        ], new ConfigurationProvider(), $httpClient);
        $this->actif = '' !== $endpoint && '' !== $cleAcces && '' !== $cleSecrete && '' !== $bucket;
    }

    public function estActif(): bool
    {
        return $this->actif;
    }

    public static function cle(int $equipeId): string
    {
        return \sprintf('equipes/%d/%s', $equipeId, bin2hex(random_bytes(16)));
    }

    public function urlDepot(string $cle, ?string $compression): string
    {
        return $this->client->presign(new PutObjectRequest(array_filter([
            'Bucket' => $this->bucket,
            'Key' => $cle,
            'ContentEncoding' => $compression,
        ])), new \DateTimeImmutable(self::DUREE_DEPOT));
    }

    public function urlTelechargement(string $cle, string $nomFichier, string $nomSecours, string $typeMime): string
    {
        return $this->client->presign(new GetObjectRequest([
            'Bucket' => $this->bucket,
            'Key' => $cle,
            'ResponseContentType' => $typeMime,
            'ResponseContentDisposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $nomFichier, $nomSecours),
        ]), new \DateTimeImmutable(self::DUREE_TELECHARGEMENT));
    }

    public function taille(string $cle): ?int
    {
        try {
            return $this->client->headObject(['Bucket' => $this->bucket, 'Key' => $cle])->getContentLength();
        } catch (ClientException $erreur) {
            if (404 === $erreur->getResponse()->getStatusCode()) {
                return null;
            }

            throw $erreur;
        }
    }

    public function supprimer(string $cle): void
    {
        $this->client->deleteObject(['Bucket' => $this->bucket, 'Key' => $cle])->resolve();
    }

    /**
     * @return iterable<string, \DateTimeImmutable>
     */
    public function lister(string $prefixe): iterable
    {
        foreach ($this->client->listObjectsV2(['Bucket' => $this->bucket, 'Prefix' => $prefixe])->getContents() as $objet) {
            yield (string) $objet->getKey() => $objet->getLastModified() ?? new \DateTimeImmutable();
        }
    }
}
