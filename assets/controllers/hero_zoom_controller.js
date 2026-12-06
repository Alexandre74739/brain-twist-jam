import { Controller } from "@hotwired/stimulus";
import { scroll } from "motion";

const ECHELLES = {
    bureau: { x: 0.33, y: 0.44, decalage: 48 },
    mobile: { x: 0.58, y: 0.32, decalage: 0 },
};
const ECART_LABEL = 28;
const FENETRE_LETTRE = 0.3;

const borner = (v) => Math.min(Math.max(v, 0), 1);
const segment = (v, debut, fin) => borner((v - debut) / (fin - debut));
const melanger = (a, b, t) => a + (b - a) * t;

export default class extends Controller {
    static targets = [
        "scene",
        "carte",
        "flou",
        "label",
        "lettres",
        "marque",
        "trace",
        "fond",
    ];

    connect() {
        document.documentElement.classList.add("motion-pret");
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            return;
        }

        this.mobile = window.matchMedia("(max-width: 767px)");
        this.decouperLettres();
        this.mesurer = this.mesurer.bind(this);
        this.mesurer();
        window.addEventListener("resize", this.mesurer);
        this.arreter = scroll(() => this.appliquer(this.progression()));
        this.appliquer(this.progression());
    }

    disconnect() {
        this.arreter?.();
        window.removeEventListener("resize", this.mesurer);
    }

    decouperLettres() {
        const conteneur = this.lettresTarget;
        const texte = conteneur.textContent.trim();
        conteneur.textContent = "";
        this.lettres = [];
        texte.split(/\s+/).forEach((mot, index) => {
            if (index > 0) {
                conteneur.append(" ");
            }
            const groupe = document.createElement("span");
            groupe.style.display = "inline-block";
            groupe.style.whiteSpace = "nowrap";
            Array.from(mot).forEach((caractere) => {
                const span = document.createElement("span");
                span.textContent = caractere;
                span.style.display = "inline-block";
                span.style.opacity = "0";
                groupe.append(span);
                this.lettres.push(span);
            });
            conteneur.append(groupe);
        });
    }

    mesurer() {
        this.haut = parseFloat(getComputedStyle(this.sceneTarget).top) || 0;
        this.course = this.element.offsetHeight - this.sceneTarget.offsetHeight;
        this.appliquer(this.progression());
    }

    progression() {
        if (this.course <= 0) {
            return 0;
        }
        return borner(
            (this.haut - this.element.getBoundingClientRect().top) /
                this.course,
        );
    }

    appliquer(p) {
        const echelle = this.mobile.matches ? ECHELLES.mobile : ECHELLES.bureau;
        const t = segment(p, 0, 0.7);
        const sx = melanger(1, echelle.x, t);
        const sy = melanger(1, echelle.y, t);
        const y = melanger(0, echelle.decalage, t);
        const arrondi = 6 * t;

        this.carteTarget.style.transform = `translateY(${y}px) scale(${sx}, ${sy})`;
        this.carteTarget.style.borderRadius = `${arrondi / sx}px / ${arrondi / sy}px`;
        this.flouTarget.style.filter =
            t > 0 ? `grayscale(${t}) blur(${t * 14}px)` : "";
        this.fondTarget.setAttribute(
            "data-ondes-actif-value",
            String(p > 0.02),
        );

        this.placerLabel(sy, y, segment(p, 0.5, 0.7));
        this.tracer(y, segment(p, 0.5, 0.78));
    }

    placerLabel(sy, y, avancee) {
        const hautCarte = ((1 - sy) / 2) * 100;
        this.labelTarget.style.top = `calc(${hautCarte}% + ${y}px - ${ECART_LABEL}px)`;

        const n = this.lettres.length;
        const pas = n > 1 ? (1 - FENETRE_LETTRE) / (n - 1) : 0;
        this.lettres.forEach((lettre, i) => {
            const debut = i * pas;
            const v = segment(avancee, debut, debut + FENETRE_LETTRE);
            const inclinaison = (1 - v) * (i % 2 === 0 ? 10 : -10);
            lettre.style.opacity = String(v);
            lettre.style.transform = `translateY(${(1 - v) * 28}px) rotate(${inclinaison}deg)`;
        });
    }

    tracer(y, avancee) {
        this.marqueTarget.style.opacity = avancee > 0 ? "1" : "0";
        this.marqueTarget.style.transform = `translate(-50%, calc(-50% + ${y}px))`;
        this.traceTargets.forEach((trace) => {
            trace.style.strokeDashoffset = String(1 - avancee);
        });
    }
}
