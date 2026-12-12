import { Controller } from "@hotwired/stimulus";

const DELAI = 200;

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["champ", "liste", "option", "bouton", "aide"];
    static values = { url: String, min: { type: Number, default: 2 } };

    connect() {
        this.actif = -1;
        this.selection = null;
    }

    disconnect() {
        clearTimeout(this.minuteur);
        this.requete?.abort();
    }

    rechercher() {
        this.deselectionner();
        clearTimeout(this.minuteur);
        const texte = this.champTarget.value.trim();
        if (texte.length < this.minValue) {
            this.requete?.abort();
            this.vider();
            this.aideTarget.textContent = `Au moins ${this.minValue} caractères.`;
            return;
        }
        this.minuteur = setTimeout(() => this.charger(texte, 0), DELAI);
    }

    async charger(texte, decalage) {
        this.requete?.abort();
        this.requete = new AbortController();

        const url = new URL(this.urlValue, window.location.origin);
        url.searchParams.set("recherche", texte);
        url.searchParams.set("decalage", decalage);

        try {
            const reponse = await fetch(url, {
                signal: this.requete.signal,
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            if (!reponse.ok) {
                return;
            }
            const html = await reponse.text();
            if (decalage === 0) {
                this.listeTarget.innerHTML = html;
                this.actif = -1;
            } else {
                this.listeTarget
                    .querySelector("[data-suite]")
                    ?.remove();
                this.listeTarget.insertAdjacentHTML("beforeend", html);
            }
            this.ouvrir();
            const nombre = this.optionTargets.filter(
                (option) => !option.dataset.suite,
            ).length;
            this.aideTarget.textContent =
                nombre === 0
                    ? "Aucun participant disponible."
                    : `${nombre} participant${nombre > 1 ? "s" : ""} trouvé${nombre > 1 ? "s" : ""}. Flèches pour naviguer, Entrée pour choisir.`;
        } catch (erreur) {
            if (erreur.name !== "AbortError") {
                this.aideTarget.textContent =
                    "La recherche n'a pas abouti. Réessaie.";
            }
        }
    }

    clavier(event) {
        const options = this.optionTargets;
        if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            if (options.length === 0) {
                return;
            }
            event.preventDefault();
            this.ouvrir();
            const pas = event.key === "ArrowDown" ? 1 : -1;
            this.activer((this.actif + pas + options.length) % options.length);
        } else if (event.key === "Enter" && this.estOuverte() && this.actif >= 0) {
            event.preventDefault();
            this.prendre(options[this.actif]);
        } else if (event.key === "Escape" && this.estOuverte()) {
            event.preventDefault();
            this.fermerListe();
        }
    }

    activer(index) {
        this.optionTargets.forEach((option, position) => {
            option.setAttribute("aria-selected", String(position === index));
        });
        this.actif = index;
        const option = this.optionTargets[index];
        if (option) {
            this.champTarget.setAttribute("aria-activedescendant", option.id);
            option.scrollIntoView({ block: "nearest" });
        }
    }

    choisir(event) {
        event.preventDefault();
        this.prendre(event.currentTarget);
    }

    prendre(option) {
        if (option.dataset.suite) {
            this.charger(
                this.champTarget.value.trim(),
                Number(option.dataset.suite),
            );
            return;
        }

        this.selection = option;
        this.champTarget.value = option.dataset.pseudo;
        this.element.action = option.dataset.url;
        this.boutonTarget.disabled = false;
        this.aideTarget.textContent = `${option.dataset.pseudo} sélectionné. Clique sur Inviter pour envoyer l'invitation.`;
        this.fermerListe();
        this.boutonTarget.focus();
    }

    deselectionner() {
        this.selection = null;
        this.element.removeAttribute("action");
        this.boutonTarget.disabled = true;
    }

    verifier(event) {
        if (!this.selection) {
            event.preventDefault();
            this.aideTarget.textContent =
                "Choisis un pseudo dans la liste avant d'inviter.";
            this.champTarget.focus();
        }
    }

    rouvrir() {
        if (!this.selection && this.listeTarget.children.length > 0) {
            this.ouvrir();
        }
    }

    fermer() {
        setTimeout(() => this.fermerListe(), 120);
    }

    ouvrir() {
        if (this.listeTarget.children.length === 0) {
            return;
        }
        this.listeTarget.hidden = false;
        this.champTarget.setAttribute("aria-expanded", "true");
    }

    fermerListe() {
        this.listeTarget.hidden = true;
        this.champTarget.setAttribute("aria-expanded", "false");
        this.champTarget.removeAttribute("aria-activedescendant");
    }

    estOuverte() {
        return !this.listeTarget.hidden;
    }

    vider() {
        this.listeTarget.innerHTML = "";
        this.actif = -1;
        this.fermerListe();
    }
}
