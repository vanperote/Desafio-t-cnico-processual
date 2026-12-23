import { Controller } from '@hotwired/stimulus';
import { Toast } from 'bootstrap';

export default class extends Controller {
    static targets = ['toast', 'mensagem'];

    connect() {
        this.mostrar = this.mostrar.bind(this);
        window.addEventListener('aviso:falhou', this.mostrar);
    }

    disconnect() {
        window.removeEventListener('aviso:falhou', this.mostrar);
    }

    mostrar({ detail }) {
        this.mensagemTarget.textContent = detail?.mensagem ?? 'Algo deu errado.';
        Toast.getOrCreateInstance(this.toastTarget).show();
    }
}
