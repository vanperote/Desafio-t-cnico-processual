<?php

namespace App\Entity;

use App\Repository\SituacaoRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Situação atual do processo (lista fixa: Em andamento, Aguardando ato, Baixado...).
 *
 * Extensão do modelo de apoio: a coluna "chave" é um identificador estável (slug)
 * usado na URL dos filtros (?situacao=em_andamento) e para escolher a variante visual
 * do badge, sem depender do texto da descrição nem do código numérico gerado pelo banco.
 */
#[ORM\Entity(repositoryClass: SituacaoRepository::class)]
#[ORM\Table(name: 'situacao')]
class Situacao
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'cod_sit')]
    private ?int $codigo = null;

    public function __construct(
        #[ORM\Column(length: 30, unique: true)]
        private string $chave,
        #[ORM\Column(length: 50)]
        private string $descricao,
        #[ORM\Column(type: 'smallint', options: ['default' => 0])]
        private int $ordem = 0,
    ) {
    }

    public function getCodigo(): ?int
    {
        return $this->codigo;
    }

    public function getChave(): string
    {
        return $this->chave;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function getOrdem(): int
    {
        return $this->ordem;
    }
}
