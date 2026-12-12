import { Controller } from "@hotwired/stimulus";

const HAUT = 128;
const MARGE_BAS = 24;

export default class extends Controller {
    connect() {
        this.carte = this.element.closest("aside") ?? this.element;
        this.grandEcran = window.matchMedia("(min-width: 64rem)");
        this.adapter = () => this.appliquer();
        this.grandEcran.addEventListener("change", this.adapter);
        window.addEventListener("resize", this.adapter);
        this.observateur = new ResizeObserver(this.adapter);
        this.observateur.observe(this.carte);
        this.appliquer();
    }

    disconnect() {
        this.grandEcran.removeEventListener("change", this.adapter);
        window.removeEventListener("resize", this.adapter);
        this.observateur.disconnect();
    }

    garder(event) {
        if (this.grandEcran.matches) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }

    appliquer() {
        if (!this.grandEcran.matches) {
            this.carte.style.removeProperty("--haut-panneau");
            return;
        }
        this.element.open = true;
        delete this.element.dataset.ouvert;
        const haut = Math.min(
            HAUT,
            window.innerHeight - this.carte.offsetHeight - MARGE_BAS,
        );
        this.carte.style.setProperty("--haut-panneau", `${haut}px`);
    }
}
