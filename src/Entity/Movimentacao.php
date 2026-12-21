<?php

namespace App\Entity;

use App\Repository\MovimentacaoRepository;
use Doctrine\ORM\Mapping as ORM;

/** Histórico de movimentações do processo. */
#[ORM\Entity(repositoryClass: MovimentacaoRepository::class)]
#[ORM\Table(name: 'movimentacao')]
#[ORM\Index(name: 'idx_movimentacao_processo_data', columns: ['processo_id', 'data_movimentacao'])]
class Movimentacao
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'movimentacoes')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Processo $processo,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'cod_tipo_mov', referencedColumnName: 'cod_tipo_mov', nullable: false)]
        private TipoMovimento $tipo,
        #[ORM\Column]
        private \DateTimeImmutable $dataMovimentacao,
        #[ORM\Column(type: 'text')]
        private string $descricao,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProcesso(): Processo
    {
        return $this->processo;
    }

    public function getTipo(): TipoMovimento
    {
        return $this->tipo;
    }

    public function getDataMovimentacao(): \DateTimeImmutable
    {
        return $this->dataMovimentacao;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }
}
