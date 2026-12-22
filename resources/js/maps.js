import L from 'leaflet';

const DEFAULT_CENTER = [16.805, 96.15];
const DEFAULT_ZOOM = 13;
const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

function classifyAccuracy(accuracyMeters) {
    if (accuracyMeters === null || accuracyMeters === undefined || !Number.isFinite(Number(accuracyMeters))) {
        return null;
    }
    const acc = Number(accuracyMeters);
    if (acc <= 30) {
        return 'good';
    }
    if (acc <= 100) {
        return 'moderate';
    }
    return 'low';
}

// Reusable location adapter so Capacitor Geolocation can be plugged in later without rewriting UI controllers.
if (typeof window !== 'undefined' && !window.HuHuLocationAdapter) {
    window.HuHuLocationAdapter = {
        getCurrentPosition(options = { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }) {
            if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(window.location.hostname)) {
                return Promise.reject({ code: 'INSECURE_CONTEXT', message: 'Location detection requires HTTPS or localhost.' });
            }
            if (typeof navigator === 'undefined' || !navigator.geolocation) {
                return Promise.reject({ code: 'UNAVAILABLE', message: 'Browser geolocation is unavailable.' });
            }
            return new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, options);
            });
        },
    };
}

function createTileLayer() {
    return L.tileLayer(TILE_URL, {
        maxZoom: 19,
        attribution: TILE_ATTRIBUTION,
    });
}

function createPinIcon(color = '#171717', borderColor = '#FFD900', label = '') {
    const labelHtml = label
        ? `<span style="margin-top:4px;white-space:nowrap;border-radius:9999px;background:#171717;color:#fff;padding:1px 6px;font-size:10px;font-weight:700;box-shadow:0 2px 6px rgba(0,0,0,0.25);">${label}</span>`
        : '';

    return L.divIcon({
        className: 'huhu-map-pin',
        html: `
            <div style="display:flex;flex-direction:column;align-items:center;transform:translate(-50%,-50%);">
                <div style="width:20px;height:20px;border-radius:9999px;background:${color};border:3px solid ${borderColor};box-shadow:0 3px 10px rgba(0,0,0,0.3);"></div>
                ${labelHtml}
            </div>
        `,
        iconSize: [20, 20],
        iconAnchor: [10, 10],
    });
}

function parseCoord(value) {
    if (value === '' || value === null || value === undefined) {
        return null;
    }
    const num = Number(value);
    return Number.isFinite(num) ? num : null;
}

export function huhuMapPicker(config = {}) {
    return {
        map: null,
        marker: null,
        detecting: false,
        geoError: '',
        geoSuccess: '',
        latModel: config.initialLat ?? '',
        lngModel: config.initialLng ?? '',
        onChange: typeof config.onChange === 'function' ? config.onChange : null,
        onAddressResolved: typeof config.onAddressResolved === 'function' ? config.onAddressResolved : null,
        accuracyCircle: null,
        accuracyMeters: null,
        accuracyQuality: null,
        locationSource: 'manual_pin',
        confirmed: false,
        searchQuery: '',
        searchResults: [],
        searching: false,
        _searchTimer: null,
        _reverseTimer: null,

        initMap(containerEl) {
            if (!containerEl || this.map) {
                return;
            }

            const lat = parseCoord(this.latModel);
            const lng = parseCoord(this.lngModel);
            const hasInitial = lat !== null && lng !== null;
            const center = hasInitial ? [lat, lng] : DEFAULT_CENTER;

            this.map = L.map(containerEl, {
                center,
                zoom: hasInitial ? 15 : DEFAULT_ZOOM,
            });

            createTileLayer().addTo(this.map);

            if (hasInitial) {
                this.placeMarker(lat, lng, false);
            }

            this.map.on('click', (e) => {
                this.locationSource = 'manual_pin';
                this.accuracyMeters = null;
                this.accuracyQuality = null;
                this.clearAccuracyCircle();
                this.setCoordinates(e.latlng.lat, e.latlng.lng, false);
                this.debouncedReverseGeocode(e.latlng.lat, e.latlng.lng);
            });

            window.setTimeout(() => {
                this.map?.invalidateSize();
            }, 200);
        },

        clearAccuracyCircle() {
            if (this.accuracyCircle && this.map) {
                this.map.removeLayer(this.accuracyCircle);
                this.accuracyCircle = null;
            }
        },

        drawAccuracyCircle(lat, lng, accuracyMeters) {
            if (!this.map || !Number.isFinite(Number(accuracyMeters)) || Number(accuracyMeters) <= 0) {
                return;
            }
            this.clearAccuracyCircle();
            this.accuracyCircle = L.circle([lat, lng], {
                radius: Number(accuracyMeters),
                color: '#171717',
                fillColor: '#FFD900',
                fillOpacity: 0.18,
                weight: 1.5,
            }).addTo(this.map);
        },

        placeMarker(lat, lng, pan = true) {
            if (!this.map) {
                return;
            }
            if (!this.marker) {
                this.marker = L.marker([lat, lng], {
                    draggable: true,
                    icon: createPinIcon('#171717', '#FFD900'),
                }).addTo(this.map);

                this.marker.on('dragend', () => {
                    const pos = this.marker.getLatLng();
                    this.locationSource = 'manual_pin';
                    this.accuracyMeters = null;
                    this.accuracyQuality = null;
                    this.clearAccuracyCircle();
                    this.setCoordinates(pos.lat, pos.lng, false);
                    this.debouncedReverseGeocode(pos.lat, pos.lng);
                });
            } else {
                this.marker.setLatLng([lat, lng]);
            }

            if (pan) {
                this.map.setView([lat, lng], Math.max(this.map.getZoom(), 15));
            }
        },

        setCoordinates(lat, lng, pan = true) {
            const fixedLat = Number(lat).toFixed(6);
            const fixedLng = Number(lng).toFixed(6);
            this.latModel = fixedLat;
            this.lngModel = fixedLng;
            this.confirmed = false;
            this.placeMarker(Number(fixedLat), Number(fixedLng), pan);
            if (this.onChange) {
                this.onChange(fixedLat, fixedLng, {
                    accuracy: this.accuracyMeters,
                    accuracyQuality: this.accuracyQuality,
                    source: this.locationSource,
                });
            }
        },

        confirmLocation() {
            this.confirmed = true;
        },

        debouncedSearchAddress() {
            if (this._searchTimer) {
                window.clearTimeout(this._searchTimer);
            }
            const q = String(this.searchQuery || '').trim();
            if (q.length < 2) {
                this.searchResults = [];
                return;
            }
            this._searchTimer = window.setTimeout(async () => {
                this.searching = true;
                try {
                    const res = await fetch(`/location/geocode/search?q=${encodeURIComponent(q)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (res.ok) {
                        const json = await res.json();
                        this.searchResults = json.data || [];
                    }
                } catch (e) {
                    this.searchResults = [];
                } finally {
                    this.searching = false;
                }
            }, 400);
        },

        selectSearchResult(item) {
            if (!item) {
                return;
            }
            this.locationSource = 'geocoded';
            this.accuracyMeters = null;
            this.accuracyQuality = null;
            this.clearAccuracyCircle();
            this.setCoordinates(item.latitude, item.longitude, true);
            this.searchResults = [];
            if (this.onAddressResolved) {
                this.onAddressResolved(item);
            }
        },

        debouncedReverseGeocode(lat, lng) {
            if (this._reverseTimer) {
                window.clearTimeout(this._reverseTimer);
            }
            this._reverseTimer = window.setTimeout(async () => {
                try {
                    const res = await fetch(`/location/geocode/reverse?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (res.ok) {
                        const json = await res.json();
                        if (json.data && this.onAddressResolved) {
                            this.onAddressResolved(json.data);
                        }
                    }
                } catch (e) {
                    // Graceful fallback: manual entry remains usable
                }
            }, 400);
        },

        syncFromInputs(latVal, lngVal) {
            const lat = parseCoord(latVal);
            const lng = parseCoord(lngVal);
            if (lat === null || lng === null || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
                return;
            }
            this.latModel = String(lat);
            this.lngModel = String(lng);
            this.placeMarker(lat, lng, true);
        },

        detectCurrentPosition() {
            this.geoError = '';
            this.geoSuccess = '';

            if (typeof navigator === 'undefined' || !navigator.geolocation) {
                this.geoError = 'Browser geolocation is unavailable. You can click the map or type your address manually.';
                return;
            }

            this.detecting = true;
            window.HuHuLocationAdapter.getCurrentPosition({ enableHighAccuracy: true, timeout: 15000, maximumAge: 0 })
                .then((pos) => {
                    this.detecting = false;
                    const acc = Number.isFinite(Number(pos.coords.accuracy)) ? Number(Number(pos.coords.accuracy).toFixed(2)) : null;
                    this.accuracyMeters = acc;
                    this.accuracyQuality = classifyAccuracy(acc);
                    this.locationSource = 'gps';
                    this.setCoordinates(pos.coords.latitude, pos.coords.longitude, true);
                    this.drawAccuracyCircle(pos.coords.latitude, pos.coords.longitude, acc);
                    this.debouncedReverseGeocode(pos.coords.latitude, pos.coords.longitude);
                    if (this.accuracyQuality === 'low') {
                        this.geoSuccess = `Location detected with low accuracy (~${Math.round(acc)}m). Please drag the pin to your exact gate and confirm.`;
                    } else {
                        this.geoSuccess = 'Current position detected. Drag the pin if you want to fine-tune it.';
                    }
                })
                .catch((err) => {
                    this.detecting = false;
                    if (err?.code === 'INSECURE_CONTEXT') {
                        this.geoError = 'Browser geolocation requires HTTPS or localhost. Please select your pin on the map or enter your address manually.';
                    } else if (err?.code === 1) {
                        this.geoError = 'Location permission was denied. Please click the map or enter your address manually.';
                    } else if (err?.code === 3) {
                        this.geoError = 'Location detection timed out. Please retry or click the map manually.';
                    } else {
                        this.geoError = 'Unable to detect your location. Please click the map or enter your address manually.';
                    }
                });
        },

        destroy() {
            if (this.map) {
                this.map.remove();
                this.map = null;
                this.marker = null;
            }
        },
    };
}

export function createOrderTrackingMapController() {
    let map = null;
    let branchMarker = null;
    let destMarker = null;
    let riderMarker = null;
    let activeLegOutline = null;
    let activeLegLine = null;
    let lastActiveLeg = null;
    let fittedOnce = false;
    let activeLegRouteKey = null;
    let activeLegRequestId = 0;
    let activeLegRoute = [];

    const ensureMap = (containerEl) => {
        if (!containerEl) {
            return null;
        }
        if (!map) {
            map = L.map(containerEl, {
                center: DEFAULT_CENTER,
                zoom: DEFAULT_ZOOM,
            });
            createTileLayer().addTo(map);
            window.setTimeout(() => map?.invalidateSize(), 200);
        }
        return map;
    };

    const refreshActiveLegRoute = async (instance, origin, target, activeLeg) => {
        const color = activeLeg === 'to_dropoff' ? '#10B981' : '#FFD900';
        const routeKey = [activeLeg, ...origin, ...target].map((value) => Number(value).toFixed(3)).join(',');
        if (routeKey !== activeLegRouteKey) {
            activeLegRouteKey = routeKey;
            const requestId = ++activeLegRequestId;
            activeLegRoute = [];
            if (activeLegOutline) {
                activeLegOutline.remove();
                activeLegOutline = null;
            }
            if (activeLegLine) {
                activeLegLine.remove();
                activeLegLine = null;
            }
            const coordinates = `${origin[1]},${origin[0]};${target[1]},${target[0]}`;
            try {
                const response = await fetch(`https://router.project-osrm.org/route/v1/driving/${coordinates}?overview=full&geometries=geojson&steps=false`, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error('Road routing request failed.');
                const payload = await response.json();
                const geometry = payload?.code === 'Ok' ? payload.routes?.[0]?.geometry?.coordinates : null;
                if (requestId === activeLegRequestId && Array.isArray(geometry) && geometry.length > 1) {
                    activeLegRoute = geometry.map(([lng, lat]) => [Number(lat), Number(lng)])
                        .filter(([lat, lng]) => Number.isFinite(lat) && Number.isFinite(lng));
                }
            } catch {
                // Keep the line hidden when routing is unavailable; a straight line is misleading.
                if (requestId === activeLegRequestId) activeLegRoute = [];
            }
        }

        if (activeLegRoute.length > 1) {
            const points = [...activeLegRoute];
            if (!activeLegOutline) {
                activeLegOutline = L.polyline(points, {
                    color: '#171717',
                    weight: 8,
                    opacity: 0.95,
                    lineCap: 'round',
                    lineJoin: 'round',
                }).addTo(instance);
            } else {
                activeLegOutline.setLatLngs(points);
            }
            if (!activeLegLine) {
                activeLegLine = L.polyline(points, {
                    color,
                    weight: 4,
                    opacity: 0.95,
                    lineCap: 'round',
                    lineJoin: 'round',
                }).addTo(instance);
            } else {
                activeLegLine.setLatLngs(points);
                activeLegLine.setStyle({ color });
            }
        } else if (activeLegLine) {
            activeLegLine.remove();
            activeLegLine = null;
            activeLegOutline?.remove();
            activeLegOutline = null;
        }
    };

    const update = (containerEl, { branch, destination, tracking }) => {
        const instance = ensureMap(containerEl);
        if (!instance) {
            return;
        }

        const boundsPoints = [];
        const activeLeg = tracking?.delivery_status
            ? (['picked_up', 'on_the_way', 'delivered'].includes(tracking.delivery_status) ? 'to_dropoff' : 'to_pickup')
            : (tracking?.active_leg || 'to_pickup');
        if (lastActiveLeg !== null && lastActiveLeg !== activeLeg) fittedOnce = false;
        lastActiveLeg = activeLeg;

        const bLat = parseCoord(branch?.latitude);
        const bLng = parseCoord(branch?.longitude);
        if (activeLeg === 'to_pickup' && bLat !== null && bLng !== null) {
            if (!branchMarker) {
                branchMarker = L.marker([bLat, bLng], {
                    icon: createPinIcon('#FFD900', '#171717', 'Restaurant'),
                }).addTo(instance);
            } else {
                branchMarker.setLatLng([bLat, bLng]);
            }
        } else if (branchMarker) {
            branchMarker.remove();
            branchMarker = null;
        }

        const dLat = parseCoord(destination?.latitude);
        const dLng = parseCoord(destination?.longitude);
        if (activeLeg === 'to_dropoff' && dLat !== null && dLng !== null) {
            if (!destMarker) {
                destMarker = L.marker([dLat, dLng], {
                    icon: createPinIcon('#10B981', '#FFFFFF', 'Dropoff'),
                }).addTo(instance);
            } else {
                destMarker.setLatLng([dLat, dLng]);
            }
        } else if (destMarker) {
            destMarker.remove();
            destMarker = null;
        }

        const rLat = tracking?.is_live ? parseCoord(tracking?.partner?.current_latitude) : null;
        const rLng = tracking?.is_live ? parseCoord(tracking?.partner?.current_longitude) : null;
        if (rLat !== null && rLng !== null) {
            if (!riderMarker) {
                riderMarker = L.marker([rLat, rLng], {
                    icon: createPinIcon('#FF665F', '#FFFFFF', 'Rider'),
                }).addTo(instance);
            } else {
                riderMarker.setLatLng([rLat, rLng]);
            }
            boundsPoints.push([rLat, rLng]);
        } else if (riderMarker) {
            riderMarker.remove();
            riderMarker = null;
        }

        const target = activeLeg === 'to_dropoff'
            ? (dLat !== null && dLng !== null ? [dLat, dLng] : null)
            : (bLat !== null && bLng !== null ? [bLat, bLng] : null);
        if (rLat !== null && rLng !== null && target) {
            boundsPoints.push(target);
            void refreshActiveLegRoute(instance, [rLat, rLng], target, activeLeg);
        } else if (activeLegLine) {
            activeLegLine.remove();
            activeLegLine = null;
            activeLegOutline?.remove();
            activeLegOutline = null;
            activeLegRouteKey = null;
            activeLegRoute = [];
            activeLegRequestId++;
        }

        if (!fittedOnce && boundsPoints.length > 0) {
            if (boundsPoints.length === 1) {
                instance.setView(boundsPoints[0], 15);
            } else {
                instance.fitBounds(boundsPoints, { padding: [36, 36], maxZoom: 16 });
            }
            fittedOnce = true;
        }
    };

    const destroy = () => {
        if (map) {
            map.remove();
            map = null;
            branchMarker = null;
            destMarker = null;
            riderMarker = null;
            activeLegOutline = null;
            activeLegLine = null;
            fittedOnce = false;
            lastActiveLeg = null;
        }
    };

    return { update, destroy };
}

export function huhuRiderTracker(config = {}) {
    const ACTIVE_STATUSES = ['assigned', 'accepted', 'picked_up', 'on_the_way'];
    const MIN_SEND_INTERVAL_MS = Number(config.minIntervalMs || 5000);
    const MAX_ACCURACY_METERS = Number(config.maxAccuracyMeters || 200);
    const STALE_AFTER_SECONDS = Number(config.staleAfterSeconds || 120);

    return {
        isApproved: Boolean(config.isApproved),
        availability: config.initialAvailability || 'offline',
        deliveries: [],
        activeTrackingCode: config.initialTrackingCode || '',
        loadingDeliveries: false,
        updatingAvailability: false,

        watchId: null,
        sendingLocation: false,
        lastSentAtMs: 0,
        lastPosition: null,
        lastSentAtIso: null,
        gpsState: 'idle', // idle | tracking | permission_denied | stale | error | unavailable
        statusMessage: '',
        staleCheckTimer: null,

        init() {
            if (this.isApproved) {
                this.loadDeliveries();
            }

            this.staleCheckTimer = window.setInterval(() => {
                if (this.gpsState === 'tracking' && this.lastSentAtIso) {
                    const ageSec = (Date.now() - new Date(this.lastSentAtIso).getTime()) / 1000;
                    if (ageSec > STALE_AFTER_SECONDS) {
                        this.gpsState = 'stale';
                        this.statusMessage = 'Waiting for a fresh GPS reading...';
                    }
                }
            }, 10000);
        },

        get hasActiveDelivery() {
            return this.deliveries.some((d) => ACTIVE_STATUSES.includes(d.status));
        },

        get shouldTrack() {
            const trackingEnabled = window.localStorage?.getItem('huhu-rider-gps-enabled') === '1';
            return trackingEnabled && this.isApproved && (this.availability === 'available' || this.hasActiveDelivery);
        },

        get activeDeliveries() {
            return this.deliveries.filter((d) => ACTIVE_STATUSES.includes(d.status));
        },

        async loadDeliveries() {
            this.loadingDeliveries = true;
            try {
                const res = await window.axios.get('/delivery/deliveries', {
                    headers: { Accept: 'application/json' },
                });
                this.deliveries = Array.isArray(res.data?.data) ? res.data.data : [];

                const active = this.activeDeliveries;
                if (active.length > 0) {
                    if (!active.some((d) => d.tracking_token === this.activeTrackingCode)) {
                        this.activeTrackingCode = active[0].tracking_token;
                    }
                } else {
                    this.activeTrackingCode = '';
                }

                this.reconcileTracking();
            } catch (err) {
                this.statusMessage = err?.response?.data?.message || 'Unable to load deliveries.';
            } finally {
                this.loadingDeliveries = false;
            }
        },

        async toggleAvailability() {
            if (!this.isApproved || this.updatingAvailability) {
                return;
            }
            const nextStatus = this.availability === 'available' ? 'offline' : 'available';
            this.updatingAvailability = true;
            try {
                const res = await window.axios.patch(
                    '/delivery/availability',
                    { availability_status: nextStatus },
                    { headers: { Accept: 'application/json' } }
                );
                this.availability = res.data?.availability_status || nextStatus;
                this.reconcileTracking();
            } catch (err) {
                this.gpsState = 'error';
                this.statusMessage = err?.response?.data?.message || 'Could not update availability.';
            } finally {
                this.updatingAvailability = false;
            }
        },

        reconcileTracking() {
            if (this.shouldTrack) {
                this.startWatching();
            } else {
                this.stopWatching();
            }
        },

        startWatching() {
            if (this.watchId !== null) {
                return;
            }
            if (typeof navigator === 'undefined' || !navigator.geolocation) {
                this.gpsState = 'unavailable';
                this.statusMessage = 'Browser geolocation is not supported on this device.';
                return;
            }

            this.gpsState = 'tracking';
            this.statusMessage = 'GPS tracking active.';

            this.watchId = navigator.geolocation.watchPosition(
                (position) => this.handlePosition(position),
                (error) => this.handleGeoError(error),
                {
                    enableHighAccuracy: true,
                    maximumAge: 10000,
                    timeout: 15000,
                }
            );
        },

        stopWatching() {
            if (this.watchId !== null && typeof navigator !== 'undefined' && navigator.geolocation) {
                navigator.geolocation.clearWatch(this.watchId);
                this.watchId = null;
            }
            if (this.gpsState === 'tracking' || this.gpsState === 'stale') {
                this.gpsState = 'idle';
                this.statusMessage = 'GPS tracking stopped.';
            }
        },

        handleGeoError(error) {
            if (error?.code === 1) {
                this.stopWatching();
                this.gpsState = 'permission_denied';
                this.statusMessage = 'Location permission denied. Enable GPS permission to track deliveries.';
            } else if (error?.code === 3) {
                this.gpsState = 'stale';
                this.statusMessage = 'GPS signal timed out. Waiting for next reading...';
            } else {
                this.gpsState = 'error';
                this.statusMessage = 'Unable to acquire GPS coordinates.';
            }
        },

        async handlePosition(position) {
            if (!this.shouldTrack) {
                this.stopWatching();
                return;
            }
            if (this.sendingLocation) {
                return;
            }

            const nowMs = Date.now();
            if (nowMs - this.lastSentAtMs < MIN_SEND_INTERVAL_MS) {
                return;
            }

            const accuracy = Number(position.coords.accuracy);
            if (Number.isFinite(accuracy) && accuracy > MAX_ACCURACY_METERS) {
                this.gpsState = 'stale';
                this.statusMessage = `GPS accuracy too low (${Math.round(accuracy)} m). Waiting for a clearer signal...`;
                return;
            }

            const payload = {
                latitude: Number(position.coords.latitude.toFixed(7)),
                longitude: Number(position.coords.longitude.toFixed(7)),
                accuracy_meters: Number.isFinite(accuracy) ? Number(accuracy.toFixed(1)) : null,
                recorded_at: new Date(position.timestamp || nowMs).toISOString(),
            };

            if (this.activeTrackingCode) {
                payload.tracking_code = this.activeTrackingCode;
            }

            this.sendingLocation = true;
            try {
                const res = await window.axios.post('/delivery/location', payload, {
                    headers: { Accept: 'application/json' },
                });
                this.lastSentAtMs = Date.now();
                this.lastPosition = res.data?.current_location || payload;
                this.lastSentAtIso = this.lastPosition.updated_at || payload.recorded_at;
                this.gpsState = 'tracking';
                this.statusMessage = this.activeTrackingCode
                    ? `Live GPS active for ${this.activeTrackingCode}`
                    : 'Live GPS active (standby)';
            } catch (err) {
                this.gpsState = 'error';
                this.statusMessage = err?.response?.data?.message || 'Failed to send GPS update to server.';
            } finally {
                this.sendingLocation = false;
            }
        },

        async updateDeliveryStatus(delivery, nextStatus) {
            try {
                await window.axios.patch(
                    `/delivery/deliveries/${encodeURIComponent(delivery.id)}/status`,
                    { status: nextStatus },
                    { headers: { Accept: 'application/json' } }
                );
                await this.loadDeliveries();
            } catch (err) {
                this.gpsState = 'error';
                this.statusMessage = err?.response?.data?.message || 'Could not update delivery status.';
            }
        },

        cleanup() {
            this.stopWatching();
            if (this.staleCheckTimer !== null) {
                window.clearInterval(this.staleCheckTimer);
                this.staleCheckTimer = null;
            }
        },
    };
}

export function huhuAdminDeliveryMap(config = {}) {
    let map = null;
    const markers = new Map();
    let selectedTrail = null;
    let fittedOnce = false;

    return {
        endpoint: config.endpoint || '/admin/deliveries/active',
        pollIntervalSeconds: Number(config.pollIntervalSeconds || 5),
        deliveries: [],
        selectedTrackingCode: null,
        loading: true,
        error: '',
        lastRefreshedAt: null,
        poller: null,
        echoChannelName: 'dispatch.admin',

        init() {
            this.loadDeliveries();
            this.startRealtime();
        },

        initMap(containerEl) {
            if (!containerEl || map) {
                return;
            }
            map = L.map(containerEl, {
                center: DEFAULT_CENTER,
                zoom: DEFAULT_ZOOM,
            });
            createTileLayer().addTo(map);
            window.setTimeout(() => map?.invalidateSize(), 200);
            this.renderMarkers();
        },

        startRealtime() {
            const tick = () => this.loadDeliveries(false);

            if (window.Echo) {
                const channel = window.Echo.private(this.echoChannelName);
                channel.listen('.delivery.location.updated', () => tick());
                channel.listen('.delivery.partner.assigned', () => tick());
                channel.listen('.order.status.updated', () => tick());
            }

            this.poller = window.setInterval(tick, Math.max(2, this.pollIntervalSeconds) * 1000);
        },

        async loadDeliveries(showLoading = true) {
            if (showLoading) {
                this.loading = true;
            }
            this.error = '';

            try {
                const res = await window.axios.get(this.endpoint, {
                    headers: { Accept: 'application/json' },
                });
                this.deliveries = Array.isArray(res.data?.data) ? res.data.data : [];
                this.lastRefreshedAt = new Date().toISOString();
                this.renderMarkers();
            } catch (err) {
                this.error = err?.response?.data?.message || 'Unable to load active deliveries.';
            } finally {
                this.loading = false;
            }
        },

        selectDelivery(delivery) {
            this.selectedTrackingCode = delivery.tracking_code;
            this.renderMarkers(true);
        },

        renderMarkers(focusSelected = false) {
            if (!map) {
                return;
            }

            const seen = new Set();
            const boundsPoints = [];

            for (const item of this.deliveries) {
                const key = item.tracking_code;
                seen.add(key);

                const rLat = parseCoord(item.partner?.current_latitude);
                const rLng = parseCoord(item.partner?.current_longitude);
                const dLat = parseCoord(item.order?.delivery_latitude);
                const dLng = parseCoord(item.order?.delivery_longitude);

                const lat = rLat ?? dLat;
                const lng = rLng ?? dLng;
                if (lat === null || lng === null) {
                    continue;
                }

                boundsPoints.push([lat, lng]);

                const isStale = Boolean(item.partner?.is_stale);
                const color = rLat === null ? '#777777' : (isStale ? '#F59E0B' : '#FF665F');
                const label = `${item.order?.order_number || key}`;

                let marker = markers.get(key);
                if (!marker) {
                    marker = L.marker([lat, lng], {
                        icon: createPinIcon(color, '#FFFFFF', label),
                    }).addTo(map);
                    marker.on('click', () => {
                        this.selectedTrackingCode = key;
                        this.renderTrailForSelected();
                    });
                    markers.set(key, marker);
                } else {
                    marker.setLatLng([lat, lng]);
                    marker.setIcon(createPinIcon(color, '#FFFFFF', label));
                }

                if (focusSelected && key === this.selectedTrackingCode) {
                    map.setView([lat, lng], 15);
                }
            }

            for (const [key, marker] of markers.entries()) {
                if (!seen.has(key)) {
                    marker.remove();
                    markers.delete(key);
                }
            }

            this.renderTrailForSelected();

            if (!fittedOnce && boundsPoints.length > 0) {
                if (boundsPoints.length === 1) {
                    map.setView(boundsPoints[0], 14);
                } else {
                    map.fitBounds(boundsPoints, { padding: [36, 36], maxZoom: 15 });
                }
                fittedOnce = true;
            }
        },

        renderTrailForSelected() {
            if (!map) {
                return;
            }
            if (selectedTrail) {
                selectedTrail.remove();
                selectedTrail = null;
            }
            const selected = this.deliveries.find((d) => d.tracking_code === this.selectedTrackingCode);
            if (!selected || !Array.isArray(selected.route) || selected.route.length < 2) {
                return;
            }
            const pts = selected.route
                .map((p) => [parseCoord(p.latitude), parseCoord(p.longitude)])
                .filter(([la, ln]) => la !== null && ln !== null);
            if (pts.length >= 2) {
                selectedTrail = L.polyline(pts, {
                    color: '#171717',
                    weight: 4,
                    opacity: 0.85,
                }).addTo(map);
            }
        },

        cleanup() {
            if (this.poller !== null) {
                window.clearInterval(this.poller);
                this.poller = null;
            }
            window.Echo?.leave(this.echoChannelName);
            if (map) {
                map.remove();
                map = null;
                markers.clear();
                selectedTrail = null;
            }
        },
    };
}
