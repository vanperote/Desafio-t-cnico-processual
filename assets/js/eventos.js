/**
 * Eventos customizados que ligam os módulos sem que um conheça o outro.
 *  - favorito:alterado  detail { processo: number, favorito: boolean }
 *  - aviso:mostrar      detail { mensagem: string }
 */
export const FAVORITO_ALTERADO = 'favorito:alterado';
export const AVISO_MOSTRAR = 'aviso:mostrar';

export function emitir(nome, detail) {
    document.dispatchEvent(new CustomEvent(nome, { detail }));
}

export function avisar(mensagem) {
    emitir(AVISO_MOSTRAR, { mensagem });
}

/** Anuncia uma mensagem numa região aria-live (limpa antes para repetir mensagens iguais). */
export function anunciar(regiao, mensagem) {
    if (!regiao) {
        return;
    }
    regiao.textContent = '';
    window.requestAnimationFrame(() => {
        regiao.textContent = mensagem;
    });
}
