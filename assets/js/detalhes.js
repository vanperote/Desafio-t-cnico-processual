import { Offcanvas } from 'bootstrap';
import { buscarFragmento, clonarModelo, comSimulacao, foiCancelada } from './fragmento.js';

/**
 * Painel lateral de detalhes (offcanvas à direita, 480 px).
 *
 * Abre por qualquer elemento com [data-detalhes-url] (botão "Detalhes" ou número do processo),
 * inclusive os que chegam depois via fetch (delegação no documento). O Bootstrap cuida de ESC,
 * backdrop e foco preso; aqui o foco vai para o número ao abrir e volta ao botão de origem ao fechar.
 * Se a lista foi recarregada nesse meio-tempo, o foco vai para o item equivalente.
 */
export function iniciarDetalhes() {
    const painel = document.getElementById('painel-detalhes');
    if (!painel) {
        return;
    }
    const corpo = painel.querySelector('[data-detalhes-corpo]');
    const modeloCarregando = document.getElementById('modelo-detalhes-carregando');
    const modeloErro = document.getElementById('modelo-detalhes-erro');
    const offcanvas = Offcanvas.getOrCreateInstance(painel);

    let gatilho = null;
    let processoId = null;
    let url = null;
    let requisicao = null;
    let exibido = Promise.resolve();

    document.addEventListener('click', (event) => {
        const alvo = event.target.closest('[data-detalhes-url]');
        if (alvo) {
            event.preventDefault();
            abrir(alvo);
            return;
        }
        if (event.target.closest('[data-acao="detalhes-tentar"]')) {
            carregar();
        }
    });

    painel.addEventListener('hidden.bs.offcanvas', aoFechar);

    function abrir(elemento) {
        gatilho = elemento;
        processoId = elemento.dataset.processo;
        url = elemento.dataset.detalhesUrl;
        // O Bootstrap move o foco para o painel ao fim da animação; só depois focamos o título.
        exibido = painel.classList.contains('show')
            ? Promise.resolve()
            : new Promise((resolve) => painel.addEventListener('shown.bs.offcanvas', resolve, { once: true }));
        offcanvas.show();
        carregar();
    }

    async function carregar() {
        requisicao?.abort();
        const atual = new AbortController();
        requisicao = atual;
        corpo.setAttribute('aria-busy', 'true');
        corpo.replaceChildren(clonarModelo(modeloCarregando));

        try {
            const nos = await buscarFragmento(comSimulacao(url), { signal: atual.signal });
            corpo.replaceChildren(...nos);
            await exibido;
            corpo.querySelector('#detalhe-numero')?.focus();
        } catch (erro) {
            if (foiCancelada(erro)) {
                return;
            }
            console.error(erro);
            corpo.replaceChildren(clonarModelo(modeloErro));
            await exibido;
            corpo.querySelector('button')?.focus();
        } finally {
            if (requisicao === atual) {
                corpo.setAttribute('aria-busy', 'false');
            }
        }
    }

    function aoFechar() {
        requisicao?.abort();
        corpo.replaceChildren();
        const destino = gatilho?.isConnected ? gatilho : itemVisivelDoProcesso();
        destino?.focus();
    }

    function itemVisivelDoProcesso() {
        const candidatos = document.querySelectorAll(`[data-processo-id="${CSS.escape(processoId ?? '')}"] .btn-detalhes`);

        return Array.from(candidatos).find((botao) => botao.offsetParent !== null);
    }
}
