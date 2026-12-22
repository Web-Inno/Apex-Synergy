/**
 * Service Zone Visual Boundary Editor (Leaflet)
 *
 * Coordinate conventions:
 * - Leaflet uses [latitude, longitude]
 * - GeoJSON Polygon uses [longitude, latitude] with a closed outer ring (first === last)
 *
 * Output payload formats (native ServiceZoneController formats, no storage migration):
 * - Polygon:   { type: 'Polygon', coordinates: [ [ [lng, lat], ..., [lng, lat] ] ] }
 * - Circle:    { center_lat: number, center_lng: number, radius_km: number }
 * - Rectangle: { min_lat: number, max_lat: number, min_lng: number, max_lng: number }
 *
 * Backward-compatible input formats supported on edit/import:
 * - GeoJSON Polygon
 * - Simple polygon vertex list: [{ lat, lng }, ...] or [[lat, lng], ...]
 * - Circle: { center_lat, center_lng, radius_km }
 * - Bounding box: { min_lat, max_lat, min_lng, max_lng }
 */

import L from 'leaflet';

const EARTH_RADIUS_KM = 6371;
const DEG_TO_RAD = Math.PI / 180;

function roundCoord(value, decimals = 6) {
    const num = Number(value);
    if (!Number.isFinite(num)) return null;
    return Number(num.toFixed(decimals));
}

function isValidLat(lat) {
    return typeof lat === 'number' && Number.isFinite(lat) && lat >= -90 && lat <= 90;
}

function isValidLng(lng) {
    return typeof lng === 'number' && Number.isFinite(lng) && lng >= -180 && lng <= 180;
}

export function createEmptyBoundaryState(defaultCenter = [16.805, 96.15]) {
    const lat = roundCoord(defaultCenter[0] ?? 16.805);
    const lng = roundCoord(defaultCenter[1] ?? 96.15);

    return {
        type: 'polygon',
        vertices: [],
        circle: {
            lat,
            lng,
            radiusKm: 5,
        },
        rect: {
            minLat: '',
            maxLat: '',
            minLng: '',
            maxLng: '',
        },
    };
}

/**
 * Parse any backend-supported stored boundary into normalized editor state.
 */
export function parseStoredBoundary(boundary, defaultCenter = [16.805, 96.15]) {
    const state = createEmptyBoundaryState(defaultCenter);
    if (!boundary || typeof boundary !== 'object') {
        return state;
    }

    // 1. Simple polygon vertex list: [{lat, lng}] or [[lat, lng]]
    if (Array.isArray(boundary)) {
        const vertices = [];
        for (const pt of boundary) {
            if (!pt || typeof pt !== 'object') continue;
            const lat = roundCoord(Array.isArray(pt) ? pt[0] : pt.lat);
            const lng = roundCoord(Array.isArray(pt) ? pt[1] : pt.lng);
            if (isValidLat(lat) && isValidLng(lng)) {
                vertices.push([lat, lng]);
            }
        }
        state.type = 'polygon';
        state.vertices = stripClosingVertex(vertices);
        return state;
    }

    // 2. Bounding box / Rectangle
    if (
        boundary.min_lat !== undefined ||
        boundary.max_lat !== undefined ||
        boundary.min_lng !== undefined ||
        boundary.max_lng !== undefined
    ) {
        state.type = 'rectangle';
        state.rect = {
            minLat: roundCoord(boundary.min_lat) ?? '',
            maxLat: roundCoord(boundary.max_lat) ?? '',
            minLng: roundCoord(boundary.min_lng) ?? '',
            maxLng: roundCoord(boundary.max_lng) ?? '',
        };
        return state;
    }

    // 3. Circle
    if (
        boundary.center_lat !== undefined ||
        boundary.center_lng !== undefined ||
        boundary.radius_km !== undefined
    ) {
        state.type = 'circle';
        state.circle = {
            lat: roundCoord(boundary.center_lat) ?? state.circle.lat,
            lng: roundCoord(boundary.center_lng) ?? state.circle.lng,
            radiusKm: Number.isFinite(Number(boundary.radius_km)) ? Number(boundary.radius_km) : 5,
        };
        return state;
    }

    // 4. GeoJSON Polygon ([lng, lat] -> Leaflet [lat, lng])
    if (boundary.type === 'Polygon' && Array.isArray(boundary.coordinates?.[0])) {
        const ring = boundary.coordinates[0];
        const vertices = [];
        for (const pair of ring) {
            if (!Array.isArray(pair) || pair.length < 2) continue;
            const lng = roundCoord(pair[0]);
            const lat = roundCoord(pair[1]);
            if (isValidLat(lat) && isValidLng(lng)) {
                vertices.push([lat, lng]);
            }
        }
        state.type = 'polygon';
        state.vertices = stripClosingVertex(vertices);
        return state;
    }

    return state;
}

function stripClosingVertex(vertices) {
    if (vertices.length < 4) return vertices;
    const first = vertices[0];
    const last = vertices[vertices.length - 1];
    if (Math.abs(first[0] - last[0]) < 1e-7 && Math.abs(first[1] - last[1]) < 1e-7) {
        return vertices.slice(0, -1);
    }
    return vertices;
}

/**
 * Validate editor state and return { valid, error }.
 */
export function validateBoundaryState(state) {
    if (!state || typeof state !== 'object') {
        return { valid: false, error: 'Draw or configure a boundary on the map.' };
    }

    if (state.type === 'polygon') {
        const verts = Array.isArray(state.vertices) ? state.vertices : [];
        if (verts.length < 3) {
            return {
                valid: false,
                error: `Polygon requires at least 3 vertices (currently ${verts.length}). Click on the map to add points.`,
            };
        }
        for (let i = 0; i < verts.length; i++) {
            const [lat, lng] = verts[i] || [];
            if (!isValidLat(Number(lat)) || !isValidLng(Number(lng))) {
                return { valid: false, error: `Polygon vertex #${i + 1} has invalid coordinates.` };
            }
        }
        return { valid: true, error: '' };
    }

    if (state.type === 'circle') {
        const lat = Number(state.circle?.lat);
        const lng = Number(state.circle?.lng);
        const radius = Number(state.circle?.radiusKm);
        if (!isValidLat(lat) || !isValidLng(lng)) {
            return { valid: false, error: 'Circle center coordinates are required and must be valid.' };
        }
        if (!Number.isFinite(radius) || radius <= 0 || radius > 200) {
            return { valid: false, error: 'Circle radius must be greater than 0 km (up to 200 km).' };
        }
        return { valid: true, error: '' };
    }

    if (state.type === 'rectangle') {
        const r = state.rect || {};
        if (r.minLat === '' || r.maxLat === '' || r.minLng === '' || r.maxLng === '') {
            return {
                valid: false,
                error: 'Click two corners on the map or enter all four rectangle coordinates.',
            };
        }
        const minLat = Number(r.minLat);
        const maxLat = Number(r.maxLat);
        const minLng = Number(r.minLng);
        const maxLng = Number(r.maxLng);
        if (!isValidLat(minLat) || !isValidLat(maxLat) || !isValidLng(minLng) || !isValidLng(maxLng)) {
            return { valid: false, error: 'Rectangle coordinates are outside valid latitude/longitude ranges.' };
        }
        if (minLat >= maxLat || minLng >= maxLng) {
            return { valid: false, error: 'South (min) latitude must be less than North (max), and West (min) longitude less than East (max).' };
        }
        return { valid: true, error: '' };
    }

    return { valid: false, error: 'Unsupported boundary type.' };
}

/**
 * Convert normalized editor state into the backend API payload format.
 */
export function serializeBoundaryState(state) {
    const check = validateBoundaryState(state);
    if (!check.valid) {
        return { ok: false, error: check.error, payload: null };
    }

    if (state.type === 'polygon') {
        // Convert Leaflet [lat, lng] -> GeoJSON [lng, lat] and close the ring
        const ring = state.vertices.map(([lat, lng]) => [roundCoord(lng), roundCoord(lat)]);
        ring.push([ring[0][0], ring[0][1]]);
        return {
            ok: true,
            error: '',
            payload: {
                type: 'Polygon',
                coordinates: [ring],
            },
        };
    }

    if (state.type === 'circle') {
        return {
            ok: true,
            error: '',
            payload: {
                center_lat: roundCoord(state.circle.lat),
                center_lng: roundCoord(state.circle.lng),
                radius_km: roundCoord(state.circle.radiusKm, 2),
            },
        };
    }

    if (state.type === 'rectangle') {
        return {
            ok: true,
            error: '',
            payload: {
                min_lat: roundCoord(state.rect.minLat),
                max_lat: roundCoord(state.rect.maxLat),
                min_lng: roundCoord(state.rect.minLng),
                max_lng: roundCoord(state.rect.maxLng),
            },
        };
    }

    return { ok: false, error: 'Unsupported boundary type.', payload: null };
}

/**
 * Approximate polygon area in km² using equirectangular projection around centroid.
 */
export function estimatePolygonAreaKm2(vertices) {
    if (!Array.isArray(vertices) || vertices.length < 3) return 0;
    const meanLat = vertices.reduce((acc, v) => acc + Number(v[0]), 0) / vertices.length;
    const cosLat = Math.cos(meanLat * DEG_TO_RAD);
    const kmPerDegLat = 111.32;
    const kmPerDegLng = 111.32 * cosLat;

    let area = 0;
    for (let i = 0; i < vertices.length; i++) {
        const [lat1, lng1] = vertices[i];
        const [lat2, lng2] = vertices[(i + 1) % vertices.length];
        const x1 = lng1 * kmPerDegLng;
        const y1 = lat1 * kmPerDegLat;
        const x2 = lng2 * kmPerDegLng;
        const y2 = lat2 * kmPerDegLat;
        area += x1 * y2 - x2 * y1;
    }

    return Math.abs(area) / 2;
}

export function formatBoundarySummary(state) {
    if (!state) return 'No boundary defined';

    if (state.type === 'polygon') {
        const count = Array.isArray(state.vertices) ? state.vertices.length : 0;
        if (count === 0) return 'Click on the map to place polygon vertices';
        if (count < 3) return `${count} ${count === 1 ? 'vertex' : 'vertices'} placed (need at least 3)`;
        const area = estimatePolygonAreaKm2(state.vertices);
        return `Polygon • ${count} vertices • ~${area.toFixed(2)} km²`;
    }

    if (state.type === 'circle') {
        const lat = roundCoord(state.circle?.lat, 4);
        const lng = roundCoord(state.circle?.lng, 4);
        const radius = Number(state.circle?.radiusKm);
        if (lat === null || lng === null || !Number.isFinite(radius) || radius <= 0) {
            return 'Set circle center and radius';
        }
        const area = Math.PI * radius * radius;
        return `Circle • Center (${lat}, ${lng}) • ${radius} km radius (~${area.toFixed(1)} km²)`;
    }

    if (state.type === 'rectangle') {
        const r = state.rect || {};
        if (r.minLat === '' || r.maxLat === '' || r.minLng === '' || r.maxLng === '') {
            return 'Click two corners on the map to draw a rectangle';
        }
        return `Rectangle • SW (${roundCoord(r.minLat, 4)}, ${roundCoord(r.minLng, 4)}) → NE (${roundCoord(r.maxLat, 4)}, ${roundCoord(r.maxLng, 4)})`;
    }

    return 'No boundary defined';
}

export function computeStateBounds(state) {
    if (!state) return null;

    if (state.type === 'polygon' && Array.isArray(state.vertices) && state.vertices.length > 0) {
        let minLat = Infinity, maxLat = -Infinity, minLng = Infinity, maxLng = -Infinity;
        for (const [lat, lng] of state.vertices) {
            if (lat < minLat) minLat = lat;
            if (lat > maxLat) maxLat = lat;
            if (lng < minLng) minLng = lng;
            if (lng > maxLng) maxLng = lng;
        }
        return { minLat, maxLat, minLng, maxLng };
    }

    if (state.type === 'circle') {
        const lat = Number(state.circle?.lat);
        const lng = Number(state.circle?.lng);
        const radius = Number(state.circle?.radiusKm);
        if (!isValidLat(lat) || !isValidLng(lng) || !Number.isFinite(radius) || radius <= 0) return null;
        const dLat = radius / 111.32;
        const dLng = radius / (111.32 * Math.max(0.1, Math.cos(lat * DEG_TO_RAD)));
        return { minLat: lat - dLat, maxLat: lat + dLat, minLng: lng - dLng, maxLng: lng + dLng };
    }

    if (state.type === 'rectangle') {
        const r = state.rect || {};
        if (r.minLat === '' || r.maxLat === '' || r.minLng === '' || r.maxLng === '') return null;
        return {
            minLat: Number(r.minLat),
            maxLat: Number(r.maxLat),
            minLng: Number(r.minLng),
            maxLng: Number(r.maxLng),
        };
    }

    return null;
}

function boxesOverlap(a, b) {
    if (!a || !b) return false;
    return a.minLat <= b.maxLat && a.maxLat >= b.minLat && a.minLng <= b.maxLng && a.maxLng >= b.minLng;
}

/**
 * Return list of existing zone names whose coverage bounds overlap the draft boundary.
 */
export function detectOverlappingZones(state, existingZones = [], editingZoneId = null) {
    const check = validateBoundaryState(state);
    if (!check.valid) return [];

    const draftBox = computeStateBounds(state);
    if (!draftBox) return [];

    const overlaps = [];
    for (const zone of existingZones || []) {
        if (!zone || !zone.boundary) continue;
        if (editingZoneId !== null && Number(zone.id) === Number(editingZoneId)) continue;
        const parsed = parseStoredBoundary(zone.boundary);
        const zoneBox = computeStateBounds(parsed);
        if (boxesOverlap(draftBox, zoneBox)) {
            overlaps.push(zone.name || `Zone #${zone.id}`);
        }
    }
    return overlaps;
}

function createVertexIcon(index) {
    return L.divIcon({
        className: 'huhu-vertex-pin',
        html: `<div style="width:22px;height:22px;border-radius:9999px;background:#171717;color:#FFD900;border:2px solid #FFD900;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;box-shadow:0 2px 6px rgba(0,0,0,0.35);cursor:grab;">${index + 1}</div>`,
        iconSize: [22, 22],
        iconAnchor: [11, 11],
    });
}

function createCornerIcon(label) {
    return L.divIcon({
        className: 'huhu-corner-pin',
        html: `<div style="padding:2px 6px;border-radius:9999px;background:#171717;color:#FFD900;border:2px solid #FFD900;font-size:10px;font-weight:800;white-space:nowrap;box-shadow:0 2px 6px rgba(0,0,0,0.35);cursor:grab;">${label}</div>`,
        iconSize: [34, 22],
        iconAnchor: [17, 11],
    });
}

function createCenterIcon() {
    return L.divIcon({
        className: 'huhu-center-pin',
        html: `<div style="width:22px;height:22px;border-radius:9999px;background:#171717;border:3px solid #FFD900;box-shadow:0 3px 10px rgba(0,0,0,0.35);cursor:grab;"></div>`,
        iconSize: [22, 22],
        iconAnchor: [11, 11],
    });
}

/**
 * Mounts and manages an interactive Leaflet boundary editor on a DOM container.
 */
export function createServiceZoneMapController({
    container,
    tileUrl = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    tileAttribution = '&copy; OpenStreetMap contributors',
    defaultCenter = [16.805, 96.15],
    defaultZoom = 13,
    onMapClick,
    onTileError,
}) {
    const map = L.map(container, {
        center: defaultCenter,
        zoom: defaultZoom,
    });

    const tiles = L.tileLayer(tileUrl, {
        maxZoom: 19,
        attribution: tileAttribution,
    });

    let tileErrorCount = 0;
    tiles.on('tileerror', () => {
        tileErrorCount += 1;
        if (tileErrorCount === 1 && typeof onTileError === 'function') {
            onTileError('Map tiles failed to load. You can still draw or enter coordinates.');
        }
    });
    tiles.addTo(map);

    const existingLayerGroup = L.layerGroup().addTo(map);
    const activeLayerGroup = L.layerGroup().addTo(map);

    map.on('click', (event) => {
        if (typeof onMapClick === 'function') {
            onMapClick(roundCoord(event.latlng.lat), roundCoord(event.latlng.lng));
        }
    });

    function renderExistingZones(zones = [], editingZoneId = null) {
        existingLayerGroup.clearLayers();

        for (const zone of zones) {
            if (!zone || !zone.boundary) continue;
            if (editingZoneId !== null && Number(zone.id) === Number(editingZoneId)) continue;

            const parsed = parseStoredBoundary(zone.boundary, defaultCenter);
            const isActive = Boolean(zone.is_active);
            const style = {
                color: isActive ? '#059669' : '#6B7280',
                fillColor: isActive ? '#10B981' : '#9CA3AF',
                fillOpacity: isActive ? 0.12 : 0.08,
                weight: 1.5,
                dashArray: '5 5',
                interactive: true,
            };

            let layer = null;
            if (parsed.type === 'polygon' && parsed.vertices.length >= 3) {
                layer = L.polygon(parsed.vertices, style);
            } else if (parsed.type === 'circle' && parsed.circle.radiusKm > 0) {
                layer = L.circle([parsed.circle.lat, parsed.circle.lng], {
                    ...style,
                    radius: parsed.circle.radiusKm * 1000,
                });
            } else if (
                parsed.type === 'rectangle' &&
                parsed.rect.minLat !== '' &&
                parsed.rect.maxLat !== '' &&
                parsed.rect.minLng !== '' &&
                parsed.rect.maxLng !== ''
            ) {
                layer = L.rectangle(
                    [
                        [parsed.rect.minLat, parsed.rect.minLng],
                        [parsed.rect.maxLat, parsed.rect.maxLng],
                    ],
                    style
                );
            }

            if (layer) {
                layer.bindTooltip(
                    `${zone.name} (${isActive ? 'Active' : 'Inactive'})`,
                    { sticky: true, direction: 'top' }
                );
                layer.addTo(existingLayerGroup);
            }
        }
    }

    function renderActiveShape(state, callbacks = {}) {
        activeLayerGroup.clearLayers();
        if (!state) return;

        const activeStyle = {
            color: '#171717',
            fillColor: '#FFD900',
            fillOpacity: 0.28,
            weight: 2.5,
        };

        if (state.type === 'polygon') {
            const verts = state.vertices || [];
            if (verts.length >= 3) {
                L.polygon(verts, activeStyle).addTo(activeLayerGroup);
            } else if (verts.length === 2) {
                L.polyline(verts, { color: '#171717', weight: 2.5, dashArray: '4 4' }).addTo(activeLayerGroup);
            }

            verts.forEach(([lat, lng], idx) => {
                const marker = L.marker([lat, lng], {
                    draggable: true,
                    icon: createVertexIcon(idx),
                }).addTo(activeLayerGroup);

                marker.on('dragend', () => {
                    const pos = marker.getLatLng();
                    callbacks.onMoveVertex?.(idx, roundCoord(pos.lat), roundCoord(pos.lng));
                });

                marker.on('contextmenu', () => {
                    callbacks.onRemoveVertex?.(idx);
                });
            });
            return;
        }

        if (state.type === 'circle') {
            const lat = Number(state.circle?.lat);
            const lng = Number(state.circle?.lng);
            const radiusKm = Number(state.circle?.radiusKm);

            if (isValidLat(lat) && isValidLng(lng)) {
                if (Number.isFinite(radiusKm) && radiusKm > 0) {
                    L.circle([lat, lng], {
                        ...activeStyle,
                        radius: radiusKm * 1000,
                    }).addTo(activeLayerGroup);
                }

                const centerMarker = L.marker([lat, lng], {
                    draggable: true,
                    icon: createCenterIcon(),
                }).addTo(activeLayerGroup);

                centerMarker.on('dragend', () => {
                    const pos = centerMarker.getLatLng();
                    callbacks.onMoveCircleCenter?.(roundCoord(pos.lat), roundCoord(pos.lng));
                });
            }
            return;
        }

        if (state.type === 'rectangle') {
            const r = state.rect || {};
            const hasFirstCorner = callbacks.rectFirstCorner && callbacks.rectFirstCorner.length === 2;

            if (
                r.minLat !== '' &&
                r.maxLat !== '' &&
                r.minLng !== '' &&
                r.maxLng !== '' &&
                Number(r.minLat) < Number(r.maxLat) &&
                Number(r.minLng) < Number(r.maxLng)
            ) {
                const sw = [Number(r.minLat), Number(r.minLng)];
                const ne = [Number(r.maxLat), Number(r.maxLng)];

                L.rectangle([sw, ne], activeStyle).addTo(activeLayerGroup);

                const swMarker = L.marker(sw, {
                    draggable: true,
                    icon: createCornerIcon('SW'),
                }).addTo(activeLayerGroup);

                swMarker.on('dragend', () => {
                    const pos = swMarker.getLatLng();
                    callbacks.onDragRectCorner?.('sw', roundCoord(pos.lat), roundCoord(pos.lng));
                });

                const neMarker = L.marker(ne, {
                    draggable: true,
                    icon: createCornerIcon('NE'),
                }).addTo(activeLayerGroup);

                neMarker.on('dragend', () => {
                    const pos = neMarker.getLatLng();
                    callbacks.onDragRectCorner?.('ne', roundCoord(pos.lat), roundCoord(pos.lng));
                });
            } else if (hasFirstCorner) {
                L.marker(callbacks.rectFirstCorner, {
                    icon: createCornerIcon('1st'),
                }).addTo(activeLayerGroup);
            }
        }
    }

    function fitToState(state) {
        const box = computeStateBounds(state);
        if (!box) {
            map.setView(defaultCenter, defaultZoom);
            return;
        }
        if (Math.abs(box.maxLat - box.minLat) < 0.0005 && Math.abs(box.maxLng - box.minLng) < 0.0005) {
            map.setView([box.minLat, box.minLng], 15);
            return;
        }
        map.fitBounds(
            [
                [box.minLat, box.minLng],
                [box.maxLat, box.maxLng],
            ],
            { padding: [40, 40], maxZoom: 15 }
        );
    }

    function panTo(lat, lng, zoom = 14) {
        if (isValidLat(Number(lat)) && isValidLng(Number(lng))) {
            map.setView([Number(lat), Number(lng)], Math.max(map.getZoom(), zoom));
        }
    }

    function getCurrentBounds() {
        const b = map.getBounds();
        return {
            minLat: roundCoord(b.getSouth()),
            maxLat: roundCoord(b.getNorth()),
            minLng: roundCoord(b.getWest()),
            maxLng: roundCoord(b.getEast()),
        };
    }

    function invalidateSize() {
        window.setTimeout(() => map.invalidateSize(), 150);
    }

    function destroy() {
        map.remove();
    }

    return {
        map,
        renderExistingZones,
        renderActiveShape,
        fitToState,
        panTo,
        getCurrentBounds,
        invalidateSize,
        destroy,
    };
}
