<?php

namespace App\Repository;

use App\Entity\Favorito;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Favorito>
 */
class FavoritoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Favorito::class);
    }

    /**
     * Quais dos processos informados estão favoritados.
     *
     * @param list<int> $ids
     *
     * @return array<int, true> conjunto de ids de processo
     */
    public function idsFavoritados(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $linhas = $this->createQueryBuilder('f')
            ->select('IDENTITY(f.processo) AS processo')
            ->where('IDENTITY(f.processo) IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getSingleColumnResult();

        return array_fill_keys(array_map('intval', $linhas), true);
    }

    public function doProcesso(int $processoId): ?Favorito
    {
        return $this->createQueryBuilder('f')
            ->where('IDENTITY(f.processo) = :id')
            ->setParameter('id', $processoId)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
