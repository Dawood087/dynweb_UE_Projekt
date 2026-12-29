(() => {
    const mapElement = document.querySelector('#campus-map');
    const fallback = document.querySelector('#campus-map-fallback');
    const rows = [...document.querySelectorAll('#campus-places [data-lat][data-lon]')];
    if (!mapElement || !fallback || !window.L || rows.length === 0) return;

    const locations = rows.map(row => ({
        row,
        lat: Number(row.dataset.lat),
        lon: Number(row.dataset.lon),
        title: row.querySelector('[data-place-title]').textContent.trim(),
        number: row.querySelector('[data-place-number]').textContent.trim(),
        showButton: row.querySelector('[data-show-place]')
    })).filter(({lat, lon}) => Number.isFinite(lat) && Number.isFinite(lon)
        && Math.abs(lat) <= 90 && Math.abs(lon) <= 180);
    if (locations.length === 0) return;

    mapElement.hidden = false;
    fallback.hidden = true;

    const map = L.map(mapElement, {scrollWheelZoom: false});
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap-Mitwirkende</a>'
    }).addTo(map);
    const bounds = L.latLngBounds(locations.map(({lat, lon}) => [lat, lon]));
    const fitCampus = () => map.fitBounds(bounds, {padding: [28, 28], maxZoom: 17});
    fitCampus();

    for (const location of locations) {
        const {row, lat, lon, title, number, showButton} = location;
        const dot = document.createElement('span');
        dot.className = 'campus-map-dot';
        dot.textContent = number;
        const icon = L.divIcon({
            className: 'campus-map-marker',
            html: dot,
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -14]
        });
        const popup = document.createElement('div');
        popup.className = 'campus-map-popup';
        const heading = document.createElement('strong');
        heading.className = 'd-block mb-1';
        heading.textContent = title;
        popup.append(heading);
        for (const selector of ['[data-place-feed]', '[data-place-google]']) {
            const link = row.querySelector(selector);
            if (!link) continue;
            const popupLink = link.cloneNode(true);
            popupLink.classList.add('d-block');
            popup.append(popupLink);
        }

        const marker = L.marker([lat, lon], {icon, title, alt: title}).addTo(map);
        marker.getElement()?.setAttribute('aria-label', title);
        marker.bindPopup(popup);
        location.open = () => {
            map.panInside([lat, lon]);
            marker.openPopup();
        };
        showButton.hidden = false;
        showButton.addEventListener('click', () => {
            mapElement.scrollIntoView({block: 'nearest'});
            const hash = '#' + row.id;
            if (window.location.hash !== hash) history.replaceState(null, '', hash);
            location.open();
        });
    }

    let tilesVisible = false;
    function openLinkedPlace() {
        locations.find(({row}) => '#' + row.id === window.location.hash)?.open();
    }
    tiles.on('tileload', () => { tilesVisible = true; });
    window.addEventListener('hashchange', openLinkedPlace);
    openLinkedPlace();

    window.setTimeout(() => {
        if (tilesVisible) return;
        for (const {showButton} of locations) showButton.hidden = true;
        window.removeEventListener('hashchange', openLinkedPlace);
        map.remove();
        mapElement.hidden = true;
        fallback.hidden = false;
    }, 8500);
})();
