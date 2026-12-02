import { Controller } from '@hotwired/stimulus';

/*
 * Bandeau pays / langue / devise de la homepage : dès qu'un pays ou une langue est
 * choisi, on passe par la route app_locale_switch qui enregistre le choix dans un
 * cookie (le bandeau n'est plus affiché ensuite) puis redirige vers la page dans
 * la langue choisie. La croix masque simplement le bandeau.
 *
 * Le bandeau est fixé (sticky) juste sous la navbar : sa position `top` suit la
 * hauteur réelle de la navbar (responsive, menu mobile…). À la fermeture, il est
 * retiré du DOM et la page remonte aussitôt.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    connect() {
        this.header = document.querySelector('header.topbar');
        this.updateTop = this.updateTop.bind(this);

        if (this.header) {
            this.resizeObserver = new ResizeObserver(this.updateTop);
            this.resizeObserver.observe(this.header);
        }

        window.addEventListener('resize', this.updateTop);
        this.updateTop();
    }

    disconnect() {
        this.resizeObserver?.disconnect();
        window.removeEventListener('resize', this.updateTop);
    }

    updateTop() {
        const top = this.header ? Math.ceil(this.header.getBoundingClientRect().height) : 0;

        this.element.style.setProperty('--locale-banner-top', `${top}px`);
    }

    go(event) {
        const url = event.target.value;

        if (!url) {
            return;
        }

        this.element.remove();
        window.location.assign(url);
    }

    close() {
        this.element.remove();
    }
}
