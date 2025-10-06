// Public-facing JavaScript for the plugin
jQuery(function($) {
    if (typeof L === 'undefined') {
        return;
    }

    var defaults = window.wpMultiLocationMapDefaults || {};
    var defaultCenter = defaults.defaultCenter || {};
    var fallbackLat = parseFloat(defaultCenter.lat);
    var fallbackLng = parseFloat(defaultCenter.lng);
    var fallbackZoom = parseFloat(defaults.defaultZoom);

    if (!isFinite(fallbackLat)) {
        fallbackLat = 33.2769042;
    }

    if (!isFinite(fallbackLng)) {
        fallbackLng = 40.4144618;
    }

    if (!isFinite(fallbackZoom) || fallbackZoom < 1) {
        fallbackZoom = 7;
    } else if (fallbackZoom > 18) {
        fallbackZoom = 18;
    }

    var containers = document.querySelectorAll('.wp-multi-location-map');

    if (!containers.length) {
        return;
    }

    Array.prototype.forEach.call(containers, function(container) {
        if (container.dataset.mapInitialized) {
            return;
        }

        var mapDataRaw = container.getAttribute('data-map');
        var mapData = {};

        var tileSets = {
            en: {
                url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                attribution: '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors'
            },
            ar: {
                url: 'https://{s}.tile.openstreetmap.fr/ar/{z}/{x}/{y}.png',
                attribution: '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors'
            },
            fallback: {
                url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                attribution: '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors'
            }
        };

        if (mapDataRaw) {
            try {
                mapData = JSON.parse(mapDataRaw);
            } catch (error) {
                mapData = {};
            }
        }

        var showPopups = !!mapData.showPopups;
        var widthValue = mapData.width;
        var heightValue = mapData.height;
        var popupRtl = !!mapData.popupRtl;
        var cssClass = typeof mapData.cssClass === 'string' ? mapData.cssClass : '';
        var language = typeof mapData.language === 'string' ? mapData.language : 'en';

        if (cssClass) {
            cssClass.split(/\s+/).forEach(function(className) {
                if (className) {
                    container.classList.add(className);
                }
            });
        }

        if (typeof widthValue === 'string' && widthValue.trim()) {
            container.style.width = widthValue;
        }

        if (typeof heightValue === 'string' && heightValue.trim()) {
            container.style.height = heightValue;
        }

        var center = mapData.center || {};
        var lat = parseFloat(center.lat);
        var lng = parseFloat(center.lng);
        var zoom = parseFloat(mapData.zoom);

        if (!isFinite(lat)) {
            lat = fallbackLat;
        }

        if (!isFinite(lng)) {
            lng = fallbackLng;
        }

        if (!isFinite(zoom)) {
            zoom = fallbackZoom;
        } else if (zoom < 1) {
            zoom = 1;
        } else if (zoom > 18) {
            zoom = 18;
        }

        var mapOptions = {};

        if (showPopups) {
            mapOptions.closePopupOnClick = false;
        }

        var map = L.map(container, mapOptions);
        var tileDefinition = mapData.tile || tileSets[language] || tileSets.en;
        var fallbackTile = mapData.fallbackTile || tileSets.fallback || tileSets.en;

        if (!tileDefinition || !tileDefinition.url) {
            tileDefinition = tileSets.fallback || tileSets.en;
        }

        if (!fallbackTile || !fallbackTile.url) {
            fallbackTile = tileSets.fallback || tileSets.en;
        }

        L.tileLayer(tileDefinition.url, {
            attribution: tileDefinition.attribution
        }).on('tileerror', function() {
            if (tileDefinition.url === fallbackTile.url) {
                return;
            }

            map.removeLayer(this);
            L.tileLayer(fallbackTile.url, {
                attribution: fallbackTile.attribution
            }).addTo(map);
        }).addTo(map);

        var boundsPoints = [];
        var markers = [];

        (mapData.locations || []).forEach(function(location) {
            if (!location) {
                return;
            }

            var markerLat = parseFloat(location.lat);
            var markerLng = parseFloat(location.lng);

            if (!isFinite(markerLat) || !isFinite(markerLng)) {
                return;
            }

            var marker = L.marker([markerLat, markerLng]).addTo(map);
            boundsPoints.push([markerLat, markerLng]);
            markers.push({ marker: marker, data: location });
        });

        if (boundsPoints.length) {
            map.fitBounds(L.latLngBounds(boundsPoints), {
                padding: [50, 50]
            });
        } else {
            map.setView([lat, lng], zoom);
        }

        var popupOptions = showPopups ? {
            autoClose: false,
            closeOnClick: false,
            closeButton: false
        } : null;

        markers.forEach(function(item) {
            var location = item.data;
            var marker = item.marker;
            var parts = [];

            if (location.name) {
                parts.push('<strong>' + location.name + '</strong>');
            }

            if (location.description) {
                parts.push(location.description);
            }

            if (parts.length) {
                var content = parts.join('<br />');

                if (popupRtl) {
                    content = '<div class="wplm-popup-rtl">' + content + '</div>';
                }

                if (popupOptions) {
                    marker.bindPopup(content, popupOptions);
                } else {
                    marker.bindPopup(content);
                }

                if (showPopups) {
                    marker.openPopup();
                }
            }
        });

        container.dataset.mapInitialized = '1';
    });
});
