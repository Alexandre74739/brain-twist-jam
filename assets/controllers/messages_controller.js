import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["modele"];

    afficher({ detail: { type, texte } }) {
        const modele = this.modeleTargets.find(
            (element) => element.dataset.type === type,
        );
        if (!modele) {
            return;
        }
        const message = modele.content.firstElementChild.cloneNode(true);
        message.querySelector("[data-texte]").textContent = texte;
        this.element.insertBefore(message, modele);
    }
}
