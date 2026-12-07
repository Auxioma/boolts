import { Controller } from '@hotwired/stimulus';

/*
 * Vidéo de fond de la home (templates/public/home/index.html.twig).
 * Avec Turbo, la page est restaurée depuis le cache ou rendue sans rechargement :
 * l'attribut autoplay n'est alors pas toujours rejoué et la vidéo reste figée / grise.
 * On relance donc la lecture à chaque connexion du controller.
 *
 * Apple en mode économie d'énergie : Safari / WebKit refuse la lecture automatique
 * (play() rejeté avec NotAllowedError). On affiche alors le MP4 dans une balise <img>
 * (« MP4 as image », supporté par Safari depuis la 11.1), qui reste animé dans ce mode.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    connect() {
        // Restauration depuis le cache Turbo : on retire un éventuel <img> de secours déjà inséré
        this.removeImageFallback();

        this.onCanPlay = () => this.play();
        this.element.addEventListener('canplay', this.onCanPlay);

        // Source jamais chargée (rendu Turbo) : on force le chargement
        if (this.element.readyState === HTMLMediaElement.HAVE_NOTHING && this.element.networkState !== HTMLMediaElement.NETWORK_LOADING) {
            this.element.load();
        }

        this.play();
    }

    disconnect() {
        this.element.removeEventListener('canplay', this.onCanPlay);
        this.element.pause();
        this.removeImageFallback();
    }

    play() {
        if (this.fallbackImage) {
            return;
        }

        this.element.muted = true;

        const promise = this.element.play();

        if (promise) {
            promise.catch((error) => {
                // Autoplay refusé sur Apple (mode économie d'énergie) : MP4 affiché en <img>
                if (error?.name === 'NotAllowedError' && this.isAppleWebKit()) {
                    this.showImageFallback();
                }
                // Sinon le poster reste affiché
            });
        }
    }

    /**
     * Safari macOS / iOS / iPadOS et tous les navigateurs iOS (moteur WebKit imposé).
     * Exclut Chrome / Edge desktop sur Mac, qui ne supportent pas le MP4 en <img>.
     */
    isAppleWebKit() {
        const ua = navigator.userAgent;

        return /iPhone|iPad|iPod|Macintosh/.test(ua)
            && /AppleWebKit/.test(ua)
            && !/Chrome\/|Chromium\/|Edg\//.test(ua);
    }

    showImageFallback() {
        const source = this.element.querySelector('source[type="video/mp4"]');

        if (!source || this.fallbackImage) {
            return;
        }

        const image = document.createElement('img');
        image.src = source.src;
        image.alt = '';
        image.setAttribute('aria-hidden', 'true');
        image.className = 'home-bt-hero-video-fallback';

        // Si le MP4 ne peut pas être affiché en <img>, on revient à la vidéo (poster)
        image.addEventListener('error', () => this.removeImageFallback(), { once: true });
        image.addEventListener('load', () => {
            this.element.hidden = true;
        }, { once: true });

        this.element.after(image);
        this.fallbackImage = image;
    }

    removeImageFallback() {
        this.element.parentElement
            ?.querySelectorAll('.home-bt-hero-video-fallback')
            .forEach((image) => image.remove());

        this.fallbackImage = null;
        this.element.hidden = false;
    }
}
