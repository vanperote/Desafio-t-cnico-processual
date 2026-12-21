# 06 · Uso de IA

O enunciado permite IA desde que documentada. Registro aqui como usei.

**Ferramenta:** Claude (Anthropic), em modo assistente com acesso a terminal no ambiente de desenvolvimento.

**Onde a IA ajudou**

| Etapa | Uso |
|---|---|
| Planejamento | Transformar o enunciado e as anotações do protótipo em checklist de requisitos. |
| Código | Primeira versão de entidades, repositórios, componentes Twig, módulos JavaScript, CSS e fixtures, a partir das decisões descritas em `02-decisoes.md`. |
| Testes | Sugestão de casos (filtros combinados, escape, idempotência, CSRF) e escrita dos testes PHPUnit. |
| Verificação | Script de navegador headless para medir rolagem horizontal em 375/768/1280 px e percorrer os fluxos; os problemas encontrados foram corrigidos (ver `01-processo-de-desenvolvimento.md`, etapa 8). |
| Documentação | Rascunho do README e destes documentos. |

**O que ficou sob minha responsabilidade**

- As decisões de arquitetura e de UX, e a revisão de cada arquivo antes do commit.
- Rodar a aplicação e os testes, conferir o comportamento contra o protótipo e as anotações.
- Garantir que nada foi copiado de projetos de terceiros além das dependências declaradas (ícones: Bootstrap Icons, MIT).

**Critério adotado:** nenhum trecho entrou sem que eu soubesse explicar o porquê — a apresentação técnica ([07](07-apresentacao.md)) cobre essas explicações.
