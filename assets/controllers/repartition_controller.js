import { Controller } from '@hotwired/stimulus';

/*
 * Effectif de chaque équipe en direct sur l'écran de répartition.
 */
export default class extends Controller {
    static targets = ['compteur'];

    connect() {
        this.compter();
    }

    compter() {
        const coches = [...this.element.querySelectorAll('input[type="radio"]:checked')].map((input) => input.value);
        this.compteurTargets.forEach((compteur) => {
            compteur.textContent = coches.filter((valeur) => valeur === compteur.dataset.equipe).length;
        });
    }
}
