import { Controller } from '@hotwired/stimulus';
import { animate, stagger } from 'motion';
import { btJouer } from '../lib/brain-twist-anim.js';

/*
 * Navbar :
 * - ouvre et ferme le tiroir du menu mobile (bouton, croix, voile, Échap, clic sur un lien,
 *   défilement de la page), animé avec Motion, et rejoue l'animation du logo à chaque ouverture ;
 * - signale la section visible avec aria-current.
 */

// Ouverture : ressort sans rebond marqué. Fermeture : plus courte, accélère vers la sortie.
const OUVERTURE = { type: 'spring', visualDuration: 0.4, bounce: 0.12 };
const FERMETURE = { duration: 0.25, ease: [0.4, 0, 1, 1] };

export default class extends Controller {
    static targets = ['bouton', 'menu', 'tiroir', 'voile', 'ligne', 'logo', 'croix', 'lien'];

    connect() {
        this.mouvementReduit = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.surveillerSections();
        this.suivreDefilement();
    }

    disconnect() {
        this.observateurSections?.disconnect();
    }

    ouvrir() {
        if (this.estOuvert()) {
            return;
        }
        this.defilementAOuverture = window.scrollY;
        this.boutonTarget.setAttribute('aria-expanded', 'true');
        this.menuTarget.inert = false;
        this.menuTarget.dataset.ouvert = 'true';

        const reduit = this.mouvementReduit.matches;
        animate(this.voileTarget, { opacity: 1 }, { duration: reduit ? 0 : 0.3 });
        animate(this.tiroirTarget, { x: 0 }, reduit ? { duration: 0 } : OUVERTURE);
        if (!reduit) {
            // Les lignes arrivent une à une pendant que le tiroir finit sa course.
            animate(
                this.ligneTargets,
                { x: [48, 0], opacity: [0, 1] },
                { delay: stagger(0.045, { startDelay: 0.08 }), type: 'spring', visualDuration: 0.35, bounce: 0.1 },
            );
        }
        // Le logo se dessine pendant que le tiroir arrive (btJouer gère prefers-reduced-motion).
        const logo = this.hasLogoTarget && this.logoTarget.querySelector('.bt-logo');
        if (logo) {
            btJouer(logo, 1);
        }
        this.croixTarget.focus({ preventScroll: true });
    }

    fermer() {
        if (!this.estOuvert()) {
            return;
        }
        const focusDansLeMenu = this.menuTarget.contains(document.activeElement);
        this.boutonTarget.setAttribute('aria-expanded', 'false');
        this.menuTarget.inert = true;
        this.menuTarget.dataset.ouvert = 'false';

        const reduit = this.mouvementReduit.matches;
        animate(this.voileTarget, { opacity: 0 }, { duration: reduit ? 0 : 0.25 });
        animate(this.tiroirTarget, { x: '100%' }, reduit ? { duration: 0 } : FERMETURE);
        if (focusDansLeMenu) {
            this.boutonTarget.focus({ preventScroll: true });
        }
    }

    estOuvert() {
        return this.boutonTarget.getAttribute('aria-expanded') === 'true';
    }

    // Petit seuil pour ignorer les micro-défilements (rebond iOS, barre d'adresse qui se replie).
    fermerAuDefilement() {
        if (this.estOuvert() && Math.abs(window.scrollY - this.defilementAOuverture) > 24) {
            this.fermer();
        }
    }

    suivreDefilement() {
        this.element.dataset.defile = String(window.scrollY > 20);
        this.fermerAuDefilement();
    }

    fermerAvecEchap(event) {
        if (event.key === 'Escape' && this.estOuvert()) {
            this.fermer();
        }
    }

    surveillerSections() {
        const sections = this.lienTargets
            .map((lien) => document.getElementById(lien.hash.slice(1)))
            .filter(Boolean);
        if (sections.length === 0) {
            return;
        }

        this.observateurSections = new IntersectionObserver((entrees) => {
            entrees.filter((e) => e.isIntersecting).forEach((entree) => {
                this.lienTargets.forEach((lien) => {
                    lien.toggleAttribute('aria-current', lien.hash === `#${entree.target.id}`);
                    if (lien.hasAttribute('aria-current')) {
                        lien.setAttribute('aria-current', 'true');
                    }
                });
            });
        }, { rootMargin: '-45% 0px -50% 0px' });

        sections.forEach((section) => this.observateurSections.observe(section));
    }
}
