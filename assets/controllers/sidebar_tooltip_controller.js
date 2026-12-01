import { Controller } from '@hotwired/stimulus';
import { Tooltip } from 'bootstrap';

/*
 * Sidebar du dashboard agence : entre 768px et 991px la sidebar n'affiche
 * plus que les icônes. On active alors un tooltip (nom de la rubrique) sur
 * chaque lien ; en dehors de cette plage, les tooltips sont supprimés.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['link'];

    connect() {
        this.tooltips = [];
        this.mediaQuery = window.matchMedia('(min-width: 768px) and (max-width: 991.98px)');
        this.sync = this.sync.bind(this);
        this.mediaQuery.addEventListener('change', this.sync);
        this.sync();
    }

    disconnect() {
        this.mediaQuery.removeEventListener('change', this.sync);
        this.dispose();
    }

    sync() {
        this.dispose();

        if (!this.mediaQuery.matches) {
            return;
        }

        this.tooltips = this.linkTargets.map((link) => new Tooltip(link, {
            title: link.dataset.tooltipTitle,
            placement: 'right',
            trigger: 'hover focus',
            container: 'body',
        })); 
    }

    dispose() {
        this.tooltips.forEach((tooltip) => tooltip.dispose());
        this.tooltips = [];
    }
}
