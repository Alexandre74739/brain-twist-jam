import { Controller } from "@hotwired/stimulus";

const DELAI = 300;

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["formulaire", "champ", "resultats", "tous", "option"];

    disconnect() {
        clearTimeout(this.minuteur);
        this.requete?.abort();
    }

    filtrer(event) {
        if (event.target === this.champTarget) {
            return;
        }
        if (this.hasTousTarget) {
            this.synchroniserTous(event.target);
        }
        this.charger(this.urlFiltres());
    }

    synchroniserTous(caseModifiee) {
        if (caseModifiee === this.tousTarget) {
            this.optionTargets.forEach((option) => (option.checked = false));
        }
        this.tousTarget.checked = !this.optionTargets.some(
            (option) => option.checked,
        );
    }

    saisir(event) {
        if (event.target !== this.champTarget) {
            return;
        }
        clearTimeout(this.minuteur);
        this.minuteur = setTimeout(
            () => this.charger(this.urlFiltres()),
            DELAI,
        );
    }

    envoyer(event) {
        event.preventDefault();
        clearTimeout(this.minuteur);
        this.charger(this.urlFiltres());
    }

    effacer(event) {
        event.preventDefault();
        this.formulaireTarget.reset();
        this.champTarget.value = "";
        this.formulaireTarget
            .querySelectorAll("input[type=checkbox]")
            .forEach((caseACocher) => (caseACocher.checked = false));
        this.formulaireTarget
            .querySelectorAll('input[type=radio][value=""]')
            .forEach((tous) => (tous.checked = true));
        if (this.hasTousTarget) {
            this.tousTarget.checked = true;
        }
        this.charger(this.urlFiltres());
    }

    async paginer(event) {
        event.preventDefault();
        await this.charger(new URL(event.currentTarget.href));
        this.resultatsTarget.scrollIntoView({
            behavior: window.matchMedia("(prefers-reduced-motion: reduce)")
                .matches
                ? "auto"
                : "smooth",
            block: "start",
        });
    }

    urlFiltres() {
        const url = new URL(
            this.formulaireTarget.action,
            window.location.origin,
        );
        for (const [nom, valeur] of new FormData(this.formulaireTarget)) {
            if (String(valeur).trim() !== "") {
                url.searchParams.append(nom, String(valeur).trim());
            }
        }
        return url;
    }

    async charger(url) {
        this.requete?.abort();
        this.requete = new AbortController();

        this.resultatsTarget.setAttribute("aria-busy", "true");
        try {
            const reponse = await fetch(url, {
                signal: this.requete.signal,
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            if (!reponse.ok) {
                window.location.assign(url);
                return;
            }
            const page = new DOMParser().parseFromString(
                await reponse.text(),
                "text/html",
            );
            const resultats = page.getElementById(this.resultatsTarget.id);
            if (resultats) {
                this.resultatsTarget.replaceChildren(...resultats.childNodes);
                window.history.replaceState(null, "", url);
            }
        } catch (erreur) {
            if (erreur.name !== "AbortError") {
                window.location.assign(url);
            }
        } finally {
            this.resultatsTarget.setAttribute("aria-busy", "false");
        }
    }
}
