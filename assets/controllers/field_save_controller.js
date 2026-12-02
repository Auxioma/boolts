import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = {
        url: String,
        csrf: String
    }

    async handle(event) {
        event.preventDefault();

        const button = event.currentTarget;
        const field = button.closest('.js-editable-field');

        if (!field) {
            return;
        }

        const value = field.querySelector('.js-field-value');
        const inputWrapper = field.querySelector('.js-field-input');

        const fieldName = button.dataset.fieldSaveFieldParam;
        const isOpeningHours = this.isOpeningHoursField(fieldName);
        const isLanguages = fieldName === 'langueParlers';

        const outputSelector = button.dataset.fieldSaveOutputParam;
        const output = outputSelector ? document.querySelector(outputSelector) : null;

        const isMultiple = button.dataset.fieldSaveMultipleParam === 'true';
        const isAppend = button.dataset.fieldSaveAppendParam === 'true';

        const inputSelector = button.dataset.fieldSaveInputParam;
        const input = inputSelector
            ? field.querySelector(inputSelector) ?? document.querySelector(inputSelector)
            : field.querySelector('input, textarea, select');

        const openingHoursContainer = field.querySelector('.opening-hours') ?? inputWrapper ?? field;

        const finalValue = isOpeningHours
            ? this.getOpeningHoursValue(openingHoursContainer)
            : isLanguages
                ? this.getSelectedLanguagesValue(input)
                : this.getFinalValue(field, input, isMultiple);

        const initialValue = field.dataset.initialValue ?? this.serializeValue(finalValue);
        const isEditing = field.dataset.editing === 'true';

        const errorMessage = field.querySelector('.js-field-error');

        if (!isEditing) {
            field.dataset.initialValue = this.serializeValue(finalValue);
            this.storeInitialWhatsApp(field, button, finalValue);

            if (input) {
                input.dataset.initialValue = this.serializeValue(finalValue);
            }

            if (!isAppend && value) {
                value.classList.add('d-none');
            }

            if (inputWrapper) {
                inputWrapper.classList.remove('d-none');
            }

            this.setButtonState(button, 'editing');

            field.dataset.editing = 'true';

            if (!isOpeningHours && input && typeof input.focus === 'function') {
                input.focus();
            }

            return;
        }

        const whatsAppValue = this.getWhatsAppValue(button, finalValue);

        if (
            this.serializeValue(finalValue) === initialValue
            && !this.hasWhatsAppChanged(field, whatsAppValue)
        ) {
            if (!isAppend && value) {
                value.classList.remove('d-none');
            }

            if (inputWrapper) {
                inputWrapper.classList.add('d-none');
            }

            this.setButtonState(button, 'closed');

            field.dataset.editing = 'false';

            return;
        }

        if (isOpeningHours && !this.hasAtLeastOneOpeningHour(openingHoursContainer)) {
            this.showFieldError(
                errorMessage,
                'Veuillez renseigner au moins un horaire.'
            );

            return;
        }

        const payload = {
            field: fieldName,
            value: finalValue,
            _token: this.csrfValue
        };

        if (whatsAppValue !== undefined) {
            payload.whatsApp = whatsAppValue;
        }

        try {
            button.disabled = true;

            const response = await fetch(this.urlValue, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json();

            if (!response.ok || data.success === false) {
                this.showFieldError(
                    errorMessage,
                    data.message || 'Une erreur est survenue.'
                );

                return;
            }

            if (data.success) {
                this.showSuccessMessage(
                    data.message || t('profile.api.saved')
                );

                window.dispatchEvent(new CustomEvent('profile:field-saved', {
                    detail: {
                        field: fieldName,
                        value: finalValue,
                        whatsApp: whatsAppValue,
                        publicProfileUrl: data.publicProfileUrl ?? null
                    }
                }));

                if (output && fieldName === 'langueParlers') {
                    this.renderLanguagesOutput(output, input);
                } else if (output) {
                    output.textContent = this.truncate(
                        this.formatOutput(finalValue, isMultiple, fieldName, input),
                        button.dataset.fieldSaveTruncateParam
                    );
                }

                if (!isAppend && value) {
                    value.classList.remove('d-none');
                }

                if (inputWrapper) {
                    inputWrapper.classList.add('d-none');
                }

                this.updateButtonHasValue(button, finalValue, fieldName);
                this.setButtonState(button, 'closed');

                field.dataset.editing = 'false';
                field.dataset.initialValue = this.serializeValue(finalValue);
                this.storeInitialWhatsApp(field, button, finalValue);

                if (input) {
                    input.dataset.initialValue = this.serializeValue(finalValue);
                }
            }

        } catch (e) {
            console.error(e);

            this.showFieldError(
                errorMessage,
                'Erreur de communication avec le serveur.'
            );

        } finally {
            button.disabled = false;
        }
    }

    connect() {
        this.element.querySelectorAll('.js-editable-field').forEach((field) => {
            const button = field.querySelector('.js-edit-button');

            if (!button) {
                return;
            }

            const fieldName = button.dataset.fieldSaveFieldParam;
            const isOpeningHours = this.isOpeningHoursField(fieldName);
            const isLanguages = fieldName === 'langueParlers';
            const isMultiple = button.dataset.fieldSaveMultipleParam === 'true';

            const inputSelector = button.dataset.fieldSaveInputParam;
            const input = inputSelector
                ? field.querySelector(inputSelector) ?? document.querySelector(inputSelector)
                : field.querySelector('input, textarea, select');

            const openingHoursContainer = field.querySelector('.opening-hours') ?? field;

            const inputs = isOpeningHours
                ? openingHoursContainer.querySelectorAll('input[type="time"], select.js-opening-time, .js-opening-toggle')
                : isLanguages && input
                    ? [input]
                    : isMultiple
                        ? field.querySelectorAll('input, textarea, select')
                        : [input];

            const initialValue = isOpeningHours
                ? this.getOpeningHoursValue(openingHoursContainer)
                : isLanguages
                    ? this.getSelectedLanguagesValue(input)
                    : this.getFinalValue(field, input, isMultiple);

            field.dataset.initialValue = this.serializeValue(initialValue);

            inputs.forEach((item) => {
                if (!item) {
                    return;
                }

                const refreshButtonState = () => {
                    if (field.dataset.editing !== 'true') {
                        return;
                    }

                    if (isOpeningHours) {
                        const currentValue = this.getOpeningHoursValue(openingHoursContainer);
                        const hasChanged = this.serializeValue(currentValue) !== field.dataset.initialValue;
                        const hasAtLeastOneHour = this.hasAtLeastOneOpeningHour(openingHoursContainer);

                        this.setButtonState(button, hasChanged && hasAtLeastOneHour ? 'save' : 'editing');

                        return;
                    }

                    const currentValue = isLanguages
                        ? this.getSelectedLanguagesValue(input)
                        : this.getFinalValue(field, input, isMultiple);

                    const hasChanged = this.serializeValue(currentValue) !== field.dataset.initialValue
                        || this.hasWhatsAppChanged(field, this.getWhatsAppValue(button, currentValue));

                    this.setButtonState(button, hasChanged ? 'save' : 'editing');
                };

                item.addEventListener('input', refreshButtonState);
                item.addEventListener('change', refreshButtonState);

                /*
                 * Numéro de téléphone + WhatsApp : activer / désactiver WhatsApp,
                 * cocher / décocher « même numéro » ou saisir un autre numéro
                 * WhatsApp doit aussi proposer « Enregistrer ».
                 * Différé d'un tour : le contrôleur whatsapp met d'abord à jour
                 * la case « même numéro » et le champ WhatsApp sur le même événement.
                 */
                this.whatsAppControls(button).forEach((control) => {
                    const deferredRefresh = () => setTimeout(refreshButtonState, 0);

                    control.addEventListener('input', deferredRefresh);
                    control.addEventListener('change', deferredRefresh);
                    control.addEventListener('countrychange', deferredRefresh);
                });
            });

            this.storeInitialWhatsApp(field, button, initialValue);
        });
    }

    /**
     * Interrupteur WhatsApp, case « même numéro » et champ WhatsApp liés au bouton.
     */
    whatsAppControls(button) {
        return [
            button.dataset.fieldSaveWhatsappSwitchParam,
            button.dataset.fieldSaveSameNumberParam,
            button.dataset.fieldSaveWhatsappInputParam,
        ]
            .filter(Boolean)
            .map((selector) => document.querySelector(selector))
            .filter(Boolean);
    }

    storeInitialWhatsApp(field, button, phoneValue) {
        const whatsAppValue = this.getWhatsAppValue(button, phoneValue);

        if (whatsAppValue === undefined) {
            delete field.dataset.initialWhatsApp;

            return;
        }

        field.dataset.initialWhatsApp = this.serializeValue(whatsAppValue);
    }

    hasWhatsAppChanged(field, whatsAppValue) {
        if (whatsAppValue === undefined || field.dataset.initialWhatsApp === undefined) {
            return false;
        }

        return this.serializeValue(whatsAppValue) !== field.dataset.initialWhatsApp;
    }

    getSelectedLanguagesValue(input) {
        if (!input || input.tagName !== 'SELECT') {
            return [];
        }

        return Array.from(input.selectedOptions).map((option) => option.value);
    }

    getSelectedLanguagesLabels(input) {
        if (!input || input.tagName !== 'SELECT') {
            return [];
        }

        return Array.from(input.selectedOptions).map((option) => option.textContent.trim());
    }

    isOpeningHoursField(fieldName) {
        return fieldName === 'openingHours'
            || fieldName === 'horaireOuvertures'
            || fieldName === 'horaireOuverture';
    }

    hasAtLeastOneOpeningHour(container) {
        return Array.from(container.querySelectorAll('input[type="time"], select.js-opening-time'))
            .some((input) => input.value.trim() !== '');
    }

    getOpeningHoursValue(container) {
        const days = [
            'lundi',
            'mardi',
            'mercredi',
            'jeudi',
            'vendredi',
            'samedi',
            'dimanche',
        ];

        const values = {};

        container.querySelectorAll('[data-opening-hours-day]').forEach((dayElement, index) => {
            const day = days[index];

            if (!day) {
                return;
            }

            const toggle = dayElement.querySelector('.js-opening-toggle');
            const timeInputs = dayElement.querySelectorAll('input[type="time"], select.js-opening-time');

            values[day] = {
                jour: day,
                isOpen: toggle && toggle.checked ? '1' : '0',
                ouvertureMatin: timeInputs[0]?.value ?? '',
                fermetureMatin: timeInputs[1]?.value ?? '',
                ouvertureApresMidi: timeInputs[2]?.value ?? '',
                fermetureApresMidi: timeInputs[3]?.value ?? '',
            };
        });

        return values;
    }

    formatOpeningHoursOutput(value) {
        const labels = {
            lundi: t('common.days.monday'),
            mardi: t('common.days.tuesday'),
            mercredi: t('common.days.wednesday'),
            jeudi: t('common.days.thursday'),
            vendredi: t('common.days.friday'),
            samedi: t('common.days.saturday'),
            dimanche: t('common.days.sunday'),
        };

        const days = Object.keys(labels);

        // Valeur affichée pour chaque jour, dans l'ordre de la semaine
        const dayValues = days.map((day) => {
            const hours = value[day];

            if (!hours || hours.isOpen !== '1') {
                return t('common.hours.closed_lower');
            }

            const slots = [];

            if (hours.ouvertureMatin || hours.fermetureMatin) {
                slots.push(`${hours.ouvertureMatin || '--:--'}–${hours.fermetureMatin || '--:--'}`);
            }

            if (hours.ouvertureApresMidi || hours.fermetureApresMidi) {
                slots.push(`${hours.ouvertureApresMidi || '--:--'}–${hours.fermetureApresMidi || '--:--'}`);
            }

            return slots.length > 0 ? slots.join(' / ') : t('common.hours.open_lower');
        });

        if (dayValues.every((dayValue) => dayValue === t('common.hours.closed_lower'))) {
            return t('js.hours.all_closed');
        }

        // Regroupe les jours ayant exactement les mêmes horaires :
        // plages consécutives (3 jours ou plus) en « Lundi–Samedi », sinon listés
        const lines = [];
        const seen = new Set();

        dayValues.forEach((dayValue) => {
            if (seen.has(dayValue)) {
                return;
            }

            seen.add(dayValue);

            const items = [];
            let runStart = null;

            dayValues.forEach((current, index) => {
                if (current !== dayValue) {
                    return;
                }

                if (runStart === null) {
                    runStart = index;
                }

                if (index === days.length - 1 || dayValues[index + 1] !== dayValue) {
                    if (index - runStart >= 2) {
                        items.push(`${labels[days[runStart]]}–${labels[days[index]]}`);
                    } else {
                        for (let k = runStart; k <= index; k++) {
                            items.push(labels[days[k]]);
                        }
                    }

                    runStart = null;
                }
            });

            const dayLabel = items.length > 1
                ? `${items.slice(0, -1).join(', ')} ${t('common.and')} ${items[items.length - 1]}`
                : items[0];

            lines.push(`${dayLabel} : ${dayValue}`);
        });

        return lines.join('\n');
    }

    showSuccessMessage(message) {
        const successMessage = document.querySelector('.js-success-message');

        if (!successMessage) {
            return;
        }

        successMessage.textContent = message;
        successMessage.classList.remove('d-none');

        clearTimeout(successMessage.hideTimeout);

        successMessage.hideTimeout = setTimeout(() => {
            successMessage.classList.add('d-none');
            successMessage.textContent = '';
        }, 3000);
    }

    showFieldError(errorMessage, message) {
        if (!errorMessage) {
            return;
        }

        errorMessage.textContent = message;
        errorMessage.classList.remove('d-none');

        clearTimeout(errorMessage.hideTimeout);

        errorMessage.hideTimeout = setTimeout(() => {
            errorMessage.classList.add('d-none');
            errorMessage.textContent = '';
        }, 3000);
    }

    getWhatsAppValue(button, phoneValue) {
        const whatsappSwitchSelector = button.dataset.fieldSaveWhatsappSwitchParam;
        const sameNumberSelector = button.dataset.fieldSaveSameNumberParam;
        const whatsappInputSelector = button.dataset.fieldSaveWhatsappInputParam;

        if (!whatsappSwitchSelector) {
            return undefined;
        }

        const whatsappSwitch = document.querySelector(whatsappSwitchSelector);
        const sameNumber = document.querySelector(sameNumberSelector);
        const whatsappInput = document.querySelector(whatsappInputSelector);

        if (!whatsappSwitch || !whatsappSwitch.checked) {
            return null;
        }

        if (sameNumber && sameNumber.checked) {
            return phoneValue || null;
        }

        if (whatsappInput) {
            // Champ vidé par le contrôleur whatsapp : fullPhoneValue peut encore contenir l'ancien numéro.
            if (whatsappInput.value.trim() === '') {
                return null;
            }

            const whatsAppValue = whatsappInput.dataset.fullPhoneValue ?? whatsappInput.value;

            return whatsAppValue || null;
        }

        return null;
    }

    setButtonState(button, state) {
        if (button.classList.contains('js-btn-pen') || button.classList.contains('js-btn-save')) {
            return;
        }

        const labels = {
            editing: 'Annuler',
            closed: this.getClosedButtonLabel(button),
            save: 'Enregistrer'
        };

        button.dataset.fieldSaveState = state;
        button.textContent = labels[state];
    }

    getClosedButtonLabel(button) {
        if (!Object.prototype.hasOwnProperty.call(button.dataset, 'fieldSaveHasValueParam')) {
            return t('settings.edit');
        }

        return button.dataset.fieldSaveHasValueParam === 'true'
            ? t('settings.edit')
            : t('settings.define');
    }

    updateButtonHasValue(button, value, fieldName) {
        if (!Object.prototype.hasOwnProperty.call(button.dataset, 'fieldSaveHasValueParam')) {
            return;
        }

        button.dataset.fieldSaveHasValueParam = this.hasMeaningfulValue(value, fieldName)
            ? 'true'
            : 'false';
    }

    hasMeaningfulValue(value, fieldName = null) {
        if (this.isOpeningHoursField(fieldName)) {
            return this.hasOpeningHoursValue(value);
        }

        if (Array.isArray(value)) {
            return value.some((item) => this.hasMeaningfulValue(item));
        }

        if (value && typeof value === 'object') {
            return Object.values(value).some((item) => this.hasMeaningfulValue(item));
        }

        return String(value ?? '').trim() !== '';
    }

    hasOpeningHoursValue(value) {
        if (!value || typeof value !== 'object') {
            return false;
        }

        return Object.values(value).some((hours) => {
            if (!hours || typeof hours !== 'object') {
                return false;
            }

            return [
                hours.ouvertureMatin,
                hours.fermetureMatin,
                hours.ouvertureApresMidi,
                hours.fermetureApresMidi
            ].some((hour) => String(hour ?? '').trim() !== '');
        });
    }

    getFinalValue(field, input, isMultiple) {
        if (isMultiple) {
            const values = {};

            field.querySelectorAll('input, textarea, select').forEach((item) => {
                const name = item.dataset.name || item.name;

                if (item.tagName === 'SELECT' && item.multiple) {
                    values[name] = Array.from(item.selectedOptions).map((option) => option.value);
                    return;
                }

                values[name] = item.dataset.fullPhoneValue ?? item.value;
            });

            return values;
        }

        if (!input) {
            return '';
        }

        if (input.tagName === 'SELECT' && input.multiple) {
            return Array.from(input.selectedOptions).map((option) => option.value);
        }

        return input.dataset.fullPhoneValue ?? input.value;
    }

    // Même rendu que le filtre Twig u.truncate(length, '...').
    truncate(text, length) {
        const max = Number(length);

        if (!max || text.length <= max) {
            return text;
        }

        return `${text.slice(0, max - 3)}...`;
    }

    serializeValue(value) {
        return typeof value === 'object'
            ? JSON.stringify(value)
            : String(value ?? '');
    }

    // Une <span> par langue pour espacer les libellés (gap CSS sur .agency-languages-value).
    renderLanguagesOutput(output, input) {
        const labels = this.getSelectedLanguagesLabels(input);

        if (labels.length === 0) {
            output.textContent = t('js.profile.languages_empty');

            return;
        }

        output.replaceChildren(...labels.map((label, index) => {
            const span = document.createElement('span');

            span.textContent = index < labels.length - 1 ? `${label},` : label;

            return span;
        }));
    }

    formatOutput(value, isMultiple, fieldName = null, input = null) {
        if (fieldName === 'langueParlers') {
            const labels = this.getSelectedLanguagesLabels(input);

            return labels.length > 0
                ? labels.join(', ')
                : t('js.profile.languages_empty');
        }

        if (this.isOpeningHoursField(fieldName)) {
            return this.formatOpeningHoursOutput(value);
        }

        if (!isMultiple) {
            // Pour un <select> simple, la valeur envoyée au serveur est l'ID de
            // l'option ; on affiche en revanche son libellé pour éviter que l'ID
            // brut reste visible en attendant un rechargement de la page.
            if (input && input.tagName === 'SELECT' && !input.multiple) {
                const selectedOption = input.selectedOptions[0];
                const label = selectedOption && selectedOption.value !== ''
                    ? selectedOption.textContent.trim()
                    : '';

                return label !== '' ? label : '***';
            }

            return value || '***';
        }

        if (value.adresse || value.codePostal || value.ville || value.pays) {
            return [
                value.adresse || '',
                value.adresseComplement || '',
                `${value.codePostal || ''} ${value.ville || ''}`.trim(),
                value.pays || ''
            ].filter(Boolean).join(', ') || '***';
        }

        if (value.adresseContact || value.codePostalContact || value.villeContact || value.paysContact) {
            return [
                value.adresseContact || '',
                `${value.codePostalContact || ''} ${value.villeContact || ''}`.trim(),
                value.paysContact || ''
            ].filter(Boolean).join(', ') || '***';
        }

        return '***';
    }
}
