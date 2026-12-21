<?php

namespace App\Dto;

/**
 * Modelo de leitura de uma linha de resultado.
 * Os componentes Twig recebem este objeto (ou seus campos), nunca a entidade Doctrine.
 */
final class ProcessoResumo
{
    /**
     * @param list<string> $poloAtivo
     * @param list<string> $poloPassivo
     */
    public function __construct(
        public readonly int $id,
        public readonly string $numero,
        public readonly array $poloAtivo,
        public readonly array $poloPassivo,
        public readonly string $classe,
        public readonly string $situacaoChave,
        public readonly string $situacaoDescricao,
        public readonly ?string $ultimaMovTipo,
        public readonly ?\DateTimeImmutable $ultimaMovData,
        public readonly bool $favorito = false,
    ) {
    }

    /** "Autor × Réu" - com várias partes no mesmo polo, junta por vírgula. */
    public function partesTexto(): string
    {
        $ativo = implode(', ', $this->poloAtivo);
        $passivo = implode(', ', $this->poloPassivo);

        return match (true) {
            '' !== $ativo && '' !== $passivo => $ativo.' × '.$passivo,
            default => $ativo.$passivo,
        };
    }
}
