import { Controller } from '@hotwired/stimulus';

/*
 * Menu mobile de la navbar (< 1200px), Figma 3732:16973 / 7449:18482 / 7449:18460.
 *
 * - Burger : ouvre le panneau plein écran (100vh) sous le logo ; l'icône devient une croix.
 * - Lien principal : affiche son sous-menu ; la flèche de retour ramène à la liste principale.
 * - Échap, un lien du menu ou le passage en desktop (>= 1200px) referment le menu.
 *
 * États (CSS : assets/styles/layouts/topbar.css) :
 *   header.topbar--menu-open          menu ouvert
 *   .topbar-mobile-menu.is-sub        un sous-menu est affiché
 *   .topbar-mobile-menu__sub.is-active sous-menu affiché
 */
export default class extends Controller {
    static targets = ['button', 'menu', 'sub'];
    static values = {
        mediaQuery: { type: String, default: '(max-width: 1199.98px)' },
    };

    connect() {
        this.handleKeydown = (event) => {
            if (event.key === 'Escape' && this.isOpen) {
                this.close();
            }
        };
        this.handleMediaChange = (event) => {
            if (!event.matches) {
                this.close();
            }
        };
        this.handleBeforeCache = () => this.close({ immediate: true });

        this.mediaQuery = window.matchMedia(this.mediaQueryValue);
        this.mediaQuery.addEventListener('change', this.handleMediaChange);
        document.addEventListener('keydown', this.handleKeydown);
        document.addEventListener('turbo:before-cache', this.handleBeforeCache);
    }

    disconnect() {
        this.mediaQuery?.removeEventListener('change', this.handleMediaChange);
        document.removeEventListener('keydown', this.handleKeydown);
        document.removeEventListener('turbo:before-cache', this.handleBeforeCache);
        this.close({ immediate: true });
    }

    get isOpen() {
        return this.element.classList.contains('topbar--menu-open');
    }

    toggle(event) {
        event?.preventDefault();
        this.isOpen ? this.close() : this.open();
    }

    open() {
        window.clearTimeout(this.resetTimer);
        this.back();
        this.element.classList.add('topbar--menu-open');
        document.documentElement.classList.add('topbar-menu-locked');
        this.setExpanded(true);
    }

    close(options = {}) {
        if (!this.isOpen) {
            return;
        }

        this.element.classList.remove('topbar--menu-open');
        document.documentElement.classList.remove('topbar-menu-locked');
        this.setExpanded(false);

        // Retour à la liste principale une fois le panneau refermé (pas de saut pendant l'animation).
        if (options.immediate) {
            this.back();
        } else {
            window.clearTimeout(this.resetTimer);
            this.resetTimer = window.setTimeout(() => this.back(), 300);
        }
    }

    showSub({ params: { index } }) {
        this.subTargets.forEach((sub, i) => sub.classList.toggle('is-active', i === index));
        this.menuTarget.classList.add('is-sub');
    }

    back() {
        this.menuTarget.classList.remove('is-sub');
    }

    setExpanded(isOpen) {
        if (this.hasButtonTarget) {
            this.buttonTarget.setAttribute('aria-expanded', String(isOpen));
        }
    }
}
