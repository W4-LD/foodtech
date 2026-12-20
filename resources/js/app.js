import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import L from 'leaflet';

window.L = L;

// ---- Real-time (Laravel Reverb). Without these env vars pages fall back to polling.
if (import.meta.env.VITE_REVERB_APP_KEY) {
    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}

const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

const pin = (kind, label = '') => L.divIcon({
    className: '',
    html: `<div class="ft-pin ft-pin-${kind}">${label}</div>`,
    iconSize: kind === 'driver' ? [38, 38] : [34, 34],
    iconAnchor: kind === 'driver' ? [19, 19] : [17, 17],
});

const baseMap = (el, center, zoom = 13) => {
    const map = L.map(el, { scrollWheelZoom: false }).setView(center, zoom);
    L.tileLayer(TILE_URL, { maxZoom: 19, attribution: TILE_ATTR }).addTo(map);
    return map;
};

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

// Translated strings for scripts, provided by the layout (window.FT_I18N).
const t = (key, vars = {}) => Object.entries(vars).reduce((s, [k, v]) => s.replace(`:${k}`, v), (window.FT_I18N?.strings || {})[key] ?? key);

/** Ray-casting test: is [lat, lng] inside the polygon of [lat, lng] points? */
const pointInPolygon = (lat, lng, poly) => {
    let inside = false;
    for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) {
        const [yi, xi] = poly[i], [yj, xj] = poly[j];
        if ((yi > lat) !== (yj > lat) && lng < ((xj - xi) * (lat - yi)) / (yj - yi || 1e-12) + xi) inside = !inside;
    }
    return inside;
};

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /**
     * Delivery pin picker bound to two Livewire properties. The pin can only
     * be placed inside the delivery zone (Tangier); the server checks it too.
     */
    Alpine.data('mapPicker', ({ lat, lng, center, zone }) => ({
        map: null, marker: null, locating: false, geoError: null, last: null,
        init() {
            const start = lat && lng ? [lat, lng] : center;
            this.map = baseMap(this.$refs.map, start, lat ? 16 : 12);
            if (zone?.polygon?.length) {
                L.polygon(zone.polygon, { color: '#1d513c', weight: 2, dashArray: '6 6', fillColor: '#d6f26b', fillOpacity: 0.08, interactive: false }).addTo(this.map);
                const b = L.latLngBounds(zone.bounds);
                this.map.setMaxBounds(b.pad(0.25));
                this.map.setMinZoom(11);
                if (!lat) this.map.fitBounds(b);
            }
            if (lat && lng) this.place(lat, lng, false);
            this.map.on('click', (e) => this.place(e.latlng.lat, e.latlng.lng));
            setTimeout(() => this.map.invalidateSize(), 200);
        },
        inZone(la, ln) { return !zone?.polygon?.length || pointInPolygon(la, ln, zone.polygon); },
        place(la, ln, pan = true) {
            if (!this.inZone(la, ln)) {
                this.geoError = zone.error;
                if (this.marker && this.last) this.marker.setLatLng(this.last);
                return;
            }
            this.geoError = null;
            this.last = [la, ln];
            if (!this.marker) {
                this.marker = L.marker([la, ln], { icon: pin('home', '⌂'), draggable: true }).addTo(this.map);
                this.marker.on('dragend', () => { const p = this.marker.getLatLng(); this.place(p.lat, p.lng, false); });
            } else this.marker.setLatLng([la, ln]);
            if (pan) this.map.setView([la, ln], Math.max(this.map.getZoom(), 16));
            this.sync(la, ln);
        },
        sync(la, ln) {
            this.$wire.set('lat', Number(la.toFixed(7)), false);
            this.$wire.set('lng', Number(ln.toFixed(7)), false);
        },
        locate() {
            if (!navigator.geolocation) { this.geoError = t('geo_unavailable'); return; }
            this.locating = true; this.geoError = null;
            navigator.geolocation.getCurrentPosition(
                (p) => { this.locating = false; this.place(p.coords.latitude, p.coords.longitude); },
                () => { this.locating = false; this.geoError = t('geo_failed'); },
                { enableHighAccuracy: true, timeout: 10000 },
            );
        },
    }));

    /**
     * Customer tracking map: destination + the driver's REAL last GPS point.
     * Live via Echo (DriverLocationUpdated); otherwise polls the JSON endpoint.
     */
    Alpine.data('trackingMap', ({ dest, driver, channel, pollUrl, staleAfter }) => ({
        map: null, driverMarker: null, route: null, info: driver, now: Date.now(), timer: null, ticker: null,
        init() {
            const center = driver ? [driver.lat, driver.lng] : (dest ? [dest.lat, dest.lng] : [35.7673, -5.8000]);
            this.map = baseMap(this.$refs.map, center, 14);
            if (dest) L.marker([dest.lat, dest.lng], { icon: pin('home', '⌂') }).addTo(this.map).bindTooltip(t('delivery_address'));
            if (driver) this.update(driver, false);
            if (window.Echo && channel) {
                window.Echo.channel(channel).listen('.DriverLocationUpdated', (e) => this.update(e));
            }
            if (pollUrl) this.timer = setInterval(() => this.poll(), window.Echo ? 30000 : 8000);
            this.ticker = setInterval(() => (this.now = Date.now()), 5000);
            setTimeout(() => this.map.invalidateSize(), 200);
        },
        destroy() { clearInterval(this.timer); clearInterval(this.ticker); if (window.Echo && channel) window.Echo.leaveChannel(channel); },
        async poll() {
            try {
                const r = await fetch(pollUrl, { headers: { Accept: 'application/json' } });
                if (!r.ok) return;
                const j = await r.json();
                if (j.driver) this.update(j.driver, false);
                if (j.status && j.status !== this.$wire.status) this.$wire.$refresh();
            } catch (_) { /* offline: try again next tick */ }
        },
        update(d, animate = true) {
            if (!d || d.lat == null) return;
            this.info = d;
            const ll = [d.lat, d.lng];
            if (!this.driverMarker) this.driverMarker = L.marker(ll, { icon: pin('driver', '🛵'), zIndexOffset: 1000 }).addTo(this.map);
            else this.driverMarker.setLatLng(ll);
            if (dest) {
                const pts = [ll, [dest.lat, dest.lng]];
                if (!this.route) this.route = L.polyline(pts, { color: '#1d513c', weight: 4, dashArray: '6 8', opacity: .8 }).addTo(this.map);
                else this.route.setLatLngs(pts);
                if (!animate) this.map.fitBounds(L.latLngBounds(pts).pad(0.3), { maxZoom: 16 });
            } else if (animate) this.map.panTo(ll);
        },
        get ageSeconds() { return this.info?.recorded_at ? Math.max(0, Math.round((this.now - new Date(this.info.recorded_at).getTime()) / 1000)) : null; },
        get stale() { return this.ageSeconds !== null && this.ageSeconds > staleAfter; },
        get lastSeen() {
            const s = this.ageSeconds; if (s === null) return '—';
            if (s < 10) return t('just_now'); if (s < 60) return t('seconds_ago', { n: s });
            return t('minutes_ago', { n: Math.round(s / 60) });
        },
    }));

    /**
     * Driver GPS sharing. Uses the device's real position (watchPosition) and
     * posts it at most every 5 s while the delivery is in progress.
     */
    Alpine.data('driverGps', ({ url, active }) => ({
        active, watchId: null, last: 0, lastSent: null, error: null, accuracy: null, sending: false,
        init() {
            if (this.active) this.start();
            window.addEventListener('gps-start', () => { this.active = true; this.start(); });
            window.addEventListener('gps-stop', () => this.stop());
        },
        destroy() { this.stop(); },
        start() {
            if (!('geolocation' in navigator)) { this.error = t('gps_unsupported'); return; }
            if (this.watchId !== null) return;
            this.error = null;
            this.watchId = navigator.geolocation.watchPosition(
                (p) => this.send(p),
                (e) => { this.error = e.code === 1 ? t('gps_denied') : t('gps_waiting'); },
                { enableHighAccuracy: true, maximumAge: 3000, timeout: 20000 },
            );
        },
        stop() { if (this.watchId !== null) navigator.geolocation.clearWatch(this.watchId); this.watchId = null; this.active = false; },
        async send(p) {
            this.accuracy = Math.round(p.coords.accuracy);
            if (Date.now() - this.last < 5000 || this.sending) return;
            this.last = Date.now(); this.sending = true;
            try {
                const r = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({
                        lat: p.coords.latitude, lng: p.coords.longitude, accuracy: p.coords.accuracy,
                        heading: p.coords.heading, speed: p.coords.speed,
                    }),
                });
                if (r.status === 409 || r.status === 403) { this.stop(); return; }
                if (r.ok) { this.lastSent = new Date(); this.error = null; }
            } catch (_) { this.error = t('connection_lost'); } finally { this.sending = false; }
        },
    }));

    /** Admin live fleet map: last known position of every driver. */
    Alpine.data('fleetMap', ({ drivers, center, pollUrl }) => ({
        map: null, markers: {},
        init() {
            this.map = baseMap(this.$refs.map, center, 12);
            drivers.forEach((d) => this.upsert(d));
            if (window.Echo) window.Echo.private('admin').listen('.DriverLocationUpdated', (e) => this.upsert(e));
            this.timer = setInterval(() => this.poll(), window.Echo ? 30000 : 10000);
            setTimeout(() => this.map.invalidateSize(), 200);
        },
        destroy() { clearInterval(this.timer); },
        async poll() {
            try { const r = await fetch(pollUrl, { headers: { Accept: 'application/json' } }); if (r.ok) (await r.json()).forEach((d) => this.upsert(d)); } catch (_) {}
        },
        upsert(d) {
            if (d.lat == null || !d.driver_id) return;
            const label = `<strong>${d.name ?? t('driver')}</strong>${d.order_code ? '<br>' + d.order_code : ''}<br><small>${new Date(d.recorded_at).toLocaleTimeString()}</small>`;
            if (this.markers[d.driver_id]) this.markers[d.driver_id].setLatLng([d.lat, d.lng]).setPopupContent(label);
            else this.markers[d.driver_id] = L.marker([d.lat, d.lng], { icon: pin('driver', '🛵') }).addTo(this.map).bindPopup(label);
        },
    }));

    /** Read-only map with a single point (driver delivery screen, order detail). */
    Alpine.data('pointMap', ({ lat, lng }) => ({
        init() {
            if (lat == null) return;
            const map = baseMap(this.$refs.map, [lat, lng], 15);
            L.marker([lat, lng], { icon: pin('home', '⌂') }).addTo(map);
            setTimeout(() => map.invalidateSize(), 200);
        },
    }));
});
