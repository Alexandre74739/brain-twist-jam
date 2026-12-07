import { Controller } from "@hotwired/stimulus";
import { animate } from "motion";
import { btJouer } from "../lib/brain-twist-anim.js";

const EASE = [0.22, 1, 0.36, 1];

/*
 * Modales <dialog> de la charte : entrée animée (feuille du bas sur mobile),
 * fermeture sur le voile ou Échap, logo horizontal animé dans le pied.
 */
export default class extends Controller {
    static targets = ["detail", "logo"];

    connect() {
        this.mouvementReduit = window.matchMedia(
            "(prefers-reduced-motion: reduce)",
        );
        this.mobile = window.matchMedia("(max-width: 639px)");
    }

    ouvrir({ params: { id } }) {
        const detail = this.detailTargets.find((cible) => cible.id === id);
        if (!detail || detail.open) {
            return;
        }
        detail.showModal();
        this.jouerLogo(detail);

        if (this.mouvementReduit.matches) {
            return;
        }
        const entree = this.mobile.matches
            ? { y: ["100%", "0%"] }
            : { opacity: [0, 1], scale: [0.94, 1], y: [16, 0] };
        animate(detail, entree, { duration: 0.35, ease: EASE });
    }

    jouerLogo(detail) {
        const zone = detail.querySelector("[data-modale-logo]");
        if (!zone || !this.hasLogoTarget) {
            return;
        }
        if (!zone.firstElementChild) {
            zone.append(this.logoTarget.content.cloneNode(true));
        }
        const logo = zone.querySelector(".bt-logo");
        if (logo) {
            btJouer(logo, 1);
        }
    }

    fermer(event) {
        this.cacher(event.currentTarget.closest("dialog"));
    }

    fermerSurFond(event) {
        if (event.target === event.currentTarget) {
            this.cacher(event.currentTarget);
        }
    }

    annuler(event) {
        event.preventDefault();
        this.cacher(event.currentTarget);
    }

    cacher(detail) {
        if (!detail?.open || detail.dataset.fermeture) {
            return;
        }
        if (this.mouvementReduit.matches) {
            detail.close();
            return;
        }

        detail.dataset.fermeture = "true";
        const sortie = this.mobile.matches
            ? { y: ["0%", "100%"] }
            : { opacity: [1, 0], scale: [1, 0.94], y: [0, 16] };
        animate(detail, sortie, { duration: 0.22, ease: [0.4, 0, 1, 1] }).then(
            () => {
                detail.close();
                detail.style.transform = "";
                detail.style.opacity = "";
                delete detail.dataset.fermeture;
            },
        );
    }
}
