<?php

namespace App\Tests\Functional;

use App\Repository\ProcessoRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DetalhesEFavoritosTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testDetalhesTrazMovimentacoesDaMaisRecenteParaAMaisAntiga(): void
    {
        $id = $this->idDoProcesso('0001234-56.2024.8.19.0001');
        $crawler = $this->client->request('GET', "/processos/{$id}/detalhes");

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#detalhe-numero', '0001234-56.2024.8.19.0001');
        $datas = $crawler->filter('.linha-tempo time')->each(fn ($t) => $t->attr('datetime'));
        self::assertGreaterThanOrEqual(3, \count($datas));
        $ordenadas = $datas;
        rsort($ordenadas);
        self::assertSame($ordenadas, $datas);
        self::assertSame('Despacho', $crawler->filter('.linha-tempo__tipo')->first()->text());
    }

    public function testDetalhesDeProcessoInexistente(): void
    {
        $this->client->request('GET', '/processos/999999/detalhes');

        self::assertResponseStatusCodeSame(404);
    }

    public function testFavoritarExigeTokenCsrf(): void
    {
        $id = $this->idDoProcesso('0009876-11.2023.8.19.0001');
        $this->client->request('PUT', "/favoritos/{$id}");

        self::assertResponseStatusCodeSame(403);
    }

    public function testMarcarEDesmarcarFavoritoDeFormaIdempotente(): void
    {
        $id = $this->idDoProcesso('0009876-11.2023.8.19.0001');
        $crawler = $this->client->request('GET', '/favoritos');
        self::assertCount(4, $crawler->filter('table tbody tr'));
        $token = $crawler->filter('meta[name="csrf-token-favorito"]')->attr('content');

        foreach (['PUT', 'PUT'] as $metodo) {
            $this->client->request($metodo, "/favoritos/{$id}", server: ['HTTP_X_CSRF_TOKEN' => $token]);
            self::assertResponseIsSuccessful();
        }
        $crawler = $this->client->request('GET', '/favoritos');
        self::assertCount(5, $crawler->filter('table tbody tr'));
        self::assertStringContainsString('0009876-11', $crawler->filter('table tbody tr')->first()->text());

        foreach (['DELETE', 'DELETE'] as $metodo) {
            $this->client->request($metodo, "/favoritos/{$id}", server: ['HTTP_X_CSRF_TOKEN' => $token]);
            self::assertResponseIsSuccessful();
            self::assertJsonStringEqualsJsonString(json_encode(['processo' => $id, 'favorito' => false]), (string) $this->client->getResponse()->getContent());
        }
        $crawler = $this->client->request('GET', '/favoritos');
        self::assertCount(4, $crawler->filter('table tbody tr'));
    }

    public function testEstrelaRefleteFavoritoNaConsulta(): void
    {
        $crawler = $this->client->request('GET', '/processos/busca', ['numero' => '0001234']);

        self::assertSame('true', $crawler->filter('table .btn-favorito')->attr('aria-pressed'));
    }

    private function idDoProcesso(string $numero): int
    {
        $processo = static::getContainer()->get(ProcessoRepository::class)->findOneBy(['numeroProcesso' => $numero]);
        self::assertNotNull($processo);

        return (int) $processo->getId();
    }
}
