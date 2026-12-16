import { Controller } from "@hotwired/stimulus";
import { removeCsrfToken } from "./csrf_protection_controller.js";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["modele"];

    connect() {
        this.replacer = this.replacer.bind(this);
        window.addEventListener("resize", this.replacer);
    }

    disconnect() {
        window.removeEventListener("resize", this.replacer);
        this.requete?.abort();
    }

    basculer({ currentTarget: bouton, params: { url, titre } }) {
        const dejaOuvert = this.bouton === bouton && this.panneau?.isConnected;
        this.fermer({ rendreFocus: false });
        if (dejaOuvert) {
            bouton.focus();
            return;
        }

        this.bouton = bouton;
        this.panneau = this.modeleTarget.content.firstElementChild.cloneNode(true);
        this.contenu = this.panneau.querySelector("[data-commentaires-jeu-contenu]");
        this.panneau.querySelector("[data-commentaires-jeu-titre]").textContent = `Commentaires sur ${titre}`;
        this.contenu.innerHTML = '<p class="text-encre/80" role="status">Chargement des commentaires…</p>';

        this.placer();
        bouton.setAttribute("aria-expanded", "true");
        bouton.setAttribute("aria-controls", this.panneau.id);
        this.panneau.scrollIntoView({ block: "nearest" });
        this.recuperer(url);
    }

    fermer({ rendreFocus = true } = {}) {
        this.requete?.abort();
        this.panneau?.remove();
        this.panneau = null;
        if (this.bouton) {
            this.bouton.setAttribute("aria-expanded", "false");
            this.bouton.removeAttribute("aria-controls");
            if (rendreFocus === true && this.bouton.isConnected) {
                this.bouton.focus();
            }
        }
        this.bouton = null;
    }

    replacer() {
        if (!this.panneau?.isConnected || !this.bouton?.isConnected) {
            return;
        }
        this.placer();
    }

    placer() {
        this.panneau.remove();
        let dernier = this.bouton.closest("li");
        const haut = dernier.offsetTop;
        while (dernier.nextElementSibling?.offsetTop === haut) {
            dernier = dernier.nextElementSibling;
        }
        dernier.after(this.panneau);
    }

    async envoyer(event) {
        const formulaire = event.target;
        const contenu = formulaire.closest?.("[data-commentaires-jeu-contenu]");
        if (!(formulaire instanceof HTMLFormElement) || !contenu) {
            return;
        }
        event.preventDefault();

        const donnees = new FormData(formulaire, event.submitter);
        if (event.submitter) {
            event.submitter.disabled = true;
        }
        await this.recuperer(formulaire.action, { method: "POST", body: donnees }, contenu);
        removeCsrfToken(formulaire);
    }

    async recuperer(url, options = {}, contenu = this.contenu) {
        this.requete?.abort();
        this.requete = new AbortController();
        contenu.setAttribute("aria-busy", "true");

        try {
            const reponse = await fetch(url, {
                ...options,
                signal: this.requete.signal,
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            if (reponse.status === 403 || reponse.status === 404) {
                contenu.innerHTML =
                    '<p class="font-semibold text-rose" role="alert">Ce message n\'est plus disponible. Recharge la page.</p>';
                return;
            }
            contenu.innerHTML = await reponse.text();
            this.signaler(contenu);
            this.actualiserCarte(contenu);
        } catch (erreur) {
            if (erreur.name !== "AbortError") {
                contenu.innerHTML =
                    '<p class="font-semibold text-rose" role="alert">Impossible de charger les commentaires. Vérifie ta connexion et réessaie.</p>';
            }
        } finally {
            contenu.setAttribute("aria-busy", "false");
        }
    }

    signaler(contenu) {
        const message = contenu.querySelector("[data-message-fil]");
        if (!message) {
            return;
        }
        window.dispatchEvent(
            new CustomEvent("messages:afficher", { detail: { type: message.dataset.type, texte: message.dataset.texte } }),
        );
        message.remove();
    }

    actualiserCarte(contenu) {
        const etat = contenu.querySelector("[data-etat-fil]");
        if (!etat || !this.bouton?.isConnected) {
            return;
        }
        this.bouton.dataset.commente = etat.dataset.commente;
        const nombre = Number(etat.dataset.nombre);
        const compteur = this.bouton.querySelector("[data-nombre-commentaires]");
        if (compteur) {
            compteur.textContent = nombre > 0 ? String(nombre) : "";
        }
    }
}
