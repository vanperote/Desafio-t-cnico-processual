<?php

namespace App\Entity;

use App\Repository\FavoritoRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Processo marcado com estrela para acompanhamento.
 *
 * Extensão do modelo de apoio. Como o desafio dispensa login, existe um único "usuário";
 * a unicidade é por processo. Quando houver autenticação, basta acrescentar usuario_id
 * e trocar a unique constraint para (usuario_id, processo_id).
 */
#[ORM\Entity(repositoryClass: FavoritoRepository::class)]
#[ORM\Table(name: 'favorito')]
#[ORM\UniqueConstraint(name: 'uniq_favorito_processo', columns: ['processo_id'])]
class Favorito
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $criadoEm;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Processo $processo,
    ) {
        $this->criadoEm = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProcesso(): Processo
    {
        return $this->processo;
    }

    public function getCriadoEm(): \DateTimeImmutable
    {
        return $this->criadoEm;
    }
}
