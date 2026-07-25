// Benin's approximate geographic center — used when no coordinates are set yet, so the map opens
// on the country instead of the Gulf of Guinea (0, 0).
const BENIN_CENTER = [9.3077, 2.3158];
const BENIN_DEFAULT_ZOOM = 7;
const PINNED_ZOOM = 15;

window.renderLocationMap = async function (el, { latitude, longitude, onMove }) {
    const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);

    // Leaflet's default marker images are referenced as relative paths in its CSS, which breaks
    // once bundled by Vite — importing them explicitly and pointing the default icon at the
    // resolved URLs is the standard fix.
    const iconRetinaUrl = (await import('leaflet/dist/images/marker-icon-2x.png')).default;
    const iconUrl = (await import('leaflet/dist/images/marker-icon.png')).default;
    const shadowUrl = (await import('leaflet/dist/images/marker-shadow.png')).default;
    L.Icon.Default.mergeOptions({ iconRetinaUrl, iconUrl, shadowUrl });

    const hasPosition = typeof latitude === 'number' && typeof longitude === 'number';
    const start = hasPosition ? [latitude, longitude] : BENIN_CENTER;

    const map = L.map(el).setView(start, hasPosition ? PINNED_ZOOM : BENIN_DEFAULT_ZOOM);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    let marker = null;

    function attachMarker(latlng) {
        marker = L.marker(latlng, { draggable: true }).addTo(map);
        marker.on('dragend', () => onMove(marker.getLatLng().lat, marker.getLatLng().lng));
    }

    if (hasPosition) {
        attachMarker(start);
    }

    map.on('click', (event) => {
        if (marker) {
            marker.setLatLng(event.latlng);
        } else {
            attachMarker(event.latlng);
        }

        onMove(event.latlng.lat, event.latlng.lng);
    });

    // Leaflet caches its container's pixel size and never re-measures on its own. Anything that
    // changes that size afterwards — the modal's open transition still running at first paint, a
    // Livewire re-render after picking a département/commune/etc., clicking the map itself (which
    // calls $wire.set() and triggers exactly such a re-render) — leaves Leaflet holding stale tile
    // bounds, which renders as a single misplaced tile floating in an otherwise blank container.
    // A ResizeObserver reacts to every one of those, not just the first paint, and fires once
    // immediately on observe() too, so it also covers the initial measurement.
    const resizeObserver = new ResizeObserver(() => map.invalidateSize());
    resizeObserver.observe(el);

    return {
        // Called when the latitude/longitude number inputs are edited directly, so the pin
        // follows manual typing the same way it follows a map click.
        setPosition(lat, lng) {
            if (typeof lat !== 'number' || typeof lng !== 'number' || Number.isNaN(lat) || Number.isNaN(lng)) {
                return;
            }

            const latlng = [lat, lng];

            if (marker) {
                marker.setLatLng(latlng);
            } else {
                attachMarker(latlng);
            }

            map.setView(latlng, Math.max(map.getZoom(), PINNED_ZOOM));
        },
        invalidateSize() {
            map.invalidateSize();
        },
    };
};
