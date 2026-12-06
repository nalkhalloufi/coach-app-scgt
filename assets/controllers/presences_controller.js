import { Controller } from '@hotwired/stimulus';

/*
 * Compteur de présents en direct sur la feuille de présence.
 */
export default class extends Controller {
    static targets = ['presents'];

    connect() {
        this.compter();
    }

    compter() {
        const presents = this.element.querySelectorAll('input[value="PRESENT"]:checked').length;
        this.presentsTarget.textContent = presents;
    }
}
