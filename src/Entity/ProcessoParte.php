<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Vínculo N:N entre processo e parte, definindo o polo da parte naquele processo. */
#[ORM\Entity]
#[ORM\Table(name: 'processo_parte')]
#[ORM\UniqueConstraint(name: 'uniq_processo_parte_polo', columns: ['processo_id', 'parte_id', 'cod_polo'])]
class ProcessoParte
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'partes')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Processo $processo,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Parte $parte,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'cod_polo', referencedColumnName: 'cod_polo', nullable: false)]
        private Polo $polo,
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

    public function getParte(): Parte
    {
        return $this->parte;
    }

    public function getPolo(): Polo
    {
        return $this->polo;
    }
}
