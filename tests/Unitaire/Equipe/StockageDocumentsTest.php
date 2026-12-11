<?php

namespace App\Tests\Unitaire\Equipe;

use App\Equipe\StockageDocuments;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class StockageDocumentsTest extends TestCase
{
    public function testInactifSansConfiguration(): void
    {
        $stockage = new StockageDocuments(new MockHttpClient(), '', '', '', '', '');

        self::assertFalse($stockage->estActif());
    }

    public function testLaCleRangeLeFichierSousLEquipe(): void
    {
        self::assertMatchesRegularExpression('#^equipes/12/[0-9a-f]{32}$#', StockageDocuments::cle(12));
        self::assertNotSame(StockageDocuments::cle(12), StockageDocuments::cle(12));
    }

    public function testLeLienDeDepotEstSigneEtImposeLaCompression(): void
    {
        $url = $this->stockage()->urlDepot('equipes/1/abc', 'gzip');
        parse_str((string) parse_url($url, \PHP_URL_QUERY), $parametres);

        self::assertStringStartsWith('https://s3.eu-central-003.backblazeb2.com/jam/equipes/1/abc?', $url);
        self::assertSame('900', $parametres['X-Amz-Expires']);
        self::assertContains('content-encoding', explode(';', $parametres['X-Amz-SignedHeaders']));
        self::assertNotEmpty($parametres['X-Amz-Signature']);
    }

    public function testLeLienDeDepotSansCompressionNeSigneQueLHote(): void
    {
        parse_str((string) parse_url($this->stockage()->urlDepot('equipes/1/abc', null), \PHP_URL_QUERY), $parametres);

        self::assertSame('host', $parametres['X-Amz-SignedHeaders']);
    }

    public function testLeLienDeTelechargementForceLeNomEtLeType(): void
    {
        $url = $this->stockage()->urlTelechargement('equipes/1/abc', 'Rapport été.pdf', 'rapport-ete.pdf', 'application/pdf');
        parse_str((string) parse_url($url, \PHP_URL_QUERY), $parametres);

        self::assertSame('300', $parametres['X-Amz-Expires']);
        self::assertSame('application/pdf', $parametres['response-content-type']);
        self::assertStringStartsWith('attachment; filename=rapport-ete.pdf', $parametres['response-content-disposition']);
        self::assertStringContainsString("filename*=utf-8''Rapport%20%C3%A9t%C3%A9.pdf", $parametres['response-content-disposition']);
    }

    public function testLaTailleVientDuStockage(): void
    {
        $requetes = [];
        $client = new MockHttpClient(static function (string $methode, string $url) use (&$requetes) {
            $requetes[] = [$methode, $url];

            return new MockResponse('', ['response_headers' => ['Content-Length' => '2048']]);
        });

        self::assertSame(2048, $this->stockage($client)->taille('equipes/1/abc'));
        self::assertSame([['HEAD', 'https://s3.eu-central-003.backblazeb2.com/jam/equipes/1/abc']], $requetes);
    }

    public function testUnFichierAbsentNaPasDeTaille(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['http_code' => 404]));

        self::assertNull($this->stockage($client)->taille('equipes/1/absent'));
    }

    private function stockage(?MockHttpClient $client = null): StockageDocuments
    {
        return new StockageDocuments($client ?? new MockHttpClient(), 'https://s3.eu-central-003.backblazeb2.com', 'eu-central-003', 'cle', 'secret', 'jam');
    }
}
