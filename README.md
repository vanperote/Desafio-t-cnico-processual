# Portal Jurídico: módulo de consulta processual

Desafio técnico de front-end: página de pesquisa de processos, lista de resultados com indicadores,
painel lateral de detalhes e favoritos em **PHP 8.2+ / Symfony 7.4 LTS / Twig / Bootstrap 5 / Stimulus**,
com **MySQL 8** modelado a partir do material de apoio.

> Todos os dados são fictícios (nomes, números CNJ e documentos inventados).

![Tela inicial](screenshot.png)

---

## Sumário

1. [Requisitos](#1-requisitos)
2. [Instalação](#2-instalação)
3. [Execução](#3-execução)
4. [Simulando os estados (carregando, vazio, erro)](#4-simulando-os-estados)
5. [Testes](#5-testes)
6. [Arquitetura](#6-arquitetura)
7. [Decisões técnicas](#7-decisões-técnicas)
8. [Limitações](#8-limitações)
9. [Tempo gasto](#9-tempo-gasto)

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
git clone https://github.com/vanperote/Desafio-t-cnico-processual.git
cd Desafio-t-cnico-processual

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
| `GET /processos/busca` | Fragmento HTML (indicadores + resultados) usado pelo controller Stimulus `consulta` |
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
- Verificação manual/automatizada no navegador nas larguras 375, 768 e 1280 px .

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
├── app.js             entrada: bootstrap.js (Stimulus) + CSS do Bootstrap + estilos
├── bootstrap.js       inicia o Stimulus (symfony/stimulus-bundle)
├── controllers/       controllers Stimulus, um por responsabilidade:
│   ├── consulta_controller.js    busca, limpar, ordenar, paginar, URL, estados
│   ├── detalhes_controller.js    painel lateral (offcanvas) e foco
│   ├── favorito_controller.js    estrela otimista + sincronização
│   ├── favoritos_lista_controller.js  remoção na página de Favoritos
│   └── aviso_controller.js       toast de falhas
├── lib/fragmento.js   fetch de fragmentos com DOMParser, AbortController e checagens
└── styles/app.css     tokens do protótipo + blocos de componentes
migrations/            estrutura do banco (API de Schema do Doctrine)
tests/                 Unit + Functional
```

**Fluxo de uma busca:** formulário (GET comum) → controller Stimulus `consulta` intercepta → `fetch /processos/busca?...`
→ `ConsultaController::busca` → `ConsultaProcessos::buscar` (5 consultas, independente do volume) → Twig renderiza o
fragmento com os **mesmos componentes** da página → Stimulus troca a região com `replaceChildren` e atualiza a URL.

## 7. Decisões técnicas

Resumo:

1. **Symfony 7.4 LTS** (e não 8.x): o Symfony 8 exige PHP 8.4; o desafio pede PHP 8.2+.
2. **MySQL 8 com `utf8mb4_unicode_ci`**, migration escrita com a API de Schema do Doctrine (sem SQL cru).
3. **AssetMapper + importmap**, sem Node. Bootstrap customizado via variáveis CSS (`--bs-*`).
4. **Stimulus (symfony/stimulus-bundle):** 5 controllers coesos em `assets/controllers/`, com targets e actions declarados no HTML. Eventos customizados (`favorito:alterado`, `aviso:falhou`) desacoplam os controllers entre si.
5. **Servidor renderiza HTML, Stimulus troca fragmentos.** Um único conjunto de componentes Twig serve a página inicial e as respostas assíncronas: sem duplicar template em JS, com escape automático do Twig.
6. **Componentes Twig anônimos (`symfony/ux-twig-component`)** com `{% props %}`: parâmetros declarados com padrão, sem dados fixos, usados em mais de um contexto.
8. **Tabela no desktop, cards abaixo de 992 px**, ambos a partir do mesmo `ItemResultado`.
9. **Painel lateral (offcanvas)** em vez de modal, como no protótipo; foco volta ao botão que abriu.
10. **Favoritos no banco** (tabela `favorito`), não no navegador.
11. **Busca tolerante:** número com ou sem máscara (`numero_normalizado`) e parte sem acento/caixa (`nome_busca`), sem depender de collation nem de funções do banco.
12. **Indicadores calculados no banco** (`GROUP BY` com o mesmo filtro da lista), sempre com todas as situações.
13. **PUT/DELETE idempotentes + CSRF** para favoritos; atualização otimista com rollback em caso de falha.
14. **Paleta em tons de verde** porque combina com o tema jurídico. Passa seriedade sem ficar pesado. O verde escuro do header contrasta bem com o branco e funciona nos dois modos (claro/escuro). As variantes de status (azul, amarelo, verde claro) saíram do protótipo e passam no contraste AA.

## 8. Limitações

- **Favoritos sem usuário:** o desafio dispensa login, então os favoritos são únicos para toda a aplicação. Com autenticação, a unicidade passaria a ser por usuário e processo.
- **Paginação simples:** todos os números de página são exibidos. Com muitos resultados, seria preciso resumir com reticências.
- **Busca por trecho:** o `LIKE '%termo%'` não aproveita o índice. Atende ao volume do desafio; em uma base grande, o caminho seria avaliar um índice full-text.
- **Dependência de JavaScript:** a consulta, os filtros e a paginação funcionam sem JavaScript; o painel de detalhes e os favoritos, não.
- **Testes:** cobrem o PHP e o HTML gerado. O comportamento dos controllers Stimulus não tem teste automatizado.
- **Somente consulta:** não há telas para cadastrar ou editar processos; os dados vêm das fixtures.

## 9. Tempo gasto

| Etapa | Estimado | Gasto |
|---|---|---|
| Setup e dados | 2 h | 1,5 h |
| Layout e responsividade | 5 h | 6 h |
| Componentes Twig | 4 h | 5 h |
| Filtros e integração | 4 h | 4,5 h |
| Modelagem e banco | 5 h | 4 h |
| Detalhes / estados | 3 h | 4 h |
| README e revisão | 2 h | 3 h |
| **Total** | **25 h** | **28 h** |
