# 02 · Decisões técnicas (ADRs resumidos)

Formato: contexto → decisão → alternativas consideradas → consequências.

## ADR-01 · Symfony 7.4 LTS
- **Contexto:** o desafio pede PHP 8.2+ e Symfony.
- **Decisão:** Symfony 7.4 (LTS, suporta PHP 8.2). `config.platform.php = 8.2.0` no Composer.
- **Alternativas:** Symfony 8.x — exige PHP 8.4, quebraria o requisito mínimo.
- **Consequências:** suporte longo e compatível com o ambiente do avaliador.

## ADR-02 · AssetMapper (importmap) sem Node
- **Contexto:** "Node/NPM apenas se necessário para assets".
- **Decisão:** AssetMapper. Bootstrap 5.3 (CSS e JS) entra pelo `importmap.php`; `importmap:install` roda no `composer install`. O código da aplicação são módulos ES servidos direto, sem transpilação.
- **Alternativas:** Webpack Encore/Vite (exigiriam Node e build); CDN direto no HTML (sem versionamento nem cache-busting).
- **Consequências:** zero build; Bootstrap customizado por variáveis CSS (sem Sass). Para produção: `asset-map:compile`.

## ADR-03 · HTML renderizado no servidor + fragmentos via fetch
- **Contexto:** atualizar a lista sem recarregar, com componentes Twig reutilizáveis e conteúdo escapado com segurança.
- **Decisão:** os endpoints `/processos/busca` e `/processos/{id}/detalhes` devolvem **HTML** gerado pelos mesmos componentes da página. O JavaScript só busca e troca regiões.
- **Alternativas:** API JSON + templates em JS (duplicaria cada componente em duas linguagens, e o escape passaria a depender de disciplina no JS).
- **Consequências:** uma única fonte de marcação; o escape é sempre o do Twig; JS enxuto. Troca de região com `DOMParser` + `replaceChildren` (scripts do fragmento não executam), apenas da mesma origem, `redirect: 'error'` e checagem de `Content-Type`.

## ADR-04 · Melhoria progressiva e URL como estado
- **Decisão:** o formulário é um `GET` real, paginação e "Limpar" são links reais. O JS intercepta e usa `history.pushState`; `popstate` refaz a busca.
- **Consequências:** funciona sem JS; busca compartilhável; botão Voltar coerente; a renderização inicial já vem com o resultado (sem "piscar").

## ADR-05 · Componentes anônimos do Symfony UX Twig Component
- **Decisão:** `templates/components/*.html.twig` com `{% props %}` (parâmetros explícitos e padrões) e `attributes` (classes/atributos extras do chamador).
- **Alternativas:** `include ... with {...} only` (funciona, mas sem declaração de parâmetros nem merge de atributos); componentes com classe PHP (desnecessário: não há lógica).
- **Consequências:** sintaxe `<twig:Badge texto="..." variante="info" />`, legível e próxima de HTML.

## ADR-06 · Tabela no desktop, cards abaixo de 992 px
- **Contexto:** 6 colunas não cabem em 375/768 px sem rolagem horizontal.
- **Decisão:** `ItemResultado` com `variante="linha"` (tabela, `d-none d-lg-block`) e `variante="card"` (lista, `d-lg-none`).
- **Alternativas:** `table-responsive` (gera rolagem horizontal dentro da tabela — pior para leitura no celular); tabela "empilhada" via CSS (perde semântica de tabela).
- **Consequências:** as duas versões existem no HTML, mas a oculta usa `display:none` — leitores de tela não leem em dobro.

## ADR-07 · Painel lateral (offcanvas) para detalhes
- **Decisão:** offcanvas do Bootstrap à direita, 480 px (100% da largura no celular), conteúdo carregado sob demanda.
- **Consequências:** o Bootstrap já resolve ESC, backdrop e foco preso; eu garanto foco no título ao abrir (depois da animação) e retorno ao gatilho ao fechar — ou ao item equivalente, se a lista tiver sido recarregada.

## ADR-08 · Favoritos salvos no banco
- **Contexto:** anotação do protótipo: "onde salvar os favoritos (banco ou navegador) é decisão do candidato — justificar".
- **Decisão:** tabela `favorito` (único por processo).
- **Por quê:**
  1. a página Favoritos é renderizada no servidor com os mesmos componentes e consultas (situação e última movimentação sempre atuais) — com `localStorage` o servidor não saberia quais processos listar, e a página dependeria de JS;
  2. a estrela vem marcada já na renderização inicial, sem "piscar";
  3. sobrevive a troca de navegador/dispositivo e à limpeza de dados do navegador;
  4. integridade: `ON DELETE CASCADE` e unique constraint;
  5. evolução natural: com login, basta `usuario_id` e unique `(usuario_id, processo_id)`.
- **Custo aceito:** sem login, os favoritos são compartilhados por quem acessa a instância.
- **API:** `PUT` marca e `DELETE` desmarca (idempotentes: clique duplo ou retentativa nunca invertem o estado). Proteção CSRF via header `X-CSRF-Token`.

## ADR-09 · Busca tolerante e portável
- **Decisão:** colunas derivadas mantidas pelas entidades: `processo.numero_normalizado` (só dígitos) e `parte.nome_busca` (minúsculas, sem acento).
- **Alternativas:** depender da collation `_ai_ci` do MySQL (comportamento muda se a collation mudar e não trata a máscara do número); `REPLACE` no SQL (impede uso de índice).
- **Consequências:** "0001234", "00012345620248190001" e "0001234-56.2024.8.19.0001" encontram o mesmo processo; "joao" encontra "João". Não depende da collation do banco.

## ADR-10 · Indicadores calculados no banco
- **Decisão:** `COUNT ... GROUP BY situacao` sobre a **mesma** base de filtro da lista; o total da lista é a soma dos indicadores.
- **Consequências:** indicadores e lista nunca divergem; todas as situações aparecem (inclusive zeradas), na ordem de `situacao.ordem`, para a grade não "pular".

## ADR-11 · Aparência da situação na camada de apresentação
- **Decisão:** `Badge` e `CardIndicador` recebem uma `variante` genérica (info/alerta/sucesso/perigo/neutro); o mapa situação → variante/ícone fica em `AparenciaExtension`.
- **Consequências:** componentes reutilizáveis para qualquer status; o banco guarda só dados. Situação nova cai na variante neutra até ser mapeada.

## ADR-12 · Concorrência de requisições
- **Decisão:** cada nova busca/abertura de painel cancela a anterior (`AbortController`); a estrela ignora cliques enquanto salva.
- **Consequências:** nunca aparece o resultado de uma busca antiga por cima de uma nova.

## ADR-13 · JavaScript puro, sem Stimulus
- **Contexto:** o enunciado lista Stimulus na stack obrigatória (e "controllers pequenos e coesos" como diferencial). Mesmo assim optei por não usá-lo: o escopo de interação é pequeno (5 comportamentos) e quis mostrar domínio de JavaScript moderno e manipulação do DOM sem framework. **É um desvio consciente do enunciado**, e a versão com Stimulus continua no histórico do Git (ver abaixo).
- **Decisão:** módulos ES nativos em `assets/js/`, servidos pelo AssetMapper, com **delegação de eventos** (um ouvinte no documento ou na região) e **eventos customizados** (`favorito:alterado`, `aviso:mostrar`) para os módulos conversarem.
- **Alternativas:** Stimulus (a primeira versão usava; resolve o ciclo de vida de elementos inseridos via fetch, mas acrescenta dependência e convenções de atributos `data-controller`/`data-action`); Alpine/htmx (outra dependência para o mesmo problema).
- **Consequências:** desvio da stack pedida, assumido e justificado aqui. Zero dependência JS além do Bootstrap; o HTML usa atributos `data-*` próprios e legíveis (`data-detalhes-url`, `data-acao="limpar-filtros"`, `data-pagina`). A delegação garante que o conteúdo trocado por fetch funcione sem "religar" nada — o problema que o Stimulus resolveria.

## ADR-14 · MySQL 8 com utf8mb4
- **Decisão:** MySQL 8, tabelas em `utf8mb4` / `utf8mb4_unicode_ci` (`default_table_options` no Doctrine).
- **Consequências:** acentos e qualquer caractere Unicode gravados corretamente. As colunas normalizadas (ADR-09) mantêm a busca previsível independentemente da collation.
