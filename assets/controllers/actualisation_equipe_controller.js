import { Controller } from "@hotwired/stimulus";

const ZONES = {
    entete: "entete",
    membres: "membres",
    quitter: "quitter",
    inviter: "inviter",
    informations: "informations",
    documents: "documents-liste",
};
const DELAI = 250;
const ABSENCE = 30000;
const CHAMPS = "input, textarea, select, [contenteditable]";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = { url: String };

    connect() {
        this.demandees = new Set();
        this.differees = new Map();
        this.depart = false;
        this.cacheeDepuis = null;

        this.surVisibilite = () => {
            if (document.hidden) {
                this.cacheeDepuis = Date.now();
                return;
            }
            if (
                this.cacheeDepuis !== null &&
                Date.now() - this.cacheeDepuis > ABSENCE
            ) {
                this.demander(Object.keys(ZONES));
            }
            this.cacheeDepuis = null;
        };
        this.surSoumission = (event) => {
            if (!event.defaultPrevented) {
                this.quitterPage();
            }
        };
        this.surDepart = () => this.quitterPage();
        this.surRetour = (event) => {
            if (event.persisted) {
                this.depart = false;
            }
        };
        this.surSortie = () => setTimeout(() => this.appliquerDifferees());

        document.addEventListener("visibilitychange", this.surVisibilite);
        document.addEventListener("submit", this.surSoumission);
        window.addEventListener("beforeunload", this.surDepart);
        window.addEventListener("pageshow", this.surRetour);
        this.element.addEventListener("focusout", this.surSortie);
        this.element.addEventListener("close", this.surSortie, true);
    }

    disconnect() {
        this.quitterPage();
        document.removeEventListener("visibilitychange", this.surVisibilite);
        document.removeEventListener("submit", this.surSoumission);
        window.removeEventListener("beforeunload", this.surDepart);
        window.removeEventListener("pageshow", this.surRetour);
        this.element.removeEventListener("focusout", this.surSortie);
        this.element.removeEventListener("close", this.surSortie, true);
    }

    quitterPage() {
        this.depart = true;
        clearTimeout(this.minuteur);
        this.requete?.abort();
    }

    recevoir({ detail }) {
        const zones = Array.isArray(detail?.zones)
            ? detail.zones
            : Object.keys(ZONES);
        this.demander(zones);
    }

    demander(zones) {
        if (this.depart) {
            return;
        }
        zones
            .filter((zone) => zone in ZONES)
            .forEach((zone) => this.demandees.add(zone));
        clearTimeout(this.minuteur);
        this.minuteur = setTimeout(() => this.charger(), DELAI);
    }

    async charger() {
        if (this.demandees.size === 0 || this.depart) {
            return;
        }
        if (this.requete) {
            this.minuteur = setTimeout(() => this.charger(), DELAI);
            return;
        }

        const zones = [...this.demandees];
        this.demandees.clear();
        this.requete = new AbortController();
        try {
            const url = new URL(this.urlValue, window.location.origin);
            url.searchParams.set("zones", zones.join(","));
            const reponse = await fetch(url, {
                headers: { "X-Requested-With": "XMLHttpRequest" },
                signal: this.requete.signal,
            });
            if (
                reponse.redirected ||
                [401, 403, 404].includes(reponse.status)
            ) {
                this.depart = true;
                window.location.reload();
                return;
            }
            if (reponse.status === 429) {
                const attente = Number(reponse.headers.get("Retry-After"));
                zones.forEach((zone) => this.demandees.add(zone));
                this.minuteur = setTimeout(
                    () => this.charger(),
                    Math.max(5, attente || 0) * 1000,
                );
            } else if (reponse.ok) {
                this.remplacer(await reponse.text(), zones);
            }
        } catch {
        } finally {
            this.requete = null;
        }
    }

    remplacer(html, zones) {
        const modele = document.createElement("template");
        modele.innerHTML = html;
        zones.forEach((zone) => {
            const id = ZONES[zone];
            const nouvelle = modele.content.getElementById(id);
            if (nouvelle) {
                this.differees.set(id, nouvelle);
            }
        });
        this.appliquerDifferees();
    }

    appliquerDifferees() {
        this.differees.forEach((nouvelle, id) => {
            const actuelle = document.getElementById(id);
            if (!actuelle) {
                this.differees.delete(id);
                return;
            }
            if (this.enCoursDEdition(actuelle)) {
                return;
            }
            this.conserverOuverture(actuelle, nouvelle);
            actuelle.replaceWith(nouvelle);
            this.differees.delete(id);
        });
    }

    enCoursDEdition(zone) {
        const actif = document.activeElement;
        if (actif && zone.contains(actif) && actif.matches(CHAMPS)) {
            return true;
        }
        if (zone.querySelector("dialog[open], [aria-busy='true']")) {
            return true;
        }

        return [...zone.querySelectorAll(CHAMPS)].some((champ) => {
            if (champ.type === "hidden") {
                return false;
            }
            if (champ.type === "file") {
                return champ.files?.length > 0;
            }
            if (champ.type === "checkbox" || champ.type === "radio") {
                return champ.checked !== champ.defaultChecked;
            }
            if (champ.tagName === "SELECT") {
                return [...champ.options].some(
                    (option) => option.selected !== option.defaultSelected,
                );
            }

            return (
                "defaultValue" in champ && champ.value !== champ.defaultValue
            );
        });
    }

    conserverOuverture(actuelle, nouvelle) {
        actuelle.querySelectorAll("[data-cle]").forEach((element) => {
            const ouvert = element.querySelector("details")?.open;
            const cible = nouvelle.querySelector(
                `[data-cle="${CSS.escape(element.dataset.cle)}"] details`,
            );
            if (cible && ouvert) {
                cible.open = true;
            }
        });
    }
}
