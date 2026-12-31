(() => {
    const page = document.querySelector('.campus-page');
    const form = page.querySelector('.campus-switch');
    const mapElement = page.querySelector('#campus-map');
    const fallback = page.querySelector('#campus-map-fallback');
    const places = page.querySelectorAll('.campus-place[data-lat][data-lon]');
    const markers = new Map();
    let map;

    // Die Umschaltung funktioniert auch ohne Kartenkacheln.
    form.addEventListener('submit', event => {
        if (!event.submitter) return;
        event.preventDefault();
        const view = event.submitter.value;
        page.dataset.view = view;
        for (const button of form.querySelectorAll('button')) {
            button.setAttribute('aria-pressed', button.value === view);
        }
        const url = new URL(location.href);
        url.hash = '';
        if (view === 'events') url.searchParams.set('ansicht', view);
        else url.searchParams.delete('ansicht');
        history.replaceState(null, '', url);
        if (map) updateMap();
    });

    if (!window.L || !places.length) return;
    mapElement.hidden = false;
    fallback.hidden = true;
    map = L.map(mapElement, {scrollWheelZoom: false, zoomSnap: 0.25});
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap-Mitwirkende</a>'
    }).addTo(map);

    for (const place of places) {
        const lat = Number(place.dataset.lat);
        const lon = Number(place.dataset.lon);
        if (!Number.isFinite(lat) || !Number.isFinite(lon) || Math.abs(lat) > 90 || Math.abs(lon) > 180) continue;

        const name = document.createElement('span');
        name.textContent = place.querySelector('h2').textContent;
        const icon = L.divIcon({
            className: 'campus-label',
            html: name,
            iconSize: null,
            iconAnchor: [0, 0],
            popupAnchor: [0, -26]
        });
        const marker = L.marker([lat, lon], {icon, riseOnHover: true});
        marker.on('add', () => marker.getElement().setAttribute('aria-label', name.textContent));
        const popup = place.querySelector('template').content.firstElementChild.cloneNode(true);
        marker.bindPopup(popup, {maxHeight: 235, autoPanPadding: [20, 20]});
        markers.set(place.id, marker);

        const link = place.querySelector('.campus-photo');
        link.addEventListener('click', event => {
            if (!map || event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            history.replaceState(null, '', '#' + place.id);
            openLinkedPlace();
        });
    }

    // Benachbarte Namen wie Lerndock23 und Jugendcampus auseinanderziehen.
    function positionLabels() {
        const visible = [...markers.values()].filter(marker => map.hasLayer(marker));
        for (const marker of visible) {
            const label = marker.getElement();
            const point = map.latLngToLayerPoint(marker.getLatLng());
            label.style.removeProperty('--tip');
            label.classList.remove('label-left', 'label-right');
            for (const other of visible) {
                if (marker === other) continue;
                const near = map.latLngToLayerPoint(other.getLatLng());
                const gap = (label.offsetWidth + other.getElement().offsetWidth) / 2;
                if (Math.abs(point.y - near.y) < 33 && Math.abs(point.x - near.x) < gap + 5) {
                    label.classList.add(point.x < near.x ? 'label-left' : 'label-right');
                    break;
                }
            }
            // Am seitlichen Rand den Text verschieben, die Spitze bleibt am Ort.
            const x = map.latLngToContainerPoint(marker.getLatLng()).x;
            const margin = map.getSize().x - x;
            if (x < label.offsetWidth && label.classList.contains('label-left')) {
                label.style.setProperty('--tip', Math.max(8, x - 5) + 'px');
            } else if (margin < label.offsetWidth && label.classList.contains('label-right')) {
                label.style.setProperty('--tip', Math.min(label.offsetWidth - 8, label.offsetWidth - margin + 5) + 'px');
            }
        }
    }

    function updateMap() {
        map.closePopup();
        const bounds = L.latLngBounds([]);
        for (const [id, marker] of markers) {
            const campusOnly = document.getElementById(id).classList.contains('only-campus');
            if (page.dataset.view === 'events' && campusOnly) {
                marker.remove();
            } else {
                marker.addTo(map);
                bounds.extend(marker.getLatLng());
            }
        }
        if (!bounds.isValid()) {
            for (const marker of markers.values()) bounds.extend(marker.getLatLng());
        }
        if (bounds.isValid()) {
            // Auf kleinen Displays rechts Platz für die Namen am Campus-Rand lassen.
            const narrow = map.getSize().x < 430;
            const events = page.dataset.view === 'events';
            map.fitBounds(bounds, {
                paddingTopLeft: [narrow ? (events ? 46 : 16) : 78, 38],
                paddingBottomRight: [narrow ? (events ? 105 : 93) : 78, 38],
                maxZoom: 17,
                animate: false
            });
        }
        positionLabels();
    }

    function openLinkedPlace() {
        const marker = markers.get(location.hash.slice(1));
        if (!map || !marker || !map.hasLayer(marker)) return;
        mapElement.scrollIntoView({block: 'center'});
        map.panInside(marker.getLatLng(), {animate: false});
        marker.openPopup();
    }

    const timeout = window.setTimeout(() => {
        map.remove();
        map = null;
        mapElement.hidden = true;
        fallback.hidden = false;
    }, 8500);
    tiles.once('tileload', () => window.clearTimeout(timeout));
    updateMap();
    map.on('zoomend', positionLabels);
    map.on('resize', () => {
        if (!mapElement.querySelector('.leaflet-popup')) updateMap();
    });
    window.addEventListener('hashchange', openLinkedPlace);
    window.addEventListener('load', openLinkedPlace, {once: true});
})();
