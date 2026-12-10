import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["progression"];
    static values = {
        modele: String,
        morceaux: Number,
        nom: String,
        type: String,
        compression: String,
    };

    async telecharger(event) {
        event.preventDefault();
        if (this.enCours) {
            return;
        }

        this.enCours = true;
        this.element.setAttribute("aria-busy", "true");
        this.afficherProgression("· préparation…");

        try {
            const parties = [];
            for (let position = 0; position < this.morceauxValue; position += 1) {
                const reponse = await fetch(
                    this.modeleValue.replace(/999999$/, String(position)),
                    { headers: { "X-Requested-With": "XMLHttpRequest" } },
                );
                if (!reponse.ok) {
                    throw new Error();
                }
                parties.push(await reponse.blob());
                this.afficherProgression(
                    `· ${Math.round(((position + 1) / this.morceauxValue) * 100)} %`,
                );
            }

            let contenu = new Blob(parties);
            if (this.compressionValue === "gzip") {
                this.afficherProgression("· décompression…");
                contenu = await new Response(
                    contenu.stream().pipeThrough(new DecompressionStream("gzip")),
                ).blob();
            }

            this.enregistrer(new Blob([contenu], { type: this.typeValue }));
        } catch {
            this.dispatch("afficher", {
                target: window,
                prefix: "messages",
                detail: {
                    type: "erreur",
                    texte: "Le téléchargement a échoué. Réessaie.",
                },
            });
        } finally {
            this.enCours = false;
            this.element.removeAttribute("aria-busy");
            this.afficherProgression("");
        }
    }

    enregistrer(blob) {
        const url = URL.createObjectURL(blob);
        const lien = document.createElement("a");
        lien.href = url;
        lien.download = this.nomValue;
        document.body.append(lien);
        lien.click();
        lien.remove();
        setTimeout(() => URL.revokeObjectURL(url), 30000);
    }

    afficherProgression(texte) {
        if (this.hasProgressionTarget) {
            this.progressionTarget.textContent = texte;
        }
    }
}
