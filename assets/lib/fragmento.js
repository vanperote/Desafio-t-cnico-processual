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

export function paraNos(html) {
    const documento = new DOMParser().parseFromString(html, 'text/html');

    return Array.from(documento.body.childNodes, (no) => document.importNode(no, true));
}

export function clonarModelo(template) {
    return template.content.cloneNode(true);
}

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
