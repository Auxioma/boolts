import { Controller } from '@hotwired/stimulus';
import Splide from '@splidejs/splide';
import { bindTrackpadSwipe, splideSwipe } from '../lib/trackpad_swipe.js';

/*
 * mobileSnap (tous les sliders de cartes d'annonces) : sur mobile (≤ 768px) et sur
 * tout écran tactile (tablettes), le drag JS de Splide est désactivé au profit du
 * défilement natif de la piste avec scroll-snap (voir home.css). Splide 4 appelle
 * preventDefault() sur le premier touchmove dès qu'il est un peu plus horizontal
 * que vertical : le navigateur annule alors le scroll vertical de la page pour
 * tout le geste. En natif, le navigateur arbitre seul entre les deux directions
 * (le vertical reste prioritaire) et l'aimantation aligne une carte à la fois.
 */
const TOUCH_QUERY = '(hover: none) and (pointer: coarse)';
const MOBILE_QUERY = `(max-width: 768px), ${TOUCH_QUERY}`;

/* Vitesse commune à tous les sliders d'annonces : rapide, sans à-coup */
const SLIDE_SPEED = 400;
const SLIDE_EASING = 'cubic-bezier(0.25, 1, 0.5, 1)';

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
        // Tablette tactile : défilement natif à toutes les largeurs (pas de drag Splide).
        const touchSnap = this.mobileSnapValue && window.matchMedia(TOUCH_QUERY).matches;

        this.splide = new Splide(this.sliderTarget, {
            type: 'slide',
            fixedWidth: '270px',
            perMove: 1,
            gap: '16px',
            arrows: false,
            pagination: false,
            drag: !touchSnap,
            autoplay: false,
            speed: SLIDE_SPEED,
            easing: SLIDE_EASING,
            // Les flèches répondent tout de suite, même pendant une transition.
            waitForTransition: false,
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
            this.updateButtons();
        };

        this.mobileQuery.addEventListener('change', this.onMobileChange);

        // Défilement natif : état des flèches (tablette) suivi sur la piste.
        this.onTrackScroll = () => this.updateButtons();
        this.track?.addEventListener('scroll', this.onTrackScroll, { passive: true });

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

        const slide = this.track?.querySelector('.splide__slide');
        const gap = slide ? parseFloat(getComputedStyle(slide).marginRight) || 0 : 0;

        this.sliderTarget.style.setProperty('--bt-snap-gap', `${gap}px`);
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

        if (this.isNativeScroll()) {
            this.scrollByCard(-1);
            return;
        }

        this.splide.go('<');
    }

    next() {
        if (!this.splide) {
            return;
        }

        if (this.isNativeScroll()) {
            this.scrollByCard(1);
            return;
        }

        this.splide.go('>');
    }

    updateButtons() {
        if (!this.splide) {
            return;
        }

        if (this.isNativeScroll() && this.track) {
            const maxScroll = this.track.scrollWidth - this.track.clientWidth;

            if (this.hasPreviousTarget) {
                this.previousTarget.disabled = this.track.scrollLeft <= 1;
            }

            if (this.hasNextTarget) {
                this.nextTarget.disabled = this.track.scrollLeft >= maxScroll - 1;
            }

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
        this.track?.removeEventListener('scroll', this.onTrackScroll);
        this.resizeObserver?.disconnect();
        this.sliderTarget.classList.remove('is-native-scroll');
        this.sliderTarget.style.removeProperty('--bt-snap-left');
        this.sliderTarget.style.removeProperty('--bt-snap-right');
        this.sliderTarget.style.removeProperty('--bt-snap-gap');
        this.mobileQuery = null;
        this.resizeObserver = null;
        this.track = null;
        this.splide.destroy();
        this.splide = null;
    }
}
