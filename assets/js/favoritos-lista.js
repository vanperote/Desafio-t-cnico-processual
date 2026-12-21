import { clonarModelo } from './fragmento.js';
import { anunciar, FAVORITO_ALTERADO } from './eventos.js';

/**
 * Página "Meus favoritos": ao desmarcar uma estrela, o processo sai da lista na hora
 * (sem confirmação), contagem e indicadores são recalculados e, se a lista esvaziar,
 * aparece o estado "Favoritos vazio".
 *
 * @param {HTMLElement} raiz elemento com [data-favoritos-lista]
 */
export function iniciarListaFavoritos(raiz) {
    const itens = raiz.querySelector('[data-favoritos-itens]');
    const contagem = raiz.querySelector('[data-favoritos-contagem]');
    const regiaoAnuncio = raiz.querySelector('[data-favoritos-anuncio]');
    const modeloVazio = raiz.querySelector('#modelo-favoritos-vazio');

    document.addEventListener(FAVORITO_ALTERADO, ({ detail }) => {
        if (detail.favorito) {
            return;
        }
        const removidos = itens.querySelectorAll(`[data-processo-id="${CSS.escape(String(detail.processo))}"]`);
        if (removidos.length === 0) {
            return;
        }

        const situacao = removidos[0].dataset.situacao;
        const focoEstavaNoItem = Array.from(removidos).some((item) => item.contains(document.activeElement));
        removidos.forEach((item) => item.remove());

        decrementarIndicador('total');
        decrementarIndicador(situacao);

        const restantes = itens.querySelectorAll('tbody tr').length;
        contagem.textContent = restantes === 1 ? '1 processo' : `${restantes} processos`;
        anunciar(regiaoAnuncio, 'Processo removido dos favoritos.');

        if (restantes === 0) {
            itens.replaceChildren(clonarModelo(modeloVazio));
        }
        if (focoEstavaNoItem || restantes === 0) {
            raiz.querySelector('#titulo-favoritos')?.focus();
        }
    });

    function decrementarIndicador(chave) {
        const valor = raiz.querySelector(`[data-indicador="${CSS.escape(chave ?? '')}"] [data-indicador-valor]`);
        if (valor) {
            valor.textContent = String(Math.max(0, Number(valor.textContent) - 1));
        }
    }
}
