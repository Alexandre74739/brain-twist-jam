import { Controller } from "@hotwired/stimulus";
import { animate } from "motion";

export default class extends Controller {
    static values = { duree: { type: Number, default: 0 } };

    connect() {
        if (!this.mouvementReduit()) {
            animate(
                this.element,
                { opacity: [0, 1], y: [12, 0] },
                { duration: 0.25, ease: "easeOut" },
            );
        }
        this.demarrer();
    }

    disconnect() {
        this.arreter();
    }

    demarrer() {
        if (this.dureeValue > 0 && !this.minuteur) {
            this.minuteur = setTimeout(() => this.fermer(), this.dureeValue);
        }
    }

    arreter() {
        clearTimeout(this.minuteur);
        this.minuteur = null;
    }

    async fermer() {
        this.arreter();
        if (!this.mouvementReduit()) {
            await animate(
                this.element,
                { opacity: 0, y: -6 },
                { duration: 0.2, ease: "easeIn" },
            );
        }
        this.element.remove();
    }

    mouvementReduit() {
        return window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    }
}
