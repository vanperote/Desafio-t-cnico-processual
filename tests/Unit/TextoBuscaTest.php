<?php

namespace App\Tests\Unit;

use App\Util\TextoBusca;
use PHPUnit\Framework\TestCase;

final class TextoBuscaTest extends TestCase
{
    public function testRemoveAcentosCaixaEEspacosExtras(): void
    {
        self::assertSame('joao da silva', TextoBusca::normalizar('  JOÃO   da Silva '));
        self::assertSame('municipio de vila nova', TextoBusca::normalizar('Município de Vila Nova'));
    }

    public function testEscapaCuringasDoLike(): void
    {
        self::assertSame('100\%\_a\\\\b', TextoBusca::escaparLike('100%_a\b'));
    }
}
