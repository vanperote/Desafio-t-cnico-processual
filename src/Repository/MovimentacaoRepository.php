<?php

namespace App\Repository;

use App\Entity\Movimentacao;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Movimentacao>
 */
class MovimentacaoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Movimentacao::class);
    }

    /**
     * Última movimentação de cada processo informado (uma consulta para a página inteira).
     *
     * @param list<int> $ids
     *
     * @return array<int, Movimentacao> id do processo => movimentação
     */
    public function ultimasPorProcesso(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $movimentacoes = $this->createQueryBuilder('m')
            ->addSelect('t')
            ->innerJoin('m.tipo', 't')
            ->where('IDENTITY(m.processo) IN (:ids)')
            ->andWhere('m.dataMovimentacao = (
                SELECT MAX(m2.dataMovimentacao) FROM '.Movimentacao::class.' m2 WHERE m2.processo = m.processo
            )')
            ->setParameter('ids', $ids)
            ->orderBy('m.id', 'DESC')
            ->getQuery()
            ->getResult();

        $porProcesso = [];
        foreach ($movimentacoes as $movimentacao) {
            $porProcesso[$movimentacao->getProcesso()->getId()] ??= $movimentacao;
        }

        return $porProcesso;
    }

    /**
     * Histórico completo, do mais recente para o mais antigo.
     *
     * @return list<Movimentacao>
     */
    public function historico(int $processoId): array
    {
        return $this->createQueryBuilder('m')
            ->addSelect('t')
            ->innerJoin('m.tipo', 't')
            ->where('IDENTITY(m.processo) = :id')
            ->setParameter('id', $processoId)
            ->orderBy('m.dataMovimentacao', 'DESC')
            ->addOrderBy('m.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
