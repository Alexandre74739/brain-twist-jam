import { Controller } from '@hotwired/stimulus';
import { animate } from 'motion';

const EASE = [0.22, 1, 0.36, 1];

/*
 * Accordéon de la FAQ sur des <details> natifs : sans JS, tout fonctionne quand même,
 * et les réponses restent dans le HTML (lisibles par les moteurs de recherche).
 * Avec JS, l'ouverture et la fermeture sont animées avec Motion, une seule question ouverte à la fois.
 *
 * Pendant une fermeture, l'attribut « open » reste en place jusqu'à la fin de l'animation :
 * data-ouvert="false" sert à retourner l'icône tout de suite.
 */
export default class extends Controller {
    static targets = ['item'];

    connect() {
        this.mouvementReduit = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.animations = new Map();
    }

    disconnect() {
        this.animations.forEach((animation) => animation.stop());
        this.animations.clear();
    }

    basculer(event) {
        event.preventDefault();
        const item = event.currentTarget.closest('details');
        const ouvert = item.open && item.dataset.ouvert !== 'false';

        if (ouvert) {
            this.fermer(item);
            return;
        }

        this.itemTargets
            .filter((autre) => autre !== item && autre.open && autre.dataset.ouvert !== 'false')
            .forEach((autre) => this.fermer(autre));
        this.ouvrir(item);
    }

    ouvrir(item) {
        const reponse = item.querySelector('.faq-reponse');
        const contenu = item.querySelector('[data-faq-target="contenu"]');
        // Réouverture pendant une fermeture : on repart de la hauteur et de l'opacité actuelles.
        const reprise = item.open;
        const depart = reprise ? reponse.offsetHeight : 0;

        this.arreter(item);
        item.dataset.ouvert = 'true';
        item.open = true;

        if (this.mouvementReduit.matches) {
            return;
        }

        const animation = animate([
            [reponse, { height: [depart, reponse.scrollHeight] }, { duration: 0.5, ease: EASE }],
            [contenu, { opacity: reprise ? 1 : [0, 1], y: reprise ? 0 : [-8, 0] }, { duration: 0.4, ease: EASE, at: 0.08 }],
        ]);
        this.suivre(item, animation, () => {
            reponse.style.height = '';
        });
    }

    fermer(item) {
        const reponse = item.querySelector('.faq-reponse');
        const contenu = item.querySelector('[data-faq-target="contenu"]');

        this.arreter(item);
        item.dataset.ouvert = 'false';

        if (this.mouvementReduit.matches) {
            item.open = false;
            delete item.dataset.ouvert;
            return;
        }

        const animation = animate([
            [contenu, { opacity: 0 }, { duration: 0.2, ease: 'easeOut' }],
            [reponse, { height: [reponse.offsetHeight, 0] }, { duration: 0.4, ease: EASE, at: 0 }],
        ]);
        this.suivre(item, animation, () => {
            item.open = false;
            delete item.dataset.ouvert;
            reponse.style.height = '';
            contenu.style.opacity = '';
        });
    }

    suivre(item, animation, fin) {
        this.animations.set(item, animation);
        animation.finished.then(() => {
            if (this.animations.get(item) === animation) {
                this.animations.delete(item);
                fin();
            }
        });
    }

    arreter(item) {
        this.animations.get(item)?.stop();
        this.animations.delete(item);
    }
}
