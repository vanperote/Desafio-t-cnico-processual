# 01 · Processo de desenvolvimento

Registro de como o desafio foi conduzido, etapa por etapa, na ordem em que aconteceu.
Cada etapa corresponde a um ou mais commits (veja `git log --oneline`).

## Etapa 0 — Leitura e planejamento

**Entradas:** enunciado (`Desafio - Front.docx`), modelo de dados de referência e três telas do protótipo
(Consulta, Consulta com detalhes, Favoritos) com as anotações de comportamento.

**O que fiz:**
1. Transformei o enunciado em uma lista de requisitos verificáveis (funcionalidades obrigatórias + critérios de aceite) — virou o checklist da seção 8 do README.
2. Cruzei as anotações do protótipo com o enunciado. Pontos que entraram no escopo por causa delas:
   - Buscar, Limpar e Ordenar atualizam sem recarregar (fetch; o enunciado e a anotação pedem Stimulus, mas optei por JavaScript puro — desvio consciente, ver ADR-13);
   - indicadores recalculados a partir do resultado;
   - "Detalhes" **e o número do processo** abrem o painel (offcanvas à direita, 480 px);
   - painel fecha com X, ESC ou backdrop e **o foco volta para quem abriu**;
   - estrela no painel reflete na linha da tabela;
   - em Favoritos, a estrela remove na hora, sem confirmação, com estado "Favoritos vazio";
   - `.container` do Bootstrap e **sem rolagem horizontal em 1280 px**.
3. Defini as decisões de base (Symfony 7.4 LTS, MySQL 8, AssetMapper, HTML no servidor, JavaScript puro) — registradas em [02-decisoes.md](02-decisoes.md).

## Etapa 1 — Setup

- Projeto Symfony 7.4 montado com apenas os pacotes necessários (framework, Twig, Doctrine ORM + Migrations + Fixtures,
  AssetMapper, UX Twig Component, Security CSRF; PHPUnit em dev). Nenhum framework JS.
- `composer.json` com `config.platform.php = 8.2.0`, para o lock nunca puxar pacote que exija PHP mais novo que o mínimo do desafio.
- `.env` com valores padrão não sensíveis; `.env.local` (ignorado no Git) para os valores locais; `.env.prod` desliga a simulação de estados.

## Etapa 2 — Modelagem e banco

1. Mapeei as 9 tabelas do modelo de apoio para entidades Doctrine, **mantendo os nomes de tabela e de coluna** do modelo
   (`cod_classe`, `cod_sit`, `cod_polo`, `cod_tipo_mov`...), para que quem conhece o diagrama reconheça o banco.
2. Acrescentei só o que o front precisava, cada item justificado em [03-modelo-de-dados.md](03-modelo-de-dados.md):
   `situacao.chave` + `situacao.ordem`, `parte.nome_busca`, `processo.numero_normalizado` e a tabela `favorito`.
3. Índices para os caminhos de consulta reais: número normalizado, nome normalizado, data da última movimentação e
   `(processo_id, data_movimentacao)` para buscar a última movimentação.
4. Banco **MySQL 8** com tabelas em `utf8mb4_unicode_ci`; migration escrita com a **API de Schema** do Doctrine (sem SQL cru) e conferida com `doctrine:schema:validate`.
5. Fixtures com 14 processos fictícios, 3 situações, 3 a 5 movimentações cada e 4 favoritos.

## Etapa 3 — Camada de consulta

- `FiltroProcesso` concentra a validação da entrada (aparar, limitar tamanho, lista fechada de ordenações, página mínima 1,
  ignorar arrays na query string).
- `ProcessoRepository::consultaFiltrada()` é a **base única** usada pela contagem e pela página — garante que indicadores e
  lista nunca divergem.
- `ConsultaProcessos` monta os modelos de leitura (`ProcessoResumo`) com **número fixo de consultas por página**
  (contagem por situação, página, partes, últimas movimentações, favoritos) — sem N+1.
- Tudo parametrizado; o termo digitado tem `%` e `_` escapados antes do `LIKE`.

## Etapa 4 — Componentes Twig

Construídos antes das páginas, a partir das variações vistas no protótipo
(documentação completa em [04-componentes.md](04-componentes.md)):

| Componente | Contextos de uso |
|---|---|
| `Badge` | linha da tabela, card mobile, painel de detalhes |
| `CampoFiltro` | Número, Parte, Situação e "Ordenar por" |
| `CardIndicador` | Consulta e Favoritos |
| `ItemResultado` | tabela e cards; Consulta e Favoritos |
| `BotaoFavorito`, `EstadoMensagem`, `Icone` | apoio, usados em vários lugares |

## Etapa 5 — Layout e responsividade

- Tokens do protótipo (cores, raios, sombras) como variáveis CSS, sobrescrevendo as do Bootstrap.
- Filtros em grid: 1 coluna (celular) → 2 (tablet) → 4 (≥ 1200 px).
- Indicadores: 2×2 até 991 px, 4 em linha a partir de 992 px; no celular o ícone sobe para o rótulo caber.
- Resultados: tabela a partir de 992 px (com `table-layout: fixed` e larguras em %) e cards abaixo disso (1 coluna no celular, 2 no tablet).

## Etapa 6 — Interações (JavaScript puro)

Módulos ES pequenos em `assets/js/`, cada um com uma responsabilidade, ligados por delegação de eventos e eventos customizados
(detalhes em [05-front-end-acessibilidade.md](05-front-end-acessibilidade.md)):
`consulta.js` (busca/limpar/ordenar/paginar + URL + estados), `detalhes.js` (painel e foco), `favoritos.js` (estrela otimista + sincronização),
`favoritos-lista.js` (remoção na página de favoritos) e `aviso.js` (toast).

A primeira versão usava Stimulus; troquei por JavaScript puro (ADR-13) mantendo o mesmo comportamento —
os 32 testes e a verificação no navegador foram refeitos depois da troca.

## Etapa 7 — Estados e detalhes

- Carregando, erro e vazio com o componente `EstadoMensagem`; os dois primeiros ficam em `<template>` renderizados pelo Twig e são clonados pelo JS.
- Simulação controlada por `?simular=lento|erro` para demonstrar os estados sem mexer no banco.

## Etapa 8 — Testes e verificação

- PHPUnit: 32 testes (unidade + funcionais com banco MySQL real de teste).
- Navegador headless nas larguras 375, 768 e 1280 px: largura do documento igual à da janela (sem rolagem horizontal),
  fluxo de busca combinada → vazio → limpar → ordenar → paginar → Voltar, painel via teclado (Enter/ESC) com retorno de foco,
  sincronização da estrela, estados de erro e carregando, remoção em Favoritos. Ajustes feitos a partir disso estão no histórico
  (ex.: botão "Detalhes" quebrando linha em 1280 px, rótulo do indicador em 375 px, foco no painel após a animação).

## Etapa 9 — Documentação e apresentação

README, esta pasta `docs/` e o roteiro de apresentação ([07-apresentacao.md](07-apresentacao.md)).
