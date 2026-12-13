import { Controller } from "@hotwired/stimulus";
import { animate, stagger } from "motion";

const CASE =
    "inline-flex size-11 items-center justify-center rounded-charte font-titre";
const LIEN = `${CASE} cursor-pointer border border-encre/15 bg-white transition-colors hover:border-encre/40`;

export default class extends Controller {
    static targets = ["element", "pages"];
    static values = { parPage: { type: Number, default: 3 } };

    connect() {
        this.page = 1;
        this.mouvementReduit = window.matchMedia(
            "(prefers-reduced-motion: reduce)",
        );
        this.afficher(1, false);
    }

    get total() {
        return Math.max(
            1,
            Math.ceil(this.elementTargets.length / this.parPageValue),
        );
    }

    aller({ params: { page } }) {
        this.afficher(page, true);
    }

    afficher(page, anime) {
        this.page = Math.min(Math.max(1, page), this.total);
        const debut = (this.page - 1) * this.parPageValue;
        const visibles = [];

        this.elementTargets.forEach((element, index) => {
            const visible = index >= debut && index < debut + this.parPageValue;
            element.hidden = !visible;
            if (visible) {
                visibles.push(element);
            }
        });

        this.dessiner();

        if (anime && !this.mouvementReduit.matches) {
            animate(
                visibles,
                { opacity: [0, 1], y: [12, 0] },
                { duration: 0.35, delay: stagger(0.06) },
            );
        }
    }

    dessiner() {
        const total = this.total;
        this.pagesTarget.hidden = total <= 1;
        this.pagesTarget.replaceChildren();

        if (total <= 1) {
            return;
        }

        const bouton = (page, contenu, libelle) => {
            const element = document.createElement("button");
            element.type = "button";
            element.className = LIEN;
            element.dataset.action = "pagination#aller";
            element.dataset.paginationPageParam = String(page);
            element.setAttribute("aria-label", libelle);
            element.innerHTML = contenu;
            return element;
        };
        const fleche = (chemin) =>
            `<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${chemin}"/></svg>`;

        if (this.page > 1) {
            this.pagesTarget.append(
                bouton(
                    this.page - 1,
                    fleche("m15 18-6-6 6-6"),
                    "Actus plus récentes",
                ),
            );
        }

        for (let numero = 1; numero <= total; numero++) {
            if (
                !(
                    numero === 1 ||
                    numero === total ||
                    Math.abs(numero - this.page) <= 1
                )
            ) {
                if (numero === 2 || numero === total - 1) {
                    const ellipse = document.createElement("span");
                    ellipse.className = CASE;
                    ellipse.setAttribute("aria-hidden", "true");
                    ellipse.textContent = "…";
                    this.pagesTarget.append(ellipse);
                }
                continue;
            }
            if (numero === this.page) {
                const courante = document.createElement("span");
                courante.className = `${CASE} bg-violet text-papier`;
                courante.setAttribute("aria-current", "page");
                courante.textContent = String(numero);
                this.pagesTarget.append(courante);
                continue;
            }
            this.pagesTarget.append(
                bouton(numero, String(numero), `Page ${numero}`),
            );
        }

        if (this.page < total) {
            this.pagesTarget.append(
                bouton(
                    this.page + 1,
                    fleche("m9 18 6-6-6-6"),
                    "Actus plus anciennes",
                ),
            );
        }
    }
}
