import { Controller } from "@hotwired/stimulus";
import { animate, stagger } from "motion";

const DELAI_OUVERTURE = 450;
const DELAI_FERMETURE = 300;

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["bouton", "palette", "option"];

    connect() {
        this.mouvementReduit = window.matchMedia("(prefers-reduced-motion: reduce)");
    }

    disconnect() {
        clearTimeout(this.minuteur);
    }

    survoler(event) {
        if (event.pointerType === "touch") {
            return;
        }
        clearTimeout(this.minuteur);
        this.minuteur = setTimeout(() => this.ouvrir(), this.estOuvert() ? 0 : DELAI_OUVERTURE);
    }

    quitter() {
        clearTimeout(this.minuteur);
        this.minuteur = setTimeout(() => this.fermer(), DELAI_FERMETURE);
    }

    appuyer(event) {
        if (event.pointerType !== "touch") {
            return;
        }
        this.appuiLong = false;
        clearTimeout(this.minuteur);
        this.minuteur = setTimeout(() => {
            this.appuiLong = true;
            this.ouvrir();
        }, DELAI_OUVERTURE);
    }

    relacher(event) {
        if (event.pointerType === "touch" && !this.appuiLong) {
            clearTimeout(this.minuteur);
        }
    }

    cliquer(event) {
        if (this.appuiLong) {
            event.preventDefault();
            this.appuiLong = false;
        }
    }

    bloquerMenu(event) {
        event.preventDefault();
    }

    clavier(event) {
        if (event.key === "ArrowUp") {
            event.preventDefault();
            this.ouvrir();
            this.focaliser(this.optionTargets.findIndex((option) => option.getAttribute("aria-pressed") === "true"));
        }
    }

    naviguer(event) {
        const index = this.optionTargets.indexOf(document.activeElement);
        const deplacements = { ArrowRight: 1, ArrowLeft: -1, Home: -index, End: this.optionTargets.length - 1 - index };
        if (event.key in deplacements) {
            event.preventDefault();
            this.focaliser(index + deplacements[event.key]);
        } else if (event.key === "ArrowDown" || event.key === "Tab") {
            event.preventDefault();
            this.fermer();
            this.boutonTarget.focus();
        }
    }

    focaliser(index) {
        const nombre = this.optionTargets.length;
        this.optionTargets[(Math.max(index, 0) + nombre) % nombre]?.focus();
    }

    ouvrir() {
        clearTimeout(this.minuteur);
        if (this.estOuvert()) {
            return;
        }
        const palette = this.paletteTarget;
        palette.hidden = false;
        palette.style.translate = "";
        const marge = 8;
        const cadre = palette.getBoundingClientRect();
        const depassement = cadre.right - (document.documentElement.clientWidth - marge);
        const decalage = depassement > 0 ? -depassement : Math.max(0, marge - cadre.left);
        palette.style.translate = `${decalage}px 0`;

        if (!this.mouvementReduit.matches) {
            animate(palette, { opacity: [0, 1], y: [6, 0] }, { duration: 0.15, ease: "easeOut" });
            animate(this.optionTargets, { opacity: [0, 1], y: [10, 0], scale: [0.5, 1] }, { duration: 0.2, delay: stagger(0.035), ease: "easeOut" });
        }
    }

    fermer() {
        clearTimeout(this.minuteur);
        if (this.hasPaletteTarget) {
            this.paletteTarget.hidden = true;
        }
    }

    estOuvert() {
        return this.hasPaletteTarget && !this.paletteTarget.hidden;
    }

    fermerAuClicExterieur(event) {
        if (this.estOuvert() && !this.paletteTarget.parentElement.contains(event.target)) {
            this.fermer();
        }
    }

    fermerAvecEchap(event) {
        if (event.key === "Escape" && this.estOuvert()) {
            const focusDedans = this.paletteTarget.contains(document.activeElement);
            this.fermer();
            if (focusDedans) {
                this.boutonTarget.focus();
            }
        }
    }

    async envoyer(event) {
        event.preventDefault();
        if (this.enCours) {
            return;
        }
        this.enCours = true;
        const donnees = new FormData(this.element, event.submitter);
        const focusDedans = this.element.contains(document.activeElement);
        this.fermer();
        this.element.setAttribute("aria-busy", "true");

        try {
            const reponse = await fetch(this.element.action, {
                method: "POST",
                body: donnees,
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            if (!reponse.ok) {
                throw new Error(String(reponse.status));
            }
            const nouveau = new DOMParser().parseFromString(await reponse.text(), "text/html");
            for (const zone of this.element.querySelectorAll("[data-reactions-zone]")) {
                const remplacante = nouveau.querySelector(`[data-reactions-zone="${zone.dataset.reactionsZone}"]`);
                if (remplacante) {
                    zone.replaceWith(document.importNode(remplacante, true));
                }
            }
            if (focusDedans) {
                this.boutonTarget.focus({ preventScroll: true });
            }
            if (!this.mouvementReduit.matches) {
                animate(this.boutonTarget, { scale: [0.85, 1.1, 1] }, { duration: 0.3 });
            }
        } catch {
            window.dispatchEvent(
                new CustomEvent("messages:afficher", {
                    detail: { type: "erreur", texte: "Ta réaction n'a pas pu être enregistrée. Recharge la page et réessaie." },
                }),
            );
        } finally {
            this.enCours = false;
            this.element.removeAttribute("aria-busy");
        }
    }
}
