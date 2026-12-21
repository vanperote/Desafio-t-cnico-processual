<?php

namespace App\Entity;

use App\Repository\ProcessoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Dados principais do processo judicial.
 *
 * - numeroNormalizado: só dígitos do número CNJ, para que a busca aceite o número com ou sem máscara.
 * - dataUltimaMov: desnormalização prevista no modelo de apoio; é mantida por registrarMovimentacao()
 *   e permite ordenar a lista sem subconsultas.
 */
#[ORM\Entity(repositoryClass: ProcessoRepository::class)]
#[ORM\Table(name: 'processo')]
#[ORM\Index(name: 'idx_processo_numero_normalizado', columns: ['numero_normalizado'])]
#[ORM\Index(name: 'idx_processo_data_ultima_mov', columns: ['data_ultima_mov'])]
class Processo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $numeroProcesso;

    #[ORM\Column(length: 25)]
    private string $numeroNormalizado;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dataUltimaMov = null;

    /** @var Collection<int, ProcessoParte> */
    #[ORM\OneToMany(targetEntity: ProcessoParte::class, mappedBy: 'processo', cascade: ['persist'])]
    private Collection $partes;

    /** @var Collection<int, Movimentacao> */
    #[ORM\OneToMany(targetEntity: Movimentacao::class, mappedBy: 'processo', cascade: ['persist'])]
    #[ORM\OrderBy(['dataMovimentacao' => 'DESC'])]
    private Collection $movimentacoes;

    public function __construct(
        string $numeroProcesso,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'cod_classe', referencedColumnName: 'cod_classe', nullable: false)]
        private Classe $classe,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'cod_assunto', referencedColumnName: 'cod_assunto', nullable: false)]
        private Assunto $assunto,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'cod_sit', referencedColumnName: 'cod_sit', nullable: false)]
        private Situacao $situacao,
        #[ORM\Column(type: 'date_immutable')]
        private \DateTimeImmutable $dataDistribuicao,
        #[ORM\Column(type: 'text', nullable: true)]
        private ?string $descricao = null,
    ) {
        $this->numeroProcesso = trim($numeroProcesso);
        $this->numeroNormalizado = preg_replace('/\D+/', '', $this->numeroProcesso) ?? '';
        $this->partes = new ArrayCollection();
        $this->movimentacoes = new ArrayCollection();
    }

    public function adicionarParte(Parte $parte, Polo $polo): void
    {
        $this->partes->add(new ProcessoParte($this, $parte, $polo));
    }

    public function registrarMovimentacao(TipoMovimento $tipo, \DateTimeImmutable $data, string $descricao): Movimentacao
    {
        $movimentacao = new Movimentacao($this, $tipo, $data, $descricao);
        $this->movimentacoes->add($movimentacao);

        if (null === $this->dataUltimaMov || $data > $this->dataUltimaMov) {
            $this->dataUltimaMov = $data;
        }

        return $movimentacao;
    }

    public function alterarSituacao(Situacao $situacao): void
    {
        $this->situacao = $situacao;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroProcesso(): string
    {
        return $this->numeroProcesso;
    }

    public function getClasse(): Classe
    {
        return $this->classe;
    }

    public function getAssunto(): Assunto
    {
        return $this->assunto;
    }

    public function getSituacao(): Situacao
    {
        return $this->situacao;
    }

    public function getDataDistribuicao(): \DateTimeImmutable
    {
        return $this->dataDistribuicao;
    }

    public function getDataUltimaMov(): ?\DateTimeImmutable
    {
        return $this->dataUltimaMov;
    }

    public function getDescricao(): ?string
    {
        return $this->descricao;
    }

    /** @return Collection<int, ProcessoParte> */
    public function getPartes(): Collection
    {
        return $this->partes;
    }

    /** @return Collection<int, Movimentacao> */
    public function getMovimentacoes(): Collection
    {
        return $this->movimentacoes;
    }
}
