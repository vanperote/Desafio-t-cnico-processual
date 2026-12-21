# 04 · Componentes Twig

Componentes anônimos em `templates/components/` (Symfony UX Twig Component). Cada um declara seus parâmetros com
`{% props %}` e aceita atributos extras do chamador (`class`, `data-*`...) via `attributes`. Nenhum lê dados globais
nem entidades Doctrine: recebem valores simples ou o DTO `ProcessoResumo`.

## Obrigatórios

### `Badge`
| Prop | Tipo | Padrão | |
|---|---|---|---|
| `texto` | string | — | rótulo |
| `variante` | `info` \| `alerta` \| `sucesso` \| `perigo` \| `neutro` | `neutro` | valor fora da lista cai em `neutro` |

```twig
<twig:Badge :texto="p.situacaoDescricao" :variante="situacao_variante(p.situacaoChave)" />
```
Usado em: linha da tabela, card mobile, painel de detalhes.

### `CampoFiltro`
| Prop | Tipo | Padrão |
|---|---|---|
| `id`, `nome`, `rotulo` | string | obrigatórios |
| `tipo` | `text` \| `search` \| `select` | `text` |
| `valor` | string\|null | `null` |
| `placeholder`, `icone`, `ajuda` | string\|null | `null` |
| `opcoes` | `{valor: rótulo}` (select) | `{}` |
| `opcaoVazia` | string\|null (select) | `null` |
| `rotuloVisivel` | bool | `true` |
| `controle` | mapa de atributos do `<input>/<select>` | `{}` |

```twig
<twig:CampoFiltro id="filtro-ordem" nome="ordem" rotulo="Ordenar por" tipo="select" class="campo-filtro--inline"
                  :opcoes="ordens" :valor="filtro.ordem"
                  :controle="{form: 'form-filtros', 'data-action': 'consulta#ordenar'}" />
```
Usado em: Número, Parte, Situação (formulário) e "Ordenar por" (cabeçalho dos resultados, associado ao formulário pelo atributo `form`).
`<label for>` sempre associado; `ajuda` vira `aria-describedby`. Os atributos de `controle` passam pela função `atributos()`, que valida o nome e escapa o valor.

### `CardIndicador`
| Prop | Tipo | Padrão |
|---|---|---|
| `valor` | int | — |
| `rotulo` | string | — |
| `icone` | nome do ícone | `folder2` |
| `variante` | como no Badge | `neutro` |
| `chave` | string\|null | `null` — vira `data-indicador`, usado pelo JS em Favoritos |

Usado em: Consulta (total + por situação) e Favoritos (resumo dos favoritados).

### `ItemResultado`
| Prop | Tipo | Padrão |
|---|---|---|
| `processo` | `App\Dto\ProcessoResumo` | — |
| `variante` | `linha` (`<tr>`) \| `card` (`<article>`) | `linha` |

Usado em: tabela e cards, na Consulta e em Favoritos (via `processo/_lista.html.twig`).
Número e botão "Detalhes" disparam `detalhes#abrir`; o botão tem `aria-label` com o número do processo (vários "Detalhes" na página precisam ser distinguíveis).

## De apoio

| Componente | Função |
|---|---|
| `BotaoFavorito` | Botão de alternância com `aria-pressed`; liga o controller `favorito`. Usado na tabela, no card e no painel. |
| `EstadoMensagem` | `carregando` (`role=status` + spinner), `vazio`, `erro` (`role=alert`); bloco `content` para ações. |
| `Icone` | SVG inline (Bootstrap Icons, MIT), `aria-hidden` por padrão; `titulo` o torna `role=img`. O único `|raw` do projeto está aqui e só imprime caminhos SVG fixos do próprio template. |

## Função Twig `AparenciaExtension`

- `situacao_variante(chave)` / `situacao_icone(chave)` — mapa situação → aparência.
- `atributos(mapa)` — renderiza atributos HTML com nome validado e valor escapado.
