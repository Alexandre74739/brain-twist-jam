import { Controller } from "@hotwired/stimulus";

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ["participant", "role"];

    synchroniser(event) {
        if (event.target === this.participantTarget) {
            this.roleTargets.forEach((role) => (role.checked = false));
        }
        this.participantTarget.checked = !this.roleTargets.some(
            (role) => role.checked,
        );
    }
}
