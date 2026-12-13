import { Controller } from "@hotwired/stimulus";

const JOUR = new Intl.DateTimeFormat("fr-FR", {
    day: "numeric",
    month: "long",
});
const COMPLET = new Intl.DateTimeFormat("fr-FR", {
    weekday: "long",
    day: "numeric",
    month: "long",
});

export default class extends Controller {
    static targets = ["titre", "contenu", "date", "statut"];

    connect() {
        this.actualiser();
    }

    actualiser() {
        const champ = (nom) =>
            this.element.querySelector(`[name="actu[${nom}]"]`)?.value ?? "";

        this.remplir(this.titreTarget, champ("titre"));
        this.remplir(this.contenuTarget, champ("contenu"));

        const jour = champ("publieeLe][date");
        const heure = champ("publieeLe][time") || "00:00";
        if (!jour) {
            return;
        }
        const date = new Date(`${jour}T${heure}`);
        if (Number.isNaN(date.getTime())) {
            return;
        }
        this.dateTarget.textContent = JOUR.format(date);
        const libelle = `${COMPLET.format(date)} à ${heure.replace(":", "h")}`;
        this.statutTarget.textContent =
            date > new Date()
                ? `Programmée : elle sortira le ${libelle}.`
                : "Elle sortira dès sa publication.";
    }

    remplir(cible, valeur) {
        const texte = valeur.trim();
        cible.textContent = texte || cible.dataset.vide;
        cible.classList.toggle("text-encre/50", !texte);
    }
}
