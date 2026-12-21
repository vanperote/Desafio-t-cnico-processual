<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Assunto do processo (ex.: Responsabilidade Civil). */
#[ORM\Entity]
#[ORM\Table(name: 'assunto')]
class Assunto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_assunto')]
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
