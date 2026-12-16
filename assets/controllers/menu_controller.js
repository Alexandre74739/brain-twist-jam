import { Controller } from '@hotwired/stimulus';
import { animate } from 'motion';

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['bouton', 'panneau'];

    connect() {
        this.mouvementReduit = window.matchMedia('(prefers-reduced-motion: reduce)');
    }

    basculer() {
        if (this.estOuvert()) {
            this.fermer();
        } else {
            this.ouvrir();
        }
    }

    ouvrir() {
        this.boutonTarget.setAttribute('aria-expanded', 'true');
        this.panneauTarget.hidden = false;
        if (!this.mouvementReduit.matches) {
            animate(this.panneauTarget, { opacity: [0, 1], y: [-6, 0] }, { duration: 0.18, ease: 'easeOut' });
        }
    }

    fermer() {
        if (!this.estOuvert()) {
            return;
        }
        this.boutonTarget.setAttribute('aria-expanded', 'false');
        this.panneauTarget.hidden = true;
    }

    estOuvert() {
        return this.boutonTarget.getAttribute('aria-expanded') === 'true';
    }

    fermerAvecEchap(event) {
        if (event.key === 'Escape' && this.estOuvert()) {
            this.fermer();
            this.boutonTarget.focus({ preventScroll: true });
        }
    }

    fermerAuClicExterieur(event) {
        if (!this.element.contains(event.target)) {
            this.fermer();
        }
    }

    fermerSiFocusSort(event) {
        if (event.relatedTarget && !this.element.contains(event.relatedTarget)) {
            this.fermer();
        }
    }
}
