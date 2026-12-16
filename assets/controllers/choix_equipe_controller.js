import { Controller } from "@hotwired/stimulus";

const DELAI = 250;

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = [
        "valeur",
        "bouton",
        "affichage",
        "panneau",
        "recherche",
        "liste",
        "option",
        "aucune",
        "message",
        "avertissement",
    ];
    static values = { actuelle: String, url: String };

    connect() {
        this.actif = -1;
        this.charge = false;
        this.marquerChoisie();
        this.majAvertissements();
    }

    disconnect() {
        clearTimeout(this.minuteur);
        this.requete?.abort();
    }

    basculer() {
        this.panneauTarget.hidden ? this.ouvrir() : this.fermer();
    }

    ouvrir() {
        this.panneauTarget.hidden = false;
        this.boutonTarget.setAttribute("aria-expanded", "true");
        this.rechercheTarget.focus();
        if (!this.charge) {
            this.charger("", 0);
        } else {
            this.activer(
                Math.max(
                    this.optionTargets.findIndex(
                        (option) =>
                            option.getAttribute("aria-selected") === "true",
                    ),
                    0,
                ),
            );
        }
    }

    fermer(event) {
        if (this.panneauTarget.hidden) {
            return;
        }
        this.panneauTarget.hidden = true;
        this.boutonTarget.setAttribute("aria-expanded", "false");
        this.rechercheTarget.removeAttribute("aria-activedescendant");
        if (!event || event.type !== "click") {
            this.boutonTarget.focus();
        }
    }

    exterieur(event) {
        if (!this.element.contains(event.target)) {
            this.fermer(event);
        }
    }

    saisir() {
        clearTimeout(this.minuteur);
        this.minuteur = setTimeout(
            () => this.charger(this.rechercheTarget.value.trim(), 0),
            DELAI,
        );
    }

    async charger(texte, decalage) {
        this.requete?.abort();
        this.requete = new AbortController();

        const url = new URL(this.urlValue, window.location.origin);
        if (texte !== "") {
            url.searchParams.set("recherche", texte);
        }
        if (decalage > 0) {
            url.searchParams.set("decalage", decalage);
        }

        this.listeTarget.setAttribute("aria-busy", "true");
        try {
            const reponse = await fetch(url, {
                signal: this.requete.signal,
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            if (!reponse.ok) {
                throw new Error(String(reponse.status));
            }
            const html = await reponse.text();
            if (decalage === 0) {
                const aucune = this.hasAucuneTarget ? this.aucuneTarget : null;
                this.optionTargets
                    .filter((option) => option !== aucune)
                    .forEach((option) => option.remove());
                if (aucune) {
                    aucune.hidden = texte !== "";
                }
            } else {
                this.listeTarget.querySelector("[data-suite]")?.remove();
            }
            this.listeTarget.insertAdjacentHTML("beforeend", html);
            this.charge = true;
            this.marquerChoisie();

            const visibles = this.optionsVisibles();
            this.afficherMessage(
                visibles.length === 0 ? "Aucune équipe ne correspond." : "",
            );
            if (decalage === 0) {
                this.activer(
                    Math.max(
                        visibles.findIndex(
                            (option) =>
                                option.getAttribute("aria-selected") === "true",
                        ),
                        0,
                    ),
                );
            } else {
                this.activer(Math.min(this.actif, visibles.length - 1));
            }
        } catch (erreur) {
            if (erreur.name !== "AbortError") {
                this.afficherMessage(
                    "Le chargement des équipes a échoué. Réessaie.",
                );
            }
        } finally {
            this.listeTarget.setAttribute("aria-busy", "false");
        }
    }

    clavier(event) {
        const options = this.optionsVisibles();
        if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            event.preventDefault();
            if (options.length > 0) {
                const pas = event.key === "ArrowDown" ? 1 : -1;
                this.activer(
                    (this.actif + pas + options.length) % options.length,
                );
            }
        } else if (event.key === "Enter") {
            event.preventDefault();
            if (options[this.actif]) {
                this.choisirOption(options[this.actif]);
            }
        } else if (event.key === "Escape") {
            event.preventDefault();
            this.fermer();
        } else if (event.key === "Tab") {
            this.fermer({ type: "click" });
        }
    }

    clavierBouton(event) {
        if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            event.preventDefault();
            this.ouvrir();
        }
    }

    survoler(event) {
        this.activer(this.optionsVisibles().indexOf(event.currentTarget));
    }

    choisir(event) {
        this.choisirOption(event.currentTarget);
    }

    choisirOption(option) {
        if (option.dataset.suite) {
            this.charger(
                this.rechercheTarget.value.trim(),
                Number(option.dataset.suite),
            );
            return;
        }
        if (option.getAttribute("aria-disabled") === "true") {
            return;
        }
        this.valeurTarget.value = option.dataset.valeur;
        this.affichageTarget.innerHTML =
            option.querySelector("[data-apercu]").innerHTML;
        this.affichageTarget
            .querySelectorAll("[data-liste-seulement]")
            .forEach((element) => element.remove());
        this.marquerChoisie();
        this.majAvertissements();
        this.fermer();
    }

    marquerChoisie() {
        const valeur = this.valeurTarget.value;
        this.optionTargets.forEach((option) => {
            if (!option.dataset.suite) {
                option.setAttribute(
                    "aria-selected",
                    String(option.dataset.valeur === valeur),
                );
            }
        });
    }

    majAvertissements() {
        const valeur = this.valeurTarget.value;
        const change = valeur !== this.actuelleValue;
        this.avertissementTargets.forEach((avertissement) => {
            avertissement.hidden =
                !change ||
                (avertissement.dataset.si === "arrivee" && valeur === "");
        });
    }

    afficherMessage(texte) {
        this.messageTarget.textContent = texte;
        this.messageTarget.hidden = texte === "";
    }

    activer(index) {
        const options = this.optionsVisibles();
        this.optionTargets.forEach((option) =>
            option.removeAttribute("data-actif"),
        );
        this.actif =
            options.length === 0
                ? -1
                : Math.min(Math.max(index, 0), options.length - 1);
        const option = options[this.actif];
        if (option) {
            option.dataset.actif = "";
            this.rechercheTarget.setAttribute(
                "aria-activedescendant",
                option.id,
            );
            option.scrollIntoView({ block: "nearest" });
        } else {
            this.rechercheTarget.removeAttribute("aria-activedescendant");
        }
    }

    optionsVisibles() {
        return this.optionTargets.filter((option) => !option.hidden);
    }
}
