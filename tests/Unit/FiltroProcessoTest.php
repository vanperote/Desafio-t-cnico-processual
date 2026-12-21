<?php

namespace App\Tests\Unit;

use App\Dto\FiltroProcesso;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class FiltroProcessoTest extends TestCase
{
    public function testValoresVaziosViramNulo(): void
    {
        $filtro = FiltroProcesso::deRequest(new Request(['numero' => '   ', 'parte' => '', 'situacao' => null]));

        self::assertNull($filtro->numero);
        self::assertNull($filtro->parte);
        self::assertNull($filtro->situacao);
        self::assertFalse($filtro->temFiltro());
        self::assertSame(1, $filtro->pagina);
    }

    public function testNumeroAceitaMascaraOuSoDigitos(): void
    {
        self::assertSame('00012345620248190001', (new FiltroProcesso(numero: '0001234-56.2024.8.19.0001'))->numeroDigitos());
        self::assertSame('0001234', (new FiltroProcesso(numero: '0001234'))->numeroDigitos());
    }

    public function testOrdemForaDaListaUsaPadrao(): void
    {
        $filtro = FiltroProcesso::deRequest(new Request(['ordem' => 'p.id; DROP TABLE processo']));

        self::assertSame(FiltroProcesso::ORDEM_PADRAO, $filtro->ordem);
    }

    public function testLimitaTamanhoEPaginaInvalida(): void
    {
        $filtro = FiltroProcesso::deRequest(new Request(['parte' => str_repeat('a', 500), 'pagina' => '-3']));

        self::assertSame(100, mb_strlen((string) $filtro->parte));
        self::assertSame(1, $filtro->pagina);
    }

    public function testIgnoraArraysNaQueryString(): void
    {
        $filtro = FiltroProcesso::deRequest(new Request(['parte' => ['x' => 'y']]));

        self::assertNull($filtro->parte);
    }

    public function testParaQueryOmitePadroes(): void
    {
        $filtro = new FiltroProcesso(parte: 'Ana', situacao: 'baixado', pagina: 2);

        self::assertSame(['parte' => 'Ana', 'situacao' => 'baixado', 'pagina' => 2], $filtro->paraQuery());
        self::assertSame(['parte' => 'Ana', 'situacao' => 'baixado'], $filtro->naPagina(1)->paraQuery());
    }
}
