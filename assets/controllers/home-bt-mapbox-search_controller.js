import { Controller } from '@hotwired/stimulus';

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = [
        'input',
        'results',

        'selectedValue',
        'selectedMapboxId',
        'selectedFeatureType',
        'selectedCountryName',
        'selectedCountryCode',
        'selectedRegionName',
        'selectedCityName',
        'selectedPostalCode',
        'selectedLatitude',
        'selectedLongitude',
        'selectedFullAddress',
        'selectedLocale',
        'selectedLocationJson',
    ];

    static values = {
        token: String,
        language: {
            type: String,
            default: 'fr',
        },
        /* true : le formulaire (champs cachés compris) est envoyé dès le clic sur une suggestion */
        submitOnSelect: {
            type: Boolean,
            default: false,
        },
    };

    connect() {
        this.timeout = null;
        this.abortController = null;
        this.selectedLocation = null;
        this.lastQuery = '';
        this.lastLocations = [];
        this.isResolvingSubmit = false;
        this.allowNextSubmit = false;

        this.handleClickOutside = this.handleClickOutside.bind(this);
        this.handleSubmit = this.handleSubmit.bind(this);

        // Entrée dans l'input et clic sur la loupe passent tous deux par l'événement submit
        this.element.addEventListener('submit', this.handleSubmit);

        // pointerdown (et non click) : sur iOS, un tap sur une zone non cliquable n'envoie pas de click au document
        document.addEventListener('pointerdown', this.handleClickOutside);

        /*
         * Champs cachés préremplis par le serveur (ex. barre de recherche
         * de la page résultats) : on les garde pour qu'ils repartent au submit.
         */
        if (!this.hasPrefilledLocation()) {
            this.clearHiddenFields();
        }
    }

    hasPrefilledLocation() {
        return Boolean(
            this.inputTarget.value.trim() &&
            this.hasSelectedValueTarget &&
            this.selectedValueTarget.value.trim()
        );
    }

    disconnect() {
        document.removeEventListener('pointerdown', this.handleClickOutside);
        this.element.removeEventListener('submit', this.handleSubmit);

        if (this.abortController) {
            this.abortController.abort();
        }

        clearTimeout(this.timeout);
    }

    search() {
        clearTimeout(this.timeout);

        const query = this.inputTarget.value.trim();

        if (query.length < 2) {
            this.clearResults();
            return;
        }

        this.timeout = setTimeout(() => {
            this.fetchResults(query);
        }, 350);
    }

    async fetchResults(query) {
        try {
            const locations = await this.fetchLocations(query);

            this.renderResults(locations, query);
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            console.error(error);
            this.clearResults();
        }
    }

    /*
     * Interroge Mapbox et renvoie les localisations exploitables
     * (même liste que celle affichée dans le menu déroulant).
     */
    async fetchLocations(query) {
        if (!this.tokenValue) {
            console.error('Token Mapbox manquant.');
            return [];
        }

        if (this.abortController) {
            this.abortController.abort();
        }

        this.abortController = new AbortController();

        const params = new URLSearchParams({
            access_token: this.tokenValue,
            autocomplete: 'true',
            language: this.languageValue || 'fr',
            limit: '10',
            types: 'country,place,locality,postcode',
        });

        const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodeURIComponent(query)}.json?${params.toString()}`;

        const response = await fetch(url, {
            signal: this.abortController.signal,
        });

        if (!response.ok) {
            throw new Error(`Erreur Mapbox : ${response.status}`);
        }

        const data = await response.json();

        return (data.features || [])
            .map((feature) => this.buildLocation(feature))
            .filter((location) => location.value);
    }

    renderResults(locations, query) {
        this.resultsTarget.innerHTML = '';
        this.lastQuery = query;
        this.lastLocations = locations;

        if (!locations.length) {
            this.clearResults();
            return;
        }

        locations.forEach((location) => {
            const item = document.createElement('li');

            item.classList.add('home-bt-search-bar__result');
            item.setAttribute('role', 'button');
            item.setAttribute('tabindex', '0');

            item.innerHTML = `
                <span class="home-bt-search-bar__result-title">
                    ${this.escapeHtml(location.value)}
                </span>

                <span class="home-bt-search-bar__result-subtitle">
                    ${this.escapeHtml(location.fullAddress)}
                </span>
            `;

            item.addEventListener('click', () => {
                this.selectLocation(location);
            });

            item.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    this.selectLocation(location);
                }
            });

            this.resultsTarget.appendChild(item);
        });

        this.resultsTarget.classList.add('is-active');
    }

    async selectLocation(location) {
        /*
         * Si l'utilisateur sélectionne une ville,
         * Mapbox ne donne pas toujours le code postal.
         *
         * Donc on tente une seconde requête reverse
         * depuis longitude/latitude pour récupérer un postcode.
         */
        if (
            !location.postalCode &&
            location.longitude &&
            location.latitude &&
            (location.featureType === 'place' || location.featureType === 'locality')
        ) {
            location.postalCode = await this.fetchPostcodeFromCoordinates(
                location.longitude,
                location.latitude
            );
        }

        this.selectedLocation = location;

        /*
         * Ce que l'utilisateur voit dans l'input.
         *
         * Ville sélectionnée      => Le Havre
         * Pays sélectionné       => France
         * Code postal sélectionné => 76600
         */
        this.inputTarget.value = location.value;

        /*
         * Ce qui est envoyé dans les champs cachés.
         */
        this.fillHiddenFields(location);

        this.clearResults();

        if (this.submitOnSelectValue) {
            this.element.requestSubmit();
        }
    }

    async fetchPostcodeFromCoordinates(longitude, latitude) {
        const params = new URLSearchParams({
            access_token: this.tokenValue,
            language: this.languageValue || 'fr',
            limit: '1',
            types: 'postcode',
        });

        const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${longitude},${latitude}.json?${params.toString()}`;

        try {
            const response = await fetch(url);

            if (!response.ok) {
                return '';
            }

            const data = await response.json();
            const feature = data.features?.[0];

            if (!feature) {
                return '';
            }

            return feature.text || '';
        } catch (error) {
            console.error(error);
            return '';
        }
    }

    fillHiddenFields(location) {
        this.setTargetValue('selectedValue', location.value);
        this.setTargetValue('selectedMapboxId', location.mapboxId);
        this.setTargetValue('selectedFeatureType', location.featureType);

        this.setTargetValue('selectedCountryName', location.countryName);
        this.setTargetValue('selectedCountryCode', location.countryCode);
        this.setTargetValue('selectedRegionName', location.regionName);
        this.setTargetValue('selectedCityName', location.cityName);
        this.setTargetValue('selectedPostalCode', location.postalCode);

        this.setTargetValue('selectedLatitude', location.latitude);
        this.setTargetValue('selectedLongitude', location.longitude);
        this.setTargetValue('selectedFullAddress', location.fullAddress);
        this.setTargetValue('selectedLocale', this.languageValue || 'fr');

        this.setTargetValue('selectedLocationJson', JSON.stringify(location));
    }

    clearHiddenFields() {
        this.setTargetValue('selectedValue', '');
        this.setTargetValue('selectedMapboxId', '');
        this.setTargetValue('selectedFeatureType', '');

        this.setTargetValue('selectedCountryName', '');
        this.setTargetValue('selectedCountryCode', '');
        this.setTargetValue('selectedRegionName', '');
        this.setTargetValue('selectedCityName', '');
        this.setTargetValue('selectedPostalCode', '');

        this.setTargetValue('selectedLatitude', '');
        this.setTargetValue('selectedLongitude', '');
        this.setTargetValue('selectedFullAddress', '');
        this.setTargetValue('selectedLocale', this.languageValue || 'fr');
        this.setTargetValue('selectedLocationJson', '');
    }

    setTargetValue(targetName, value) {
        const methodName = `has${this.upperFirst(targetName)}Target`;
        const propertyName = `${targetName}Target`;

        if (!this[methodName]) {
            return;
        }

        this[propertyName].value = value ?? '';
    }

    buildLocation(feature) {
        const context = feature.context || [];
        const featureType = this.resolveFeatureType(feature.place_type || []);
        const coordinates = feature.center || [];
        const featureText = feature.text || '';
        const fullAddress = feature.place_name || featureText;

        const country = this.findContext(context, 'country');
        const region = this.findContext(context, 'region');
        const place = this.findContext(context, 'place');
        const locality = this.findContext(context, 'locality');
        const postcode = this.findContext(context, 'postcode');

        let value = featureText;

        let countryName = country?.text || '';
        let countryCode = country?.short_code || '';
        let regionName = region?.text || '';
        let cityName = '';
        let postalCode = '';

        /*
         * Cas 1 : l'utilisateur sélectionne un pays.
         */
        if (featureType === 'country') {
            value = featureText;
            countryName = featureText;
            countryCode = feature.properties?.short_code || countryCode;
        }

        /*
         * Cas 2 : l'utilisateur sélectionne une ville.
         */
        if (featureType === 'place' || featureType === 'locality') {
            value = featureText;
            cityName = featureText;
            postalCode = postcode?.text || '';
        }

        /*
         * Cas 3 : l'utilisateur sélectionne un code postal.
         */
        if (featureType === 'postcode') {
            value = featureText;
            postalCode = featureText;
            cityName = place?.text || locality?.text || '';
        }

        /*
         * Sécurité :
         * si la ville existe dans le contexte mais pas dans le type principal.
         */
        if (!cityName) {
            cityName = place?.text || locality?.text || '';
        }

        /*
         * Sécurité :
         * si le pays est directement le résultat sélectionné.
         */
        if (!countryName && featureType === 'country') {
            countryName = featureText;
        }

        return {
            value: value,
            mapboxId: feature.id || '',
            featureType: featureType,

            countryName: countryName,
            countryCode: countryCode ? countryCode.toUpperCase() : '',
            regionName: regionName,
            cityName: cityName,
            postalCode: postalCode,

            latitude: coordinates[1] || '',
            longitude: coordinates[0] || '',
            fullAddress: fullAddress,
        };
    }

    /*
     * Mapbox peut fusionner plusieurs types sur un même résultat :
     *   Paris, Berlin        => ['region', 'place']           (ville-région)
     *   Monaco, Singapour    => ['country', 'place']          (ville-État)
     *   Vatican              => ['country', 'region', 'place']
     *
     * 1. pays d'abord : les villes-États restent des pays (leur contexte est vide,
     *    le pays ne serait pas renseigné si on les traitait comme des villes) ;
     * 2. puis ville : Paris / Berlin sont des villes, pas des régions ;
     * 3. sinon le premier type, comme avant (locality, postcode, région seule…).
     */
    resolveFeatureType(placeTypes) {
        if (placeTypes.includes('country')) {
            return 'country';
        }

        if (placeTypes.includes('place')) {
            return 'place';
        }

        return placeTypes[0] || '';
    }

    findContext(context, type) {
        return context.find((item) => {
            return item.id && item.id.startsWith(`${type}.`);
        });
    }

    clearResults() {
        this.resultsTarget.innerHTML = '';
        this.resultsTarget.classList.remove('is-active');
    }

    handleKeydown(event) {
        if (event.key === 'Escape') {
            this.clearResults();
        }
    }

    /*
     * Envoi du formulaire (Entrée dans l'input ou clic sur la loupe)
     * sans avoir cliqué sur une suggestion : on prend le 1er résultat
     * du menu déroulant (ex. "pari" => Paris) pour remplir les champs
     * cachés, puis on envoie le formulaire.
     */
    async handleSubmit(event) {
        if (this.allowNextSubmit) {
            this.allowNextSubmit = false;
            return;
        }

        const query = this.inputTarget.value.trim();

        // Une suggestion correspondant à l'input est déjà sélectionnée : envoi normal
        if (!query || this.isCurrentSelection(query)) {
            return;
        }

        event.preventDefault();

        if (this.isResolvingSubmit) {
            return;
        }

        this.isResolvingSubmit = true;
        clearTimeout(this.timeout);

        try {
            let locations = this.lastQuery === query ? this.lastLocations : null;

            if (!locations) {
                locations = query.length >= 2 ? await this.fetchLocations(query) : [];
            }

            if (locations.length) {
                await this.selectLocation(locations[0]);
            } else {
                this.clearHiddenFields();
                this.clearResults();
            }

            // selectLocation envoie déjà le formulaire quand submitOnSelect est actif
            if (!locations.length || !this.submitOnSelectValue) {
                this.submitForm();
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
                this.submitForm();
            }
        } finally {
            this.isResolvingSubmit = false;
        }
    }

    /*
     * Renvoie le formulaire sans repasser par la résolution du 1er résultat.
     */
    submitForm() {
        this.allowNextSubmit = true;
        this.element.requestSubmit();
    }

    isCurrentSelection(query) {
        return Boolean(
            this.hasSelectedValueTarget &&
            this.selectedValueTarget.value.trim() &&
            this.selectedValueTarget.value.trim() === query
        );
    }

    handleClickOutside(event) {
        if (!this.element.contains(event.target)) {
            this.clearResults();
        }
    }

    escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value || '';

        return div.innerHTML;
    }

    upperFirst(value) {
        return value.charAt(0).toUpperCase() + value.slice(1);
    }
}