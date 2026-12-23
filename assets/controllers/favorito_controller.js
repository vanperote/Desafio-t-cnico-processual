import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = { url: String, processo: Number };

    connect() {
        this.sincronizar = this.sincronizar.bind(this);
        window.addEventListener('favorito:alterado', this.sincronizar);
    }

    disconnect() {
        window.removeEventListener('favorito:alterado', this.sincronizar);
    }

    async alternar() {
        if (this.ocupado) {
            return;
        }
        const desejado = !this.favoritado;
        this.ocupado = true;
        this.aplicar(desejado);

        try {
            const resposta = await fetch(this.urlValue, {
                method: desejado ? 'PUT' : 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-Token': this.tokenCsrf },
                credentials: 'same-origin',
            });
            if (!resposta.ok) {
                throw new Error(`Falha ao salvar favorito (${resposta.status})`);
            }
            window.dispatchEvent(new CustomEvent('favorito:alterado', {
                detail: { processo: this.processoValue, favorito: desejado },
            }));
        } catch (erro) {
            console.error(erro);
            this.aplicar(!desejado);
            window.dispatchEvent(new CustomEvent('aviso:falhou', {
                detail: { mensagem: 'Não foi possível atualizar o favorito. Tente novamente.' },
            }));
        } finally {
            this.ocupado = false;
        }
    }

    sincronizar({ detail }) {
        if (detail.processo === this.processoValue) {
            this.aplicar(detail.favorito);
        }
    }

    aplicar(favoritado) {
        this.element.setAttribute('aria-pressed', String(favoritado));
        this.element.title = favoritado ? 'Remover dos favoritos' : 'Adicionar aos favoritos';
    }

    get favoritado() {
        return this.element.getAttribute('aria-pressed') === 'true';
    }

    get tokenCsrf() {
        return document.querySelector('meta[name="csrf-token-favorito"]')?.content ?? '';
    }
}
