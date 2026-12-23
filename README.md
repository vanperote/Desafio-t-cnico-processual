# Portal Jurídico - Módulo de consulta processual

Desafio técnico de front-end: página de pesquisa de processos, lista de resultados com indicadores,
painel lateral de detalhes e favoritos - em **PHP 8.2+ / Symfony 7.4 LTS / Twig / Bootstrap 5 / Stimulus**,
com **MySQL 8** modelado a partir do material de apoio.

> Todos os dados são fictícios (nomes, números CNJ e documentos inventados).

## Stacks utilizadas

| Camada | Tecnologia |
|---|---|
| Linguagem | PHP 8.2+ |
| Framework | Symfony 7.4 LTS |
| Templates | Twig + Symfony UX Twig Component |
| Front-end | Bootstrap 5 + Stimulus (Symfony UX) |
| Assets | Symfony AssetMapper (importmap), sem Node/NPM |
| Banco de dados | MySQL 8 (`utf8mb4`) |
| Persistência | Doctrine ORM, Migrations e Fixtures |
| Testes | PHPUnit 11 |
| Dependências | Composer 2 |

## Paleta de cores

A interface usa uma paleta de verdes inspirada na referência visual do projeto. Esse tom funciona muito bem porque combina três sensações psicológicas importantes: confiança, segurança e vontade de agir.

O verde não apenas decora: ele conduz a navegação. O cabeçalho, os botões principais, os links e o item ativo do menu usam o verde mais escuro para orientar o olhar. O fundo em verde muito claro reduz o peso visual da consulta. Os verdes acinzentados marcam bordas, textos de apoio e divisões da tabela, sem competir com o conteúdo do processo.

| Papel na interface | Tom | Exemplos |
|---|---|---|
| Verde escuro / verde petróleo | Autoridade, estabilidade, confiança e credibilidade | `#00765c`, `#006751`, `#00513e` |
| Verde muito claro / menta | Tranquilidade, leveza, organização e acolhimento | `#eef6f3`, `#e5f3ee` |
| Verde acinzentado | Equilíbrio e discrição | `#4d6b62`, `#c5ddd4`, `#9fc4b6` |

O verde petróleo transmite segurança sem parecer excessivamente rígido ou institucional. O menta diminui a sensação de complexidade e deixa a interface mais agradável para permanecer navegando. O verde acinzentado cria separações visuais e mantém o foco nos dados do processo.

## Estrutura de pastas

```
portal-juridico/
├── assets/          CSS e JavaScript (Stimulus)
│   ├── controllers/
│   ├── lib/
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

