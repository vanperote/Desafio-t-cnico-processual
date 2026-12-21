import { Toast } from 'bootstrap';
import { AVISO_MOSTRAR } from './eventos.js';

/** Toast de avisos curtos (ex.: falha ao favoritar). O texto entra sempre por textContent. */
export function iniciarAvisos() {
    const toast = document.getElementById('aviso');
    const mensagem = toast?.querySelector('[data-aviso-mensagem]');
    if (!toast || !mensagem) {
        return;
    }

    document.addEventListener(AVISO_MOSTRAR, ({ detail }) => {
        mensagem.textContent = detail?.mensagem ?? 'Algo deu errado.';
        Toast.getOrCreateInstance(toast).show();
    });
}
