<?php

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Filtros isolados e combinados, indicadores, ordenação, paginação, escape e estados.
 * Base: 14 processos fictícios (6 em andamento, 4 aguardando ato, 4 baixados).
 */
final class ConsultaTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testPaginaInicialListaPrimeiraPaginaEIndicadores(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Consulta de processos');
        self::assertCount(10, $crawler->filter('table tbody tr'));
        self::assertCount(10, $crawler->filter('.lista-cards > li'));
        self::assertSame(['total' => 14, 'em_andamento' => 6, 'aguardando_ato' => 4, 'baixado' => 4], $this->indicadores($crawler));
        // Ordem padrão: última movimentação mais recente primeiro.
        self::assertStringContainsString('0001234-56.2024.8.19.0001', $crawler->filter('table tbody tr')->first()->text());
    }

    public function testFragmentoNaoTrazLayoutCompleto(): void
    {
        $this->client->request('GET', '/processos/busca');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
        self::assertStringNotContainsString('<html', (string) $this->client->getResponse()->getContent());
    }

    #[DataProvider('filtrosIsolados')]
    public function testFiltrosIsolados(array $query, int $esperado): void
    {
        $crawler = $this->client->request('GET', '/processos/busca', $query);

        self::assertSame($esperado, $this->indicadores($crawler)['total']);
    }

    public static function filtrosIsolados(): iterable
    {
        yield 'número com máscara' => [['numero' => '0001234-56.2024.8.19.0001'], 1];
        yield 'número sem máscara' => [['numero' => '00012345620248190001'], 1];
        yield 'trecho do número' => [['numero' => '0001234'], 1];
        yield 'número só com letras' => [['numero' => 'abc'], 0];
        yield 'parte sem acento e minúscula' => [['parte' => 'joao'], 1];
        yield 'parte em mais de um processo' => [['parte' => 'Município de Vila Nova'], 2];
        yield 'situação em andamento' => [['situacao' => 'em_andamento'], 6];
        yield 'situação aguardando ato' => [['situacao' => 'aguardando_ato'], 4];
        yield 'situação baixado' => [['situacao' => 'baixado'], 4];
        yield 'situação inexistente' => [['situacao' => 'xyz'], 0];
        yield 'curinga do LIKE é literal' => [['parte' => '%'], 0];
    }

    public function testFiltrosCombinados(): void
    {
        $crawler = $this->client->request('GET', '/processos/busca', ['parte' => 'vila nova', 'situacao' => 'em_andamento']);
        self::assertSame(['total' => 2, 'em_andamento' => 2, 'aguardando_ato' => 0, 'baixado' => 0], $this->indicadores($crawler));

        $crawler = $this->client->request('GET', '/processos/busca', ['numero' => '0089456', 'parte' => 'Fernanda', 'situacao' => 'em_andamento']);
        self::assertSame(1, $this->indicadores($crawler)['total']);
    }

    public function testCombinacaoSemResultadoMostraEstadoVazio(): void
    {
        $crawler = $this->client->request('GET', '/processos/busca', ['parte' => 'vila nova', 'situacao' => 'baixado']);

        self::assertSame(0, $this->indicadores($crawler)['total']);
        self::assertCount(0, $crawler->filter('table'));
        self::assertSelectorTextContains('.estado--vazio', 'Nenhum processo encontrado');
    }

    public function testOrdenacaoPorNumeroEPaginacao(): void
    {
        $crawler = $this->client->request('GET', '/processos/busca', ['ordem' => 'numero']);
        self::assertStringContainsString('0001234-56', $crawler->filter('table tbody tr')->first()->text());

        $crawler = $this->client->request('GET', '/processos/busca', ['ordem' => 'numero', 'pagina' => 2]);
        self::assertCount(4, $crawler->filter('table tbody tr'));
        self::assertStringContainsString('0112789-47', $crawler->filter('table tbody tr')->last()->text());
        self::assertSelectorTextContains('.paginacao__resumo', 'Página 2 de 2');
    }

    public function testPaginaAlemDoFimVoltaParaUltima(): void
    {
        $crawler = $this->client->request('GET', '/processos/busca', ['pagina' => 99]);

        self::assertCount(4, $crawler->filter('table tbody tr'));
    }

    public function testConteudoDoUsuarioEhEscapado(): void
    {
        $this->client->request('GET', '/', ['parte' => '<script>alert(1)</script>']);
        $html = (string) $this->client->getResponse()->getContent();

        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testSimulacaoDeErro(): void
    {
        $this->client->request('GET', '/processos/busca', ['simular' => 'erro']);

        self::assertResponseStatusCodeSame(503);
    }

    /** @return array<string, int> */
    private function indicadores(Crawler $crawler): array
    {
        $valores = [];
        $crawler->filter('[data-indicador]')->each(function (Crawler $card) use (&$valores) {
            $valores[$card->attr('data-indicador')] = (int) $card->filter('[data-indicador-valor]')->text();
        });

        return $valores;
    }
}
