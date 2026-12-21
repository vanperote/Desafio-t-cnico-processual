import { buscarFragmento, clonarModelo, comSimulacao, foiCancelada } from './fragmento.js';
import { anunciar } from './eventos.js';

const ORDEM_PADRAO = 'ultima_movimentacao';

/**
 * Busca, Limpar filtros, Ordenar e paginação sem recarregar a página.
 *
 * - O formulário continua sendo um GET comum (funciona sem JS); aqui ele é interceptado.
 * - A URL é atualizada (history.pushState): a busca pode ser compartilhada e o botão
 *   Voltar do navegador refaz a busca anterior (popstate).
 * - Uma busca nova cancela a anterior (AbortController): nunca aparece resultado fora de ordem.
 * - Estados: carregando (aria-busy + modelo), erro (modelo com "Tentar novamente"), vazio (vem do servidor).
 *
 * @param {HTMLElement} raiz elemento com [data-consulta] e data-url do endpoint de fragmento
 */
export function iniciarConsulta(raiz) {
    const formulario = raiz.querySelector('#form-filtros');
    const conteudo = raiz.querySelector('[data-consulta-conteudo]');
    const regiaoAnuncio = raiz.querySelector('[data-consulta-anuncio]');
    const botaoBuscar = raiz.querySelector('[data-consulta-buscar]');
    const modeloCarregando = raiz.querySelector('#modelo-consulta-carregando');
    const modeloErro = raiz.querySelector('#modelo-consulta-erro');
    const urlFragmento = raiz.dataset.url;

    let requisicao = null;
    let ultimosParametros = null;

    formulario.addEventListener('submit', (event) => {
        event.preventDefault();
        carregar(parametrosDoFormulario());
    });

    raiz.addEventListener('click', (event) => {
        const alvo = event.target.closest('[data-acao], [data-pagina]');
        if (!alvo || !raiz.contains(alvo)) {
            return;
        }
        if (alvo.dataset.acao === 'limpar-filtros') {
            event.preventDefault();
            limpar();
        } else if (alvo.dataset.acao === 'consulta-tentar') {
            carregar(ultimosParametros ?? parametrosDoFormulario(), { registrarHistorico: false });
        } else if (alvo.dataset.pagina) {
            event.preventDefault();
            const parametros = parametrosDoFormulario();
            parametros.set('pagina', alvo.dataset.pagina);
            carregar(parametros, { focarResultados: true });
        }
    });

    // O "Ordenar por" fica no fragmento (é substituído a cada busca): delegação no evento change.
    raiz.addEventListener('change', (event) => {
        if (event.target.matches('[data-acao="ordenar"]')) {
            carregar(parametrosDoFormulario());
        }
    });

    window.addEventListener('popstate', () => {
        const parametros = new URLSearchParams(window.location.search);
        preencherFormulario(parametros);
        carregar(parametros, { registrarHistorico: false });
    });

    function limpar() {
        formulario.querySelectorAll('input, select').forEach((campo) => {
            campo.value = '';
        });
        carregar(new URLSearchParams());
        formulario.querySelector('input')?.focus();
    }

    async function carregar(parametros, { registrarHistorico = true, focarResultados = false } = {}) {
        ultimosParametros = parametros;
        if (registrarHistorico) {
            atualizarUrl(parametros);
        }

        requisicao?.abort();
        const atual = new AbortController();
        requisicao = atual;
        definirCarregando(true);

        try {
            const consulta = parametros.toString();
            const nos = await buscarFragmento(comSimulacao(urlFragmento + (consulta ? `?${consulta}` : '')), {
                signal: atual.signal,
            });
            conteudo.replaceChildren(...nos);
            anunciar(regiaoAnuncio, conteudo.firstElementChild?.dataset.anuncio ?? 'Resultados atualizados');
            if (focarResultados) {
                conteudo.querySelector('#titulo-resultados')?.focus();
            }
        } catch (erro) {
            if (foiCancelada(erro)) {
                return;
            }
            console.error(erro);
            mostrarNaLista(modeloErro);
            anunciar(regiaoAnuncio, 'Não foi possível carregar os processos.');
        } finally {
            if (requisicao === atual) {
                definirCarregando(false);
            }
        }
    }

    function definirCarregando(carregando) {
        conteudo.setAttribute('aria-busy', String(carregando));
        conteudo.classList.toggle('is-carregando', carregando);
        if (botaoBuscar) {
            botaoBuscar.disabled = carregando;
        }
        if (carregando) {
            mostrarNaLista(modeloCarregando);
        }
    }

    function mostrarNaLista(template) {
        conteudo.querySelector('[data-consulta-lista]')?.replaceChildren(clonarModelo(template));
    }

    /** Inclui o "Ordenar por", que está fora do <form> mas associado a ele pelo atributo form. */
    function parametrosDoFormulario() {
        const parametros = new URLSearchParams();
        for (const [nome, valor] of new FormData(formulario)) {
            const texto = String(valor).trim();
            if (texto !== '' && !(nome === 'ordem' && texto === ORDEM_PADRAO)) {
                parametros.set(nome, texto);
            }
        }

        return parametros;
    }

    function preencherFormulario(parametros) {
        for (const campo of formulario.elements) {
            if (campo.name) {
                campo.value = parametros.get(campo.name) ?? (campo.name === 'ordem' ? ORDEM_PADRAO : '');
            }
        }
    }

    function atualizarUrl(parametros) {
        const destino = new URLSearchParams(parametros);
        const simular = new URLSearchParams(window.location.search).get('simular');
        if (simular) {
            destino.set('simular', simular);
        }
        window.history.pushState(null, '', destino.toString() ? `?${destino}` : window.location.pathname);
    }
}
