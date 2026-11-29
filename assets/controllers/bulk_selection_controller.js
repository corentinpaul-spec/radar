import { Controller } from '@hotwired/stimulus';

/* Sélection de lignes à supprimer : « tout sélectionner » ne coche que les lignes affichées. */
export default class extends Controller {
    static targets = ['all', 'item', 'submit', 'count'];

    connect() {
        this.update();
    }

    toggleAll() {
        this.itemTargets.forEach((item) => {
            item.checked = this.allTarget.checked;
        });
        this.update();
    }

    update() {
        const selected = this.itemTargets.filter((item) => item.checked).length;
        this.submitTarget.disabled = 0 === selected;
        this.countTarget.textContent = 0 === selected ? '' : `${selected} sélectionné${selected > 1 ? 's' : ''}`;
        if (this.hasAllTarget) {
            this.allTarget.checked = selected > 0 && selected === this.itemTargets.length;
            this.allTarget.indeterminate = selected > 0 && selected < this.itemTargets.length;
        }
    }
}
