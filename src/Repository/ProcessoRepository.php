<?php

namespace App\Repository;

use App\Dto\FiltroProcesso;
use App\Entity\Favorito;
use App\Entity\Processo;
use App\Entity\ProcessoParte;
use App\Util\TextoBusca;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Consultas de processo. Todos os valores do usuário entram como parâmetros (nunca concatenados).
 *
 * @extends ServiceEntityRepository<Processo>
 */
class ProcessoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Processo::class);
    }

    /**
     * Página de processos que atendem ao filtro, já com classe e situação carregadas (to-one, sem N+1).
     *
     * @return list<Processo>
     */
    public function buscarPagina(FiltroProcesso $filtro): array
    {
        $qb = $this->consultaFiltrada($filtro)
            ->addSelect('c', 's')
            ->innerJoin('p.classe', 'c')
            ->setFirstResult($filtro->offset())
            ->setMaxResults(FiltroProcesso::POR_PAGINA);

        match ($filtro->ordem) {
            'numero' => $qb->orderBy('p.numeroProcesso', 'ASC'),
            'distribuicao' => $qb->orderBy('p.dataDistribuicao', 'DESC')->addOrderBy('p.id', 'DESC'),
            default => $qb->orderBy('p.dataUltimaMov', 'DESC')->addOrderBy('p.id', 'DESC'),
        };

        return $qb->getQuery()->getResult();
    }

    /**
     * Total por situação para o mesmo filtro (alimenta os indicadores e o total).
     *
     * @return array<string, int> chave da situação => quantidade
     */
    public function contarPorSituacao(FiltroProcesso $filtro): array
    {
        $linhas = $this->consultaFiltrada($filtro)
            ->select('s.chave AS chave', 'COUNT(p.id) AS quantidade')
            ->groupBy('s.chave')
            ->getQuery()
            ->getArrayResult();

        $contagem = [];
        foreach ($linhas as $linha) {
            $contagem[$linha['chave']] = (int) $linha['quantidade'];
        }

        return $contagem;
    }

    /**
     * Vínculos processo-parte (com parte e polo) dos processos informados, numa única consulta.
     *
     * @param list<int> $ids
     *
     * @return list<ProcessoParte>
     */
    public function buscarPartes(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        return $this->getEntityManager()->createQueryBuilder()
            ->select('pp', 'pa', 'po')
            ->from(ProcessoParte::class, 'pp')
            ->innerJoin('pp.parte', 'pa')
            ->innerJoin('pp.polo', 'po')
            ->where('IDENTITY(pp.processo) IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('pp.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** Processo com tudo o que o painel de detalhes precisa (classe, assunto, situação). */
    public function buscarDetalhe(int $id): ?Processo
    {
        return $this->createQueryBuilder('p')
            ->addSelect('c', 'a', 's')
            ->innerJoin('p.classe', 'c')
            ->innerJoin('p.assunto', 'a')
            ->innerJoin('p.situacao', 's')
            ->where('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Processos favoritados, do mais recentemente marcado para o mais antigo.
     *
     * @return list<Processo>
     */
    public function buscarFavoritos(): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('c', 's')
            ->innerJoin('p.classe', 'c')
            ->innerJoin('p.situacao', 's')
            ->innerJoin(Favorito::class, 'f', 'WITH', 'f.processo = p')
            ->orderBy('f.criadoEm', 'DESC')
            ->addOrderBy('f.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** Base comum: aplica número, parte e situação (isolados ou combinados). */
    private function consultaFiltrada(FiltroProcesso $filtro): QueryBuilder
    {
        $qb = $this->createQueryBuilder('p')->innerJoin('p.situacao', 's');

        if (null !== $filtro->numero) {
            $digitos = $filtro->numeroDigitos();
            if ('' === $digitos) {
                // Texto sem nenhum dígito nunca corresponde a um número de processo.
                $qb->andWhere('1 = 0');
            } else {
                $qb->andWhere('p.numeroNormalizado LIKE :numero')
                    ->setParameter('numero', '%'.TextoBusca::escaparLike($digitos).'%');
            }
        }

        if (null !== $filtro->parte) {
            $sub = $this->getEntityManager()->createQueryBuilder()
                ->select('1')
                ->from(ProcessoParte::class, 'fpp')
                ->innerJoin('fpp.parte', 'fpa')
                ->where('fpp.processo = p')
                ->andWhere('fpa.nomeBusca LIKE :parte');

            $qb->andWhere($qb->expr()->exists($sub->getDQL()))
                ->setParameter('parte', '%'.TextoBusca::escaparLike(TextoBusca::normalizar($filtro->parte)).'%');
        }

        if (null !== $filtro->situacao) {
            $qb->andWhere('s.chave = :situacao')->setParameter('situacao', $filtro->situacao);
        }

        return $qb;
    }
}
