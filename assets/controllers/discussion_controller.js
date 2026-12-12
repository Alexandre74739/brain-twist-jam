import { Controller } from "@hotwired/stimulus";

const MARGE_BAS = 80;
const VEILLE = 120000;

/* stimulusFetch: 'lazy' */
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
        jetonUrl: String,
        canal: String,
        utilisateur: Number,
        intervalle: { type: Number, default: 10000 },
    };

    connect() {
        this.enCours = false;
        this.arrete = false;
        this.enPause = false;
        this.direct = false;
        this.envoiEnCours = false;
        this.descendre();
        this.ajuster();
        this.planifier();
        this.demarrerDirect();
        this.surVisibilite = () => {
            clearTimeout(this.minuteurVeille);
            if (document.hidden) {
                this.minuteurVeille = setTimeout(
                    () => this.ably?.connection.close(),
                    VEILLE,
                );
                return;
            }
            if (
                this.ably &&
                !this.arrete &&
                ["closed", "closing"].includes(this.ably.connection.state)
            ) {
                this.ably.connect();
                return;
            }
            if (!this.direct) {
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
        clearTimeout(this.minuteurVeille);
        this.ably?.close();
        this.ably = null;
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

    async demarrerDirect() {
        if (!this.hasJetonUrlValue || !this.hasCanalValue) {
            return;
        }

        try {
            const { createClient } = await import("@ably/pubsub-device");
            if (!this.element.isConnected || this.arrete) {
                return;
            }

            this.ably = createClient({
                authCallback: (_, rappel) => this.obtenirJeton(rappel),
            });
            this.ably.connection.on((changement) => {
                const etaitDirect = this.direct;
                this.direct = changement.current === "connected";
                if (this.direct && !etaitDirect) {
                    clearTimeout(this.minuteur);
                    this.actualiser();
                    if (this.dejaConnecte) {
                        this.signalerActualisation({});
                    }
                    this.dejaConnecte = true;
                } else if (!this.direct && etaitDirect) {
                    this.planifier();
                }
            });
            const canal = this.ably.channels.get(this.canalValue);
            canal.subscribe("message", (message) =>
                this.recevoir(message.data),
            );
            canal.subscribe("actualisation", (message) =>
                this.signalerActualisation(message.data),
            );
        } catch {
            this.direct = false;
            this.planifier();
        }
    }

    async obtenirJeton(rappel) {
        try {
            const reponse = await fetch(this.jetonUrlValue, {
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            if (reponse.status === 403 || reponse.status === 401) {
                this.arrete = true;
                this.ably?.close();
            }
            if (!reponse.ok) {
                throw new Error(`Jeton refusé (${reponse.status})`);
            }
            rappel(null, await reponse.json());
        } catch (erreur) {
            rappel(erreur.message, null);
        }
    }

    signalerActualisation(donnees) {
        this.dispatch("actualisation", {
            target: window,
            prefix: "equipe",
            detail: donnees ?? {},
        });
    }

    recevoir(donnees) {
        if (!donnees) {
            return;
        }
        this.ajouter(donnees.html ?? "");
    }

    planifier() {
        clearTimeout(this.minuteur);
        if (!this.arrete && !this.enPause && !this.direct) {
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
        for (const element of nouveaux) {
            element.classList.toggle(
                "moi",
                Number(element.dataset.auteur) === this.utilisateurValue,
            );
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
                if (!this.direct) {
                    await this.actualiser();
                }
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
