# 05 · Front-end, acessibilidade e responsividade

## Módulos JavaScript (sem framework)

`assets/app.js` carrega o CSS e `assets/js/main.js`, que inicializa os módulos uma única vez.
Todos usam **delegação de eventos**: o ouvinte fica no documento (ou na região da página), então botões e links que chegam
depois via fetch funcionam sem precisar religar nada.

| Módulo | Onde atua | Responsabilidade |
|---|---|---|
| `consulta.js` | `[data-consulta]` | intercepta Buscar / Limpar / Ordenar / paginação; monta a query a partir do `FormData`; `fetch` do fragmento; estados carregando/erro; `pushState` + `popstate`; anuncia o total para leitores de tela |
| `detalhes.js` | qualquer `[data-detalhes-url]` | abre o offcanvas, carrega o fragmento, foco no título após a animação, "Tentar novamente", devolve o foco ao fechar |
| `favoritos.js` | qualquer `.btn-favorito` | atualização otimista, `PUT`/`DELETE` com CSRF, rollback + aviso em caso de falha, sincroniza as estrelas do mesmo processo |
| `favoritos-lista.js` | `[data-favoritos-lista]` | ao desmarcar, remove o item (tabela e card), recalcula contagem e indicadores, mostra "Favoritos vazio" |
| `aviso.js` | `#aviso` | toast do Bootstrap com texto via `textContent` |
| `eventos.js` | — | nomes dos eventos customizados, `emitir()`, `avisar()`, `anunciar()` (aria-live) |
| `fragmento.js` | — | `fetch` só da mesma origem, `redirect: 'error'`, valida status e `Content-Type`, converte com `DOMParser` (scripts não executam) e `clonarModelo()` para os `<template>` de estado |

**Contratos no HTML (atributos `data-*`)**

| Atributo | Significado |
|---|---|
| `data-detalhes-url` + `data-processo` | abre o painel desse processo |
| `data-favorito-url` + `data-processo` (na `.btn-favorito`) | estrela do processo |
| `data-acao="limpar-filtros" \| "ordenar" \| "consulta-tentar" \| "detalhes-tentar"` | ações explícitas |
| `data-pagina` | link de paginação (o `href` real continua valendo sem JS) |
| `data-processo-id`, `data-situacao` | identificam o item na lista (remoção e foco) |

**Por que eventos customizados para a estrela?** As estrelas do mesmo processo estão em lugares sem relação de parentesco
(tabela, card, painel). O evento `favorito:alterado` com `{processo, favorito}` desacopla os módulos: `favoritos.js` não
sabe que a página de Favoritos existe, e `favoritos-lista.js` só escuta.

## Segurança do conteúdo dinâmico

- Todo texto vindo do banco ou da URL passa pelo autoescape do Twig (inclusive nos fragmentos assíncronos).
- No JS não há `innerHTML` com string montada no cliente: mensagens usam `textContent`; estruturas vêm de `<template>` ou de fragmentos do próprio servidor.
- Entrada validada em `FiltroProcesso` (tamanho, lista fechada para ordenação, arrays ignorados) e consultas sempre parametrizadas; curingas do `LIKE` escapados.
- Favoritos exigem token CSRF; endpoints de fragmento com `Cache-Control: no-store`.
- Teste automatizado garante que `<script>` digitado no filtro volta escapado.

## Acessibilidade

- Landmarks: `header`, `nav[aria-label=Principal]` com `aria-current="page"`, `main`, `footer`; link "Pular para o conteúdo".
- Formulário com `role="search"`, rótulos associados e alvos de toque ≥ 40–44 px.
- Tabela com `<caption>` (oculta), `<th scope>` nas colunas e no número de cada linha.
- Botões nativos em tudo que é clicável (o número do processo é `<button>` estilizado como link, porque abre painel e não navega).
- Estrela: botão de alternância com `aria-pressed` e rótulo "Favoritar processo X".
- Busca: `aria-busy` na região + região `aria-live` anunciando "N processos encontrados"/"Nenhum processo encontrado"; após paginar, o foco vai para o título "Resultados".
- Painel: Bootstrap mantém o foco dentro; ESC/backdrop/X fecham; foco no número do processo ao abrir e no botão de origem ao fechar.
- Erros com `role="alert"`; carregando com `role="status"`.
- Foco visível em tudo (`:focus-visible` com contorno de 3 px) e `prefers-reduced-motion` respeitado.
- Cores dos badges com contraste AA para o texto.

## Responsividade

| Faixa | Filtros | Indicadores | Resultados |
|---|---|---|---|
| < 576 px (375) | 1 coluna | 2×2, ícone acima | cards, 1 coluna |
| 576–991 px (768) | 2 colunas | 2×2 | cards, 2 colunas |
| ≥ 992 px | 2 → 4 colunas (≥ 1200) | 4 em linha | tabela |

Na tabela, `table-layout: fixed` + larguras em % + quebra de texto nas colunas de conteúdo; número, badge e botões não quebram.
Em 1280 px o `.container` tem 1140 px e a tabela cabe inteira.

## Verificação

Executada com navegador headless (Chrome) contra o servidor local:

| Verificação | 375 | 768 | 1280 |
|---|---|---|---|
| `document.documentElement.scrollWidth === innerWidth` (Consulta e Favoritos) | ✔ | ✔ | ✔ |
| Erros de console na carga | 0 | 0 | 0 |

Fluxo em 1280 px: Parte "vila nova" + "Em andamento" → 2 resultados e URL `?parte=vila+nova&situacao=em_andamento`;
troca para "Baixado" → estado vazio; "Limpar filtros" → 10 itens e URL limpa; "Ordenar por número" → `?ordem=numero`;
página 2 → 4 itens; Voltar → página 1; "Detalhes" via Enter → painel aberto, 4 movimentações, foco no número;
estrela no painel → estrela da linha muda junto; ESC → painel fecha e foco volta ao botão "Detalhes";
`?simular=erro` → estado de erro; `?simular=lento` → estado carregando com `aria-busy=true`;
Favoritos: desmarcar → item sai, contagem e indicador "total" passam de 4 para 3.
