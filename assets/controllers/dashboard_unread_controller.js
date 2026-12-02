import { Controller } from '@hotwired/stimulus';

/*
 * Pastilles de notification du dashboard pro (sidebar, barre du bas, menu Plus,
 * onglets de la messagerie).
 *
 * Chaque pastille porte data-unread-key="annonce|contact|support|messagerie|notifications" :
 * elle est visible uniquement quand le compteur correspondant est > 0.
 * Les compteurs sont relus :
 *  - toutes les `interval` ms ;
 *  - à l'événement window « dashboard-unread:refresh » (ex. notification marquée lue) ;
 *  - peu après l'ouverture d'une conversation / d'un ticket dans la messagerie
 *    (le composant marque alors les messages comme lus) ;
 *  - au retour sur l'onglet du navigateur.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = {
        url: String,
        interval: { type: Number, default: 10000 },
    };

    connect() {
        this.refresh = this.refresh.bind(this);
        this.onClick = this.onClick.bind(this);
        this.onVisibility = this.onVisibility.bind(this);

        this.timer = window.setInterval(this.refresh, this.intervalValue);
        window.addEventListener('dashboard-unread:refresh', this.refresh);
        document.addEventListener('click', this.onClick);
        document.addEventListener('visibilitychange', this.onVisibility);
    }

    disconnect() {
        window.clearInterval(this.timer);
        window.clearTimeout(this.delayed);
        window.removeEventListener('dashboard-unread:refresh', this.refresh);
        document.removeEventListener('click', this.onClick);
        document.removeEventListener('visibilitychange', this.onVisibility);
    }

    onClick(event) {
        const action = event.target.closest('[data-live-action-param]')?.dataset.liveActionParam;

        if (!['openConversation', 'openTicket', 'openBien', 'back'].includes(action)) {
            return;
        }

        // Laisse le temps au composant de se re-rendre et de marquer les messages comme lus.
        window.clearTimeout(this.delayed);
        this.delayed = window.setTimeout(this.refresh, 1500);
    }

    onVisibility() {
        if (document.visibilityState === 'visible') {
            this.refresh();
        }
    }

    async refresh() {
        if (!this.urlValue || document.visibilityState === 'hidden') {
            return;
        }

        try {
            const response = await fetch(this.urlValue, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            this.apply(await response.json());
        } catch {
            // Réseau indisponible : les pastilles gardent leur état actuel.
        }
    }

    apply(counts) {
        document.querySelectorAll('[data-unread-key]').forEach((dot) => {
            const count = Number(counts?.[dot.dataset.unreadKey] ?? 0);

            dot.hidden = !(count > 0);
        });
    }
}
