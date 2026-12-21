import { avisar, emitir, FAVORITO_ALTERADO } from './eventos.js';

/**
 * Estrelas de favorito (botões com aria-pressed), em qualquer lugar da página.
 *
 * Atualização otimista: a estrela muda na hora e volta ao estado anterior se o servidor falhar.
 * PUT marca e DELETE desmarca (idempotentes). Ao concluir, emite "favorito:alterado", que
 * sincroniza as outras estrelas do mesmo processo (tabela, card e painel) e a página de Favoritos.
 */
export function iniciarFavoritos() {
    const ocupados = new Set();

    document.addEventListener('click', (event) => {
        const botao = event.target.closest('.btn-favorito[data-favorito-url]');
        if (botao) {
            alternar(botao);
        }
    });

    document.addEventListener(FAVORITO_ALTERADO, ({ detail }) => {
        document.querySelectorAll(`.btn-favorito[data-processo="${CSS.escape(String(detail.processo))}"]`)
            .forEach((botao) => aplicar(botao, detail.favorito));
    });

    async function alternar(botao) {
        const processo = Number(botao.dataset.processo);
        if (ocupados.has(processo)) {
            return;
        }
        const desejado = botao.getAttribute('aria-pressed') !== 'true';
        ocupados.add(processo);
        aplicar(botao, desejado);

        try {
            const resposta = await fetch(botao.dataset.favoritoUrl, {
                method: desejado ? 'PUT' : 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-Token': tokenCsrf() },
                credentials: 'same-origin',
            });
            if (!resposta.ok) {
                throw new Error(`Falha ao salvar favorito (${resposta.status})`);
            }
            emitir(FAVORITO_ALTERADO, { processo, favorito: desejado });
        } catch (erro) {
            console.error(erro);
            aplicar(botao, !desejado);
            avisar('Não foi possível atualizar o favorito. Tente novamente.');
        } finally {
            ocupados.delete(processo);
        }
    }
}

function aplicar(botao, favoritado) {
    botao.setAttribute('aria-pressed', String(favoritado));
    botao.title = favoritado ? 'Remover dos favoritos' : 'Adicionar aos favoritos';
}

function tokenCsrf() {
    return document.querySelector('meta[name="csrf-token-favorito"]')?.content ?? '';
}
