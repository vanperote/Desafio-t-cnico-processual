import { Controller } from '@hotwired/stimulus';
import { Offcanvas } from 'bootstrap';
import { buscarFragmento, clonarModelo, comSimulacao, foiCancelada } from '../lib/fragmento.js';

export default class extends Controller {
    static targets = ['painel', 'corpo', 'modeloCarregando', 'modeloErro'];

    connect() {
        this.offcanvas = Offcanvas.getOrCreateInstance(this.painelTarget);
        this.aoFechar = this.aoFechar.bind(this);
        this.painelTarget.addEventListener('hidden.bs.offcanvas', this.aoFechar);
    }

    disconnect() {
        this.painelTarget.removeEventListener('hidden.bs.offcanvas', this.aoFechar);
        this.requisicao?.abort();
    }

    abrir(event) {
        event.preventDefault();
        this.gatilho = event.currentTarget;
        this.processoId = String(event.params.processo);
        this.url = event.params.url;
        this.exibido = this.painelTarget.classList.contains('show')
            ? Promise.resolve()
            : new Promise((resolve) => this.painelTarget.addEventListener('shown.bs.offcanvas', resolve, { once: true }));
        this.offcanvas.show();
        this.carregar();
    }

    tentarNovamente() {
        this.carregar();
    }

    async carregar() {
        this.requisicao?.abort();
        this.requisicao = new AbortController();
        this.corpoTarget.setAttribute('aria-busy', 'true');
        this.corpoTarget.replaceChildren(clonarModelo(this.modeloCarregandoTarget));

        try {
            const nos = await buscarFragmento(comSimulacao(this.url), { signal: this.requisicao.signal });
            this.corpoTarget.replaceChildren(...nos);
            await this.exibido;
            this.corpoTarget.querySelector('#detalhe-numero')?.focus();
        } catch (erro) {
            if (foiCancelada(erro)) {
                return;
            }
            console.error(erro);
            this.corpoTarget.replaceChildren(clonarModelo(this.modeloErroTarget));
            await this.exibido;
            this.corpoTarget.querySelector('button')?.focus();
        } finally {
            this.corpoTarget.setAttribute('aria-busy', 'false');
        }
    }

    aoFechar() {
        this.requisicao?.abort();
        this.corpoTarget.replaceChildren();

        const destino = this.gatilho?.isConnected ? this.gatilho : this.itemVisivelDoProcesso();
        destino?.focus();
    }

    itemVisivelDoProcesso() {
        const candidatos = document.querySelectorAll(`[data-processo-id="${CSS.escape(this.processoId ?? '')}"] .btn-detalhes`);

        return Array.from(candidatos).find((botao) => botao.offsetParent !== null);
    }
}
