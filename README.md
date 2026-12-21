# Portal Jurídico — Módulo de consulta processual

Desafio técnico de front-end: página de pesquisa de processos, lista de resultados com indicadores,
painel lateral de detalhes e favoritos — em **PHP 8.2+ / Symfony 7.4 LTS / Twig / Bootstrap 5 / JavaScript puro (ES modules)**,
com **MySQL 8** modelado a partir do material de apoio. Sem Stimulus nem outro framework JS.

> Todos os dados são fictícios (nomes, números CNJ e documentos inventados).

---

## Sumário

1. [Requisitos](#1-requisitos)
2. [Instalação](#2-instalação)
3. [Execução](#3-execução)
4. [Simulando os estados (carregando, vazio, erro)](#4-simulando-os-estados)
5. [Testes](#5-testes)
6. [Arquitetura](#6-arquitetura)
7. [Decisões técnicas](#7-decisões-técnicas)
8. [Checklist dos critérios de aceite](#8-checklist-dos-critérios-de-aceite)
9. [Limitações e próximos passos](#9-limitações-e-próximos-passos)
10. [Tempo gasto](#10-tempo-gasto)
11. [Uso de IA](#11-uso-de-ia)

Documentação detalhada em [`docs/`](docs/):
[processo de desenvolvimento](docs/01-processo-de-desenvolvimento.md) ·
[decisões (ADRs)](docs/02-decisoes.md) ·
[modelo de dados](docs/03-modelo-de-dados.md) ·
[componentes Twig](docs/04-componentes.md) ·
[front-end, acessibilidade e responsividade](docs/05-front-end-acessibilidade.md) ·
[uso de IA](docs/06-uso-de-ia.md) ·
[roteiro da apresentação](docs/07-apresentacao.md)

---

## 1. Requisitos

| Ferramenta | Versão | Observação |
|---|---|---|
| PHP | **8.2 ou superior** | extensões `ctype`, `iconv`, `intl`, `mbstring`, `pdo_mysql` |
| Composer | 2.x | |
| MySQL | **8.0+** (testado no 8.0.46) | |
| Git | qualquer | |
| Node/NPM | **não é necessário** | assets via Symfony AssetMapper (importmap) |
| Symfony CLI | opcional | facilita o servidor local |

## 2. Instalação

```bash
git clone <url-do-repositorio> portal-juridico
cd portal-juridico

# 1) Dependências PHP. O post-install também baixa o Bootstrap (CSS + JS) para assets/vendor (importmap:install).
composer install

# 2) Conexão com o banco: crie .env.local (não versionado) se o padrão não servir.
#    Padrão em .env: mysql://app:app@127.0.0.1:3306/portal_juridico (utf8mb4)
cp .env .env.local   # e ajuste DATABASE_URL e APP_SECRET

# 3) Banco, estrutura e dados fictícios
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
```

**Usuário do banco.** O usuário da `DATABASE_URL` precisa poder criar bancos, porque os testes criam e apagam
`portal_juridico_test` a cada execução. Exemplo no MySQL:

```sql
CREATE USER 'app'@'localhost' IDENTIFIED BY 'app';
GRANT ALL PRIVILEGES ON `portal_juridico`.* TO 'app'@'localhost';
GRANT ALL PRIVILEGES ON `portal_juridico_test`.* TO 'app'@'localhost';
```

As tabelas são criadas em `utf8mb4` / `utf8mb4_unicode_ci` (configurado em `config/packages/doctrine.yaml`).

**Banco rápido via Docker (opcional):**

```bash
docker run -d --name pj-mysql -p 3306:3306 \
  -e MYSQL_ROOT_PASSWORD=root -e MYSQL_USER=app -e MYSQL_PASSWORD=app -e MYSQL_DATABASE=portal_juridico mysql:8.0
# para os testes, dê ao usuário "app" permissão no banco portal_juridico_test (veja acima)
```

## 3. Execução

```bash
symfony serve -d
# ou, sem Symfony CLI (o index.php como router permite ao AssetMapper servir /assets em dev):
php -S 127.0.0.1:8000 -t public public/index.php
```

Acesse <http://127.0.0.1:8000>.

| Rota | O que é |
|---|---|
| `GET /` | Consulta de processos (aceita `?numero=&parte=&situacao=&ordem=&pagina=`) |
| `GET /processos/busca` | Fragmento HTML (indicadores + resultados) usado por `assets/js/consulta.js` |
| `GET /processos/{id}/detalhes` | Fragmento do painel lateral de detalhes |
| `GET /favoritos` | Meus favoritos |
| `PUT /favoritos/{id}` / `DELETE /favoritos/{id}` | Marca / desmarca favorito (JSON, exige header `X-CSRF-Token`) |

## 4. Simulando os estados

| Estado | Como ver |
|---|---|
| **Vazio** | Busque por algo inexistente, ex.: Parte = `vila nova` + Situação = `Baixado`; ou Número = `9999999`. |
| **Carregando** | Abra <http://127.0.0.1:8000/?simular=lento> e clique em **Buscar** ou **Detalhes** (resposta atrasa 1,5 s). |
| **Erro** | Abra <http://127.0.0.1:8000/?simular=erro> e clique em **Buscar**, **Detalhes** ou na estrela (servidor responde 503). |
| **Favoritos vazio** | Em `/favoritos`, desmarque as 4 estrelas. Para restaurar: `php bin/console doctrine:fixtures:load -n`. |

O parâmetro `simular` é repassado pelo JavaScript às requisições e só funciona com `APP_SIMULACAO=1`
(padrão em dev/test; `.env.prod` desliga). Também dá para simular uma falha real parando o banco
ou o servidor com a página aberta.

## 5. Testes

```bash
composer test          # ou: php vendor/bin/phpunit
```

- **32 testes / 80 asserções** (PHPUnit 11): unidades (normalização de filtros, busca sem acento, escape de curingas do LIKE)
  e funcionais (filtros isolados e combinados, estado vazio, indicadores, ordenação, paginação, escape de HTML,
  detalhes em ordem cronológica, 404, CSRF e idempotência dos favoritos, simulação de erro).
- O `tests/bootstrap.php` recria um banco `<nome>_test` com migrations + fixtures a cada execução.
  Para rodar só a suíte Unit sem banco: `SKIP_DB_SETUP=1 php vendor/bin/phpunit --testsuite Unit`.
- Verificação manual/automatizada no navegador nas larguras 375, 768 e 1280 px — ver [docs/05](docs/05-front-end-acessibilidade.md#verificação).

## 6. Arquitetura

```
src/
├── Controller/        HTTP fino: lê a Request, chama o serviço, renderiza Twig
│   ├── ConsultaController.php     /  e  /processos/busca (fragmento)
│   ├── ProcessoController.php     /processos/{id}/detalhes (fragmento)
│   └── FavoritoController.php     /favoritos  e  PUT|DELETE /favoritos/{id}
├── Service/
│   ├── ConsultaProcessos.php      caso de uso: filtra, conta, pagina e monta modelos de leitura
│   ├── Favoritos.php              marcar/desmarcar (idempotente)
│   └── SimuladorDeEstados.php     ?simular=lento|erro (apenas com APP_SIMULACAO=1)
├── Repository/        consultas Doctrine (QueryBuilder parametrizado, número fixo de queries por página)
├── Entity/            mapeamento do modelo de apoio (+ favorito)
├── Dto/               FiltroProcesso (entrada validada), ProcessoResumo/Detalhe, Indicador, ResultadoBusca
├── Twig/              AparenciaExtension: situação → variante/ícone; atributos HTML escapados
├── Util/TextoBusca.php  normalização sem acento + escape de curingas do LIKE
└── DataFixtures/      14 processos fictícios
templates/
├── components/        Badge, CampoFiltro, CardIndicador, ItemResultado, BotaoFavorito, EstadoMensagem, Icone
├── consulta/          página + fragmento _resultados + _paginacao
├── processo/          _lista (tabela + cards), _detalhes (painel), _ultima_movimentacao
└── favoritos/
assets/
├── app.js             entrada: CSS do Bootstrap + estilos + js/main.js
├── js/                módulos ES puros, um por responsabilidade:
│   ├── main.js            inicialização (sem framework)
│   ├── consulta.js        busca, limpar, ordenar, paginar, URL, estados
│   ├── detalhes.js        painel lateral (offcanvas) e foco
│   ├── favoritos.js       estrela otimista + sincronização
│   ├── favoritos-lista.js remoção na página de Favoritos
│   ├── aviso.js           toast de falhas
│   ├── eventos.js         eventos customizados entre módulos
│   └── fragmento.js       fetch de fragmentos com DOMParser, AbortController e checagens
└── styles/app.css     tokens do protótipo + blocos de componentes
migrations/            estrutura do banco (API de Schema do Doctrine)
tests/                 Unit + Functional
```

**Fluxo de uma busca:** formulário (GET comum) → `js/consulta.js` intercepta → `fetch /processos/busca?...`
→ `ConsultaController::busca` → `ConsultaProcessos::buscar` (5 consultas, independente do volume) → Twig renderiza o
fragmento com os **mesmos componentes** da página → JS troca a região com `replaceChildren` e atualiza a URL.

## 7. Decisões técnicas

Resumo (detalhes e alternativas consideradas em [docs/02-decisoes.md](docs/02-decisoes.md)):

1. **Symfony 7.4 LTS** (e não 8.x): o Symfony 8 exige PHP 8.4; o desafio pede PHP 8.2+.
2. **MySQL 8 com `utf8mb4_unicode_ci`**, migration escrita com a API de Schema do Doctrine (sem SQL cru).
3. **AssetMapper + importmap**, sem Node: o desafio diz "Node/NPM apenas se necessário". Bootstrap é usado sem Sass, customizado via variáveis CSS (`--bs-*`).
4. **Sem Stimulus (desvio consciente da stack pedida):** interações em módulos ES puros com delegação de eventos — menos uma dependência e nada de convenções de framework para quem for manter ([ADR-13](docs/02-decisoes.md#adr-13--javascript-puro-sem-stimulus)).
5. **Servidor renderiza HTML, JavaScript puro troca fragmentos.** Um único conjunto de componentes Twig serve a página inicial e as respostas assíncronas: sem duplicar template em JS, com escape automático do Twig.
6. **Melhoria progressiva:** sem JavaScript, filtros, paginação e "Limpar filtros" continuam funcionando (GET comum); a URL de qualquer busca é compartilhável e o botão Voltar refaz a busca.
7. **Componentes Twig anônimos (`symfony/ux-twig-component`)** com `{% props %}`: parâmetros declarados com padrão, sem dados fixos, usados em mais de um contexto.
8. **Tabela no desktop, cards abaixo de 992 px**, ambos a partir do mesmo `ItemResultado`.
9. **Painel lateral (offcanvas)** em vez de modal, como no protótipo; foco volta ao botão que abriu.
10. **Favoritos no banco** (tabela `favorito`), não no navegador — justificativa em [ADR-08](docs/02-decisoes.md#adr-08--favoritos-salvos-no-banco).
11. **Busca tolerante:** número com ou sem máscara (`numero_normalizado`) e parte sem acento/caixa (`nome_busca`), sem depender de collation nem de funções do banco.
12. **Indicadores calculados no banco** (`GROUP BY` com o mesmo filtro da lista), sempre com todas as situações.
13. **Paginação** de 10 itens (diferencial); página fora do intervalo volta para a última válida.
14. **PUT/DELETE idempotentes + CSRF** para favoritos; atualização otimista com rollback em caso de falha.

## 8. Checklist dos critérios de aceite

| Critério | Como foi atendido |
|---|---|
| Filtros isolados e combinados, inclusive sem resultado | `ProcessoRepository::consultaFiltrada`; testes `testFiltrosIsolados` (11 casos), `testFiltrosCombinados`, `testCombinacaoSemResultadoMostraEstadoVazio` |
| 375 / 768 / 1280 px sem rolagem horizontal | Grid fluido, cards < 992 px, tabela com `table-layout: fixed` e larguras em %; medido `scrollWidth === innerWidth` nas 3 larguras |
| Feedback visual durante busca e falhas | `aria-busy`, spinner, botão Buscar desabilitado, estado de erro com "Tentar novamente", toast na falha do favorito |
| Teclado em botões e modal | Tudo é `<button>`/`<a>` nativo; offcanvas do Bootstrap (ESC, foco preso), foco vai ao título ao abrir e volta ao gatilho ao fechar; link "Pular para o conteúdo" |
| Conteúdo dinâmico escapado | Twig autoescape; JS usa `textContent`/`DOMParser` com fragmentos do próprio servidor; teste `testConteudoDoUsuarioEhEscapado` |
| Componentes parametrizados e reutilizados | Badge (lista, card, painel), CampoFiltro (4 campos, inclusive "Ordenar por"), CardIndicador (Consulta e Favoritos), ItemResultado (tabela/cards, Consulta e Favoritos) |
| Projeto inicia pelo README em ambiente limpo | Seções 2 e 3; `composer.lock` versionado; migrations + fixtures |

## 9. Limitações e próximos passos

- **Sem autenticação** (fora do escopo): o usuário do topo é fictício e os favoritos são globais. A tabela `favorito` já está pronta para receber `usuario_id`.
- **Busca por parte com `LIKE '%termo%'`**: adequada ao volume do desafio; em produção, índice FULLTEXT do MySQL ou um motor de busca.
- **`data_ultima_mov` desnormalizada** é mantida pela entidade (`registrarMovimentacao`); inserções feitas direto no banco exigiriam trigger ou job.
- **Sininho de notificações e menu do usuário** do protótipo não foram implementados (não havia comportamento definido); preferi não deixar controles sem função.
- **Sem testes E2E automatizados no repositório** (dispensados no desafio); a verificação de navegador foi feita à parte (ver docs/05).
- Possíveis evoluções: CSP com nonce, "Desfazer" ao remover favorito, filtros por classe/data, cache HTTP dos fragmentos.

## 10. Tempo gasto

| Etapa | Sugerido | Gasto |
|---|---|---|
| Setup e dados | 2 h | _preencher_ |
| Layout e responsividade | 5 h | _preencher_ |
| Componentes Twig | 4 h | _preencher_ |
| Filtros e integração | 4 h | _preencher_ |
| Modelagem e banco | 5 h | _preencher_ |
| Detalhes / estados | 3 h | _preencher_ |
| README e revisão | 2 h | _preencher_ |
| **Total** | **25 h** | _preencher_ |

## 11. Uso de IA

O desafio permite IA desde que documentada. Usei um assistente de IA (Claude, da Anthropic) como apoio durante o
desenvolvimento — como e onde está em [docs/06-uso-de-ia.md](docs/06-uso-de-ia.md). Todo o código foi revisado,
executado e testado por mim.
