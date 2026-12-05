import { Controller } from '@hotwired/stimulus';
import { btJouer } from '../lib/brain-twist-anim.js';

/*
 * Joue l'animation du logo une seule fois, à l'affichage de la page.
 * Le script respecte prefers-reduced-motion : le logo s'affiche alors directement.
 */
export default class extends Controller {
    connect() {
        const logo = this.element.querySelector('.bt-logo');
        if (logo && !logo.dataset.anime) {
            logo.dataset.anime = 'oui';
            btJouer(logo, 1);
        }
    }
}
