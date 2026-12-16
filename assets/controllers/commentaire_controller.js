import { Controller } from "@hotwired/stimulus";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["texte", "formulaire", "champ", "reponse", "champReponse"];

    modifier() {
        this.texteTarget.hidden = true;
        this.formulaireTarget.hidden = false;
        const champ = this.champTarget;
        champ.focus();
        champ.setSelectionRange(champ.value.length, champ.value.length);
    }

    annuler() {
        this.formulaireTarget.reset();
        this.formulaireTarget.hidden = true;
        this.texteTarget.hidden = false;
    }

    annulerAvecEchap(event) {
        if (event.key === "Escape") {
            event.stopPropagation();
            this.annuler();
        }
    }

    repondre() {
        this.reponseTarget.open = true;
        this.champReponseTarget.focus();
    }

    ouvrirMenu(event) {
        if (window.getSelection()?.toString() || event.target.closest("textarea, input, a")) {
            return;
        }
        const bouton = this.element.querySelector("[data-menu-target=bouton]");
        if (!bouton) {
            return;
        }
        event.preventDefault();
        if (bouton.getAttribute("aria-expanded") !== "true") {
            bouton.click();
        }
    }
}
