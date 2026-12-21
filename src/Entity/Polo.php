<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Papel da parte no processo (Autor, Réu, Terceiro, Interessado). */
#[ORM\Entity]
#[ORM\Table(name: 'polo')]
class Polo
{
    public const ATIVO = 'Autor';
    public const PASSIVO = 'Réu';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_polo')]
    private ?int $codigo = null;

    public function __construct(
        #[ORM\Column(length: 50)]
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

    public function isAtivo(): bool
    {
        return self::ATIVO === $this->descricao;
    }

    public function isPassivo(): bool
    {
        return self::PASSIVO === $this->descricao;
    }
}
