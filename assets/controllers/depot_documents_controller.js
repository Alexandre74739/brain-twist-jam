import { Controller } from "@hotwired/stimulus";

const SEUIL_IMAGE = 2 * 1024 * 1024;
const COTE_IMAGE_MAX = 3840;
const GAIN_MINIMUM = 0.9;
const ESSAIS = 3;
const SEUIL_COMPRESSION = 1024 * 1024;

class ErreurDepot extends Error {}

const formater = (octets) =>
    octets < 1024 * 1024
        ? `${Math.max(1, Math.round(octets / 1024))} Ko`
        : `${(octets / (1024 * 1024)).toFixed(1).replace(".", ",")} Mo`;

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = [
        "champ",
        "zone",
        "liste",
        "modele",
        "categorie",
        "bouton",
        "resume",
    ];
    static values = {
        url: String,
        jeton: String,
        tailleMax: Number,
        tailleOriginaleMax: Number,
        extensions: Array,
        compressibles: Array,
        images: Array,
    };

    connect() {
        this.fichiers = [];
        this.enCours = false;
        this.actualiser();
    }

    choisir() {
        this.ajouter([...this.champTarget.files]);
        this.champTarget.value = "";
    }

    survoler(event) {
        event.preventDefault();
        this.zoneTarget.dataset.survol = "";
    }

    quitter() {
        delete this.zoneTarget.dataset.survol;
    }

    deposer(event) {
        event.preventDefault();
        this.quitter();
        this.ajouter([...event.dataTransfer.files]);
    }

    ajouter(fichiers) {
        if (this.enCours) {
            return;
        }
        for (const fichier of fichiers) {
            const doublon = this.fichiers.some(
                ({ fichier: existant }) =>
                    existant.name === fichier.name &&
                    existant.size === fichier.size &&
                    existant.lastModified === fichier.lastModified,
            );
            if (doublon) {
                continue;
            }

            const entree = {
                fichier,
                element: this.creerElement(fichier),
                statut: "attente",
            };
            const erreur = this.verifier(fichier);
            if (erreur) {
                this.marquer(entree, "erreur", erreur);
            }
            this.fichiers.push(entree);
            this.listeTarget.append(entree.element);
        }
        this.actualiser();
    }

    retirer(event) {
        if (this.enCours) {
            return;
        }
        const element = event.currentTarget.closest("li");
        this.fichiers = this.fichiers.filter(
            (entree) => entree.element !== element,
        );
        element.remove();
        this.actualiser();
    }

    extension(nom) {
        const point = nom.lastIndexOf(".");

        return point > 0 ? nom.slice(point + 1).toLowerCase() : "";
    }

    convertible(extension) {
        return (
            this.compressiblesValue.includes(extension) ||
            this.imagesValue.includes(extension)
        );
    }

    verifier(fichier) {
        const extension = this.extension(fichier.name);
        if (!this.extensionsValue.includes(extension)) {
            return "Ce type de fichier n'est pas accepté.";
        }
        if (fichier.size === 0) {
            return "Ce fichier est vide.";
        }
        if (fichier.size > this.tailleOriginaleMaxValue) {
            return `Trop volumineux (${formater(fichier.size)}) : même compressé, il dépasserait ${formater(this.tailleMaxValue)}.`;
        }
        if (
            fichier.size > this.tailleMaxValue &&
            !this.convertible(extension)
        ) {
            return `Trop volumineux (${formater(fichier.size)}) : ${formater(this.tailleMaxValue)} maximum, et ce format ne peut pas être compressé.`;
        }

        return null;
    }

    creerElement(fichier) {
        const element =
            this.modeleTarget.content.firstElementChild.cloneNode(true);
        element.querySelector("[data-nom]").textContent = fichier.name;
        element.querySelector("[data-extension]").textContent =
            this.extension(fichier.name).slice(0, 4) || "?";
        element.querySelector("[data-etat]").textContent =
            fichier.size > this.tailleMaxValue
                ? `${formater(fichier.size)} · sera compressé avant l'envoi`
                : formater(fichier.size);

        return element;
    }

    marquer(entree, statut, texte) {
        entree.statut = statut;
        entree.element.dataset.statut = statut;
        const etat = entree.element.querySelector("[data-etat]");
        etat.textContent = texte;
        etat.classList.toggle("text-rose", statut === "erreur");
        etat.classList.toggle("font-semibold", statut !== "envoi");
        etat.classList.toggle("text-vert", statut === "ok");
        entree.element.querySelector("[data-retirer]").disabled =
            statut === "envoi" || statut === "ok";
    }

    progresser(entree, ratio) {
        entree.element.querySelector("[data-barre-conteneur]").hidden = false;
        entree.element.querySelector("[data-barre]").style.width =
            `${Math.round(ratio * 100)}%`;
    }

    actualiser() {
        const enAttente = this.fichiers.filter(
            (entree) => entree.statut === "attente",
        );
        this.boutonTarget.disabled = this.enCours || enAttente.length === 0;

        if (this.enCours) {
            return;
        }
        const total = enAttente.reduce(
            (somme, entree) => somme + entree.fichier.size,
            0,
        );
        this.resumeTarget.textContent =
            enAttente.length === 0
                ? ""
                : `${enAttente.length} fichier${enAttente.length > 1 ? "s" : ""} prêt${enAttente.length > 1 ? "s" : ""} · ${formater(total)}`;
    }

    async envoyer(event) {
        event.preventDefault();
        if (this.enCours) {
            return;
        }
        if (!this.categorieTarget.value) {
            this.afficherErreur("Choisis une catégorie pour tes fichiers.");
            this.categorieTarget.focus();
            return;
        }
        const aEnvoyer = this.fichiers.filter(
            (entree) => entree.statut === "attente",
        );
        if (aEnvoyer.length === 0) {
            return;
        }

        this.enCours = true;
        this.actualiser();
        this.categorieTarget.disabled = true;
        let reussis = 0;
        let echecs = 0;

        for (const [index, entree] of aEnvoyer.entries()) {
            this.resumeTarget.textContent = `Envoi ${index + 1} sur ${aEnvoyer.length}…`;
            try {
                await this.envoyerFichier(entree);
                reussis += 1;
            } catch (erreur) {
                echecs += 1;
                this.marquer(
                    entree,
                    "erreur",
                    erreur instanceof ErreurDepot
                        ? erreur.message
                        : "L'envoi a échoué. Vérifie ta connexion et réessaie.",
                );
            }
        }

        this.enCours = false;
        this.categorieTarget.disabled = false;

        if (reussis > 0 && echecs === 0) {
            window.history.replaceState(null, "", "#documents");
            window.location.reload();
            return;
        }

        this.actualiser();
        if (reussis > 0) {
            this.resumeTarget.textContent = `${reussis} fichier${reussis > 1 ? "s" : ""} déposé${reussis > 1 ? "s" : ""}, ${echecs} en erreur. Recharge la page pour voir les nouveaux documents.`;
        }
    }

    async envoyerFichier(entree) {
        this.marquer(entree, "envoi", "Préparation…");
        const { donnees, nom, compression, tailleOriginale, converti } =
            await this.convertir(entree);

        if (donnees.size > this.tailleMaxValue) {
            throw new ErreurDepot(
                `Trop volumineux, même après compression (${formater(donnees.size)}) : ${formater(this.tailleMaxValue)} maximum.`,
            );
        }

        const preparation = await this.requete(this.urlValue, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
            },
            body: JSON.stringify({
                categorie: this.categorieTarget.value,
                nomFichier: nom,
                tailleOriginale,
                tailleStockee: donnees.size,
                compression,
            }),
        });
        const { depot, entetes, finaliser } = await preparation.json();

        await this.televerser(depot, entetes, donnees, (ratio) => {
            this.progresser(entree, ratio);
            this.marquer(
                entree,
                "envoi",
                `Envoi… ${Math.round(ratio * 100)} %`,
            );
        });

        await this.requete(finaliser, { method: "POST" }, ESSAIS);
        this.marquer(
            entree,
            "ok",
            converti
                ? `Déposé · ${formater(donnees.size)} après compression`
                : "Déposé",
        );
    }

    async convertir(entree) {
        const fichier = entree.fichier;
        const extension = this.extension(fichier.name);

        if (
            this.imagesValue.includes(extension) &&
            fichier.size > SEUIL_IMAGE
        ) {
            this.marquer(entree, "envoi", "Conversion de l'image…");
            const image = await this.convertirImage(fichier);
            if (image && image.size < fichier.size * GAIN_MINIMUM) {
                return {
                    donnees: image,
                    nom: `${fichier.name.replace(/\.[^.]+$/, "")}.webp`,
                    compression: null,
                    tailleOriginale: image.size,
                    converti: true,
                };
            }
        }

        if (
            this.compressiblesValue.includes(extension) &&
            fichier.size > SEUIL_COMPRESSION &&
            "CompressionStream" in window
        ) {
            this.marquer(entree, "envoi", "Compression…");
            const compresse = await new Response(
                fichier.stream().pipeThrough(new CompressionStream("gzip")),
            ).blob();
            if (compresse.size < fichier.size * GAIN_MINIMUM) {
                return {
                    donnees: compresse,
                    nom: fichier.name,
                    compression: "gzip",
                    tailleOriginale: fichier.size,
                    converti: true,
                };
            }
        }

        return {
            donnees: fichier,
            nom: fichier.name,
            compression: null,
            tailleOriginale: fichier.size,
            converti: false,
        };
    }

    async convertirImage(fichier) {
        try {
            const image = await createImageBitmap(fichier, {
                imageOrientation: "from-image",
            });
            const echelle = Math.min(
                1,
                COTE_IMAGE_MAX / Math.max(image.width, image.height),
            );
            const canvas = document.createElement("canvas");
            canvas.width = Math.round(image.width * echelle);
            canvas.height = Math.round(image.height * echelle);
            const contexte = canvas.getContext("2d");
            contexte.imageSmoothingQuality = "high";
            contexte.drawImage(image, 0, 0, canvas.width, canvas.height);
            image.close();

            const blob = await new Promise((resoudre) =>
                canvas.toBlob(resoudre, "image/webp", 0.85),
            );

            return blob?.type === "image/webp" ? blob : null;
        } catch {
            return null;
        }
    }

    async televerser(url, entetes, donnees, progression) {
        for (let essai = 1; ; essai += 1) {
            const statut = await new Promise((resoudre) => {
                const xhr = new XMLHttpRequest();
                xhr.open("PUT", url);
                Object.entries(entetes ?? {}).forEach(([nom, valeur]) =>
                    xhr.setRequestHeader(nom, valeur),
                );
                xhr.upload.addEventListener("progress", (event) => {
                    if (event.lengthComputable) {
                        progression(event.loaded / event.total);
                    }
                });
                xhr.addEventListener("load", () => resoudre(xhr.status));
                xhr.addEventListener("error", () => resoudre(0));
                xhr.addEventListener("abort", () => resoudre(0));
                xhr.send(donnees);
            });

            if (statut >= 200 && statut < 300) {
                return;
            }
            if ((statut === 0 || statut >= 500) && essai < ESSAIS) {
                continue;
            }
            throw new ErreurDepot(
                statut === 403
                    ? "Le lien d'envoi a expiré. Réessaie."
                    : "L'envoi a échoué. Vérifie ta connexion et réessaie.",
            );
        }
    }

    async requete(url, options, essais = 1) {
        for (let essai = 1; ; essai += 1) {
            let reponse;
            try {
                reponse = await fetch(url, {
                    ...options,
                    headers: {
                        ...options.headers,
                        "X-CSRF-Token": this.jetonValue,
                        "X-Requested-With": "XMLHttpRequest",
                    },
                });
            } catch (erreur) {
                if (essai < essais) {
                    continue;
                }
                throw erreur;
            }

            if (reponse.ok) {
                return reponse;
            }
            if (reponse.status >= 500 && essai < essais) {
                continue;
            }
            throw new ErreurDepot(await this.messageErreur(reponse));
        }
    }

    async messageErreur(reponse) {
        try {
            const donnees = await reponse.json();

            return (
                donnees.message ??
                donnees.violations?.[0]?.title ??
                "Ce fichier n'a pas pu être déposé."
            );
        } catch {
            return reponse.status === 403
                ? "Ta session a expiré. Recharge la page et réessaie."
                : "Ce fichier n'a pas pu être déposé.";
        }
    }

    afficherErreur(texte) {
        this.dispatch("afficher", {
            target: window,
            prefix: "messages",
            detail: { type: "erreur", texte },
        });
    }
}
