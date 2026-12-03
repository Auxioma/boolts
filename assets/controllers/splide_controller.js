import { Controller } from '@hotwired/stimulus';
import Splide from '@splidejs/splide';
import { bindTrackpadSwipe, splideSwipe } from '../lib/trackpad_swipe.js';

/*
 * mobileSnap (page d'accueil) : sur mobile (≤ 768px), le drag JS de Splide est
 * désactivé au profit du défilement natif de la piste avec scroll-snap (voir
 * home.css). Splide 4 appelle preventDefault() sur le premier touchmove dès qu'il
 * est un peu plus horizontal que vertical : Safari iOS annule alors le scroll
 * vertical de la page pour tout le geste. En natif, Safari arbitre seul entre
 * les deux directions, et l'aimantation aligne une carte à la fois à gauche.
 */
const MOBILE_QUERY = '(max-width: 768px)';

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['slider', 'previous', 'next'];

    static values = {
        mobileSnap: { type: Boolean, default: false },
    };

    connect() {
        if (this.splide) {
            return;
        }

        const mobileSnap = this.mobileSnapValue ? { drag: false } : {};

        this.splide = new Splide(this.sliderTarget, {
            type: 'slide',
            fixedWidth: '270px',
            perMove: 1,
            gap: '16px',
            arrows: false,
            pagination: false,
            drag: true,
            autoplay: false,
            speed: 800,
            rewind: false,

            /*
             * IMPORTANT :
             * true = Splide empêche le dernier item de se coller à gauche
             * s'il y a de l'espace vide à droite.
             */
            trimSpace: true,

            /*
             * Évite que Splide considère des déplacements inutiles
             * quand il n'y a plus assez de contenu à afficher.
             */
            omitEnd: true,

            breakpoints: {
                1920: {
                    fixedWidth: '311px',
                },
                1440: {
                    fixedWidth: '312px',
                },
                1200: {
                    fixedWidth: '267px',
                    gap: '16px',
                },
                991: {
                    fixedWidth: '341px',
                },
                768: {
                    fixedWidth: '270px',
                    gap: '12px',
                    ...mobileSnap,
                },
                576: {
                    fixedWidth: '290px',
                    gap: '12px',
                    ...mobileSnap,
                },
            },
        });

        this.splide.on('mounted moved updated resized refreshed', () => {
            this.updateButtons();
        });

        this.splide.mount();
        this.updateButtons();

        const swipe = splideSwipe(this.splide);
        this.unbindTrackpad = bindTrackpadSwipe(this.sliderTarget, (direction) => (
            this.isNativeScroll() ? this.scrollByCard(direction) : swipe(direction)
        ));

        if (this.mobileSnapValue) {
            this.setupMobileSnap();
        }
    }

    isNativeScroll() {
        return this.mobileSnapValue && this.mobileQuery?.matches;
    }

    /**
     * Défilement natif sur mobile : la piste déborde jusqu'aux bords de l'écran
     * (les cartes voisines restent visibles, comme avant) et la marge d'aimantation
     * reprend la marge du contenu, pour que chaque carte s'arrête exactement à
     * l'alignement du titre de section.
     */
    setupMobileSnap() {
        this.track = this.sliderTarget.querySelector('.splide__track');
        this.mobileQuery = window.matchMedia(MOBILE_QUERY);

        this.onMobileChange = () => {
            if (this.mobileQuery.matches) {
                // Repart de la première carte (translate Splide à zéro) :
                // le défilement se fait ensuite sur la piste.
                this.splide.go(0);
                this.measureGutters();
            } else if (this.track) {
                this.track.scrollLeft = 0;
            }

            this.sliderTarget.classList.toggle('is-native-scroll', this.mobileQuery.matches);
        };

        this.mobileQuery.addEventListener('change', this.onMobileChange);

        // Panneaux Vente / Location masqués au chargement : on mesure dès qu'ils s'affichent.
        this.resizeObserver = new ResizeObserver(() => this.measureGutters());
        this.resizeObserver.observe(this.sliderTarget);

        this.onMobileChange();
    }

    measureGutters() {
        if (!this.isNativeScroll()) {
            return;
        }

        const rect = this.sliderTarget.getBoundingClientRect();

        if (!rect.width) {
            return;
        }

        const viewport = document.documentElement.clientWidth;

        this.sliderTarget.style.setProperty('--bt-snap-left', `${Math.max(0, rect.left)}px`);
        this.sliderTarget.style.setProperty('--bt-snap-right', `${Math.max(0, viewport - rect.right)}px`);
    }

    scrollByCard(direction) {
        const slide = this.track?.querySelector('.splide__slide');

        if (!slide) {
            return;
        }

        const gap = parseFloat(getComputedStyle(slide).marginRight) || 0;

        this.track.scrollBy({ left: direction * (slide.getBoundingClientRect().width + gap), behavior: 'smooth' });
    }

    previous() {
        if (!this.splide) {
            return;
        }

        this.splide.go('<');
    }

    next() {
        if (!this.splide) {
            return;
        }

        this.splide.go('>');
    }

    updateButtons() {
        if (!this.splide) {
            return;
        }

        const currentIndex = this.splide.index;
        const endIndex = this.splide.Components.Controller.getEnd();

        if (this.hasPreviousTarget) {
            this.previousTarget.disabled = currentIndex <= 0;
        }

        if (this.hasNextTarget) {
            this.nextTarget.disabled = currentIndex >= endIndex;
        }
    }

    disconnect() {
        if (!this.splide) {
            return;
        }

        this.unbindTrackpad?.();
        this.mobileQuery?.removeEventListener('change', this.onMobileChange);
        this.resizeObserver?.disconnect();
        this.sliderTarget.classList.remove('is-native-scroll');
        this.sliderTarget.style.removeProperty('--bt-snap-left');
        this.sliderTarget.style.removeProperty('--bt-snap-right');
        this.mobileQuery = null;
        this.resizeObserver = null;
        this.track = null;
        this.splide.destroy();
        this.splide = null;
    }
}
