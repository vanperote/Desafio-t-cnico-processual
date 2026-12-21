<?php

namespace App\Dto;

final class ResultadoBusca
{
    /**
     * @param list<ProcessoResumo> $itens
     * @param list<Indicador>      $indicadores
     */
    public function __construct(
        public readonly FiltroProcesso $filtro,
        public readonly array $itens,
        public readonly int $total,
        public readonly array $indicadores,
    ) {
    }

    public function totalPaginas(): int
    {
        return max(1, (int) ceil($this->total / FiltroProcesso::POR_PAGINA));
    }

    public function vazio(): bool
    {
        return 0 === $this->total;
    }
}
