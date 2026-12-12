import { Controller } from "@hotwired/stimulus";

const SEUIL = 5;

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    connect() {
        this.glisse = false;
        this.molette = this.molette.bind(this);
        this.element.addEventListener("wheel", this.molette, {
            passive: false,
        });
    }

    disconnect() {
        this.element.removeEventListener("wheel", this.molette);
    }

    molette(event) {
        const element = this.element;
        if (
            element.scrollWidth <= element.clientWidth ||
            Math.abs(event.deltaX) > Math.abs(event.deltaY)
        ) {
            return;
        }
        const maximum = element.scrollWidth - element.clientWidth;
        const auBout =
            (event.deltaY < 0 && element.scrollLeft <= 0) ||
            (event.deltaY > 0 && element.scrollLeft >= maximum - 1);
        if (auBout) {
            return;
        }
        event.preventDefault();
        element.scrollLeft += event.deltaY;
    }

    appuyer(event) {
        if (
            event.pointerType !== "mouse" ||
            event.button !== 0 ||
            this.element.scrollWidth <= this.element.clientWidth
        ) {
            return;
        }
        this.depart = { x: event.clientX, defilement: this.element.scrollLeft };
        this.glisse = false;
    }

    deplacer(event) {
        if (!this.depart) {
            return;
        }
        const ecart = event.clientX - this.depart.x;
        if (!this.glisse && Math.abs(ecart) < SEUIL) {
            return;
        }
        if (!this.glisse) {
            this.glisse = true;
            try {
                this.element.setPointerCapture(event.pointerId);
            } catch {}
            this.element.style.cursor = "grabbing";
        }
        this.element.scrollLeft = this.depart.defilement - ecart;
    }

    relacher() {
        this.depart = null;
        this.element.style.cursor = "";
    }

    cliquer(event) {
        if (this.glisse) {
            event.preventDefault();
            event.stopPropagation();
            this.glisse = false;
        }
    }
}
