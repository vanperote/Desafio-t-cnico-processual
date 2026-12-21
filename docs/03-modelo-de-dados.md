# 03 · Modelo de dados

Base: diagrama "Portal Jurídico – Modelo de Dados (Referência Atualizada)". Nomes de tabelas e colunas foram mantidos.

```mermaid
erDiagram
    classe ||--o{ processo : "cod_classe"
    assunto ||--o{ processo : "cod_assunto"
    situacao ||--o{ processo : "cod_sit"
    processo ||--o{ processo_parte : "processo_id"
    parte ||--o{ processo_parte : "parte_id"
    polo ||--o{ processo_parte : "cod_polo"
    processo ||--o{ movimentacao : "processo_id"
    tipo_movimento ||--o{ movimentacao : "cod_tipo_mov"
    processo ||--o| favorito : "processo_id"

    processo {
        int id PK
        varchar30 numero_processo UK
        varchar25 numero_normalizado "extensão"
        int cod_classe FK
        int cod_assunto FK
        int cod_sit FK
        date data_distribuicao
        datetime data_ultima_mov
        text descricao
    }
    situacao {
        int cod_sit PK
        varchar30 chave UK "extensão"
        varchar50 descricao
        smallint ordem "extensão"
    }
    parte {
        int id PK
        varchar200 nome
        varchar200 nome_busca "extensão"
        char2 tipo "PF ou PJ"
        varchar20 cpf_cnpj
        char1 advogado "S ou N"
    }
    favorito {
        int id PK "extensão"
        int processo_id FK,UK
        datetime criado_em
    }
```

## Extensões ao modelo de apoio

| Coluna / tabela | Motivo |
|---|---|
| `situacao.chave` (único) | Identificador estável para a URL (`?situacao=em_andamento`) e para a aparência do badge, sem depender do texto nem do ID gerado. |
| `situacao.ordem` | Ordem fixa dos indicadores e do select. |
| `processo.numero_normalizado` | Só dígitos do número CNJ: busca com ou sem máscara, com índice. |
| `parte.nome_busca` | Nome em minúsculas e sem acento: busca tolerante, sem depender da collation. |
| `favorito` | Persistência dos favoritos (ver ADR-08). |

## Regras de integridade

- `processo.numero_processo` único; `processo_parte (processo_id, parte_id, cod_polo)` único; `favorito.processo_id` único.
- Excluir um processo apaga em cascata vínculos, movimentações e favorito.
- `parte.tipo` ∈ {PF, PJ} e `parte.advogado` ∈ {S, N} validados no construtor da entidade.
- `processo.data_ultima_mov` é atualizada por `Processo::registrarMovimentacao()` (desnormalização prevista no modelo de apoio, usada na ordenação padrão).

## Índices

| Índice | Atende |
|---|---|
| `idx_processo_numero_normalizado` | filtro por número |
| `idx_parte_nome_busca` | filtro por parte |
| `idx_processo_data_ultima_mov` | ordenação padrão |
| `IDX ... processo(cod_sit)` | filtro e contagem por situação |
| `idx_movimentacao_processo_data` | última movimentação por processo e histórico ordenado |

## Dados de exemplo

14 processos (6 em andamento, 4 aguardando ato, 4 baixados), 26 partes, 3 a 5 movimentações por processo, 4 favoritos.
Todos fictícios. Recarregar: `php bin/console doctrine:fixtures:load -n`.
