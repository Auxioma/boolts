import { Controller } from '@hotwired/stimulus';
import Splide from '@splidejs/splide';
import { bindTrackpadSwipe } from '../../lib/trackpad_swipe.js';

/**
 * Slider « Achetez. Louez. Partout. » de la page d'accueil.
 *
 * Deux rangées Splide en boucle (grandes cartes en haut, petites en bas),
 * synchronisées : glisser l'une (souris, doigt), balayer au trackpad ou cliquer
 * un point de pagination fait avancer ou reculer les deux ensemble.
 *
 * Le glisser se comporte exactement comme les points de pagination : au
 * relâcher, les deux rangées avancent ou reculent d'une carte avec la même
 * animation (le glisser natif de Splide est désactivé).
 *
 * Le décalage visuel entre les rangées (cartes de tailles et d'alignements
 * différents) est conservé : seuls leurs déplacements sont synchronisés.
 */
const SPEED = 450;
const EASING = 'cubic-bezier(.25, 1, .5, 1)';

// Distance minimale (px) à glisser pour changer de carte ; en deçà, rien.
const SWIPE_THRESHOLD = 40;

const isBusy = (splide) => splide.state.is([Splide.STATES.MOVING, Splide.STATES.SCROLLING]);

export default class extends Controller {
    static targets = ['top', 'bottom', 'pagination'];

    connect() {
        if (this.top) {
            return;
        }

        const options = {
            type: 'loop',
            autoWidth: true,
            focus: 'center',
            gap: '16px',
            arrows: false,
            pagination: false,
            drag: false,
            speed: SPEED,
            easing: EASING,
            breakpoints: {
                767: {
                    gap: '12px',
                },
            },
        };

        // Comme dans Figma, deux grandes cartes pleines sont centrées (l'espace
        // entre elles tombe au milieu) avec un bout des voisines de chaque côté :
        // la carte active démarre à 50 % - largeur de carte - demi-gap.
        this.top = new Splide(this.topTarget, {
            ...options,
            focus: 0,
            padding: { left: 'calc(50% - 629.333px * var(--partout-zoom) - 8px)' },
            breakpoints: {
                // Trop étroit pour deux grandes cartes : une seule, centrée.
                991: {
                    focus: 'center',
                    padding: 0,
                },
                767: {
                    gap: '12px',
                    focus: 'center',
                    padding: 0,
                },
            },
        });
        this.bottom = new Splide(this.bottomTarget, options);
        this.rows = [this.top, this.bottom];

        this.top.on('move', (index) => this.updatePagination(index));

        this.top.mount();
        this.bottom.mount();

        this.unbind = [this.topTarget, this.bottomTarget].flatMap((element) => [
            bindTrackpadSwipe(element, (direction) => this.step(direction)),
            this.bindPointerSwipe(element),
        ]);

        this.buildPagination();
    }

    /**
     * Fait avancer (1) ou reculer (-1) les deux rangées d'une carte.
     * Retourne false si une transition est en cours (le trackpad réessaie).
     */
    step(direction) {
        if (this.rows.some(isBusy)) {
            return false;
        }

        this.rows.forEach((row) => row.go(direction > 0 ? '>' : '<'));

        return true;
    }

    /**
     * Point de pagination : le haut va à la carte choisie, le bas se déplace
     * d'autant de cartes dans le même sens.
     */
    goTo(index) {
        if (this.rows.some(isBusy)) {
            return;
        }

        const steps = index - this.top.index;

        if (!steps) {
            return;
        }

        this.top.go(index);
        this.bottom.go(`${steps > 0 ? '+' : '-'}${Math.abs(steps)}`);
    }

    // ---------- Glisser (souris, doigt) ----------

    /**
     * Un glisser horizontal fait un seul pas, comme un point de pagination :
     * rien ne bouge pendant le geste, les deux rangées s'animent au relâcher.
     * Le défilement vertical de la page reste libre (touch-action: pan-y).
     */
    bindPointerSwipe(element) {
        let start = null;
        let swiped = false;

        element.style.touchAction = 'pan-y';

        const onDown = (event) => {
            if (event.button !== 0) {
                return;
            }

            start = { x: event.clientX, y: event.clientY };
            swiped = false;
        };

        const onUp = (event) => {
            if (!start) {
                return;
            }

            const dx = event.clientX - start.x;
            const dy = event.clientY - start.y;
            start = null;

            if (Math.abs(dx) < SWIPE_THRESHOLD || Math.abs(dx) <= Math.abs(dy)) {
                return;
            }

            swiped = true;
            // Glisser vers la gauche montre la carte suivante.
            this.step(dx < 0 ? 1 : -1);
        };

        const onCancel = () => {
            start = null;
        };

        // Un glisser ne doit pas ouvrir le lien « Voir plus » relâché dessous.
        const onClick = (event) => {
            if (swiped) {
                event.preventDefault();
                event.stopPropagation();
                swiped = false;
            }
        };

        // Empêche le glisser natif des images / liens à la souris.
        const onDragStart = (event) => event.preventDefault();

        element.addEventListener('pointerdown', onDown);
        element.addEventListener('pointerup', onUp);
        element.addEventListener('pointercancel', onCancel);
        element.addEventListener('click', onClick, true);
        element.addEventListener('dragstart', onDragStart);

        return () => {
            element.removeEventListener('pointerdown', onDown);
            element.removeEventListener('pointerup', onUp);
            element.removeEventListener('pointercancel', onCancel);
            element.removeEventListener('click', onClick, true);
            element.removeEventListener('dragstart', onDragStart);
        };
    }

    // ---------- Pagination ----------

    buildPagination() {
        if (!this.hasPaginationTarget) {
            return;
        }

        this.paginationTarget.replaceChildren();

        for (let index = 0; index < this.top.length; index++) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'home-bt-partout-dot';
            button.setAttribute('aria-label', `${index + 1} / ${this.top.length}`);
            button.addEventListener('click', () => this.goTo(index));
            this.paginationTarget.append(button);
        }

        this.updatePagination(this.top.index);
    }

    updatePagination(activeIndex) {
        if (!this.hasPaginationTarget) {
            return;
        }

        [...this.paginationTarget.children].forEach((button, index) => {
            const isActive = index === activeIndex;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-current', isActive ? 'true' : 'false');
        });
    }

    disconnect() {
        this.unbind?.forEach((unbind) => unbind());
        this.top?.destroy();
        this.bottom?.destroy();
        this.top = null;
        this.bottom = null;
        this.rows = [];
    }
}
