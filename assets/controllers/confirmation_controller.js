import { Controller } from "@hotwired/stimulus";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = { message: String, titre: String, action: String };

    confirmer(event) {
        if (this.confirme) {
            this.confirme = false;
            return;
        }

        const conteneur = document.getElementById("confirmation");
        if (!conteneur) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        this.ouvrir(conteneur, event.submitter);
    }

    ouvrir(conteneur, declencheur) {
        const dialogue = conteneur.querySelector("dialog");
        const valider = dialogue.querySelector("[data-confirmation-valider]");
        dialogue.querySelector("[data-confirmation-titre]").textContent =
            this.titreValue;
        dialogue.querySelector("[data-confirmation-texte]").textContent =
            this.messageValue;
        dialogue.querySelector("[data-confirmation-libelle]").textContent =
            this.actionValue || "Supprimer";

        const surValider = () => {
            this.confirme = true;
            dialogue.close();
            this.element.requestSubmit(
                declencheur && this.element.contains(declencheur)
                    ? declencheur
                    : undefined,
            );
        };
        valider.addEventListener("click", surValider, { once: true });
        dialogue.addEventListener(
            "close",
            () => valider.removeEventListener("click", surValider),
            { once: true },
        );

        this.application
            .getControllerForElementAndIdentifier(conteneur, "modale")
            .ouvrir({ params: { id: dialogue.id } });
    }
}
