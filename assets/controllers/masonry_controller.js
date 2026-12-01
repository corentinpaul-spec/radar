import { Controller } from '@hotwired/stimulus';

// Masonry en gardant l'ordre de lecture ligne par ligne : la grille passe en rangées de 1px
// et chaque carte en occupe autant que sa hauteur. Sans JS, la grille reste une grille classique.
// La carte N va dans la colonne N modulo le nombre de colonnes ; le placement dense la remonte sous la précédente de cette colonne.
export default class extends Controller {
    static targets = ['item'];

    initialize() {
        this.observer = new ResizeObserver((entries) => entries.forEach((entry) => this.place(entry.target)));
        // Seule la largeur change le nombre de colonnes ; la hauteur bouge à chaque carte placée.
        this.gridObserver = new ResizeObserver(([entry]) => {
            if (entry.contentRect.width !== this.width) {
                this.width = entry.contentRect.width;
                this.assignColumns();
            }
        });
    }

    connect() {
        this.gap = parseFloat(getComputedStyle(this.element).rowGap) || 0;
        this.element.style.gridAutoRows = '1px';
        this.element.style.rowGap = '0';
        this.element.style.gridAutoFlow = 'row dense';
        this.gridObserver.observe(this.element);
    }

    disconnect() {
        this.gridObserver.disconnect();
        this.element.style.gridAutoRows = '';
        this.element.style.rowGap = '';
        this.element.style.gridAutoFlow = '';
    }

    itemTargetConnected(item) {
        this.observer.observe(item);
        this.scheduleColumns();
    }

    itemTargetDisconnected(item) {
        this.observer.unobserve(item);
        this.scheduleColumns();
    }

    // Les cartes arrivent par lots (page, rendu live) : un seul calcul par lot, avant l'affichage.
    scheduleColumns() {
        if (this.columnsScheduled) {
            return;
        }
        this.columnsScheduled = true;
        queueMicrotask(() => {
            this.columnsScheduled = false;
            this.assignColumns();
        });
    }

    place(item) {
        item.style.gridRowEnd = `span ${Math.ceil(item.getBoundingClientRect().height + this.gap)}`;
    }

    assignColumns() {
        // Colonnes retirées avant de compter : une carte posée au-delà de la grille crée des colonnes implicites qui fausseraient le compte.
        this.itemTargets.forEach((item) => item.style.removeProperty('grid-column-start'));
        const columns = getComputedStyle(this.element).gridTemplateColumns.split(' ').length;
        this.itemTargets.forEach((item, index) => {
            item.style.gridColumnStart = `${(index % columns) + 1}`;
        });
    }
}
