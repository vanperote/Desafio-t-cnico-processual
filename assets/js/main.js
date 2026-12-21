import { iniciarAvisos } from './aviso.js';
import { iniciarConsulta } from './consulta.js';
import { iniciarDetalhes } from './detalhes.js';
import { iniciarFavoritos } from './favoritos.js';
import { iniciarListaFavoritos } from './favoritos-lista.js';

/*
 * Inicialização única. Cada módulo cuida de uma responsabilidade e usa delegação de eventos
 * (um ouvinte no documento ou na região), então funciona também para o HTML que chega
 * depois via fetch, sem precisar religar nada.
 *
 * <script type="module"> já executa depois do HTML ser analisado: não é preciso DOMContentLoaded.
 */
iniciarAvisos();
iniciarFavoritos();
iniciarDetalhes();

const consulta = document.querySelector('[data-consulta]');
if (consulta) {
    iniciarConsulta(consulta);
}

const listaFavoritos = document.querySelector('[data-favoritos-lista]');
if (listaFavoritos) {
    iniciarListaFavoritos(listaFavoritos);
}
