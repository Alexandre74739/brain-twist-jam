import { Controller } from "@hotwired/stimulus";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    patienter() {
        this.boutons().forEach((bouton) => {
            bouton.disabled = true;
            bouton.setAttribute("aria-busy", "true");
        });
    }

    reactiver() {
        this.boutons().forEach((bouton) => {
            bouton.disabled = false;
            bouton.removeAttribute("aria-busy");
        });
    }

    boutons() {
        return this.element.querySelectorAll('[type="submit"]');
    }
}
