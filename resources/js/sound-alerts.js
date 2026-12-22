import { apexRealtime } from './realtime.js';

const CHIME_TTL_MS = 10 * 60 * 1000;
const CHIME_MAX_ENTRIES = 150;
const FALLBACK_POLL_MS = 15000;

function readJsonStorage(storage, key, fallback) {
    try {
        const raw = storage?.getItem(key);
        if (!raw) return fallback;
        return JSON.parse(raw);
    } catch {
        return fallback;
    }
}

function writeJsonStorage(storage, key, value) {
    try {
        storage?.setItem(key, JSON.stringify(value));
    } catch {
        // Ignore storage quota / private-browsing errors.
    }
}

export function createOrderSoundManager(options = {}) {
    const alarmSrc = options.alarmSrc || '/sounds/alert.wav';
    const chimeSrc = options.chimeSrc || '/sounds/chime.wav';

    let panel = 'default';
    let initializedKey = null;
    let enabled = true;
    let blocked = false;
    let error = '';
    let pendingOrderIds = new Set();
    let alarmAudio = null;
    let chimeAudio = null;
    let audioCtx = null;
    let isAlarmPlaying = false;
    let unsubRealtime = null;
    let unsubConnection = null;
    let pollTimer = null;
    let ordersUrl = '';
    let syncInFlight = false;
    let onStateChange = null;

    const notifyState = () => {
        if (typeof onStateChange === 'function') {
            onStateChange(getState());
        }
    };

    const storageKeyEnabled = () => `huhu_sound_enabled_${panel}`;
    const storageKeySeen = () => `huhu_chime_seen_${panel}`;
    const storageKeyPending = () => `huhu_pending_orders_${panel}`;

    const loadEnabledPreference = () => {
        try {
            const raw = window.localStorage?.getItem(storageKeyEnabled());
            enabled = raw === null ? true : raw === '1';
        } catch {
            enabled = true;
        }
    };

    const saveEnabledPreference = () => {
        try {
            window.localStorage?.setItem(storageKeyEnabled(), enabled ? '1' : '0');
        } catch {
            // Ignore storage errors.
        }
    };

    const savePendingIds = () => {
        writeJsonStorage(window.sessionStorage, storageKeyPending(), Array.from(pendingOrderIds));
    };

    const loadPendingIds = () => {
        const stored = readJsonStorage(window.sessionStorage, storageKeyPending(), []);
        if (Array.isArray(stored)) {
            pendingOrderIds = new Set(stored.map((id) => String(id)).filter(Boolean));
        }
    };

    const rememberSeenId = (dedupeKey) => {
        if (!dedupeKey) return false;
        const now = Date.now();
        const raw = readJsonStorage(window.sessionStorage, storageKeySeen(), {});
        const map = raw && typeof raw === 'object' && !Array.isArray(raw) ? raw : {};

        // Prune expired entries
        const active = {};
        Object.entries(map).forEach(([k, ts]) => {
            if (typeof ts === 'number' && now - ts < CHIME_TTL_MS) {
                active[k] = ts;
            }
        });

        if (Object.prototype.hasOwnProperty.call(active, dedupeKey)) {
            writeJsonStorage(window.sessionStorage, storageKeySeen(), active);
            return false; // Duplicate within TTL
        }

        active[dedupeKey] = now;
        const keys = Object.keys(active);
        if (keys.length > CHIME_MAX_ENTRIES) {
            keys.sort((a, b) => active[a] - active[b]);
            const overflow = keys.length - CHIME_MAX_ENTRIES;
            for (let i = 0; i < overflow; i += 1) {
                delete active[keys[i]];
            }
        }

        writeJsonStorage(window.sessionStorage, storageKeySeen(), active);
        return true;
    };

    const ensureAudioElements = () => {
        if (typeof Audio === 'undefined') {
            return;
        }
        if (!alarmAudio) {
            alarmAudio = new Audio(alarmSrc);
            alarmAudio.loop = true;
            alarmAudio.preload = 'auto';
            alarmAudio.addEventListener('error', () => {
                error = 'Alarm sound asset unavailable.';
                notifyState();
            });
        }
        if (!chimeAudio) {
            chimeAudio = new Audio(chimeSrc);
            chimeAudio.loop = false;
            chimeAudio.preload = 'auto';
            chimeAudio.addEventListener('error', () => {
                error = 'Chime sound asset unavailable.';
                notifyState();
            });
        }
    };

    const playSynthesizedTone = (frequency = 880, durationSec = 0.18) => {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return false;
        try {
            if (!audioCtx) {
                audioCtx = new Ctx();
            }
            if (audioCtx.state === 'suspended') {
                audioCtx.resume().catch(() => {});
            }
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.value = frequency;
            gain.gain.setValueAtTime(0.001, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.15, audioCtx.currentTime + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + durationSec);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + durationSec);
            return true;
        } catch {
            return false;
        }
    };

    const handlePlaybackFailure = (err, fallbackFreq) => {
        const name = err?.name || '';
        if (name === 'NotAllowedError' || String(err?.message || '').toLowerCase().includes('user didn\'t interact')) {
            blocked = true;
            isAlarmPlaying = false;
            notifyState();
            return;
        }
        if (playSynthesizedTone(fallbackFreq)) {
            blocked = false;
            error = '';
            notifyState();
            return;
        }
        error = 'Sound playback failed in this browser.';
        isAlarmPlaying = false;
        notifyState();
    };

    const startAlarm = async () => {
        if (!enabled || pendingOrderIds.size === 0) {
            return;
        }
        ensureAudioElements();
        if (!alarmAudio) {
            playSynthesizedTone(660, 0.25);
            return;
        }
        if (!alarmAudio.paused && isAlarmPlaying) {
            return;
        }
        try {
            alarmAudio.loop = true;
            await alarmAudio.play();
            isAlarmPlaying = true;
            blocked = false;
            error = '';
            notifyState();
        } catch (err) {
            handlePlaybackFailure(err, 660);
        }
    };

    const stopAlarm = () => {
        if (alarmAudio) {
            try {
                alarmAudio.pause();
                alarmAudio.currentTime = 0;
            } catch {
                // Ignore audio reset errors.
            }
        }
        isAlarmPlaying = false;
        notifyState();
    };

    const syncAlarmLoop = () => {
        if (enabled && pendingOrderIds.size > 0) {
            startAlarm();
        } else {
            stopAlarm();
        }
        notifyState();
    };

    const playChimeOnce = async (dedupeKey) => {
        if (!rememberSeenId(dedupeKey)) {
            return false;
        }
        if (!enabled) {
            return false;
        }
        ensureAudioElements();
        if (!chimeAudio) {
            playSynthesizedTone(880, 0.2);
            return true;
        }
        try {
            chimeAudio.currentTime = 0;
            await chimeAudio.play();
            blocked = false;
            error = '';
            notifyState();
            return true;
        } catch (err) {
            handlePlaybackFailure(err, 880);
            return false;
        }
    };

    const attachGestureUnlock = () => {
        const unlock = () => {
            if (!blocked && enabled) {
                return;
            }
            if (!enabled) {
                return;
            }
            if (pendingOrderIds.size > 0) {
                startAlarm();
            } else if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume().catch(() => {});
            }
        };
        window.addEventListener('pointerdown', unlock, { passive: true });
        window.addEventListener('keydown', unlock, { passive: true });
    };

    const setPendingOrdersFromServer = (orders) => {
        const next = new Set();
        (Array.isArray(orders) ? orders : []).forEach((order) => {
            if (order && order.id != null && order.order_status === 'pending') {
                next.add(String(order.id));
            }
        });
        pendingOrderIds = next;
        savePendingIds();
        syncAlarmLoop();
    };

    const syncPendingOrdersFromServer = async () => {
        if (!ordersUrl || syncInFlight || !window.axios) {
            return;
        }
        syncInFlight = true;
        try {
            const res = await window.axios.get(ordersUrl, {
                headers: { Accept: 'application/json' },
            });
            const list = Array.isArray(res?.data?.data) ? res.data.data : (Array.isArray(res?.data) ? res.data : []);
            setPendingOrdersFromServer(list);
        } catch {
            // Keep existing state on transient fetch errors.
        } finally {
            syncInFlight = false;
        }
    };

    const handleRestaurantOrderPlaced = (payload) => {
        const orderId = payload?.order_id;
        if (orderId == null) return;
        const status = payload?.order_status || 'pending';
        if (status === 'pending') {
            pendingOrderIds.add(String(orderId));
            savePendingIds();
            syncAlarmLoop();
        }
    };

    const handleRestaurantOrderStatusUpdated = (payload) => {
        const orderId = payload?.order_id;
        const orderStatus = payload?.order_status;
        if (orderId == null || !orderStatus) return;

        if (orderStatus === 'pending') {
            pendingOrderIds.add(String(orderId));
        } else if (['accepted', 'rejected', 'cancelled'].includes(orderStatus) || orderStatus !== 'pending') {
            pendingOrderIds.delete(String(orderId));
        }
        savePendingIds();
        syncAlarmLoop();
    };

    const handleDeliveryOfferCreated = (payload) => {
        const offerId = payload?.delivery_request_id;
        if (offerId == null) return;
        playChimeOnce(`offer:${offerId}`);
    };

    const handleAdminOrderPlaced = (payload) => {
        const orderId = payload?.order_id;
        if (orderId == null) return;
        playChimeOnce(`order:${orderId}`);
    };

    const startFallbackPoller = () => {
        if (pollTimer !== null || !ordersUrl) return;
        pollTimer = window.setInterval(() => {
            syncPendingOrdersFromServer();
        }, FALLBACK_POLL_MS);
    };

    const stopFallbackPoller = () => {
        if (pollTimer !== null) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
    };

    const cleanup = () => {
        stopFallbackPoller();
        if (typeof unsubRealtime === 'function') {
            unsubRealtime();
            unsubRealtime = null;
        }
        if (typeof unsubConnection === 'function') {
            unsubConnection();
            unsubConnection = null;
        }
        stopAlarm();
    };

    const initRestaurant = ({ profileId, ordersUrl: url }) => {
        const key = `restaurant:${profileId || 'none'}`;
        if (initializedKey === key) return;
        cleanup();
        panel = 'restaurant';
        initializedKey = key;
        ordersUrl = url || '/restaurant/orders';
        loadEnabledPreference();
        loadPendingIds();
        attachGestureUnlock();
        syncAlarmLoop();
        syncPendingOrdersFromServer();

        if (profileId && window.Echo) {
            unsubRealtime = apexRealtime.subscribeRestaurant(profileId, {
                onOrderPlaced: handleRestaurantOrderPlaced,
                onOrderStatusUpdated: handleRestaurantOrderStatusUpdated,
            });
            unsubConnection = apexRealtime.onConnectionChange(
                () => {
                    stopFallbackPoller();
                    syncPendingOrdersFromServer();
                },
                () => {
                    startFallbackPoller();
                }
            );
        } else {
            startFallbackPoller();
        }

        window.addEventListener('huhu:restaurant-order-updated', (e) => {
            const detail = e?.detail || {};
            handleRestaurantOrderStatusUpdated(detail);
        });
        window.addEventListener('beforeunload', cleanup, { once: true });
        notifyState();
    };

    const initRider = ({ partnerProfileId }) => {
        const key = `rider:${partnerProfileId || 'none'}`;
        if (initializedKey === key) return;
        cleanup();
        panel = 'rider';
        initializedKey = key;
        loadEnabledPreference();
        attachGestureUnlock();

        if (partnerProfileId && window.Echo) {
            unsubRealtime = apexRealtime.subscribeDeliveryPartner(partnerProfileId, {
                onDeliveryOfferCreated: handleDeliveryOfferCreated,
            });
        }
        window.addEventListener('beforeunload', cleanup, { once: true });
        notifyState();
    };

    const initAdmin = ({ enabled: canListen = false } = {}) => {
        const key = `admin:${canListen ? '1' : '0'}`;
        if (initializedKey === key) return;
        cleanup();
        panel = 'admin';
        initializedKey = key;
        loadEnabledPreference();
        attachGestureUnlock();

        if (canListen && window.Echo) {
            unsubRealtime = apexRealtime.subscribeDispatchAdmin({
                onOrderPlaced: handleAdminOrderPlaced,
            });
        }
        window.addEventListener('beforeunload', cleanup, { once: true });
        notifyState();
    };

    const toggle = async () => {
        enabled = !enabled;
        saveEnabledPreference();
        if (!enabled) {
            blocked = false;
            stopAlarm();
        } else {
            blocked = false;
            error = '';
            if (panel === 'restaurant' && pendingOrderIds.size > 0) {
                await startAlarm();
            } else {
                ensureAudioElements();
                if (chimeAudio) {
                    try {
                        chimeAudio.volume = 0.05;
                        await chimeAudio.play();
                        chimeAudio.pause();
                        chimeAudio.currentTime = 0;
                        chimeAudio.volume = 1;
                    } catch {
                        // Ignore silent unlock errors.
                    }
                }
            }
        }
        notifyState();
    };

    const getState = () => ({
        panel,
        enabled,
        blocked,
        error,
        pendingCount: pendingOrderIds.size,
        isAlarmPlaying,
    });

    const subscribeState = (listener) => {
        onStateChange = listener;
        notifyState();
    };

    return {
        initRestaurant,
        initRider,
        initAdmin,
        toggle,
        syncOrderStatus: (orderId, orderStatus) => handleRestaurantOrderStatusUpdated({ order_id: orderId, order_status: orderStatus }),
        handleRestaurantOrderPlaced,
        handleRestaurantOrderStatusUpdated,
        handleDeliveryOfferCreated,
        handleAdminOrderPlaced,
        setPendingOrdersFromServer,
        syncPendingOrdersFromServer,
        getState,
        subscribeState,
        cleanup,
    };
}

export function registerOrderAlertsStore(Alpine) {
    const manager = createOrderSoundManager();
    window.huhuOrderAlerts = manager;

    Alpine.store('orderAlerts', {
        panel: 'default',
        enabled: true,
        blocked: false,
        error: '',
        pendingCount: 0,
        isAlarmPlaying: false,

        init() {
            manager.subscribeState((state) => {
                this.panel = state.panel;
                this.enabled = state.enabled;
                this.blocked = state.blocked;
                this.error = state.error;
                this.pendingCount = state.pendingCount;
                this.isAlarmPlaying = state.isAlarmPlaying;
            });
        },

        toggle() {
            return manager.toggle();
        },

        label() {
            if (!this.enabled) return 'Muted';
            if (this.blocked) return 'Enable Sound';
            if (this.error) return 'Sound Error';
            if (this.panel === 'restaurant' && this.pendingCount > 0) {
                return `Alarm (${this.pendingCount})`;
            }
            return 'Sound On';
        },
    });

    return manager;
}
