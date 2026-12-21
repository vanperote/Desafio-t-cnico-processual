/**
 * Utilitários para trocar regiões da página por fragmentos HTML vindos do próprio servidor.
 *
 * Segurança: os fragmentos são gerados pelos templates Twig com escape automático, só são
 * aceitos da mesma origem e com Content-Type text/html. A conversão usa DOMParser (scripts do
 * fragmento não executam). Textos produzidos no cliente usam sempre textContent.
 */

/** Faz GET de um fragmento HTML. Lança Error em status != 2xx, redirecionamento ou tipo inesperado. */
export async function buscarFragmento(url, { signal } = {}) {
    const resposta = await fetch(url, {
        headers: { Accept: 'text/html', 'X-Requested-With': 'fetch' },
        credentials: 'same-origin',
        redirect: 'error',
        signal,
    });

    if (!resposta.ok) {
        throw new Error(`Falha na requisição (${resposta.status})`);
    }
    if (!(resposta.headers.get('Content-Type') || '').includes('text/html')) {
        throw new Error('Resposta em formato inesperado');
    }

    return paraNos(await resposta.text());
}

/** Converte o HTML em nós prontos para replaceChildren(). */
export function paraNos(html) {
    const documento = new DOMParser().parseFromString(html, 'text/html');

    return Array.from(documento.body.childNodes, (no) => document.importNode(no, true));
}

/** Clona o conteúdo de um <template> (estados de carregando/erro/vazio renderizados pelo Twig). */
export function clonarModelo(template) {
    return template.content.cloneNode(true);
}

/** Repassa ?simular=erro|lento da URL da página para as requisições (apenas para demonstração). */
export function comSimulacao(url) {
    const simular = new URLSearchParams(window.location.search).get('simular');
    if (!simular) {
        return url;
    }
    const destino = new URL(url, window.location.origin);
    destino.searchParams.set('simular', simular);

    return destino.pathname + destino.search;
}

export function foiCancelada(erro) {
    return erro?.name === 'AbortError';
}
