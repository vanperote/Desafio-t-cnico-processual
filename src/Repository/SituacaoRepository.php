<?php

namespace App\Repository;

use App\Entity\Situacao;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Situacao>
 */
class SituacaoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Situacao::class);
    }

    /** @return list<Situacao> na ordem de exibição */
    public function todasOrdenadas(): array
    {
        return $this->findBy([], ['ordem' => 'ASC', 'codigo' => 'ASC']);
    }
}
