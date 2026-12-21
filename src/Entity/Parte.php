<?php

namespace App\Entity;

use App\Util\TextoBusca;
use Doctrine\ORM\Mapping as ORM;

/**
 * Pessoa física ou jurídica envolvida em processos.
 *
 * "nomeBusca" é uma cópia normalizada do nome (minúsculas, sem acentos) mantida pela própria
 * entidade. Permite buscar "joao" e encontrar "João" de forma portável entre PostgreSQL e MySQL,
 * sem depender de extensões como unaccent.
 */
#[ORM\Entity]
#[ORM\Table(name: 'parte')]
#[ORM\Index(name: 'idx_parte_nome_busca', columns: ['nome_busca'])]
class Parte
{
    public const TIPO_FISICA = 'PF';
    public const TIPO_JURIDICA = 'PJ';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    private string $nome;

    #[ORM\Column(length: 200)]
    private string $nomeBusca;

    public function __construct(
        string $nome,
        #[ORM\Column(length: 2, options: ['fixed' => true])]
        private string $tipo,
        #[ORM\Column(length: 20)]
        private string $cpfCnpj,
        #[ORM\Column(length: 1, options: ['fixed' => true])]
        private string $advogado = 'N',
    ) {
        if (!\in_array($tipo, [self::TIPO_FISICA, self::TIPO_JURIDICA], true)) {
            throw new \InvalidArgumentException('Tipo de parte inválido: '.$tipo);
        }
        if (!\in_array($advogado, ['S', 'N'], true)) {
            throw new \InvalidArgumentException('Indicador de advogado deve ser S ou N.');
        }
        $this->renomear($nome);
    }

    public function renomear(string $nome): void
    {
        $this->nome = trim($nome);
        $this->nomeBusca = TextoBusca::normalizar($this->nome);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function getCpfCnpj(): string
    {
        return $this->cpfCnpj;
    }

    public function temAdvogado(): bool
    {
        return 'S' === $this->advogado;
    }
}
