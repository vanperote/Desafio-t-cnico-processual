# Portal Jurídico — Módulo de consulta processual

Desafio técnico de front-end: página de pesquisa de processos, lista de resultados com indicadores,
painel lateral de detalhes e favoritos — em **PHP 8.2+ / Symfony 7.4 LTS / Twig / Bootstrap 5 / JavaScript puro (ES modules)**,
com **MySQL 8** modelado a partir do material de apoio. Sem Stimulus nem outro framework JS.

> Todos os dados são fictícios (nomes, números CNJ e documentos inventados).

## Stacks utilizadas

| Camada | Tecnologia |
|---|---|
| Linguagem | PHP 8.2+ |
| Framework | Symfony 7.4 LTS |
| Templates | Twig + Symfony UX Twig Component |
| Front-end | Bootstrap 5 + JavaScript puro (ES modules) |
| Assets | Symfony AssetMapper (importmap), sem Node/NPM |
| Banco de dados | MySQL 8 (`utf8mb4`) |
| Persistência | Doctrine ORM, Migrations e Fixtures |
| Testes | PHPUnit 11 |
| Dependências | Composer 2 |

## Estrutura de pastas

```
portal-juridico/
├── assets/          CSS e JavaScript
│   ├── js/
│   └── styles/
├── bin/             comandos de console
├── config/          configuração do Symfony
│   └── packages/
├── migrations/      estrutura do banco
├── public/          ponto de entrada HTTP
├── src/             código PHP
│   ├── Controller/
│   ├── DataFixtures/
│   ├── Dto/
│   ├── Entity/
│   ├── Repository/
│   ├── Service/
│   ├── Twig/
│   └── Util/
├── templates/       páginas e componentes Twig
│   ├── components/
│   ├── consulta/
│   ├── favoritos/
│   └── processo/
└── tests/           testes automatizados
    ├── Functional/
    └── Unit/
```

## Setup

```bash
composer install
```

O `composer install` baixa as dependências PHP e o Bootstrap (via AssetMapper). Crie um `.env` só na máquina local, com `APP_ENV`, `APP_SECRET` e `DATABASE_URL`. Arquivos `.env` não vão para o Git.
