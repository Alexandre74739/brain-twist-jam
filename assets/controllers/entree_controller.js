import { Controller } from "@hotwired/stimulus";
import { animate, inView, stagger } from "motion";

/*
 * Arrivée des textes avec Motion, une seule fois.
 * Les cibles apparaissent dans l'ordre du HTML, en montant légèrement.
 *
 *   <div data-controller="entree">                       → au chargement de la page
 *   <div data-controller="entree" data-entree-declencheur-value="scroll"> → quand le bloc entre à l'écran
 *       <h2 data-entree-target="element">…</h2>
 *
 * Les cibles sont masquées en CSS seulement si le JS tourne (classe « js » sur <html>),
 * et affichées directement si le visiteur demande moins d'animations.
 */
export default class extends Controller {
    static targets = ["element"];
    static values = {
        declencheur: { type: String, default: "chargement" },
        delai: { type: Number, default: 0.15 },
        ecart: { type: Number, default: 0.2 },
        duree: { type: Number, default: 0.6 },
        distance: { type: Number, default: 24 },
        seuil: { type: Number, default: 0.3 },
    };

    connect() {
        document.documentElement.classList.add("motion-pret");

        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            this.elementTargets.forEach((el) => {
                el.style.opacity = "1";
            });
            return;
        }

        if (this.declencheurValue === "scroll") {
            this.arreter = inView(
                this.element,
                () => {
                    this.jouer();
                    this.arreter?.();
                },
                {
                    amount: Math.min(
                        this.seuilValue,
                        (window.innerHeight * 0.5) /
                            Math.max(this.element.offsetHeight, 1),
                    ),
                },
            );
        } else {
            this.jouer();
        }
    }

    disconnect() {
        this.arreter?.();
    }

    jouer() {
        animate(
            this.elementTargets,
            { opacity: [0, 1], y: [this.distanceValue, 0] },
            {
                duration: this.dureeValue,
                ease: [0.22, 1, 0.36, 1],
                delay: stagger(this.ecartValue, {
                    startDelay: this.delaiValue,
                }),
            },
        );
    }
}
