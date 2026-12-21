<?php

namespace App\Entity;

use App\Repository\ClasseRepository;
use Doctrine\ORM\Mapping as ORM;

/** Classificação processual (ex.: Ação Civil Pública). */
#[ORM\Entity(repositoryClass: ClasseRepository::class)]
#[ORM\Table(name: 'classe')]
class Classe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_classe')]
    private ?int $codigo = null;

    public function __construct(
        #[ORM\Column(length: 100)]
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
