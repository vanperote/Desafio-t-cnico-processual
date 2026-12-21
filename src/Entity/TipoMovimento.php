<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Tipo da movimentação (Despacho, Decisão, Sentença, Juntada...). */
#[ORM\Entity]
#[ORM\Table(name: 'tipo_movimento')]
class TipoMovimento
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_tipo_mov')]
    private ?int $codigo = null;

    public function __construct(
        #[ORM\Column(length: 200)]
        private string $descricao,
    ) {
    }

    public function getCodigo(): ?int
    {
        return $this->codigo;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }
}
