import { Controller } from "@hotwired/stimulus";

const TYPES_ACCEPTES = ["image/jpeg", "image/png", "image/webp"];
const POIDS_MAX = 15 * 1024 * 1024;
const COTE_MIN = 64;
const COTE_FINAL = 256;

class ErreurPhoto extends Error {}

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["champ", "formulaire", "photo"];

    async choisir() {
        const fichier = this.champTarget.files[0];
        if (!fichier) {
            return;
        }

        try {
            if (!TYPES_ACCEPTES.includes(fichier.type)) {
                throw new ErreurPhoto("Choisis une image JPEG, PNG ou WebP.");
            }
            if (fichier.size > POIDS_MAX) {
                throw new ErreurPhoto(
                    "Ton image dépasse 15 Mo. Choisis-en une plus légère.",
                );
            }

            this.photoTarget.setAttribute("aria-busy", "true");
            const photo = await this.recadrer(fichier);
            const transfert = new DataTransfer();
            transfert.items.add(photo);
            this.champTarget.files = transfert.files;
            this.formulaireTarget.requestSubmit();
        } catch (erreur) {
            this.photoTarget.removeAttribute("aria-busy");
            this.champTarget.value = "";
            this.afficherErreur(
                erreur instanceof ErreurPhoto
                    ? erreur.message
                    : "Impossible de lire cette image. Essaie avec une autre.",
            );
        }
    }

    async recadrer(fichier) {
        const image = await createImageBitmap(fichier, {
            imageOrientation: "from-image",
        });
        const cote = Math.min(image.width, image.height);
        if (cote < COTE_MIN) {
            image.close();
            throw new ErreurPhoto(
                `Ton image est trop petite : ${COTE_MIN} × ${COTE_MIN} pixels minimum.`,
            );
        }

        const canvas = document.createElement("canvas");
        canvas.width = COTE_FINAL;
        canvas.height = COTE_FINAL;
        const contexte = canvas.getContext("2d");
        contexte.imageSmoothingQuality = "high";
        contexte.drawImage(
            image,
            (image.width - cote) / 2,
            (image.height - cote) / 2,
            cote,
            cote,
            0,
            0,
            COTE_FINAL,
            COTE_FINAL,
        );
        image.close();

        const blob = await new Promise((resoudre) =>
            canvas.toBlob(resoudre, "image/webp", 0.85),
        );
        if (!blob) {
            throw new Error();
        }
        const extension = blob.type === "image/webp" ? "webp" : "png";

        return new File([blob], `photo.${extension}`, { type: blob.type });
    }

    patienter() {
        this.photoTarget.setAttribute("aria-busy", "true");
    }

    afficherErreur(texte) {
        this.dispatch("afficher", {
            target: window,
            prefix: "messages",
            detail: { type: "erreur", texte },
        });
    }
}
