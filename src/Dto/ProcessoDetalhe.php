<?php

namespace App\Dto;

final class ProcessoDetalhe
{
    /**
     * @param list<array{nome: string, polo: string, tipo: string}>                       $partes
     * @param list<array{tipo: string, data: \DateTimeImmutable, descricao: string}> $movimentacoes cronologia, mais recente primeiro
     */
    public function __construct(
        public readonly ProcessoResumo $resumo,
        public readonly string $assunto,
        public readonly \DateTimeImmutable $dataDistribuicao,
        public readonly ?string $descricao,
        public readonly array $partes,
        public readonly array $movimentacoes,
    ) {
    }
}
