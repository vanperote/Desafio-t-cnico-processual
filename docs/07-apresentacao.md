# 07 · Roteiro da apresentação (≈ 15 min)

1. **Contexto e escopo (1 min)** — o que a equipe jurídica precisa; o que foi entregue (consulta, indicadores, detalhes, favoritos, paginação, testes).
2. **Demo (4 min)** — busca combinada → vazio → limpar → ordenar → página 2 → Voltar do navegador; painel por teclado (Enter/ESC);
   estrela sincronizada; `?simular=lento` e `?simular=erro`; Favoritos; redimensionar para 375 px.
3. **Arquitetura (3 min)** — Controller fino → Serviço → Repositório; DTOs; mesmos componentes Twig para página e fragmento; diagrama do fluxo de uma busca.
4. **Decisões (3 min)** — Symfony 7.4 LTS; MySQL 8; AssetMapper sem Node; sem Stimulus; HTML no servidor (vs. JSON); favoritos no banco; busca normalizada; indicadores no banco.
5. **Front-end (2 min)** — JavaScript puro, sem framework: 5 módulos com delegação de eventos; eventos customizados para sincronizar estrelas; AbortController; URL como estado; acessibilidade.
6. **Qualidade (1 min)** — 32 testes; escape; CSRF; verificação 375/768/1280.
7. **Limitações e próximos passos (1 min)**.

Perguntas prováveis e respostas curtas:

- *Por que sem Stimulus?* O escopo de interação é pequeno; delegação de eventos resolve o mesmo problema (HTML trocado via fetch) sem dependência nem convenções extras.
- *Por que não uma SPA/JSON?* Duplicaria cada componente em Twig e JS; o escape passaria a depender do JS. HTML do servidor mantém uma fonte só.
- *O conteúdo inserido via fetch é seguro?* É HTML do próprio servidor, escapado pelo Twig, da mesma origem, convertido com DOMParser; o cliente nunca monta HTML a partir de string.
- *Por que duas versões (tabela e cards) no HTML?* Custo baixo (10 itens por página) e cada formato é o ideal para sua largura; a oculta é `display:none`, então não duplica para leitor de tela.
- *Como escalaria?* Índice trigram/full-text para parte; cache HTTP dos fragmentos; paginação por cursor se o volume crescer muito.
