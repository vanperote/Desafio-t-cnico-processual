import { Controller } from '@hotwired/stimulus';
import { clonarModelo } from '../lib/fragmento.js';

export default class extends Controller {
    static targets = ['lista', 'contagem', 'modeloVazio', 'anuncio'];

    connect() {
        this.aoAlterar = this.aoAlterar.bind(this);
        window.addEventListener('favorito:alterado', this.aoAlterar);
    }

    disconnect() {
        window.removeEventListener('favorito:alterado', this.aoAlterar);
    }

    aoAlterar({ detail }) {
        if (detail.favorito) {
            return;
        }
        const seletor = `[data-processo-id="${CSS.escape(String(detail.processo))}"]`;
        const itens = this.listaTarget.querySelectorAll(seletor);
        if (itens.length === 0) {
            return;
        }

        const situacao = itens[0].dataset.situacao;
        const focoEstavaNoItem = Array.from(itens).some((item) => item.contains(document.activeElement));
        itens.forEach((item) => item.remove());

        this.decrementarIndicador('total');
        this.decrementarIndicador(situacao);

        const restantes = this.listaTarget.querySelectorAll('tbody tr').length;
        this.contagemTarget.textContent = restantes === 1 ? '1 processo' : `${restantes} processos`;
        this.anuncioTarget.textContent = 'Processo removido dos favoritos.';

        if (restantes === 0) {
            this.listaTarget.replaceChildren(clonarModelo(this.modeloVazioTarget));
        }
        if (focoEstavaNoItem || restantes === 0) {
            this.element.querySelector('#titulo-favoritos')?.focus();
        }
    }

    decrementarIndicador(chave) {
        const valor = this.element.querySelector(`[data-indicador="${CSS.escape(chave ?? '')}"] [data-indicador-valor]`);
        if (valor) {
            valor.textContent = String(Math.max(0, Number(valor.textContent) - 1));
        }
    }
}
