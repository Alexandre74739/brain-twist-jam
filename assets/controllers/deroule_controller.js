import { Controller } from "@hotwired/stimulus";
import { animate, inView } from "motion";

const EASE = [0.22, 1, 0.36, 1];

export default class extends Controller {
    static targets = ["carte", "spirale"];

    connect() {
        document.documentElement.classList.add("motion-pret");
        this.mouvementReduit = window.matchMedia(
            "(prefers-reduced-motion: reduce)",
        );
        this.arrets = [];

        if (this.mouvementReduit.matches) {
            this.carteTargets.forEach((carte) => {
                carte.style.opacity = "1";
            });
            return;
        }

        this.carteTargets.forEach((carte) => {
            const arret = inView(
                carte,
                () => {
                    this.reveler(carte);
                    arret();
                },
                { amount: 0.35 },
            );
            this.arrets.push(arret);
        });
    }

    disconnect() {
        this.arrets.forEach((arret) => arret());
    }

    reveler(carte) {
        animate(
            carte,
            { opacity: [0, 1], y: [32, 0] },
            { duration: 0.6, ease: EASE },
        );

        const spirale = this.spiraleTargets.find((cible) =>
            carte.contains(cible),
        );
        if (spirale) {
            animate(
                spirale,
                { rotate: [0, 360], scale: [0.6, 1] },
                { duration: 1.2, delay: 0.25, ease: EASE },
            );
        }
    }
}
