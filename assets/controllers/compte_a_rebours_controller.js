import { Controller } from "@hotwired/stimulus";

const SECONDE = 1000;
const MINUTE = 60 * SECONDE;
const HEURE = 60 * MINUTE;
const JOUR = 24 * HEURE;

export default class extends Controller {
    static targets = [
        "jours",
        "heures",
        "minutes",
        "secondes",
        "compteur",
        "enCours",
        "termine",
    ];
    static values = { cible: String };

    connect() {
        this.cible = new Date(this.cibleValue).getTime();
        this.actualiser();
        this.minuterie = setInterval(() => this.actualiser(), SECONDE);
    }

    disconnect() {
        clearInterval(this.minuterie);
    }

    actualiser() {
        const reste = this.cible - Date.now();

        if (reste <= 0) {
            clearInterval(this.minuterie);
            this.compteurTarget.hidden = true;
            this.enCoursTarget.hidden = true;
            this.termineTarget.hidden = false;
            return;
        }

        this.ecrire(this.joursTarget, Math.floor(reste / JOUR));
        this.ecrire(this.heuresTarget, Math.floor((reste % JOUR) / HEURE));
        this.ecrire(this.minutesTarget, Math.floor((reste % HEURE) / MINUTE));
        this.ecrire(
            this.secondesTarget,
            Math.floor((reste % MINUTE) / SECONDE),
        );
    }

    ecrire(cible, valeur) {
        const texte = String(valeur).padStart(2, "0");
        if (cible.textContent !== texte) {
            cible.textContent = texte;
        }
    }
}
