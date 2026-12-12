import { Controller } from "@hotwired/stimulus";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["bouton"];

    connect() {
        this.boutonTargets.forEach((bouton) => (bouton.hidden = true));
        this.initial = this.etat();
    }

    enregistrer() {
        if (this.etat() === this.initial) {
            return;
        }
        this.element.setAttribute("aria-busy", "true");
        this.element.requestSubmit();
    }

    etat() {
        return new URLSearchParams(new FormData(this.element)).toString();
    }
}
