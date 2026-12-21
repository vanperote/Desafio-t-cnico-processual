<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Mapeia a chave da situação para a aparência (variante de cor e ícone).
 *
 * Fica na camada de apresentação, e não no banco: os componentes Badge e CardIndicador
 * são genéricos (recebem "variante"), e quem decide a cor de cada situação é este mapa.
 * Situações novas cadastradas no banco funcionam com a aparência neutra até serem mapeadas aqui.
 */
final class AparenciaExtension extends AbstractExtension
{
    private const SITUACOES = [
        'total' => ['variante' => 'neutro', 'icone' => 'folder2'],
        'em_andamento' => ['variante' => 'info', 'icone' => 'arrow-repeat'],
        'aguardando_ato' => ['variante' => 'alerta', 'icone' => 'hourglass-split'],
        'baixado' => ['variante' => 'sucesso', 'icone' => 'check-circle'],
        'suspenso' => ['variante' => 'perigo', 'icone' => 'exclamation-triangle'],
    ];

    public function getFunctions(): array
    {
        return [
            new TwigFunction('situacao_variante', fn (string $chave): string => self::SITUACOES[$chave]['variante'] ?? 'neutro'),
            new TwigFunction('situacao_icone', fn (string $chave): string => self::SITUACOES[$chave]['icone'] ?? 'tag'),
            new TwigFunction('atributos', $this->atributos(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * Renderiza um mapa de atributos HTML com nome e valor escapados.
     *
     * @param array<string, scalar|null> $atributos
     */
    public function atributos(array $atributos): string
    {
        $html = [];
        foreach ($atributos as $nome => $valor) {
            if (null === $valor || false === $valor || !preg_match('/^[a-zA-Z_:][a-zA-Z0-9_.:-]*$/', (string) $nome)) {
                continue;
            }
            $html[] = true === $valor
                ? $nome
                : \sprintf('%s="%s"', $nome, htmlspecialchars((string) $valor, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'));
        }

        return implode(' ', $html);
    }
}
