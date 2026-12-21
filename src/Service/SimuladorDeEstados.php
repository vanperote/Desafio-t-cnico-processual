<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Permite demonstrar os estados da interface sem mexer no banco:
 *   ?simular=lento  → atrasa a resposta em 1,5 s (estado "Carregando")
 *   ?simular=erro   → responde 503 (estado "Erro")
 *
 * Só funciona com APP_SIMULACAO=1 (padrão em dev/test; desligado em .env.prod).
 */
final class SimuladorDeEstados
{
    public function __construct(private readonly bool $simulacaoHabilitada)
    {
    }

    public function aplicar(Request $request): void
    {
        if (!$this->simulacaoHabilitada) {
            return;
        }

        match ($request->query->get('simular')) {
            'lento' => usleep(1_500_000),
            'erro' => throw new HttpException(503, 'Falha simulada (?simular=erro).'),
            default => null,
        };
    }
}
