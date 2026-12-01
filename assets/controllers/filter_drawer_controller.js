import { Controller } from '@hotwired/stimulus';

// Tiroir des filtres du fil : les pastilles restent des liens, le tiroir se rouvre sur la page suivante pour enchaîner les filtres.
const KEEP_OPEN = 'radar:filters-open';

export default class extends Controller {
    static targets = ['dialog', 'category'];

    connect() {
        if (null === sessionStorage.getItem(KEEP_OPEN)) {
            return;
        }
        sessionStorage.removeItem(KEEP_OPEN);
        // Réouverture sans glissement : le tiroir doit paraître n'avoir jamais été fermé.
        this.dialogTarget.style.transition = 'none';
        this.open();
        requestAnimationFrame(() => this.dialogTarget.style.removeProperty('transition'));
        // Les cartes arrivent posées : l'apparition décalée donnerait l'impression d'un rechargement à chaque filtre.
        document.getAnimations().filter((animation) => 'radar-card-in' === animation.animationName).forEach((animation) => animation.finish());
    }

    open() {
        this.dialogTarget.showModal();
    }

    close() {
        this.dialogTarget.close();
    }

    closeOnBackdrop({ target }) {
        if (target === this.dialogTarget) {
            this.close();
        }
    }

    keepOpen(event) {
        if (event.target.closest('a') && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
            sessionStorage.setItem(KEEP_OPEN, '1');
            // Sans fondu de page pour cette visite (Turbo remet la balise avec la page suivante) :
            // la transition capturerait la page sans tiroir, fermé par turbo:before-cache, et peindrait <main> par-dessus.
            document.querySelector('meta[name="view-transition"]')?.remove();
        }
    }

    filterCategories({ target }) {
        const query = target.value.trim().toLowerCase();
        this.categoryTargets.forEach((category) => {
            category.hidden = !category.textContent.toLowerCase().includes(query);
        });
    }
}
