/**
 * Builder des cartes du slider de l'accueil (back-office).
 * Template : templates/admin/home_slider/edit.html.twig.
 *
 * L'état complet de la carte tient dans `content` (même structure que HomeSlide::$content) :
 * chaque action le modifie puis redessine. Les positions sont en px de la carte réelle ;
 * l'affichage est agrandi par `scale`.
 */
(() => {
    const root = document.querySelector('.hsb');

    if (!root) {
        return;
    }

    const $ = (name) => root.querySelector(`[data-hsb="${name}"]`);
    const card = (name) => root.querySelector(`[data-card="${name}"]`);
    const config = JSON.parse($('config').textContent);
    const library = config.library;
    const [stage, sizer, canvas, properties] = ['stage', 'sizer', 'canvas', 'properties'].map($);
    const DEVICE_LABELS = { desktop: 'PC', mobile: 'mobile' };
    const TYPE_LABELS = { text: 'Texte', image: 'Image', shape: 'Forme', button: 'Bouton' };
    const SNAP = 5;

    let content = config.content;
    let device = 'desktop';
    let locale = 'fr';
    let selected = null;
    let scale = 1;
    let dirty = false;
    let onImagePicked = null;

    // ---------- Styles inline : même calcul que App\Service\HomeSlider\SlideStyler ----------

    const FLEX = {
        left: 'flex-start', center: 'center', right: 'flex-end',
        top: 'flex-start', middle: 'center', bottom: 'flex-end',
    };

    const toCss = (styles) => Object.entries(styles)
        .filter(([, value]) => value !== '')
        .map(([property, value]) => `${property}:${value};`)
        .join('');

    const boxStyle = (frame) => toCss({
        position: 'absolute',
        left: `${frame.x}px`,
        top: `${frame.y}px`,
        width: `${frame.w}px`,
        height: `${frame.h}px`,
        display: 'flex',
        'flex-direction': 'column',
        'align-items': FLEX[frame.align],
        'justify-content': FLEX[frame.valign],
        opacity: frame.opacity === 100 ? '' : String(frame.opacity / 100),
        transform: frame.rotate === 0 ? '' : `rotate(${frame.rotate}deg)`,
    });

    const contentStyle = (type, frame) => {
        const styles = {
            background: frame.background,
            'border-radius': frame.radius === 0 ? '' : `${frame.radius}px`,
            [type === 'text' ? 'text-shadow' : 'box-shadow']: frame.shadow,
        };

        if (type === 'text' || type === 'button') {
            Object.assign(styles, {
                'max-width': type === 'text' ? '100%' : '',
                padding: `${frame.paddingY}px ${frame.paddingX}px`,
                color: frame.color,
                'font-size': `${frame.fontSize}px`,
                'font-weight': String(frame.fontWeight),
                'font-style': frame.italic ? 'italic' : '',
                'line-height': `${frame.lineHeight}px`,
                'letter-spacing': frame.letterSpacing === 0 ? '' : `${frame.letterSpacing}px`,
                'text-transform': frame.uppercase ? 'uppercase' : '',
                'text-align': frame.align,
            });
        } else {
            Object.assign(styles, { display: 'block', width: '100%', height: '100%' });
        }

        if (type === 'button') {
            Object.assign(styles, {
                display: 'inline-flex', 'align-items': 'center', gap: '6px', 'white-space': 'nowrap', 'text-decoration': 'none',
            });
        }

        if (type === 'image') {
            styles['object-fit'] = frame.fit;
        }

        return toCss(styles) + (frame.css ? `${frame.css};` : '');
    };

    const backgroundStyle = (background) => toCss({
        position: 'absolute',
        inset: '0',
        width: '100%',
        height: '100%',
        'object-fit': background.fit,
        'object-position': `${background.posX}% ${background.posY}%`,
    });

    // ---------- Outils ----------

    const el = (tag, props = {}, ...children) => {
        const node = Object.assign(document.createElement(tag), props);
        node.append(...children);

        return node;
    };

    const layer = () => content.layers[selected] ?? null;
    const round = (value) => Math.round(value * 100) / 100;
    const imageUrl = (path) => library[path] ?? path;
    const textFor = (item) => item.text[locale] || item.text.en || item.text.fr || '';
    const size = () => config.canvas[device];

    // ---------- Historique ----------

    const history = [JSON.stringify(content)];
    let historyIndex = 0;

    /** Mémorise l'état après une action terminée (fin de glisser, champ modifié…). */
    const commit = () => {
        const snapshot = JSON.stringify(content);

        if (snapshot === history[historyIndex]) {
            return;
        }

        history.splice(historyIndex + 1, history.length, snapshot);

        if (history.length > 100) {
            history.shift();
        }

        historyIndex = history.length - 1;
        markDirty();
        updateHistoryButtons();
    };

    const travel = (step) => {
        if (!history[historyIndex + step]) {
            return;
        }

        historyIndex += step;
        content = JSON.parse(history[historyIndex]);

        if (!layer()) {
            selected = null;
        }

        markDirty();
        updateHistoryButtons();
        render();
    };

    const updateHistoryButtons = () => {
        $('undo').disabled = historyIndex === 0;
        $('redo').disabled = historyIndex === history.length - 1;
    };

    const setStatus = (message, isError = false) => {
        $('status').textContent = message;
        $('status').classList.toggle('is-error', isError);
    };

    const markDirty = () => {
        dirty = true;
        setStatus('Modifications non enregistrées');
    };

    // ---------- Rendu de la carte ----------

    const renderLayer = (item, index) => {
        const frame = item[device];
        const box = el('div', { className: 'hsb-layer' });
        box.style.cssText = boxStyle(frame);
        box.dataset.index = index;
        let inner;

        if (item.type === 'image') {
            inner = el('img', { src: item.src ? imageUrl(item.src) : '', alt: '', draggable: false });
        } else if (item.type === 'button') {
            inner = el('a', {}, el('span', { textContent: textFor(item) || config.buttonTexts[locale] }));

            if (item.icon) {
                inner.insertAdjacentHTML('beforeend', '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18L15 12L9 6"/></svg>');
            }
        } else {
            inner = el('div');

            if (item.type === 'text') {
                inner.append(...textFor(item).split('\n').flatMap((line, i) => (i ? [el('br'), line] : [line])));
            }
        }

        inner.style.cssText = contentStyle(item.type, frame);
        box.append(inner);

        return box;
    };

    const renderCanvas = () => {
        const [width, height] = size();
        const background = content.background[device];
        const available = stage.clientWidth - 80;
        scale = Math.min(device === 'desktop' ? 1.8 : 1.5, Math.max(0.3, available / width), 640 / height);

        sizer.style.cssText = `width:${width * scale}px;height:${height * scale}px;`;
        canvas.style.cssText = `width:${width}px;height:${height}px;transform:scale(${scale});background:${background.css || '#fff'};`;
        canvas.replaceChildren();

        if (background.image) {
            const image = el('img', { src: imageUrl(background.image), alt: '', draggable: false });
            image.style.cssText = backgroundStyle(background);
            canvas.append(image);
        }

        content.layers.forEach((item, index) => {
            if (!item[device].hidden) {
                canvas.append(renderLayer(item, index));
            }
        });

        renderFrame();
    };

    const HANDLES = { nw: [0, 0], n: [0.5, 0], ne: [1, 0], e: [1, 0.5], se: [1, 1], s: [0.5, 1], sw: [0, 1], w: [0, 0.5] };

    const renderFrame = (guides = []) => {
        sizer.querySelectorAll('.hsb-frame, .hsb-guide').forEach((node) => node.remove());
        const frame = layer()?.[device];

        if (!frame || frame.hidden) {
            return;
        }

        const box = el('div', { className: 'hsb-frame' });
        box.style.cssText = `left:${frame.x * scale}px;top:${frame.y * scale}px;width:${frame.w * scale}px;height:${frame.h * scale}px;transform:rotate(${frame.rotate}deg);`;

        Object.entries(HANDLES).forEach(([name, [x, y]]) => {
            const handle = el('span', { className: 'hsb-handle' });
            handle.dataset.handle = name;
            handle.style.cssText = `left:${x * 100}%;top:${y * 100}%;cursor:${name}-resize;`;
            box.append(handle);
        });

        sizer.append(box, ...guides.map(({ axis, at }) => {
            const guide = el('div', { className: 'hsb-guide' });
            guide.style.cssText = axis === 'x'
                ? `left:${at * scale}px;top:0;width:1px;height:100%;`
                : `top:${at * scale}px;left:0;height:1px;width:100%;`;

            return guide;
        }));
    };

    // ---------- Glisser, redimensionner ----------

    /** Aligne sur les bords et le centre de la carte et des autres calques. */
    const snap = (frame, axis) => {
        const [position, length, total] = axis === 'x' ? ['x', 'w', size()[0]] : ['y', 'h', size()[1]];
        const targets = [0, total / 2, total];

        content.layers.forEach((item, index) => {
            const other = item[device];

            if (index !== selected && !other.hidden) {
                targets.push(other[position], other[position] + other[length] / 2, other[position] + other[length]);
            }
        });

        let best = null;

        [0, frame[length] / 2, frame[length]].forEach((offset) => targets.forEach((at) => {
            const distance = Math.abs(frame[position] + offset - at);

            if (distance <= SNAP / scale && (!best || distance < best.distance)) {
                best = { distance, at, value: at - offset };
            }
        }));

        if (!best) {
            return [];
        }

        frame[position] = round(best.value);

        return [{ axis, at: best.at }];
    };

    const track = (event, onMove) => {
        event.preventDefault();
        const start = { x: event.clientX, y: event.clientY };
        let moved = false;

        const move = (moveEvent) => {
            const dx = (moveEvent.clientX - start.x) / scale;
            const dy = (moveEvent.clientY - start.y) / scale;

            if (!moved && Math.hypot(dx, dy) * scale < 3) {
                return;
            }

            moved = true;
            onMove(dx, dy, moveEvent);
        };

        const stop = () => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', stop);
            window.removeEventListener('pointercancel', stop);

            if (moved) {
                commit();
                render();
            }
        };

        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', stop);
        window.addEventListener('pointercancel', stop);
    };

    const redrawSelected = (guides) => {
        const node = canvas.querySelector(`[data-index="${selected}"]`);
        node?.replaceWith(renderLayer(layer(), selected));
        renderFrame(guides);
    };

    canvas.addEventListener('pointerdown', (event) => {
        if (event.button !== 0) {
            return;
        }

        const target = event.target.closest('.hsb-layer');
        select(target ? Number(target.dataset.index) : null);
        canvas.focus({ preventScroll: true });

        if (!target) {
            return;
        }

        const frame = layer()[device];
        const origin = { x: frame.x, y: frame.y };

        track(event, (dx, dy, { shiftKey, altKey }) => {
            // Maj : déplacement sur un seul axe ; Alt : sans aimantation.
            const horizontal = Math.abs(dx) > Math.abs(dy);
            frame.x = round(origin.x + (shiftKey && !horizontal ? 0 : dx));
            frame.y = round(origin.y + (shiftKey && horizontal ? 0 : dy));
            redrawSelected(altKey ? [] : [...snap(frame, 'x'), ...snap(frame, 'y')]);
        });
    });

    canvas.addEventListener('dblclick', () => properties.querySelector('textarea')?.focus());

    sizer.addEventListener('pointerdown', (event) => {
        const name = event.target.dataset.handle;

        if (!name) {
            return;
        }

        const item = layer();
        const frame = item[device];
        const origin = { ...frame };
        const ratio = origin.w / origin.h;

        track(event, (dx, dy, { shiftKey }) => {
            // Le geste est ramené dans le repère du calque s'il est pivoté.
            const angle = -origin.rotate * Math.PI / 180;
            const x = dx * Math.cos(angle) - dy * Math.sin(angle);
            const y = dx * Math.sin(angle) + dy * Math.cos(angle);
            let w = origin.w + (name.includes('e') ? x : name.includes('w') ? -x : 0);
            let h = origin.h + (name.includes('s') ? y : name.includes('n') ? -y : 0);

            // Les coins d'une image gardent ses proportions (Maj : libre).
            if (name.length === 2 && item.type === 'image' && !shiftKey) {
                h = w / ratio;
            }

            w = Math.max(8, w);
            h = Math.max(8, h);

            // Le côté opposé à la poignée reste fixe, y compris pour un calque pivoté.
            const shiftX = (w - origin.w) / 2 * (name.includes('w') ? -1 : name.includes('e') ? 1 : 0);
            const shiftY = (h - origin.h) / 2 * (name.includes('n') ? -1 : name.includes('s') ? 1 : 0);
            const centerX = origin.x + origin.w / 2 + shiftX * Math.cos(-angle) - shiftY * Math.sin(-angle);
            const centerY = origin.y + origin.h / 2 + shiftX * Math.sin(-angle) + shiftY * Math.cos(-angle);

            Object.assign(frame, { x: round(centerX - w / 2), y: round(centerY - h / 2), w: round(w), h: round(h) });
            redrawSelected();
        });
    });

    canvas.addEventListener('keydown', (event) => {
        const frame = layer()?.[device];

        if (!frame) {
            return;
        }

        const step = event.shiftKey ? 10 : 1;
        const moves = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] };

        if (moves[event.key]) {
            event.preventDefault();
            frame.x = round(frame.x + moves[event.key][0]);
            frame.y = round(frame.y + moves[event.key][1]);
            commit();
            render();
        } else if (event.key === 'Delete' || event.key === 'Backspace') {
            event.preventDefault();
            removeLayer(selected);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (!(event.ctrlKey || event.metaKey)) {
            return;
        }

        const key = event.key.toLowerCase();

        if (key === 's') {
            event.preventDefault();
            save();
        } else if ((key === 'z' || key === 'y') && !event.target.closest('input, textarea')) {
            event.preventDefault();
            travel(key === 'y' || event.shiftKey ? 1 : -1);
        }
    });

    // ---------- Calques ----------

    const newFrame = (type, x, y) => {
        const [width, height] = size();
        const [w, h] = {
            text: [Math.min(220, width - 20), 40],
            image: [Math.min(140, width - 20), 100],
            shape: [120, 80],
            button: [Math.min(180, width - 20), 44],
        }[type];

        return {
            hidden: false,
            x: round(Math.max(0, Math.min(width - w, x - w / 2))),
            y: round(Math.max(0, Math.min(height - h, y - h / 2))),
            w, h,
            rotate: 0, opacity: 100,
            fontSize: type === 'button' ? 16 : 24, fontWeight: 600, lineHeight: type === 'button' ? 24 : 28, letterSpacing: 0,
            paddingX: type === 'button' ? 16 : 0, paddingY: type === 'button' ? 10 : 0,
            radius: type === 'button' ? 50 : 0,
            align: type === 'button' ? 'center' : 'left', valign: 'top', fit: 'cover',
            italic: false, uppercase: false,
            color: type === 'button' ? '#5d00ff' : '#0b0f14',
            background: { button: '#ffffff', shape: '#5d00ff' }[type] ?? '',
            shadow: type === 'button' ? '0 0 7px rgba(0, 0, 0, 0.25)' : '',
            css: '',
        };
    };

    const addLayer = (type, x = size()[0] / 2, y = size()[1] / 2) => {
        const insert = (src) => {
            const current = device;
            const item = { type, name: TYPE_LABELS[type] };

            if (type === 'text' || type === 'button') {
                item.text = Object.fromEntries(Object.keys(config.locales).map((code) => [code, '']));
            }

            if (type === 'text') {
                item.text[locale] = 'Votre texte';
            } else if (type === 'button') {
                item.icon = true;
            } else if (type === 'image') {
                item.src = src;
            }

            // Même place relative sur l'autre format, à ajuster ensuite.
            const [width, height] = size();
            ['desktop', 'mobile'].forEach((name) => {
                device = name;
                item[name] = newFrame(type, x / width * size()[0], y / height * size()[1]);
            });
            device = current;

            content.layers.push(item);
            selected = content.layers.length - 1;
            commit();
            render();
        };

        if (type === 'image') {
            pickImage(insert);
        } else {
            insert();
        }
    };

    const removeLayer = (index) => {
        content.layers.splice(index, 1);
        selected = null;
        commit();
        render();
    };

    const duplicateLayer = (index) => {
        const copy = structuredClone(content.layers[index]);
        copy.name = `${copy.name} (copie)`.slice(0, 80);
        ['desktop', 'mobile'].forEach((name) => {
            copy[name].x += 10;
            copy[name].y += 10;
        });
        content.layers.splice(index + 1, 0, copy);
        selected = index + 1;
        commit();
        render();
    };

    const select = (index) => {
        if (selected === index) {
            return;
        }

        selected = index;
        renderFrame();
        renderLayers();
        renderProperties();
    };

    let draggedLayer = null;

    const renderLayers = () => {
        $('layers').replaceChildren(...content.layers.map((item, index) => {
            const hidden = item[device].hidden;
            const row = el('li', { draggable: true });
            row.classList.toggle('is-selected', index === selected);
            row.classList.toggle('is-hidden', hidden);

            const icon = (name, label, action) => el('button', {
                type: 'button', className: 'hsb-icon', title: label, ariaLabel: label, onclick: action, innerHTML: `<i class="fa fa-${name}"></i>`,
            });

            row.append(
                el('button', { type: 'button', className: 'hsb-layer-name', textContent: item.name || TYPE_LABELS[item.type], onclick: () => select(index) }),
                icon(hidden ? 'eye-slash' : 'eye', `${hidden ? 'Afficher' : 'Masquer'} sur ${DEVICE_LABELS[device]}`, () => {
                    item[device].hidden = !hidden;
                    commit();
                    render();
                }),
                icon('copy', 'Dupliquer', () => duplicateLayer(index)),
                icon('trash', 'Supprimer', () => removeLayer(index)),
            );

            row.addEventListener('dragstart', (event) => {
                draggedLayer = index;
                event.dataTransfer.effectAllowed = 'move';
            });
            row.addEventListener('dragend', () => {
                draggedLayer = null;
            });
            row.addEventListener('dragover', (event) => {
                if (draggedLayer !== null) {
                    event.preventDefault();
                }
            });
            row.addEventListener('drop', (event) => {
                event.preventDefault();

                if (draggedLayer === null || draggedLayer === index) {
                    return;
                }

                const [moved] = content.layers.splice(draggedLayer, 1);
                content.layers.splice(index, 0, moved);
                selected = index;
                draggedLayer = null;
                commit();
                render();
            });

            return row;
        }).reverse());
    };

    // ---------- Panneau de réglages ----------

    /** Champ lié à target[key] : la carte suit la saisie, l'historique est mis à jour à la fin. */
    const field = (label, target, key, { type = 'text', options = null, min, max, step, rows, placeholder = '' } = {}) => {
        let input;

        if (options) {
            input = el('select', { className: 'form-select form-select-sm' });
            input.append(...Object.entries(options).map(([value, name]) => el('option', { value, textContent: name })));
        } else if (rows) {
            input = el('textarea', { className: 'form-control form-control-sm', rows, placeholder });
        } else {
            input = el('input', { type, className: type === 'checkbox' ? '' : 'form-control form-control-sm', placeholder });
            Object.entries({ min, max, step }).forEach(([name, value]) => value !== undefined && input.setAttribute(name, value));
        }

        if (type === 'checkbox') {
            input.checked = target[key];
        } else {
            input.value = target[key];
        }

        input.addEventListener('input', () => {
            if (type === 'checkbox') {
                target[key] = input.checked;
            } else if (type === 'number' || key === 'fontWeight') {
                if (input.value === '' || !input.checkValidity()) {
                    return;
                }

                target[key] = Number(input.value);
            } else {
                target[key] = input.value;
            }

            renderCanvas();
        });
        input.addEventListener('change', () => {
            commit();

            if (key === 'name') {
                renderLayers();
            }
        });

        return type === 'checkbox'
            ? el('label', { className: 'hsb-check' }, input, label)
            : el('label', {}, label, input);
    };

    const number = (label, target, key, min, max, step = 'any') => field(label, target, key, { type: 'number', min, max, step });

    /** Couleur : sélecteur + valeur libre (rgba, dégradé…). */
    const color = (label, target, key, placeholder = '') => {
        const wrapper = field(label, target, key, { placeholder });
        const input = wrapper.querySelector('input');
        const picker = el('input', { type: 'color', ariaLabel: label });
        const sync = () => {
            picker.value = /^#[0-9a-f]{6}$/i.test(input.value) ? input.value : '#000000';
        };
        sync();
        input.addEventListener('input', sync);
        picker.addEventListener('input', () => {
            input.value = picker.value;
            input.dispatchEvent(new Event('input'));
        });
        picker.addEventListener('change', () => input.dispatchEvent(new Event('change')));
        const line = el('div', { className: 'hsb-color' }, picker);
        wrapper.append(line);
        line.append(input);

        return wrapper;
    };

    const grid = (...children) => el('div', { className: 'hsb-grid' }, ...children);
    const title = (text) => el('h3', { textContent: text });
    const help = (text) => el('p', { className: 'hsb-help', textContent: text });
    const action = (text, onclick, className = 'btn btn-secondary btn-sm w-100 mb-2') => el('button', { type: 'button', className, textContent: text, onclick });

    const FITS = { cover: 'Remplir (recadrée)', contain: 'Entière', fill: 'Étirée' };

    const imageButtons = (path, onPick) => [
        ...(path ? [el('img', { className: 'hsb-thumb', src: imageUrl(path), alt: '' })] : []),
        action(path ? 'Changer l’image' : 'Choisir une image', () => pickImage(onPick)),
    ];

    const backgroundPanel = () => {
        const background = content.background[device];
        const [width, height] = size().map((value) => Math.round(value * 2));

        return [
            title(`Fond de la carte · ${DEVICE_LABELS[device]}`),
            help(`Image conseillée : ${width} × ${height} px, sans texte.`),
            ...imageButtons(background.image, (path) => {
                background.image = path;
                commit();
                render();
            }),
            ...(background.image ? [
                action('Retirer l’image', () => {
                    background.image = '';
                    commit();
                    render();
                }),
                field('Cadrage', background, 'fit', { options: FITS }),
                grid(number('Centre horizontal %', background, 'posX', 0, 100), number('Centre vertical %', background, 'posY', 0, 100)),
            ] : []),
            color('Couleur ou dégradé', background, 'css', '#ffffff'),
            help('Cliquez sur un élément de la carte pour le modifier.'),
        ];
    };

    const textPanel = (item) => {
        const locales = el('div', { className: 'hsb-locales' });
        locales.append(...Object.entries(config.locales).map(([code, name]) => {
            const button = el('button', { type: 'button', textContent: code, title: item.text[code] ? name : `${name} : pas de texte`, onclick: () => setLocale(code) });
            button.classList.toggle('is-active', code === locale);
            button.classList.toggle('is-missing', !item.text[code]);

            return button;
        }));

        return [
            title('Texte'),
            locales,
            field(config.locales[locale], item.text, locale, {
                rows: 3,
                placeholder: item.type === 'button' ? config.buttonTexts[locale] : textFor(item),
            }),
            help(item.type === 'button'
                ? 'Laissé vide, le bouton affiche la traduction du site.'
                : 'Commun au PC et au mobile. Une langue vide affiche l’anglais, puis le français.'),
            ...(item.type === 'button' ? [field('Afficher la flèche', item, 'icon', { type: 'checkbox' })] : []),
        ];
    };

    const stylePanel = (item) => {
        const frame = item[device];
        const hasText = item.type === 'text' || item.type === 'button';

        return [
            title(`Style · ${DEVICE_LABELS[device]}`),
            ...(hasText ? [
                grid(
                    number('Taille', frame, 'fontSize', 4, 300),
                    number('Hauteur de ligne', frame, 'lineHeight', 4, 400),
                    field('Graisse', frame, 'fontWeight', { options: { 300: 'Léger', 400: 'Normal', 500: 'Moyen', 600: 'Demi-gras', 700: 'Gras', 800: 'Extra-gras' } }),
                    number('Espacement', frame, 'letterSpacing', -20, 50),
                    field('Alignement', frame, 'align', { options: { left: 'Gauche', center: 'Centre', right: 'Droite' } }),
                    field('Vertical', frame, 'valign', { options: { top: 'Haut', middle: 'Milieu', bottom: 'Bas' } }),
                ),
                color('Couleur du texte', frame, 'color', '#ffffff'),
                field('Italique', frame, 'italic', { type: 'checkbox' }),
                field('Majuscules', frame, 'uppercase', { type: 'checkbox' }),
            ] : []),
            ...(item.type === 'image' ? [field('Cadrage', frame, 'fit', { options: FITS })] : []),
            color('Fond (couleur ou dégradé)', frame, 'background', 'aucun'),
            grid(
                ...(hasText ? [number('Marge int. horiz.', frame, 'paddingX', 0, 200), number('Marge int. vert.', frame, 'paddingY', 0, 200)] : []),
                number('Arrondi', frame, 'radius', 0, 999),
                number('Opacité %', frame, 'opacity', 0, 100),
            ),
            field('Ombre', frame, 'shadow', { placeholder: '0 2px 8px rgba(0, 0, 0, 0.3)' }),
            title('Position et taille'),
            grid(
                number('X', frame, 'x', -1500, 1500),
                number('Y', frame, 'y', -1500, 1500),
                number('Largeur', frame, 'w', 1, 3000),
                number('Hauteur', frame, 'h', 1, 3000),
                number('Rotation °', frame, 'rotate', -360, 360),
            ),
            field('CSS libre (inline)', frame, 'css', { rows: 2, placeholder: 'mix-blend-mode: multiply; filter: blur(2px)' }),
            action(`Copier ce style vers ${device === 'desktop' ? 'mobile' : 'PC'}`, () => {
                const other = device === 'desktop' ? 'mobile' : 'desktop';
                const { x, y, w, h, hidden } = item[other];
                item[other] = { ...structuredClone(frame), x, y, w, h, hidden };
                commit();
                setStatus(`Style copié vers ${DEVICE_LABELS[other]} (position et taille conservées)`);
            }),
        ];
    };

    const renderProperties = () => {
        const item = layer();

        if (!item) {
            properties.replaceChildren(...backgroundPanel());

            return;
        }

        properties.replaceChildren(
            action('← Fond de la carte', () => select(null), 'btn btn-link btn-sm px-0 mb-2'),
            field('Nom du calque', item, 'name'),
            ...(item[device].hidden ? [help(`Ce calque est masqué sur ${DEVICE_LABELS[device]}.`)] : []),
            ...(item.text ? textPanel(item) : []),
            ...(item.type === 'image' ? [title('Image'), ...imageButtons(item.src, (path) => {
                item.src = path;
                commit();
                render();
            })] : []),
            ...stylePanel(item),
        );
    };

    // ---------- Images ----------

    const pickImage = (callback) => {
        onImagePicked = callback;
        $('library-help').textContent = 'JPG, PNG, WebP ou AVIF, 8 Mo maximum.';
        $('library-grid').replaceChildren(...Object.entries(library).map(([path, url]) => {
            const button = el('button', { type: 'button', title: path.split('/').pop(), onclick: () => chooseImage(path) });
            button.append(el('img', { src: url, alt: path.split('/').pop(), loading: 'lazy' }));

            return button;
        }));
        $('library').showModal();
    };

    const chooseImage = (path) => {
        $('library').close();
        onImagePicked?.(path);
        onImagePicked = null;
    };

    $('library-close').addEventListener('click', () => $('library').close());

    $('upload').addEventListener('change', async ({ target }) => {
        const [file] = target.files;

        if (!file) {
            return;
        }

        $('library-help').textContent = 'Envoi en cours…';
        const body = new FormData();
        body.append('image', file);
        const result = await request(root.dataset.uploadUrl, { body });
        target.value = '';

        if (result.error) {
            $('library-help').textContent = result.error;

            return;
        }

        library[result.path] = result.url;
        chooseImage(result.path);
    });

    // ---------- Enregistrement ----------

    const request = async (url, options) => {
        try {
            const response = await fetch(url, {
                method: 'POST',
                ...options,
                headers: { Accept: 'application/json', 'X-CSRF-Token': root.dataset.token, ...options.headers },
            });
            const isJson = (response.headers.get('Content-Type') ?? '').includes('json');

            if (response.ok && isJson && !response.redirected) {
                return await response.json();
            }

            const data = isJson ? await response.json() : {};

            return { error: data.error ?? 'Refusé par le serveur. Votre session a peut-être expiré : reconnectez-vous dans un autre onglet, puis réessayez.' };
        } catch {
            return { error: 'Connexion au serveur impossible. Réessayez.' };
        }
    };

    const save = async () => {
        // Valide le champ en cours de saisie avant l'envoi.
        document.activeElement?.blur();
        $('save').disabled = true;
        setStatus('Enregistrement…');

        const sent = JSON.stringify(content);
        const result = await request(root.dataset.saveUrl, {
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                name: card('name').value,
                active: card('active').checked,
                linkPage: card('linkPage').value,
                linkUrl: card('linkUrl').value,
                content,
            }),
        });
        $('save').disabled = false;

        if (result.error) {
            setStatus(result.error, true);

            return;
        }

        // La carte a été modifiée pendant l'envoi : elle reste à enregistrer.
        if (JSON.stringify(content) !== sent) {
            markDirty();

            return;
        }

        // Le serveur renvoie la version nettoyée, celle qui est en ligne.
        content = result.content;
        history[historyIndex] = JSON.stringify(content);
        dirty = false;
        setStatus('Enregistré');
        render();
    };

    // ---------- Barre d'outils ----------

    const setLocale = (code) => {
        locale = code;
        $('locale').value = code;
        renderCanvas();
        renderProperties();
    };

    const setDevice = (name) => {
        device = name;
        root.querySelectorAll('[data-device]').forEach((button) => {
            button.classList.toggle('is-active', button.dataset.device === name);
            button.setAttribute('aria-pressed', String(button.dataset.device === name));
        });
        render();
    };

    const render = () => {
        renderCanvas();
        renderLayers();
        renderProperties();
    };

    const toggleLinkUrl = () => {
        $('link-url').hidden = card('linkPage').value !== '';
    };

    root.querySelectorAll('[data-device]').forEach((button) => button.addEventListener('click', () => setDevice(button.dataset.device)));
    root.querySelectorAll('[data-card]').forEach((input) => input.addEventListener('input', markDirty));
    card('linkPage').addEventListener('change', toggleLinkUrl);
    $('locale').addEventListener('change', ({ target }) => setLocale(target.value));
    $('undo').addEventListener('click', () => travel(-1));
    $('redo').addEventListener('click', () => travel(1));
    $('save').addEventListener('click', save);

    let draggedType = null;

    root.querySelectorAll('[data-add]').forEach((button) => {
        button.addEventListener('click', () => addLayer(button.dataset.add));
        button.addEventListener('dragstart', (event) => {
            draggedType = button.dataset.add;
            event.dataTransfer.setData('text/plain', draggedType);
            event.dataTransfer.effectAllowed = 'copy';
        });
        button.addEventListener('dragend', () => {
            draggedType = null;
        });
    });

    sizer.addEventListener('dragover', (event) => {
        if (draggedType) {
            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
        }
    });
    sizer.addEventListener('drop', (event) => {
        if (!draggedType) {
            return;
        }

        event.preventDefault();
        const bounds = sizer.getBoundingClientRect();
        addLayer(draggedType, (event.clientX - bounds.left) / scale, (event.clientY - bounds.top) / scale);
    });

    window.addEventListener('resize', renderCanvas);
    window.addEventListener('beforeunload', (event) => {
        if (dirty) {
            event.preventDefault();
        }
    });

    toggleLinkUrl();
    updateHistoryButtons();
    setDevice('desktop');
})();
