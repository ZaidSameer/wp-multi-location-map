// Admin-specific JavaScript for the plugin
jQuery(function($) {
    if (typeof L === 'undefined') {
        return;
    }

    var $mapElement = $('#wplm-map-preview');
    var $locationsContainer = $('#wplm-locations-container');

    if (!$mapElement.length || !$locationsContainer.length) {
        return;
    }

    var tileConfig = window.wplmTileConfig || {};
    var providersLookup = tileConfig.providers || {};
    var fallbackDefinition = tileConfig.fallback || {
        url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        attribution: '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors'
    };
    var defaultProviderGlobal = tileConfig.defaultProvider || 'osm';
    var globalCustom = tileConfig.customGlobal || {};

    var nextIndex = parseInt($locationsContainer.data('next-index'), 10);
    var cssClassInput = $('#wplm-css-class');
    var popupRtlCheckbox = $('#wplm-popup-rtl');
    var widthInput = $('#wplm-width');
    var heightInput = $('#wplm-height');
    var languageSelect = $('#wplm-language');
    var providerSelect = $('#wplm-map-tile-provider');
    var customTileWrapper = $('.wplm-map-custom-tiles');
    var customTileUrlInput = $('#wplm-map-custom-tile-url');
    var customTileAttrInput = $('#wplm-map-custom-tile-attr');

    if (!isFinite(nextIndex) || nextIndex < 0) {
        nextIndex = $locationsContainer.find('.wplm-location').length;
    }

    var defaultLat = parseFloat($mapElement.data('center-lat'));
    var defaultLng = parseFloat($mapElement.data('center-lng'));
    var defaultZoom = parseFloat($mapElement.data('zoom'));

    if (!isFinite(defaultLat)) {
        defaultLat = 33.2769042;
    }

    if (!isFinite(defaultLng)) {
        defaultLng = 40.4144618;
    }

    if (!isFinite(defaultZoom) || defaultZoom < 1) {
        defaultZoom = 7;
    } else if (defaultZoom > 18) {
        defaultZoom = 18;
    }

    var initialLanguage = ($mapElement.data('language') || 'en').toString();
    var selectedProviderRaw = ($mapElement.data('providerSelected') || '').toString();
    var effectiveProviderRaw = ($mapElement.data('provider') || '').toString();
    var mapCustomUrlDefault = ($mapElement.data('customTileUrl') || '').toString();
    var mapCustomAttrDefault = ($mapElement.data('customTileAttr') || '').toString();

    if (providerSelect.length && selectedProviderRaw !== '') {
        providerSelect.val(selectedProviderRaw);
    }

    var map = L.map($mapElement[0]).setView([defaultLat, defaultLng], defaultZoom);
    var currentTiles;
    var currentTileSet;

    function sanitizeDimension(value, fallback) {
        if (typeof value !== 'string') {
            return fallback;
        }

        var trimmed = value.trim();

        if (!trimmed) {
            return fallback;
        }

        return trimmed;
    }

    function applyDimensions() {
        var width = sanitizeDimension(widthInput.val(), $mapElement.data('default-width') || '');
        var height = sanitizeDimension(heightInput.val(), $mapElement.data('default-height') || '400px');

        if (width) {
            $mapElement.css('width', width);
        } else {
            $mapElement.css('width', '');
        }

        if (height) {
            $mapElement.css('height', height);
        }

        setTimeout(function() {
            map.invalidateSize();
        }, 0);
    }

    if (widthInput.length || heightInput.length) {
        if (!$mapElement.data('default-width')) {
            $mapElement.data('default-width', widthInput.val() || '');
        }

        if (!$mapElement.data('default-height')) {
            $mapElement.data('default-height', heightInput.val() || '');
        }

        applyDimensions();

        widthInput.on('input change', applyDimensions);
        heightInput.on('input change', applyDimensions);
    }

    function toggleCustomTileFields() {
        if (!customTileWrapper.length || !providerSelect.length) {
            return;
        }

        customTileWrapper.toggle(providerSelect.val() === 'custom');
    }

    function getSelectedProvider() {
        var provider = providerSelect.length ? providerSelect.val() : '';

        if (!provider) {
            provider = defaultProviderGlobal;
        }

        if (!provider) {
            provider = 'osm';
        }

        return provider;
    }

    function getCustomTileValues() {
        var url = '';
        var attr = '';

        if (customTileUrlInput.length) {
            url = (customTileUrlInput.val() || '').trim();
        }

        if (!url) {
            url = mapCustomUrlDefault || '';
        }

        if (!url) {
            url = (globalCustom.url || '').trim();
        }

        if (customTileAttrInput.length) {
            attr = (customTileAttrInput.val() || '').trim();
        }

        if (!attr) {
            attr = mapCustomAttrDefault || '';
        }

        if (!attr) {
            attr = (globalCustom.attribution || '').trim();
        }

        return {
            url: url,
            attribution: attr
        };
    }

    function buildTileSet(provider) {
        var fallback = fallbackDefinition;
        var definitions = providersLookup[provider];

        if (provider === 'custom') {
            var customValues = getCustomTileValues();

            if (customValues.url) {
                var attribution = customValues.attribution || fallback.attribution;

                return {
                    en: {
                        url: customValues.url,
                        attribution: attribution
                    },
                    ar: {
                        url: customValues.url,
                        attribution: attribution
                    },
                    fallback: fallback
                };
            }

            provider = defaultProviderGlobal;
            definitions = providersLookup[provider];
        }

        if (!definitions) {
            definitions = providersLookup[defaultProviderGlobal] || providersLookup.osm || {};
        }

        return {
            en: definitions.en || fallback,
            ar: definitions.ar || definitions.en || fallback,
            fallback: fallback
        };
    }

    function getInitialProvider() {
        if (providerSelect.length && providerSelect.val()) {
            return getSelectedProvider();
        }

        if (effectiveProviderRaw) {
            return effectiveProviderRaw;
        }

        return defaultProviderGlobal;
    }

    currentTileSet = buildTileSet(getInitialProvider());

    var mapLanguage = initialLanguage;

    function applyTileLayer(language) {
        mapLanguage = language || 'en';

        var definition = currentTileSet[mapLanguage] || currentTileSet.en;
        var fallback = currentTileSet.fallback || fallbackDefinition;

        if (currentTiles) {
            map.removeLayer(currentTiles);
        }

        currentTiles = L.tileLayer(definition.url, {
            attribution: definition.attribution || fallback.attribution
        }).on('tileerror', function() {
            if (definition.url === fallback.url) {
                return;
            }

            map.removeLayer(this);
            currentTiles = L.tileLayer(fallback.url, {
                attribution: fallback.attribution
            }).addTo(map);
        }).addTo(map);
    }

    applyTileLayer(initialLanguage);

    if (languageSelect.length) {
        languageSelect.val(initialLanguage);
    }

    map.whenReady(function() {
        setTimeout(function() {
            map.invalidateSize();
        }, 0);
    });

    $(document).on('postbox-toggled', function() {
        setTimeout(function() {
            map.invalidateSize();
        }, 0);
    });

    if (providerSelect.length && selectedProviderRaw !== '') {
        providerSelect.val(selectedProviderRaw);
    }

    toggleCustomTileFields();

    if (providerSelect.length) {
        providerSelect.on('change', function() {
            toggleCustomTileFields();
            currentTileSet = buildTileSet(getSelectedProvider());
            applyTileLayer(mapLanguage);
        });
    }

    if (customTileUrlInput.length) {
        customTileUrlInput.on('input change', function() {
            if (providerSelect.length && providerSelect.val() === 'custom') {
                currentTileSet = buildTileSet('custom');
                applyTileLayer(mapLanguage);
            }
        });
    }

    if (customTileAttrInput.length) {
        customTileAttrInput.on('input change', function() {
            if (providerSelect.length && providerSelect.val() === 'custom') {
                currentTileSet = buildTileSet('custom');
                applyTileLayer(mapLanguage);
            }
        });
    }

    var markers = {};
    var appliedClasses = [];

    function isPopupRtl() {
        return popupRtlCheckbox.length && popupRtlCheckbox.is(':checked');
    }

    function syncContainerClasses() {
        appliedClasses.forEach(function(cls) {
            $mapElement.removeClass(cls);
        });

        if (!cssClassInput.length) {
            appliedClasses = [];
            return;
        }

        var newClasses = (cssClassInput.val() || '').trim().split(/\s+/).filter(Boolean);
        appliedClasses = newClasses;

        appliedClasses.forEach(function(cls) {
            $mapElement.addClass(cls);
        });
    }

    syncContainerClasses();

    if (cssClassInput.length) {
        cssClassInput.on('input change', function() {
            syncContainerClasses();
            map.invalidateSize();
        });
    }

    function escapeHtml(str) {
        return $('<div>').text(str || '').html();
    }

    function formatLatLng(latLng) {
        return {
            lat: parseFloat(latLng.lat.toFixed(6)),
            lng: parseFloat(latLng.lng.toFixed(6))
        };
    }

    function updateCenterFields() {
        var center = map.getCenter();
        var formatted = formatLatLng(center);
        $('#wplm-center').val(formatted.lat + ',' + formatted.lng);
        $('#wplm-zoom').val(map.getZoom());
    }

    map.on('moveend', updateCenterFields);
    map.on('zoomend', updateCenterFields);
    updateCenterFields();

    function updateMarkerPopup(locationId) {
        var marker = markers[locationId];

        if (!marker) {
            return;
        }

        var $location = findLocation(locationId);
        var name = $location.find('.wplm-location-name-input').val();
        var description = $location.find('.wplm-location-description-input').val();
        var content = '';

        if (name) {
            content += '<strong>' + escapeHtml(name) + '</strong>';
        }

        if (description) {
            if (content) {
                content += '<br />';
            }
            content += description;
        }

        if (content && isPopupRtl()) {
            content = '<div class="wplm-popup-rtl">' + content + '</div>';
        }

        var wasOpen = marker.isPopupOpen ? marker.isPopupOpen() : false;

        marker.bindPopup(content || '&#8203;');

        if (wasOpen) {
            setTimeout(function() {
                marker.openPopup();
            }, 0);
        }
    }

    function findLocation(locationId) {
        return $locationsContainer.find('.wplm-location').filter(function() {
            return String($(this).data('location-id')) === String(locationId);
        }).first();
    }

    function setMarkerPosition(locationId, lat, lng) {
        var marker = markers[locationId];

        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', function() {
                var latLng = marker.getLatLng();
                var formatted = formatLatLng(latLng);
                var $location = findLocation(locationId);

                $location.find('.wplm-location-lat-input').val(formatted.lat);
                $location.find('.wplm-location-lng-input').val(formatted.lng);
                updateMarkerPopup(locationId);
                updateCenterFields();
            });

            marker.on('click', function() {
                var $location = findLocation(locationId);
                if ($location.length) {
                    $location.addClass('wplm-location--active');
                    setTimeout(function() {
                        $location.removeClass('wplm-location--active');
                    }, 800);
                }
            });

            markers[locationId] = marker;
        }

        updateMarkerPopup(locationId);
    }

    function applyLatLngToMarker(locationId) {
        var $location = findLocation(locationId);
        var lat = parseFloat($location.find('.wplm-location-lat-input').val());
        var lng = parseFloat($location.find('.wplm-location-lng-input').val());

        if (!isFinite(lat) || !isFinite(lng)) {
            return;
        }

        $location.find('.wplm-location-lat-input').val(lat.toFixed(6));
        $location.find('.wplm-location-lng-input').val(lng.toFixed(6));
        setMarkerPosition(locationId, lat, lng);
    }

    function bindLocationEvents($location) {
        var locationId = $location.data('location-id');

        $location.on('input change', '.wplm-location-name-input, .wplm-location-description-input', function() {
            updateMarkerPopup(locationId);
        });

        $location.on('change blur', '.wplm-location-lat-input, .wplm-location-lng-input', function() {
            applyLatLngToMarker(locationId);
        });
    }

    function addLocation(lat, lng) {
        var template = $('#wplm-location-template').html();

        if (!template) {
            return null;
        }

        var index = nextIndex++;
        var markup = template.replace(/__INDEX__/g, index);
        var $newLocation = $(markup);

        $newLocation.attr('data-location-id', index);
        $newLocation.find('.wplm-location-lat-input').val(parseFloat(lat).toFixed(6));
        $newLocation.find('.wplm-location-lng-input').val(parseFloat(lng).toFixed(6));

        $locationsContainer.append($newLocation);
        $locationsContainer.data('next-index', nextIndex);

        bindLocationEvents($newLocation);
        setMarkerPosition(index, lat, lng);
        updateCenterFields();

        return $newLocation;
    }

    var bounds = L.latLngBounds([]);
    var hasMarkers = false;

    $locationsContainer.find('.wplm-location').each(function() {
        var $location = $(this);
        var locationId = $location.data('location-id');

        if (!isFinite(locationId)) {
            locationId = nextIndex++;
            $location.attr('data-location-id', locationId);
        }

        bindLocationEvents($location);

        var lat = parseFloat($location.find('.wplm-location-lat-input').val());
        var lng = parseFloat($location.find('.wplm-location-lng-input').val());

        if (isFinite(lat) && isFinite(lng)) {
            setMarkerPosition(locationId, lat, lng);
            bounds.extend([lat, lng]);
            hasMarkers = true;
        }
    });

    if (hasMarkers) {
        map.fitBounds(bounds, { padding: [40, 40] });
    }

    map.on('click', function(event) {
        var lat = event.latlng.lat;
        var lng = event.latlng.lng;
        var $location = addLocation(lat, lng);

        if ($location) {
            $location.find('.wplm-location-name-input').focus();
        }
    });

    $('#wplm-add-location').on('click', function() {
        var center = map.getCenter();
        var $location = addLocation(center.lat, center.lng);

        if ($location) {
            $location.find('.wplm-location-name-input').focus();
        }
    });

    $locationsContainer.on('click', '.wplm-remove-location', function() {
        var $location = $(this).closest('.wplm-location');
        var locationId = $location.data('location-id');

        if (markers[locationId]) {
            map.removeLayer(markers[locationId]);
            delete markers[locationId];
        }

        $location.remove();
    });

    if (popupRtlCheckbox.length) {
        popupRtlCheckbox.on('change', function() {
            Object.keys(markers).forEach(function(id) {
                updateMarkerPopup(id);
            });
        });
    }

    if (languageSelect.length) {
        languageSelect.on('change', function() {
            applyTileLayer($(this).val());
        });
    }
});
