import { Controller } from '@hotwired/stimulus';
import { buscarFragmento, clonarModelo, comSimulacao, foiCancelada } from '../lib/fragmento.js';

export default class extends Controller {
    static targets = ['formulario', 'conteudo', 'lista', 'anuncio', 'modeloCarregando', 'modeloErro', 'botaoBuscar'];

    static values = { url: String };

    connect() {
        this.aoNavegar = this.aoNavegar.bind(this);
        window.addEventListener('popstate', this.aoNavegar);
    }

    disconnect() {
        window.removeEventListener('popstate', this.aoNavegar);
        this.requisicao?.abort();
    }

    buscar(event) {
        event.preventDefault();
        this.carregar(this.parametrosDoFormulario());
    }

    limpar(event) {
        event.preventDefault();
        this.formularioTarget.querySelectorAll('input, select').forEach((campo) => {
            campo.value = '';
        });
        this.carregar(new URLSearchParams());
        this.formularioTarget.querySelector('input')?.focus();
    }

    ordenar() {
        this.carregar(this.parametrosDoFormulario());
    }

    paginar(event) {
        event.preventDefault();
        const parametros = this.parametrosDoFormulario();
        parametros.set('pagina', String(event.params.pagina));
        this.carregar(parametros, { focarResultados: true });
    }

    tentarNovamente() {
        this.carregar(this.ultimosParametros ?? this.parametrosDoFormulario(), { registrarHistorico: false });
    }

    aoNavegar() {
        const parametros = new URLSearchParams(window.location.search);
        this.preencherFormulario(parametros);
        this.carregar(parametros, { registrarHistorico: false });
    }

    async carregar(parametros, { registrarHistorico = true, focarResultados = false } = {}) {
        this.ultimosParametros = parametros;
        if (registrarHistorico) {
            this.atualizarUrl(parametros);
        }

        this.requisicao?.abort();
        this.requisicao = new AbortController();
        this.definirCarregando(true);

        try {
            const consulta = parametros.toString();
            const nos = await buscarFragmento(comSimulacao(this.urlValue + (consulta ? `?${consulta}` : '')), {
                signal: this.requisicao.signal,
            });
            this.conteudoTarget.replaceChildren(...nos);
            this.anunciar(this.conteudoTarget.firstElementChild?.dataset.anuncio ?? 'Resultados atualizados');
            if (focarResultados) {
                this.conteudoTarget.querySelector('#titulo-resultados')?.focus();
            }
        } catch (erro) {
            if (foiCancelada(erro)) {
                return;
            }
            console.error(erro);
            this.mostrarNaLista(this.modeloErroTarget);
            this.anunciar('Não foi possível carregar os processos.');
        } finally {
            if (!this.requisicao.signal.aborted) {
                this.definirCarregando(false);
            }
        }
    }

    definirCarregando(carregando) {
        this.conteudoTarget.setAttribute('aria-busy', String(carregando));
        this.conteudoTarget.classList.toggle('is-carregando', carregando);
        if (this.hasBotaoBuscarTarget) {
            this.botaoBuscarTarget.disabled = carregando;
        }
        if (carregando) {
            this.mostrarNaLista(this.modeloCarregandoTarget);
        }
    }

    mostrarNaLista(template) {
        if (this.hasListaTarget) {
            this.listaTarget.replaceChildren(clonarModelo(template));
        }
    }

    anunciar(mensagem) {
        this.anuncioTarget.textContent = '';
        window.requestAnimationFrame(() => {
            this.anuncioTarget.textContent = mensagem;
        });
    }

    parametrosDoFormulario() {
        const parametros = new URLSearchParams();
        for (const [nome, valor] of new FormData(this.formularioTarget)) {
            const texto = String(valor).trim();
            if (texto !== '' && !(nome === 'ordem' && texto === 'ultima_movimentacao')) {
                parametros.set(nome, texto);
            }
        }

        return parametros;
    }

    preencherFormulario(parametros) {
        for (const campo of this.formularioTarget.elements) {
            if (campo.name) {
                campo.value = parametros.get(campo.name) ?? '';
            }
        }
    }

    atualizarUrl(parametros) {
        const atual = new URLSearchParams(window.location.search);
        const destino = new URLSearchParams(parametros);
        if (atual.has('simular')) {
            destino.set('simular', atual.get('simular'));
        }
        const url = destino.toString() ? `?${destino}` : window.location.pathname;
        window.history.pushState(null, '', url);
    }
}
