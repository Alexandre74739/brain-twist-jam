import { Controller } from "@hotwired/stimulus";
import { couleurCharte, lancerOndes } from "../lib/ondes.js";

export default class extends Controller {
    static values = {
        fond: { type: String, default: "--papier" },
        proche: { type: String, default: "--violet" },
        lointaine: { type: String, default: "--encre" },
        actif: { type: Boolean, default: true },
    };

    connect() {
        this.ondes = lancerOndes(this.element, {
            fond: couleurCharte(this.fondValue),
            proche: couleurCharte(this.procheValue),
            lointaine: couleurCharte(this.lointaineValue),
        });
        this.ondes?.activer(this.actifValue);
    }

    disconnect() {
        this.ondes?.arreter();
        this.ondes = null;
    }

    actifValueChanged(valeur) {
        this.ondes?.activer(valeur);
    }
}
