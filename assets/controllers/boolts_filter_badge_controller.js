// assets/controllers/boolts_filter_badge_controller.js

import { Controller } from '@hotwired/stimulus';
import { countActiveFilters, renderFilterBadge } from '../lib/filter_badge.js';

/**
 * À poser sur un bouton qui ouvre la modale de filtres :
 * lit les filtres appliqués et met à jour l'état du bouton.
 *
 * - Filtres soumis depuis la modale : ils sont dans l'URL (modal_filter[...]).
 * - Recherche lancée depuis la homepage (pays / ville / quartier + Acheter / Louer) :
 *   l'URL ne contient pas encore modal_filter, mais la modale est pré-remplie
 *   par le serveur ; on compte alors les champs remplis de la modale ciblée
 *   (data-bs-target), comme s'ils avaient été soumis.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    connect() {
        const params = new URLSearchParams(window.location.search);
        let count = countActiveFilters(params);

        if (!this.hasModalFilterParams(params)) {
            const form = this.modalForm();

            if (form) {
                count = countActiveFilters(new URLSearchParams(new FormData(form)));
            }
        }

        renderFilterBadge(this.element, count);
    }

    hasModalFilterParams(params) {
        return [...params.keys()].some((key) => key.startsWith('modal_filter['));
    }

    modalForm() {
        const selector = this.element.dataset.bsTarget;

        if (!selector) {
            return null;
        }

        return document.querySelector(selector)?.querySelector('form') ?? null;
    }
}
