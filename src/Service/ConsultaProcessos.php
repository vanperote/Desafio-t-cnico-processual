<?php

namespace App\Service;

use App\Dto\FiltroProcesso;
use App\Dto\Indicador;
use App\Dto\ProcessoDetalhe;
use App\Dto\ProcessoResumo;
use App\Dto\ResultadoBusca;
use App\Entity\Movimentacao;
use App\Entity\Processo;
use App\Repository\FavoritoRepository;
use App\Repository\MovimentacaoRepository;
use App\Repository\ProcessoRepository;
use App\Repository\SituacaoRepository;

/**
 * Caso de uso "consultar processos": orquestra os repositórios e entrega modelos de leitura
 * prontos para a camada de apresentação. Cada página custa um número fixo de consultas
 * (contagem, página, partes, últimas movimentações, favoritos), independente do tamanho.
 */
final class ConsultaProcessos
{
    public function __construct(
        private readonly ProcessoRepository $processos,
        private readonly MovimentacaoRepository $movimentacoes,
        private readonly FavoritoRepository $favoritos,
        private readonly SituacaoRepository $situacoes,
    ) {
    }

    public function buscar(FiltroProcesso $filtro): ResultadoBusca
    {
        $contagem = $this->processos->contarPorSituacao($filtro);
        $total = array_sum($contagem);

        // Página fora do intervalo (ex.: filtro mudou) volta para a última página válida.
        $ultimaPagina = max(1, (int) ceil($total / FiltroProcesso::POR_PAGINA));
        if ($filtro->pagina > $ultimaPagina) {
            $filtro = $filtro->naPagina($ultimaPagina);
        }

        $itens = $total > 0 ? $this->resumir($this->processos->buscarPagina($filtro)) : [];

        return new ResultadoBusca($filtro, $itens, $total, $this->indicadores($contagem));
    }

    /**
     * @return array{itens: list<ProcessoResumo>, indicadores: list<Indicador>}
     */
    public function favoritos(): array
    {
        $itens = $this->resumir($this->processos->buscarFavoritos());

        $contagem = [];
        foreach ($itens as $item) {
            $contagem[$item->situacaoChave] = ($contagem[$item->situacaoChave] ?? 0) + 1;
        }

        return ['itens' => $itens, 'indicadores' => $this->indicadores($contagem, 'Processos favoritados')];
    }

    public function detalhar(int $id): ?ProcessoDetalhe
    {
        $processo = $this->processos->buscarDetalhe($id);
        if (null === $processo) {
            return null;
        }

        $historico = $this->movimentacoes->historico($id);
        $resumo = $this->resumir([$processo], $historico[0] ?? null)[0];

        $partes = array_map(static fn ($pp) => [
            'nome' => $pp->getParte()->getNome(),
            'polo' => $pp->getPolo()->getDescricao(),
            'tipo' => $pp->getParte()->getTipo(),
        ], $this->processos->buscarPartes([$id]));

        return new ProcessoDetalhe(
            resumo: $resumo,
            assunto: $processo->getAssunto()->getDescricao(),
            dataDistribuicao: $processo->getDataDistribuicao(),
            descricao: $processo->getDescricao(),
            partes: $partes,
            movimentacoes: array_map(static fn (Movimentacao $m) => [
                'tipo' => $m->getTipo()->getDescricao(),
                'data' => $m->getDataMovimentacao(),
                'descricao' => $m->getDescricao(),
            ], $historico),
        );
    }

    /**
     * @param list<Processo> $processos
     *
     * @return list<ProcessoResumo>
     */
    private function resumir(array $processos, ?Movimentacao $ultimaConhecida = null): array
    {
        $ids = array_map(static fn (Processo $p) => (int) $p->getId(), $processos);

        $polos = [];
        foreach ($this->processos->buscarPartes($ids) as $vinculo) {
            $lado = $vinculo->getPolo()->isPassivo() ? 'passivo' : ($vinculo->getPolo()->isAtivo() ? 'ativo' : null);
            if (null !== $lado) {
                $polos[$vinculo->getProcesso()->getId()][$lado][] = $vinculo->getParte()->getNome();
            }
        }

        $ultimas = null !== $ultimaConhecida
            ? [$ultimaConhecida->getProcesso()->getId() => $ultimaConhecida]
            : $this->movimentacoes->ultimasPorProcesso($ids);
        $favoritados = $this->favoritos->idsFavoritados($ids);

        return array_map(static function (Processo $p) use ($polos, $ultimas, $favoritados) {
            $id = (int) $p->getId();
            $ultima = $ultimas[$id] ?? null;

            return new ProcessoResumo(
                id: $id,
                numero: $p->getNumeroProcesso(),
                poloAtivo: $polos[$id]['ativo'] ?? [],
                poloPassivo: $polos[$id]['passivo'] ?? [],
                classe: $p->getClasse()->getDescricao(),
                situacaoChave: $p->getSituacao()->getChave(),
                situacaoDescricao: $p->getSituacao()->getDescricao(),
                ultimaMovTipo: $ultima?->getTipo()->getDescricao(),
                ultimaMovData: $ultima?->getDataMovimentacao() ?? $p->getDataUltimaMov(),
                favorito: isset($favoritados[$id]),
            );
        }, $processos);
    }

    /**
     * Indicadores sempre na mesma ordem e com todas as situações (inclusive zeradas),
     * para que a grade não "pule" quando um filtro zera uma situação.
     *
     * @param array<string, int> $contagem
     *
     * @return list<Indicador>
     */
    private function indicadores(array $contagem, string $rotuloTotal = 'Processos encontrados'): array
    {
        $indicadores = [new Indicador('total', $rotuloTotal, array_sum($contagem))];
        foreach ($this->situacoes->todasOrdenadas() as $situacao) {
            $indicadores[] = new Indicador($situacao->getChave(), $situacao->getDescricao(), $contagem[$situacao->getChave()] ?? 0);
        }

        return $indicadores;
    }
}
