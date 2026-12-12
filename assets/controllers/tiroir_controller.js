import { Controller } from "@hotwired/stimulus";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["bouton", "panneau", "voile", "croix"];

    connect() {
        this.grandEcran = window.matchMedia("(min-width: 64rem)");
        this.adapter = () => this.appliquer(false);
        this.grandEcran.addEventListener("change", this.adapter);
        this.appliquer(false);
    }

    disconnect() {
        this.grandEcran.removeEventListener("change", this.adapter);
        document.body.classList.remove("overflow-hidden");
    }

    ouvrir() {
        this.appliquer(true);
        this.croixTarget.focus({ preventScroll: true });
    }

    fermer() {
        if (!this.estOuvert()) {
            return;
        }
        const focusDansLePanneau = this.panneauTarget.contains(
            document.activeElement,
        );
        this.appliquer(false);
        if (focusDansLePanneau) {
            this.boutonTarget.focus({ preventScroll: true });
        }
    }

    fermerAvecEchap(event) {
        if (event.key === "Escape") {
            this.fermer();
        }
    }

    estOuvert() {
        return this.panneauTarget.dataset.ouvert === "true";
    }

    appliquer(ouvert) {
        const tiroir = !this.grandEcran.matches;
        this.panneauTarget.dataset.ouvert = String(ouvert);
        this.voileTarget.dataset.ouvert = String(ouvert);
        this.panneauTarget.inert = tiroir && !ouvert;
        this.boutonTarget.setAttribute("aria-expanded", String(ouvert));
        document.body.classList.toggle("overflow-hidden", tiroir && ouvert);
    }
}
