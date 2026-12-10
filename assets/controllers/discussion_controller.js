import { Controller } from "@hotwired/stimulus";

const MARGE_BAS = 80;

export default class extends Controller {
    static targets = [
        "fil",
        "liste",
        "vide",
        "formulaire",
        "champ",
        "bouton",
        "compteur",
    ];
    static values = {
        url: String,
        intervalle: { type: Number, default: 10000 },
    };

    connect() {
        this.enCours = false;
        this.arrete = false;
        this.enPause = false;
        this.envoiEnCours = false;
        this.descendre();
        this.ajuster();
        this.planifier();
        this.surVisibilite = () => {
            if (!document.hidden) {
                this.actualiser();
            }
        };
        this.surSoumission = (event) => {
            if (
                !event.defaultPrevented &&
                event.target !== this.formulaireTarget
            ) {
                this.suspendre();
            }
        };
        this.surDepart = () => this.suspendre();
        this.surRetour = (event) => {
            if (event.persisted) {
                this.enPause = false;
                this.planifier();
            }
        };
        document.addEventListener("visibilitychange", this.surVisibilite);
        document.addEventListener("submit", this.surSoumission);
        window.addEventListener("beforeunload", this.surDepart);
        window.addEventListener("pageshow", this.surRetour);
    }

    disconnect() {
        this.suspendre();
        document.removeEventListener("visibilitychange", this.surVisibilite);
        document.removeEventListener("submit", this.surSoumission);
        window.removeEventListener("beforeunload", this.surDepart);
        window.removeEventListener("pageshow", this.surRetour);
    }

    suspendre() {
        this.enPause = true;
        clearTimeout(this.minuteur);
        this.requete?.abort();
    }

    planifier() {
        clearTimeout(this.minuteur);
        if (!this.arrete && !this.enPause) {
            this.minuteur = setTimeout(
                () => this.actualiser(),
                this.intervalleValue,
            );
        }
    }

    get dernierId() {
        const dernier = this.listeTarget.lastElementChild;

        return dernier ? Number(dernier.dataset.id) : 0;
    }

    async actualiser() {
        if (this.enCours || this.arrete || this.enPause || document.hidden) {
            this.planifier();
            return;
        }

        this.enCours = true;
        this.requete = new AbortController();
        try {
            const url = new URL(this.urlValue, window.location.origin);
            url.searchParams.set("apres", this.dernierId);
            const reponse = await fetch(url, {
                headers: { "X-Requested-With": "XMLHttpRequest" },
                signal: this.requete.signal,
            });
            if (reponse.status === 403 || reponse.status === 401) {
                this.arrete = true;
            } else if (reponse.ok) {
                this.ajouter((await reponse.json()).html ?? "");
            }
        } catch {
        } finally {
            this.enCours = false;
        }
        this.planifier();
    }

    ajouter(html) {
        const modele = document.createElement("template");
        modele.innerHTML = html.trim();
        const dernierId = this.dernierId;
        const nouveaux = [...modele.content.children].filter(
            (element) => Number(element.dataset.id) > dernierId,
        );
        if (nouveaux.length === 0) {
            return;
        }

        const fil = this.filTarget;
        const enBas =
            fil.scrollHeight - fil.scrollTop - fil.clientHeight < MARGE_BAS;
        this.listeTarget.append(...nouveaux);
        this.videTarget.hidden = true;
        if (enBas) {
            this.descendre();
        }
    }

    descendre() {
        this.filTarget.scrollTop = this.filTarget.scrollHeight;
    }

    ajuster() {
        const champ = this.champTarget;
        champ.style.height = "auto";
        champ.style.height = `${champ.scrollHeight}px`;
        const longueur = champ.value.length;
        const maximum = champ.maxLength > 0 ? champ.maxLength : 1000;
        this.compteurTarget.textContent = `${longueur}/${maximum}`;
        this.compteurTarget.classList.toggle("text-rose", longueur >= maximum);
        this.boutonTarget.disabled =
            this.envoiEnCours || champ.value.trim() === "";
    }

    entree(event) {
        if (event.shiftKey || event.isComposing) {
            return;
        }
        event.preventDefault();
        this.formulaireTarget.requestSubmit();
    }

    async envoyer(event) {
        event.preventDefault();
        if (this.champTarget.value.trim() === "" || this.envoiEnCours) {
            return;
        }

        this.envoiEnCours = true;
        this.boutonTarget.disabled = true;
        try {
            const reponse = await fetch(this.formulaireTarget.action, {
                method: "POST",
                body: new FormData(this.formulaireTarget),
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            if (reponse.ok) {
                this.champTarget.value = "";
                await this.actualiser();
                this.descendre();
            } else {
                this.afficherErreur(
                    (await reponse.text()) ||
                        "Ton message n'a pas pu être envoyé.",
                );
            }
        } catch {
            this.afficherErreur(
                "Ton message n'a pas pu être envoyé. Vérifie ta connexion.",
            );
        }
        this.envoiEnCours = false;
        this.ajuster();
        this.champTarget.focus();
    }

    afficherErreur(texte) {
        this.dispatch("afficher", {
            target: window,
            prefix: "messages",
            detail: { type: "erreur", texte },
        });
    }
}
