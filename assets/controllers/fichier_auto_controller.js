import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    envoyer(event) {
        if (event.target.files?.length) {
            this.element.setAttribute("aria-busy", "true");
            this.element.requestSubmit();
        }
    }
}
