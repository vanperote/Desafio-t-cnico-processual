<?php

namespace App\Dto;

use Symfony\Component\HttpFoundation\Request;

/**
 * Critérios de busca normalizados a partir da query string.
 *
 * Toda entrada do usuário passa por aqui: valores são aparados, limitados em tamanho e
 * validados contra listas fechadas (ordem). Assim a camada de consulta nunca recebe texto cru.
 */
final class FiltroProcesso
{
    public const POR_PAGINA = 10;

    public const ORDEM_PADRAO = 'ultima_movimentacao';

    /** @var array<string, string> valor => rótulo exibido no "Ordenar por" */
    public const ORDENS = [
        'ultima_movimentacao' => 'Última movimentação',
        'distribuicao' => 'Data de distribuição',
        'numero' => 'Número do processo',
    ];

    public function __construct(
        public readonly ?string $numero = null,
        public readonly ?string $parte = null,
        public readonly ?string $situacao = null,
        public readonly string $ordem = self::ORDEM_PADRAO,
        public readonly int $pagina = 1,
    ) {
    }

    public static function deRequest(Request $request): self
    {
        // all() em vez de get(): parâmetros em formato de array (?parte[]=x) viram nulo em vez de erro 400.
        $q = $request->query->all();

        $ordem = self::texto($q['ordem'] ?? null, 30) ?? self::ORDEM_PADRAO;
        if (!\array_key_exists($ordem, self::ORDENS)) {
            $ordem = self::ORDEM_PADRAO;
        }

        return new self(
            numero: self::texto($q['numero'] ?? null, 30),
            parte: self::texto($q['parte'] ?? null, 100),
            situacao: self::texto($q['situacao'] ?? null, 30),
            ordem: $ordem,
            pagina: max(1, min(10_000, (int) (self::texto($q['pagina'] ?? null, 6) ?? 1))),
        );
    }

    public function temFiltro(): bool
    {
        return null !== $this->numero || null !== $this->parte || null !== $this->situacao;
    }

    /** Só os dígitos do número digitado (aceita com ou sem máscara CNJ). */
    public function numeroDigitos(): ?string
    {
        if (null === $this->numero) {
            return null;
        }

        return preg_replace('/\D+/', '', $this->numero) ?? '';
    }

    public function offset(): int
    {
        return ($this->pagina - 1) * self::POR_PAGINA;
    }

    public function naPagina(int $pagina): self
    {
        return new self($this->numero, $this->parte, $this->situacao, $this->ordem, max(1, $pagina));
    }

    /**
     * Parâmetros não vazios, para montar links (paginação, URL compartilhável).
     *
     * @return array<string, string|int>
     */
    public function paraQuery(): array
    {
        return array_filter([
            'numero' => $this->numero,
            'parte' => $this->parte,
            'situacao' => $this->situacao,
            'ordem' => self::ORDEM_PADRAO === $this->ordem ? null : $this->ordem,
            'pagina' => $this->pagina > 1 ? $this->pagina : null,
        ], static fn ($v) => null !== $v);
    }

    private static function texto(mixed $valor, int $max): ?string
    {
        if (!\is_scalar($valor)) {
            return null;
        }
        $valor = trim((string) $valor);

        return '' === $valor ? null : mb_substr($valor, 0, $max);
    }
}
