import { Controller } from "@hotwired/stimulus";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["champ", "bouton", "afficher", "masquer"];

    connect() {
        this.boutonTarget.hidden = false;
    }

    basculer() {
        const visible = this.champTarget.type === "password";
        this.champTarget.type = visible ? "text" : "password";
        this.boutonTarget.setAttribute("aria-pressed", String(visible));
        this.afficherTarget.classList.toggle("hidden", visible);
        this.masquerTarget.classList.toggle("hidden", !visible);
    }
}
